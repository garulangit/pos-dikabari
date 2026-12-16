<?php

use App\Models\User;
use App\Services\Sales;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
[, $dir, $id] = $argv;
if (! $app->environment('testing') || config('database.connections.sqlite.database') !== "$dir/race.sqlite") {
    exit(2);
}
$actor = User::sole();
auth()->setUser($actor);
$order = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
touch("$dir/ready$id");
$deadline = microtime(true) + 15;
while (! file_exists("$dir/go")) {
    if (microtime(true) > $deadline) {
        exit(3);
    }
    usleep(1000);
}
try {
    echo app(Sales::class)->checkout($actor, $order)->number;
} catch (ValidationException $e) {
    if (! str_starts_with($e->errors()['transaction'][0] ?? '', 'Stok ')) {
        throw $e;
    }
    echo 'stock-rejected';
}
