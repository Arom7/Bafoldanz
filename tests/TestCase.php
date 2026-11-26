<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // El contenedor define APP_ENV=local y Dotenv lo lee desde $_SERVER.
        // Forzamos testing antes de crear la aplicación para que PHPUnit corra
        // con el entorno correcto (CSRF desactivado, debug de tests, etc.).
        $_ENV['APP_ENV'] = 'testing';
        $_SERVER['APP_ENV'] = 'testing';
        putenv('APP_ENV=testing');

        parent::setUp();
    }
}
