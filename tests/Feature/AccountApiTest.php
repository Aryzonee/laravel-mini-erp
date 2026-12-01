<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cadastro_publico_cria_vendedor_e_ignora_role_enviada(): void
    {
        $token = $this->postJson('/api/register', [
            'name' => 'Carla', 'email' => 'carla@teste.com', 'password' => 'senha1234', 'role' => 'admin',
        ])->assertCreated()->json('token');

        $this->assertFalse(User::where('email', 'carla@teste.com')->first()->isAdmin());
        $this->withToken($token)->getJson('/api/products')->assertOk();
        $this->withToken($token)->getJson('/api/users')->assertForbidden();
    }

    public function test_cadastro_recusa_email_repetido(): void
    {
        User::factory()->create(['email' => 'carla@teste.com']);

        $this->postJson('/api/register', ['name' => 'C', 'email' => 'carla@teste.com', 'password' => 'senha1234'])
            ->assertJsonValidationErrors(['email']);
    }

    public function test_recuperacao_de_senha_completa(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $user->createToken('antigo');

        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk();

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->postJson('/api/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'novasenha123'])->assertOk();

        $this->assertSame(0, $user->tokens()->count());
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'novasenha123'])->assertOk();
    }

    public function test_esqueci_senha_nao_revela_se_o_email_existe(): void
    {
        Notification::fake();

        $this->postJson('/api/forgot-password', ['email' => 'ninguem@teste.com'])
            ->assertOk()
            ->assertJsonPath('message', 'Se o e-mail existir, enviamos o link de redefinição.');

        Notification::assertNothingSent();
    }

    public function test_reset_com_token_invalido_falha(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/reset-password', ['token' => 'falso', 'email' => $user->email, 'password' => 'novasenha123'])
            ->assertJsonValidationErrors(['email']);
    }
}
