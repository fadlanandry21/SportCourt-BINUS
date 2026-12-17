<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Facility;
use App\Models\OperatingHour;
use App\Models\Sport;
use App\Models\User;
use App\Services\SlotGenerationService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed initial shared physical facility
        $facility = Facility::firstOrCreate(
            ['name' => 'University Sports Hall'],
            [
                'location' => 'BINUS University Campus (Menunggu konfirmasi detail resmi)',
                'description' => 'Satu fasilitas lapangan olahraga indoor bersama untuk Futsal, Badminton, Basket, dan Voli.',
                'is_active' => true,
            ]
        );

        // 2. Seed four sports shared on the same physical facility
        $sportsData = [
            ['name' => 'Futsal', 'description' => 'Lapangan futsal standar indoor.'],
            ['name' => 'Badminton', 'description' => 'Lapangan bulu tangkis indoor.'],
            ['name' => 'Basket', 'description' => 'Lapangan bola basket indoor.'],
            ['name' => 'Voli', 'description' => 'Lapangan bola voli indoor.'],
        ];

        $sportIds = [];
        foreach ($sportsData as $item) {
            $sport = Sport::firstOrCreate(
                ['name' => $item['name']],
                ['description' => $item['description'], 'is_active' => true]
            );
            $sportIds[] = $sport->id;
        }

        $facility->sports()->syncWithoutDetaching($sportIds);

        // 3. Seed default operating hours: every day 06:00 - 19:00 (1-hour slots)
        for ($day = 0; $day <= 6; $day++) {
            OperatingHour::firstOrCreate(
                [
                    'facility_id' => $facility->id,
                    'day_of_week' => $day,
                ],
                [
                    'open_time' => '06:00:00',
                    'close_time' => '19:00:00',
                    'is_open' => true,
                ]
            );
        }

        // 4. Generate initial 14 days of slots from today
        app(SlotGenerationService::class)->generateForDateRange(
            $facility,
            today(),
            today()->addDays(13)
        );

        // 5. Seed initial Facilitator & Admin accounts
        $coreAccounts = [
            [
                'university_id' => 'STF-1001',
                'name' => 'Facilitator BinusCourt',
                'email' => 'facilitator@binus.ac.id',
                'user_type' => UserType::STAFF,
                'role' => UserRole::FACILITATOR,
                'is_active' => true,
                'password' => 'facilitator123',
            ],
            [
                'university_id' => 'ADM-0001',
                'name' => 'Admin BinusCourt',
                'email' => 'admin@binus.ac.id',
                'user_type' => UserType::STAFF,
                'role' => UserRole::ADMIN,
                'is_active' => true,
                'password' => 'admin123',
            ],
        ];

        foreach ($coreAccounts as $acc) {
            User::updateOrCreate(
                ['email' => $acc['email']],
                $acc
            );
        }
    }
}
