<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private function token(string $role = 'admin'): string
    {
        return User::factory()->create(['role' => $role])->createToken('auth')->plainTextToken;
    }

    public function test_admin_crud_duplicate_handling_and_ordered_index(): void
    {
        $token = $this->token();
        $this->withToken($token)->postJson('/api/categories', ['name' => 'Zeta'])->assertCreated();
        $category = Category::where('name', 'Zeta')->firstOrFail();
        $this->withToken($token)->postJson('/api/categories', ['name' => 'Zeta'])->assertUnprocessable()->assertJsonPath('code', 'VALIDACAO')->assertJsonStructure(['errors' => ['name']]);
        $this->withToken($token)->putJson("/api/categories/{$category->id}", ['name' => 'Zeta'])->assertOk();
        $this->withToken($token)->postJson('/api/categories', ['name' => 'Alpha'])->assertCreated();
        $this->withToken($token)->getJson('/api/categories')->assertOk()->assertJsonPath('data.0.name', 'Alpha')->assertJsonPath('data.1.name', 'Zeta');
        $this->withToken($token)->deleteJson("/api/categories/{$category->id}")->assertNoContent();
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);
        $this->withToken($this->token())->deleteJson("/api/categories/{$category->id}")->assertUnprocessable()->assertJsonPath('code', 'CATEGORIA_EM_USO')->assertJsonPath('details.products_count', 1);
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_operator_can_read_but_cannot_write_categories(): void
    {
        $token = $this->token('operador');
        $this->withToken($token)->getJson('/api/categories')->assertOk();
        $category = Category::factory()->create();
        $this->withToken($token)->postJson('/api/categories', ['name' => 'X'])->assertForbidden()->assertJsonPath('code', 'SEM_PERMISSAO');
        $this->withToken($token)->putJson("/api/categories/{$category->id}", ['name' => 'Y'])->assertForbidden();
        $this->withToken($token)->deleteJson("/api/categories/{$category->id}")->assertForbidden();
    }
}
