<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\Sales;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class ConcurrencyTest extends TestCase
{
    public function test_two_processes_replay_a_sale_without_double_debit(): void
    {
        $this->race(true);
    }

    public function test_two_processes_cannot_sell_the_same_last_unit(): void
    {
        $this->race(false);
    }

    private function race(bool $duplicate): void
    {
        $dir = sys_get_temp_dir().'/dikabari-'.Str::uuid();
        mkdir($dir, 0700);
        touch($file = "$dir/race.sqlite");
        $workers = [];
        try {
            config(['database.connections.sqlite.database' => $file]);
            DB::purge('sqlite');
            $this->artisan('migrate', ['--force' => true])->assertSuccessful();
            $this->assertSame('wal', DB::scalar('PRAGMA journal_mode'));
            $user = User::factory()->create()->refresh();
            $product = Product::factory()->create(['merchant_id' => $user->merchant_id, 'track_stock' => true, 'stock' => 1])->refresh();
            $shift = app(Sales::class)->open($user, 0);
            $key = (string) Str::uuid();
            foreach ([0, 1] as $i) {
                $worker = new Process([PHP_BINARY, base_path('tests/checkout-worker.php'), $dir, (string) $i], base_path(), [
                    'APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $file, 'DB_URL' => '',
                ]);
                $worker->setInput(json_encode([
                    'idempotency_key' => $duplicate ? $key : (string) Str::uuid(),
                    'shift_id' => $shift->id, 'order_type' => 'takeaway', 'payment_method' => 'cash',
                    'paid' => 20000, 'discount' => 0,
                    'items' => [['product_id' => $product->id, 'quantity' => 1, 'catalog_key' => Sales::catalogKey($product), 'modifiers' => []]],
                ], JSON_THROW_ON_ERROR));
                $worker->start();
                $workers[] = $worker;
            }

            // Force both independent PHP runtimes to queue behind the same write lock.
            DB::transaction(function () use ($dir, $workers) {
                $deadline = microtime(true) + 10;
                while (! file_exists("$dir/ready0") || ! file_exists("$dir/ready1")) {
                    foreach ($workers as $worker) {
                        if (! $worker->isRunning()) {
                            $this->fail($worker->getErrorOutput().$worker->getOutput());
                        }
                    }
                    if (microtime(true) > $deadline) {
                        $this->fail('Worker did not start');
                    }
                    usleep(20000);
                }
                touch("$dir/go");
                usleep(150000);
                foreach ($workers as $worker) {
                    $this->assertTrue($worker->isRunning(), 'Checkout did not wait for writer');
                }
            });
            $results = [];
            foreach ($workers as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput().$worker->getOutput());
                $results[] = trim($worker->getOutput());
            }
            sort($results);
            $number = Sale::sole()->number;
            $this->assertSame([$number, $duplicate ? $number : 'stock-rejected'], $results);
            $this->assertSame(0, $product->refresh()->stock);
            $this->assertDatabaseCount('sale_items', 1);
            $this->assertDatabaseCount('stock_movements', 1);
            $this->assertSame(15000, app(Sales::class)->drawer($shift)['expected']);
        } finally {
            foreach ($workers as $worker) {
                $worker->stop();
            }
            DB::purge('sqlite');
            File::deleteDirectory($dir);
        }
    }
}
