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
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/customers', ['name' => 'Ana', 'email' => 'ana@teste.com'])
            ->assertCreated();

        $this->assertDatabaseHas('customers', ['email' => 'ana@teste.com']);
    }

    public function test_recusa_email_duplicado(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        Customer::factory()->create(['email' => 'ana@teste.com']);

        $this->postJson('/api/customers', ['name' => 'Outra', 'email' => 'ana@teste.com'])
            ->assertJsonValidationErrors(['email']);
    }

    public function test_atualiza_mantendo_o_proprio_email(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $customer = Customer::factory()->create(['email' => 'ana@teste.com']);

        $this->putJson("/api/customers/{$customer->id}", ['name' => 'Ana Maria', 'email' => 'ana@teste.com'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Ana Maria');
    }

    public function test_nao_exclui_cliente_com_pedidos(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $customer = Customer::factory()->create();
        $customer->orders()->create(['status' => 'pending']);

        $this->deleteJson("/api/customers/{$customer->id}")->assertStatus(409);

        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }

    public function test_exclui_cliente_sem_pedidos(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $customer = Customer::factory()->create();

        $this->deleteJson("/api/customers/{$customer->id}")->assertNoContent();

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }
}
