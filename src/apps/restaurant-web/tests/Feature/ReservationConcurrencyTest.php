<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class ReservationConcurrencyTest extends TestCase
{
    public function test_parallel_requests_cannot_book_the_same_table_twice(): void
    {
        if (getenv('RESERVATION_CONCURRENCY_TEST') !== '1' || DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Run with RESERVATION_CONCURRENCY_TEST=1 against an isolated PostgreSQL database.');
        }
        if (! preg_match('/(?:^|_)test$/', (string) config('database.connections.pgsql.database'))) {
            $this->fail('The concurrency test requires a disposable PostgreSQL database with a name ending in _test.');
        }

        Artisan::call('migrate:fresh', ['--force' => true]);

        $tenant = Tenant::create(['name' => 'Concurrency Test', 'slug' => 'concurrency-test']);
        app(TenantManager::class)->setTenant($tenant);
        $table = $tenant->diningTables()->create(['code' => 'Only Table', 'capacity' => 4]);
        $startsAt = CarbonImmutable::now()->addDays(2)->setTime(18, 0);
        $endsAt = $startsAt->addMinutes(90);
        $guest = ['name' => 'Guest', 'phone' => '555-0100', 'email' => null];
        $readyFile = tempnam(sys_get_temp_dir(), 'reservation-ready-');
        $resultFile = tempnam(sys_get_temp_dir(), 'reservation-result-');
        unlink($readyFile);
        unlink($resultFile);
        $process = null;
        $pipes = [];
        $lockConnection = null;

        try {
            $connection = DB::connection()->getConfig();
            $lockConnection = new PDO(
                sprintf('pgsql:host=%s;port=%s;dbname=%s', $connection['host'], $connection['port'], $connection['database']),
                $connection['username'],
                $connection['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
            );
            $lockConnection->beginTransaction();
            $lock = $lockConnection->prepare('select id from dining_tables where tenant_id = ? and id = ? for update');
            $lock->execute([$tenant->id, $table->id]);
            $this->assertNotFalse($lock->fetchColumn());

            $environment = array_merge((array) getenv(), [
                'RESERVATION_WORKER_READY' => $readyFile,
                'RESERVATION_WORKER_RESULT' => $resultFile,
            ]);
            $process = proc_open(
                [PHP_BINARY, 'tests/Fixtures/reservation-worker.php'],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                base_path(),
                $environment,
            );
            $this->assertIsResource($process, 'Unable to start a separate reservation request.');
            fclose($pipes[0]);
            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);

            $deadline = microtime(true) + 10;
            $workerPid = null;
            while (microtime(true) < $deadline && ! is_file($readyFile)) {
                usleep(50_000);
            }
            $this->assertFileExists($readyFile, 'Reservation worker did not connect to PostgreSQL.');
            $workerPid = (int) file_get_contents($readyFile);

            $waitingDeadline = microtime(true) + 10;
            $isWaiting = false;
            while (microtime(true) < $waitingDeadline) {
                $isWaiting = DB::selectOne(
                    "select exists(select 1 from pg_stat_activity where pid = ? and wait_event_type = 'Lock') as waiting",
                    [$workerPid],
                )->waiting;
                if ($isWaiting) {
                    break;
                }
                usleep(50_000);
            }
            $activity = DB::selectOne(
                'select pid, state, wait_event_type, wait_event, query from pg_stat_activity where pid = ?',
                [$workerPid],
            );
            $this->assertTrue((bool) $isWaiting, 'Worker never blocked on the locked dining table row: '.json_encode([
                'activity' => $activity,
                'result' => is_file($resultFile) ? file_get_contents($resultFile) : null,
                'process' => proc_get_status($process),
                'stdout' => stream_get_contents($pipes[1]),
                'stderr' => stream_get_contents($pipes[2]),
            ]));

            $insert = $lockConnection->prepare('insert into reservations (tenant_id, dining_table_id, customer_name, customer_phone, customer_email, party_size, starts_at, ends_at, status, created_at, updated_at) values (?, ?, ?, ?, ?, ?, ?, ?, ?, now(), now())');
            $insert->execute([
                $tenant->id,
                $table->id,
                $guest['name'],
                $guest['phone'],
                $guest['email'],
                2,
                $startsAt->format('Y-m-d H:i:sP'),
                $endsAt->format('Y-m-d H:i:sP'),
                Reservation::STATUS_PENDING,
            ]);
            $lockConnection->commit();

            $deadline = microtime(true) + 10;
            while (microtime(true) < $deadline && ! is_file($resultFile)) {
                usleep(50_000);
            }
            $this->assertFileExists($resultFile, 'Reservation worker did not finish.');
            $this->assertSame('unavailable', file_get_contents($resultFile));
            $this->assertSame(1, Reservation::query()->count());
        } finally {
            if ($lockConnection instanceof PDO && $lockConnection->inTransaction()) {
                $lockConnection->rollBack();
            }
            if (is_resource($process)) {
                proc_terminate($process);
                foreach ($pipes as $pipe) {
                    if (is_resource($pipe)) {
                        fclose($pipe);
                    }
                }
                proc_close($process);
            }
            @unlink($readyFile);
            @unlink($resultFile);
        }
    }
}
