<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendedor_consulta_mas_nao_gerencia_produtos(): void
    {
        Sanctum::actingAs(User::factory()->create()); // role padrão: seller
        $product = Product::factory()->create();

        $this->getJson('/api/products')->assertOk();
        $this->postJson('/api/products', ['name' => 'X', 'sku' => 'X-1', 'price' => 1])->assertForbidden();
        $this->putJson("/api/products/{$product->id}", ['price' => 2])->assertForbidden();
        $this->deleteJson("/api/products/{$product->id}")->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_vendedor_cadastra_cliente_mas_nao_altera_nem_remove(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $customer = Customer::factory()->create();

        $this->postJson('/api/customers', ['name' => 'Ana', 'email' => 'ana@teste.com'])->assertCreated();
        $this->putJson("/api/customers/{$customer->id}", ['name' => 'Outro'])->assertForbidden();
        $this->deleteJson("/api/customers/{$customer->id}")->assertForbidden();
    }

    public function test_vendedor_cria_pedido(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();
    }

    public function test_admin_remove_produto(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create();

        $this->deleteJson("/api/products/{$product->id}")->assertNoContent();
    }

    public function test_role_nao_pode_ser_definida_por_mass_assignment(): void
    {
        $user = User::create(['name' => 'X', 'email' => 'x@x.com', 'password' => 'secret123', 'role' => 'admin']);

        $this->assertFalse($user->fresh()->isAdmin());
    }
}
