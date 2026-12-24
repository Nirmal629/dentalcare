<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $config = $app['config'];
        if (! $app->environment('testing') || $config['database.default'] !== 'sqlite'
            || $config['database.connections.sqlite.database'] !== ':memory:'
            || $config['database.connections.sqlite.url']) {
            throw new \RuntimeException('Tests require an isolated in-memory SQLite database.');
        }

        return $app;
    }
}
