<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // RefreshDatabase wipes the database, so never let the tests touch a real one
        // (e.g. when the config is cached and phpunit.xml's DB_DATABASE is ignored)
        $database = $app['config']->get('database.connections.' . $app['config']->get('database.default') . '.database');
        if (!str_ends_with($database, '_testing')) {
            throw new RuntimeException("Refusing to run the tests against the database '{$database}', only one ending in _testing.");
        }

        return $app;
    }
}
