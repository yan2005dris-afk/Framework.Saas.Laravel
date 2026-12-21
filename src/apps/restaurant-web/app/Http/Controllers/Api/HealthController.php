<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * Salud real del backend: proceso HTTP + PostgreSQL + Redis.
 *
 * Es el healthcheck de Compose para la API y no expone detalles de conexión.
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [];

        try {
            DB::select('select 1');
            $checks['database'] = 'ok';
        } catch (Throwable) {
            $checks['database'] = 'error';
        }

        try {
            Redis::connection()->ping();
            $checks['redis'] = 'ok';
        } catch (Throwable) {
            $checks['redis'] = 'error';
        }

        $healthy = ! in_array('error', $checks, true);

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'checks' => $checks,
            'queue' => config('queue.default'),
        ], $healthy ? 200 : 503);
    }
}
