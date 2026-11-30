<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Sin cuentas públicas: solo se entra por el panel
class PublicAuthClosedTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_hay_registro_publico(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'x@example.com'])->assertNotFound();
    }

    public function test_paginas_de_breeze_ya_no_existen(): void
    {
        foreach (['/forgot-password', '/reset-password/token', '/verify-email', '/confirm-password', '/dashboard', '/profile'] as $path) {
            $this->get($path)->assertNotFound();
        }

        $this->post('/forgot-password', ['email' => 'hikari@example.com'])->assertNotFound();
        // POST /login ya no intenta iniciar sesión
        $this->post('/login', ['email' => 'hikari@example.com', 'password' => 'x'])->assertRedirect('/panel_hikari/login');
        $this->assertGuest();
    }

    public function test_login_lleva_al_panel(): void
    {
        $this->get('/login')->assertRedirect('/panel_hikari/login');
    }

    public function test_panel_sin_sesion_pide_login(): void
    {
        $this->get('/panel_hikari')->assertRedirect('/panel_hikari/login');
    }

    public function test_admin_entra_al_panel(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->get('/panel_hikari')
            ->assertOk();
    }
}
