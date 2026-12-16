<?php

namespace Database\Seeders;

use App\Models\Merchant;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Sales;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(Sales $sales): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Data contoh hanya untuk lingkungan lokal.');
        }
        if (User::exists() || Merchant::exists()) {
            $this->command->warn('Database sudah terisi. Data contoh tidak ditambahkan.');

            return;
        }
        $password = Str::random(16);
        $today = now();
        try {
            DB::transaction(function () use ($sales, $password, $today) {
                Carbon::setTestNow($today->copy()->subDays(14)->startOfDay());
                $shop = Merchant::create([
                    'name' => 'Kedai Sore', 'address' => 'Jalan Senja 8, Yogyakarta',
                    'receipt_footer' => 'Terima kasih. Sampai jumpa lagi!',
                    'subscription_ends_at' => $today->copy()->addYear(),
                ]);
                foreach (['owner' => 'Dina Putri', 'cashier' => 'Bayu Pratama', 'superadmin' => 'Admin Demo'] as $role => $name) {
                    $users[$role] = User::create([
                        'merchant_id' => $role === 'superadmin' ? null : $shop->id, 'name' => $name,
                        'role' => $role, 'email' => $role.'@example.test', 'password' => $password,
                    ])->refresh();
                }
                $products = $this->catalog($shop, $users['owner']);
                for ($day = 13; $day >= 0; $day--) {
                    $date = $today->copy()->subDays($day)->startOfDay();
                    $actor = $users[$day % 3 === 0 ? 'owner' : 'cashier'];
                    Auth::setUser($actor);
                    $start = $date->copy()->setHour(7)->min($today);
                    Carbon::setTestNow($start);
                    $shift = $sales->open($actor, 100000);
                    $count = 8 + (($day + 5) * 5 % 11);
                    $seconds = $day ? 36000 : max(0, $today->timestamp - $start->timestamp);
                    for ($n = 0; $n < $count; $n++) {
                        Carbon::setTestNow($start->copy()->addSeconds(intdiv($n * $seconds, $count)));
                        $product = $products[($n + $day * 5) % count($products)];
                        $sales->checkout($actor, [
                            'idempotency_key' => (string) Str::uuid(), 'shift_id' => $shift->id,
                            'payment_method' => $n % 3 === 0 ? 'qris' : 'cash', 'qris_confirmed' => true,
                            'paid' => 50000, 'discount' => $n % 5 === 0 ? 1000 : 0,
                            'order_type' => $n % 2 ? 'takeaway' : 'dine_in',
                            'items' => [['product_id' => $product->id, 'catalog_key' => Sales::catalogKey($product),
                                'variant' => $product->variants ? 0 : null, 'modifiers' => [], 'quantity' => 1 + ($n % 3 === 1)]],
                        ]);
                    }
                    if ($day) {
                        Carbon::setTestNow($date->copy()->setHour(18));
                        $expected = $sales->drawer($shift)['expected'];
                        $sales->close($actor, $shift->id, $expected, $expected);
                    }
                }
                Auth::setUser($users['cashier']);
                Carbon::setTestNow($today);
                $sales->open($users['cashier'], 100000);
            });
        } finally {
            Carbon::setTestNow();
            Auth::forgetGuards();
        }
        $this->command->info('Akun lokal: owner@example.test, cashier@example.test, superadmin@example.test');
        $this->command->info('Kata sandi demo lokal: '.$password);
    }

    private function catalog(Merchant $shop, User $owner): array
    {
        $menu = [
            ['kopi-susu', 'Es Kopi Susu', 'Kopi', 18000, 7000],
            ['matcha', 'Matcha Latte', 'Nonkopi', 22000, 9500],
            ['lemon-tea', 'Lemon Tea', 'Teh', 14000, 4000],
            ['croissant', 'Croissant', 'Camilan', 16000, 7500],
            ['taro', 'Taro Latte', 'Nonkopi', 20000, 8500],
            ['americano', 'Americano', 'Kopi', 15000, 5500],
            ['cokelat', 'Cokelat Dingin', 'Nonkopi', 19000, 7500],
            ['donat', 'Donat Stroberi', 'Camilan', 12000, 4500],
            ['roti-bakar', 'Roti Bakar', 'Camilan', 16000, 6000],
        ];
        $modifiers = [
            ['name' => 'Gula', 'multiple' => false, 'options' => [['name' => 'Normal', 'price' => 0], ['name' => 'Sedikit', 'price' => 0], ['name' => 'Tanpa gula', 'price' => 0]]],
            ['name' => 'Es', 'multiple' => false, 'options' => [['name' => 'Normal', 'price' => 0], ['name' => 'Sedikit', 'price' => 0], ['name' => 'Tanpa es', 'price' => 0]]],
            ['name' => 'Topping', 'multiple' => true, 'options' => [['name' => 'Boba', 'price' => 3000], ['name' => 'Jeli', 'price' => 2000]]],
        ];
        foreach ($menu as $i => [$slug,$name,$category,$price,$cost]) {
            $image = "products/{$shop->id}/{$slug}.jpg";
            if (! Storage::disk('local')->put($image, file_get_contents(__DIR__."/art/{$slug}.jpg"))) {
                throw new RuntimeException('Gagal menulis gambar demo.');
            }
            $products[] = $product = Product::create([
                'merchant_id' => $shop->id, 'name' => $name, 'category' => $category,
                'image' => $image, 'price' => $price, 'cost' => $cost, 'sku' => 'KS-00'.($i + 1),
                'stock' => $i % 3 === 1 ? 55 : 100, 'track_stock' => true, 'low_stock_threshold' => $i % 3 === 1 ? 35 : 5,
                'variants' => $i <= 1 ? [['name' => 'Reguler', 'price' => 0], ['name' => 'Besar', 'price' => 5000]] : null,
                'modifiers' => $i <= 2 ? $modifiers : null,
            ]);
            StockMovement::create(['merchant_id' => $shop->id, 'product_id' => $product->id, 'user_id' => $owner->id,
                'type' => 'initial', 'quantity' => $product->stock, 'balance' => $product->stock]);
        }

        return $products;
    }
}
