<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cria_produto_com_dados_validos(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/products', [
            'name' => 'Notebook Dell',
            'sku' => 'NOTEBOOK-001',
            'price' => 3500.00,
            'stock' => 10,
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('products', [
            'sku' => 'NOTEBOOK-001',
        ]);
    }

    public function test_exige_autenticacao(): void
    {
        $this->getJson('/api/products')->assertUnauthorized();
    }
}
