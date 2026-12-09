<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MySqlEnvironmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_suite_runs_on_mysql_8(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());

        $version = (string) DB::selectOne('SELECT VERSION() AS version')->version;

        $this->assertMatchesRegularExpression('/^8\./', $version);
    }

    public function test_database_check_rejects_negative_stock_balance(): void
    {
        $this->expectException(QueryException::class);

        Product::factory()->create(['stock_balance' => -1]);
    }
}
