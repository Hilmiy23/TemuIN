<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = $app['db']->connection();
        $database = $connection->getDatabaseName();

        if (! $app->environment('testing') || ($database !== ':memory:' && ! preg_match('/_test(_\d+)?$/', $database))) {
            throw new RuntimeException('Gunakan database khusus berakhiran _test atau SQLite :memory: untuk pengujian.');
        }

        return $app;
    }
}
