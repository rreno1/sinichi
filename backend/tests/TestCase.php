<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $config = $app['config'];
        // RefreshDatabase runs destructive migrations. Refuse non-dedicated databases.
        if (!$app->environment('testing')
            || $config->get('database.default') !== 'mysql'
            || $config->get('database.connections.mysql.database') !== 'sinichi_test'
            || $config->get('database.connections.mysql.url')) {
            throw new \RuntimeException('Tests require a dedicated MySQL sinichi_test database and no DB_URL.');
        }
        return $app;
    }
}
