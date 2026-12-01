<?php

namespace Database\Seeders;

use App\Models\Komisariat;
use Illuminate\Database\Seeder;

class KomisariatSeeder extends Seeder
{
    public function run(): void
    {
        $komisariats = [
            [
                'code' => 'UIBN',
                'name' => 'GenBI Komisariat UIBN',
                'university' => 'Universitas Islam Bakti Negara Tegal',
                'is_active' => true,
            ],
            [
                'code' => 'UPS',
                'name' => 'GenBI Komisariat UPS',
                'university' => 'Universitas Pancasakti Tegal',
                'is_active' => true,
            ],
            [
                'code' => 'UIN',
                'name' => 'GenBI Komisariat UIN',
                'university' => 'UIN K.H. Abdurrahman Wahid Pekalongan',
                'is_active' => true,
            ],
            [
                'code' => 'UNIKAL',
                'name' => 'GenBI Komisariat UNIKAL',
                'university' => 'Universitas Pekalongan',
                'is_active' => true,
            ],
        ];

        foreach ($komisariats as $item) {
            Komisariat::updateOrCreate(
                ['code' => $item['code']],
                $item
            );
        }
    }
}
