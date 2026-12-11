<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ViewErrorBag;

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

config(['app.url' => 'http://127.0.0.1:8087']);
URL::forceRootUrl('http://127.0.0.1:8087');
request()->setLaravelSession(app('session')->driver());
view()->share('errors', new ViewErrorBag);

$page = $_GET['page'] ?? 'login';

if ($page === 'login') {
    echo view('auth.login', ['portal' => 'admin'])->render();

    return;
}

Auth::login(User::query()->where('role', 'admin')->firstOrFail());

if ($page === 'customer') {
    echo view('admin.customers.create')->render();

    return;
}

echo view('admin.invoices.create', [
    'selectedCustomer' => $page === 'billing_selected' ? Customer::query()->first() : null,
    'taxEnabled' => (bool) config('billing.tax_enabled'),
])->render();
