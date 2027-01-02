<?php

namespace Tests\Feature\Actions\Booking;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

// The pgsql group runs apart, on a database ending in _test: TEST_PGSQL_DATABASE=kortesitoskids_test php artisan test --group=pgsql
trait UsesPostgres
{
    private function usePostgres(): void
    {
        $database = (string) getenv('TEST_PGSQL_DATABASE');
        if (! str_ends_with($database, '_test') || ! extension_loaded('pdo_pgsql')) {
            $this->markTestSkipped('Needs pdo_pgsql and TEST_PGSQL_DATABASE, an empty Postgres database whose name ends in _test.');
        }

        config([
            'database.default' => 'pgsql',
            'database.connections.pgsql.url' => null,
            'database.connections.pgsql.database' => $database,
        ]);
        DB::purge('pgsql');
        Artisan::call('migrate:fresh', ['--force' => true]);
    }
}
