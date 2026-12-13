<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JwtTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_api_guard_resolves_the_user_from_a_signed_token(): void
    {
        $usuario = User::factory()->create();

        $token = auth('api')->login($usuario);
        auth('api')->forgetUser();

        $this->assertSame($usuario->id, auth('api')->setToken($token)->user()->id);
    }

    public function test_a_token_is_rejected_after_logout(): void
    {
        $token = auth('api')->login(User::factory()->create());
        auth('api')->logout();

        $this->assertNull(auth('api')->setToken($token)->user());
    }
}
