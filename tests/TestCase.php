<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Detiene las pruebas antes de que RefreshDatabase toque la base,
     * si no apuntan a una base de pruebas. Pasa por ejemplo cuando la
     * configuración está cacheada (php artisan config:cache o la ruta /clear):
     * Laravel ignora entonces los valores de phpunit.xml y usaría la base real.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        if ($app->configurationIsCached()) {
            throw new RuntimeException(
                'Pruebas detenidas: la configuración está cacheada y se usaría la base real. '.
                'Corre "php artisan config:clear" y vuelve a intentarlo.'
            );
        }

        $connection = $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if (! $app->environment('testing') || ! $this->isTestDatabase($database)) {
            throw new RuntimeException(
                "Pruebas detenidas: apuntan a la base \"{$database}\" ({$connection}), ".
                'que no es una base de pruebas. Usa :memory: o una base terminada en _test o _testing.'
            );
        }

        return $app;
    }

    private function isTestDatabase(string $database): bool
    {
        return $database === ':memory:'
            || str_ends_with($database, '_test')
            || str_ends_with($database, '_testing');
    }
}
