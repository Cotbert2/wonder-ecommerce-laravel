<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CapturaLogs;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use CapturaLogs, RefreshDatabase;

    public function test_valid_credentials_return_a_bearer_token_and_the_user(): void
    {
        User::factory()->bodeguero()->create(['email' => 'bodega@nexo.test', 'password' => 'secreto123', 'name' => 'Bodega Nexo']);

        $this->postJson('/api/login', ['email' => 'bodega@nexo.test', 'password' => 'secreto123'])
            ->assertOk()
            ->assertJsonPath('token_type', 'bearer')
            ->assertJsonPath('usuario.nombre', 'Bodega Nexo')
            ->assertJsonPath('usuario.rol', 'bodeguero')
            ->assertJsonStructure(['access_token', 'expires_in']);
    }

    public function test_wrong_credentials_are_rejected_with_401(): void
    {
        User::factory()->create(['email' => 'ana@nexo.test', 'password' => 'secreto123']);

        $this->postJson('/api/login', ['email' => 'ana@nexo.test', 'password' => 'otra'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Correo o contraseña incorrectos.');
    }

    public function test_a_failed_login_is_logged_without_the_password(): void
    {
        $this->capturarLogs();
        User::factory()->create(['email' => 'ana@nexo.test', 'password' => 'secreto123']);

        $this->postJson('/api/login', ['email' => 'ana@nexo.test', 'password' => 'clave-equivocada'])->assertUnauthorized();

        $registro = $this->registro('Inicio de sesión fallido');
        $this->assertNotNull($registro);
        $this->assertSame('warning', $registro->level);
        $this->assertSame('ana@nexo.test', $registro->context['email']);
        $this->assertStringNotContainsString('clave-equivocada', json_encode($registro->context));
    }

    public function test_login_attempts_are_limited_to_five_per_minute(): void
    {
        User::factory()->create(['email' => 'ana@nexo.test', 'password' => 'secreto123']);

        foreach (range(1, 5) as $intento) {
            $this->postJson('/api/login', ['email' => 'ana@nexo.test', 'password' => 'otra'])->assertUnauthorized();
        }

        $this->postJson('/api/login', ['email' => 'ana@nexo.test', 'password' => 'secreto123'])->assertTooManyRequests();
    }

    public function test_the_login_limit_of_one_account_does_not_block_another(): void
    {
        User::factory()->create(['email' => 'ana@nexo.test', 'password' => 'secreto123']);
        User::factory()->administrador()->create(['email' => 'admin@nexo.test', 'password' => 'secreto123']);

        foreach (range(1, 5) as $intento) {
            $this->postJson('/api/login', ['email' => 'ana@nexo.test', 'password' => 'otra']);
        }

        $this->postJson('/api/login', ['email' => 'ANA@nexo.test', 'password' => 'secreto123'])->assertTooManyRequests();
        $this->postJson('/api/login', ['email' => 'admin@nexo.test', 'password' => 'secreto123'])->assertOk();
    }

    public function test_me_requires_a_token(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_me_returns_the_user_identified_by_the_token(): void
    {
        $usuario = User::factory()->create(['name' => 'Ana Torres']);
        $token = auth('api')->login($usuario);

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('id', $usuario->id)
            ->assertJsonPath('rol', 'cliente');
    }

    public function test_logout_invalidates_the_token(): void
    {
        $token = auth('api')->login(User::factory()->create());

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        auth('api')->forgetUser();

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_a_request_without_json_headers_still_gets_401_instead_of_a_redirect(): void
    {
        $this->get('/api/me')->assertUnauthorized();
    }
}
