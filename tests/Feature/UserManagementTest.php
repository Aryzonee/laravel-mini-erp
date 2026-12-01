<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendedor_nao_acessa_gestao_de_usuarios(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $outro = User::factory()->create();

        $this->getJson('/api/users')->assertForbidden();
        $this->getJson("/api/users/{$outro->id}")->assertForbidden();
        $this->postJson('/api/users', ['name' => 'X', 'email' => 'x@x.com', 'password' => 'senha1234', 'role' => 'admin'])->assertForbidden();
        $this->putJson("/api/users/{$outro->id}", ['role' => 'admin'])->assertForbidden();
        $this->deleteJson("/api/users/{$outro->id}")->assertForbidden();
    }

    public function test_admin_cria_usuario_com_perfil_e_senha_protegida(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/users', ['name' => 'Bia', 'email' => 'bia@teste.com', 'password' => 'senha1234', 'role' => 'seller'])
            ->assertCreated()
            ->assertJsonPath('data.role', 'seller')
            ->assertJsonMissingPath('data.password');

        $bia = User::where('email', 'bia@teste.com')->first();
        $this->assertNotSame('senha1234', $bia->password); // gravada com hash
        $this->assertFalse($bia->isAdmin());
    }

    public function test_valida_perfil_email_e_senha(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create(['email' => 'adm@teste.com']));

        $this->postJson('/api/users', ['name' => 'X', 'email' => 'adm@teste.com', 'password' => 'curta', 'role' => 'dono'])
            ->assertJsonValidationErrors(['email', 'password', 'role']);
    }

    public function test_admin_promove_usuario(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $vendedor = User::factory()->create();

        $this->putJson("/api/users/{$vendedor->id}", ['role' => 'admin'])->assertOk();

        $this->assertTrue($vendedor->fresh()->isAdmin());
    }

    public function test_trocar_senha_revoga_tokens_do_usuario(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $vendedor = User::factory()->create();
        $vendedor->createToken('antigo');

        $this->putJson("/api/users/{$vendedor->id}", ['password' => 'novasenha123'])->assertOk();

        $this->assertSame(0, $vendedor->tokens()->count());
    }

    public function test_admin_nao_exclui_nem_rebaixa_a_si_mesmo(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->deleteJson("/api/users/{$admin->id}")->assertStatus(409);
        $this->putJson("/api/users/{$admin->id}", ['role' => 'seller'])->assertStatus(409);

        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_admin_exclui_outro_usuario(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $vendedor = User::factory()->create();

        $this->deleteJson("/api/users/{$vendedor->id}")->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $vendedor->id]);
    }
}
