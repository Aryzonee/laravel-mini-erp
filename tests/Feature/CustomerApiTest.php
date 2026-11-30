<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cria_cliente(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/customers', ['name' => 'Ana', 'email' => 'ana@teste.com'])
            ->assertCreated();

        $this->assertDatabaseHas('customers', ['email' => 'ana@teste.com']);
    }

    public function test_recusa_email_duplicado(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Customer::factory()->create(['email' => 'ana@teste.com']);

        $this->postJson('/api/customers', ['name' => 'Outra', 'email' => 'ana@teste.com'])
            ->assertJsonValidationErrors(['email']);
    }

    public function test_atualiza_mantendo_o_proprio_email(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $customer = Customer::factory()->create(['email' => 'ana@teste.com']);

        $this->putJson("/api/customers/{$customer->id}", ['name' => 'Ana Maria', 'email' => 'ana@teste.com'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Ana Maria');
    }
}
