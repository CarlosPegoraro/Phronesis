<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $connection = $app['config']->get('database.default');
        $database = $app['config']->get('database.connections.'.$connection.'.database');
        if (! $app->environment('testing') || ! (($connection === 'sqlite' && $database === ':memory:') || ($connection === 'pgsql' && $database === 'phronesis_test'))) {
            throw new \LogicException('Testes recusados: utilize testing com SQLite :memory: ou PostgreSQL phronesis_test. Nenhum outro banco é permitido.');
        }

        return $app;
    }
}
