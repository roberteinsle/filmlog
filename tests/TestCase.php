<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // defer() läuft sofort, weil Livewire-Tests die Middleware auslassen, die es nach der Antwort ausführt.
        $this->withoutDefer();
    }
}
