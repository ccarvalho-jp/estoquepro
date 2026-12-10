<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_does_not_seed_demo_outside_local(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['demo.seed' => true]);

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertExitCode(0);
        $this->artisan('db:seed', ['--class' => DemoSeeder::class, '--force' => true])->assertExitCode(0);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_demo_seeder_is_idempotent_and_keeps_balance_reconciled(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config(['demo.seed' => true]);

        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertDatabaseCount('products', 12);
        $this->assertDatabaseCount('stock_movements', 19);
        $this->assertDatabaseCount('users', 2);

        $this->artisan('stock:reconcile')->assertExitCode(0);
    }
}