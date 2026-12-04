<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_crea_admin_con_contrasena_conocida(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::count());
        $this->assertSame(3, Branch::count());
    }

    public function test_admin_de_desarrollo_con_contrasena_aleatoria(): void
    {
        putenv('SEED_ADMIN_EMAIL=dev@example.com');

        try {
            $this->seed(DatabaseSeeder::class);
        } finally {
            putenv('SEED_ADMIN_EMAIL');
        }

        $admin = User::where('email', 'dev@example.com')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertFalse(Hash::check('password', $admin->password));
        $this->assertNotNull($admin->email_verified_at);
    }

    public function test_no_corre_en_produccion(): void
    {
        $this->app['env'] = 'production';

        // Directo: db:seed en producción pide confirmación interactiva
        $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->run();

        $this->assertSame(0, Branch::count());
    }
}
