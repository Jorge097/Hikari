<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

// Solo para desarrollo: en producción el admin entra por ADMIN_EMAILS
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DatabaseSeeder no se corre en producción. Usa --class=BranchSeeder.');

            return;
        }

        $this->call(BranchSeeder::class);

        $email = env('SEED_ADMIN_EMAIL');

        if (! $email || User::where('email', $email)->exists()) {
            return;
        }

        // Contraseña aleatoria; se muestra una sola vez en la consola
        $password = Str::password(20);

        User::create([
            'name' => 'Administrador',
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Admin,
        ])->forceFill(['email_verified_at' => now()])->save();

        $this->command?->info("Admin {$email} creado. Contraseña temporal: {$password}");
    }
}
