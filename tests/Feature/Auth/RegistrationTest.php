<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

// Sin registro público: las cuentas del panel las da el admin
class RegistrationTest extends TestCase
{
    public function test_no_hay_registro_publico(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'x@example.com'])->assertNotFound();
    }
}
