<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    private function token(string $role = 'admin'): string
    {
        return User::factory()->create(['role' => $role])->createToken('auth')->plainTextToken;
    }

    public function test_admin_creates_suppliers_with_optional_fields_and_updates(): void
    {
        $token = $this->token();
        $this->withToken($token)->postJson('/api/suppliers', ['name' => 'Acme'])->assertCreated()->assertJsonPath('supplier.email', null)->assertJsonPath('supplier.phone', null);
        $this->withToken($token)->postJson('/api/suppliers', ['name' => 'Beta', 'email' => 'beta@example.com', 'phone' => '123'])->assertCreated();
        $supplier = Supplier::where('name', 'Acme')->firstOrFail();
        $this->withToken($token)->putJson("/api/suppliers/{$supplier->id}", ['name' => 'Updated', 'email' => 'a@example.com', 'phone' => '456'])->assertOk()->assertJsonPath('supplier.name', 'Updated');
        $this->withToken($token)->postJson('/api/suppliers', ['name' => 'Invalid', 'email' => 'not-email'])->assertUnprocessable()->assertJsonPath('code', 'VALIDACAO')->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_supplier_with_products_cannot_be_deleted(): void
    {
        $supplier = Supplier::factory()->create();
        Product::factory()->create(['supplier_id' => $supplier->id]);
        $this->withToken($this->token())->deleteJson("/api/suppliers/{$supplier->id}")->assertUnprocessable()->assertJsonPath('code', 'FORNECEDOR_EM_USO')->assertJsonPath('details.products_count', 1);
    }

    public function test_operator_can_read_but_cannot_write_suppliers(): void
    {
        $token = $this->token('operador');
        $this->withToken($token)->getJson('/api/suppliers')->assertOk();
        $supplier = Supplier::factory()->create();
        $this->withToken($token)->postJson('/api/suppliers', ['name' => 'X'])->assertForbidden()->assertJsonPath('code', 'SEM_PERMISSAO');
        $this->withToken($token)->putJson("/api/suppliers/{$supplier->id}", ['name' => 'Y'])->assertForbidden();
        $this->withToken($token)->deleteJson("/api/suppliers/{$supplier->id}")->assertForbidden();
    }
}
