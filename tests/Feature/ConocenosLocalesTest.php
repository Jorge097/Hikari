<?php

namespace Tests\Feature;

use App\Models\Branch;
use Database\Seeders\BranchSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConocenosLocalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_conocenos_muestra_los_locales_activos_con_horario_agrupado(): void
    {
        $this->seed(BranchSeeder::class);
        Branch::create([
            'name' => 'Inactiva', 'street' => 'X', 'neighborhood' => 'Y', 'city' => 'Torreón',
            'state' => 'Coahuila', 'postal_code' => '27000', 'is_active' => false,
        ]);

        $this->get('/Conocenos')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Conocenos')
            ->has('branches', 3)
            ->where('branches.0.name', 'Ampliación Senderos')
            ->where('branches.0.host_business', 'Fabtletic')
            ->where('branches.0.hours', [
                ['days' => 'Mar – Vie', 'hours' => '11:00 a 18:00'],
                ['days' => 'Sáb', 'hours' => '12:00 a 16:00'],
                ['days' => 'Lun y Dom', 'hours' => 'Cerrado'],
            ])
            ->where('branches.2.hours.0', ['days' => 'Lun – Vie', 'hours' => '14:00 a 19:00'])
            ->missing('branches.0.is_main'));
    }
}
