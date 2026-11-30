<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cria_pedido_e_da_baixa_no_estoque(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['price' => 10, 'stock' => 5]);

        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated()
            ->assertJsonPath('data.total', '20.00')
            ->assertJsonPath('data.status', 'pending');

        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_recusa_pedido_sem_estoque(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $customer = Customer::factory()->create();

        $product = Product::factory()->create([
            'price' => 10,
            'stock' => 1,
        ]);

        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 5,
                ],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);

        $this->assertSame(1, $product->fresh()->stock);

        $this->assertDatabaseCount('orders', 0);
    }
}
