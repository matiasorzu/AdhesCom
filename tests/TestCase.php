<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function refreshApplication()
    {
        parent::refreshApplication();

        // Migraciones que solo existen para las pruebas (tablas auxiliares).
        $this->app['migrator']->path(base_path('tests/database/migrations'));
    }
}
