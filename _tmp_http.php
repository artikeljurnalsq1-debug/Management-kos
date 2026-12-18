<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('email','mkevinhw194@gmail.com')->first();
auth()->login($user);

$request = Illuminate\Http\Request::create('/dashboard', 'GET');
$request->setLaravelSession($app['session']->driver());
$request->setUserResolver(fn() => $user);
\Illuminate\Support\Facades\Auth::setUser($user);
$app->instance('request', $request);

$response = $kernel->handle($request);
$html = $response->getContent();
echo "STATUS=".$response->getStatusCode()."\n";
echo "HAS_TAMBAHKAN=".(substr_count($html,'Tambahkan Akun User'))."\n";
echo "HAS_PENGATURAN=".(substr_count($html,'>Pengaturan<'))."\n";
echo "HAS_PEMASUKAN=".(substr_count($html,'Pemasukan'))."\n";
echo "HAS_PENGELUARAN=".(substr_count($html,'Pengeluaran'))."\n";
echo "HAS_ANALISIS=".(substr_count($html,'Analisis Keuangan'))."\n";
$kernel->terminate($request, $response);
