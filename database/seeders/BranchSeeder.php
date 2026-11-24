<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

// Los 3 locales de Hikari (folletos, 24-nov-2026). Idempotente:
// php artisan db:seed --class=BranchSeeder
class BranchSeeder extends Seeder
{
    private const WEEKDAYS_TUE_FRI = ['martes', 'miercoles', 'jueves', 'viernes'];

    public function run(): void
    {
        $branches = [
            'Ampliación Senderos' => [
                'host_business' => 'Fabtletic',
                'street' => 'Calzada TSM',
                'exterior_number' => '5542',
                'interior_number' => 'Local 6',
                'neighborhood' => 'Ampliación Senderos',
                'city' => 'Torreón',
                'state' => 'Coahuila',
                'postal_code' => '27018',
                'references' => 'Plaza Cantera, a lado del Colegio Nueva Laguna',
                'google_maps_url' => 'https://maps.app.goo.gl/UveD9VQYkTVPtLwP6?g_st=ic',
                'opening_hours' => [
                    ['days' => self::WEEKDAYS_TUE_FRI, 'opens' => '11:00', 'closes' => '18:00'],
                    ['days' => ['sabado'], 'opens' => '12:00', 'closes' => '16:00'],
                ],
            ],
            'Hospital Ángeles' => [
                'host_business' => 'Brunetta',
                'street' => 'Paseo del Tecnológico',
                'exterior_number' => '60',
                'neighborhood' => 'Residencial la Hacienda',
                'city' => 'Torreón',
                'state' => 'Coahuila',
                'postal_code' => '27276',
                'references' => 'Frente a Hospital Ángeles',
                'google_maps_url' => 'https://maps.app.goo.gl/QpsbdiHpjk5HBcbG8?g_st=ic',
                'opening_hours' => [
                    ['days' => ['lunes', ...self::WEEKDAYS_TUE_FRI], 'opens' => '14:00', 'closes' => '19:00'],
                    ['days' => ['sabado'], 'opens' => '11:00', 'closes' => '15:00'],
                ],
            ],
            'Gómez Palacio' => [
                'host_business' => 'Arodi Pastelería y Repostería',
                'street' => 'Calle Héroe de Nacozari',
                'exterior_number' => '310',
                'neighborhood' => 'Revolución',
                'city' => 'Gómez Palacio',
                'state' => 'Durango',
                'postal_code' => '35050',
                'references' => 'Frente al Colegio La Salle',
                'google_maps_url' => 'https://maps.app.goo.gl/zgFvcTA4k4XSDV3P9?g_st=ic',
                'opening_hours' => [
                    ['days' => self::WEEKDAYS_TUE_FRI, 'opens' => '09:00', 'closes' => '19:00'],
                    ['days' => ['sabado'], 'opens' => '10:00', 'closes' => '16:00'],
                ],
            ],
        ];

        foreach ($branches as $name => $data) {
            // Ninguna principal hasta que Charlotte decida
            Branch::withTrashed()->updateOrCreate(['name' => $name], $data + ['is_active' => true]);
        }

        $this->command?->info(count($branches).' sucursales cargadas.');
    }
}
