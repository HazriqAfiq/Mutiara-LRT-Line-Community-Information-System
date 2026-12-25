<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Verify isolated MariaDB test database before RefreshDatabase runs.
     */
    protected function setUpTraits()
    {
        $uses = array_flip(class_uses_recursive(static::class));

        if (isset($uses[RefreshDatabase::class])) {
            $this->assertIsolatedTestDatabase();
        }

        return parent::setUpTraits();
    }

    protected function assertIsolatedTestDatabase(): void
    {
        $connection = config('database.default');
        $configuredDb = config("database.connections.{$connection}.database");
        $actualDb = DB::connection()->getDatabaseName();

        if (
            $connection !== 'mariadb'
            || $configuredDb !== 'mutiara_lrt_test'
            || $actualDb !== 'mutiara_lrt_test'
        ) {
            throw new RuntimeException(
                "Refusing destructive test operation outside mutiara_lrt_test (connection={$connection}, configured={$configuredDb}, actual={$actualDb})."
            );
        }
    }
}
