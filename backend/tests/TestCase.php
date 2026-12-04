<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function fromFrontend(): static
    {
        config(['sanctum.stateful' => ['localhost:5173']]);

        return $this->withHeader('Origin', 'http://localhost:5173');
    }
}
