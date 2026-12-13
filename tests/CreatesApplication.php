<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        if ($app->configurationIsCached()) {
            throw new \RuntimeException('Cached configuration is unsafe for isolated tests.');
        }

        $app->loadEnvironmentFrom('.env.testing');
        $app->make(Kernel::class)->bootstrap();

        // Fail before RefreshDatabase can run migrations.
        if (! $app->environment('testing')
            || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.driver') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || ! empty(config('database.connections.sqlite.url'))) {
            throw new \RuntimeException('Tests require an isolated SQLite in-memory database.');
        }

        $databases = $app['db']->connection()->select('PRAGMA database_list');
        if (count($databases) !== 1 || $databases[0]->name !== 'main' || $databases[0]->file !== '') {
            throw new \RuntimeException('Expected only an in-memory SQLite database.');
        }

        return $app;
    }
}
