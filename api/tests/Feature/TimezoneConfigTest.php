<?php

namespace Tests\Feature;

use Tests\TestCase;

class TimezoneConfigTest extends TestCase
{
    public function test_application_defaults_to_fortaleza_timezone(): void
    {
        $this->assertSame('America/Fortaleza', config('app.timezone'));
        $this->assertSame('-03:00', config('database.connections.mysql.timezone'));
    }
}