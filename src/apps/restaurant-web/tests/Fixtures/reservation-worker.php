<?php

use App\Models\Tenant;
use App\Services\ReservationService;
use App\Tenancy\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

$appRoot = dirname(__DIR__, 2);
require $appRoot.'/vendor/autoload.php';
$app = require $appRoot.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$tenant = Tenant::query()->where('slug', 'concurrency-test')->firstOrFail();
app(TenantManager::class)->setTenant($tenant);
file_put_contents((string) getenv('RESERVATION_WORKER_READY'), (string) DB::selectOne('select pg_backend_pid() as pid')->pid);

$startsAt = CarbonImmutable::now()->addDays(2)->setTime(18, 0);
$reservation = app(ReservationService::class)->reserveForGuest(
    $tenant,
    $startsAt,
    $startsAt->addMinutes(90),
    2,
    ['name' => 'Guest', 'phone' => '555-0100', 'email' => null],
);
file_put_contents((string) getenv('RESERVATION_WORKER_RESULT'), $reservation === null ? 'unavailable' : 'created');
