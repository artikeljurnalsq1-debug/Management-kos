<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

foreach (['rooms','tenants','rentals','invoices','payments','incomes','expenses','payment_accounts','incomes','users'] as $t) {
    $cols = Illuminate\Support\Facades\Schema::getColumnListing($t);
    echo $t . ': ' . implode(',', $cols) . PHP_EOL;
}
