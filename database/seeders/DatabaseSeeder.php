<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Facility;
use App\Models\Favorite;
use App\Models\Kost;
use App\Models\Room;
use App\Models\RoomPhoto;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $owners = collect([
            User::factory()->create(['name' => 'Owner 1', 'email' => 'owner1@example.com', 'role' => 'owner']),
            User::factory()->create(['name' => 'Owner 2', 'email' => 'owner2@example.com', 'role' => 'owner']),
            User::factory()->create(['name' => 'Owner 3', 'email' => 'owner3@example.com', 'role' => 'owner']),
        ]);

        $seekers = collect([
            User::factory()->create(['name' => 'Seeker 1', 'email' => 'seeker1@example.com', 'role' => 'seeker']),
            User::factory()->create(['name' => 'Seeker 2', 'email' => 'seeker2@example.com', 'role' => 'seeker']),
        ]);

        $facilityNames = [
            'WiFi',
            'AC',
            'Kamar Mandi Dalam',
            'Kasur',
            'Lemari',
            'Meja Belajar',
            'Parkir Motor',
            'Dapur',
            'Laundry',
            'CCTV',
        ];

        $facilities = collect($facilityNames)->map(function (string $name) {
            return Facility::firstOrCreate([
                'name' => $name,
            ], [
                'icon' => null,
            ]);
        });

        $kostSeeds = [
            ['city' => 'Jakarta', 'province' => 'DKI Jakarta', 'latitude' => -6.1751, 'longitude' => 106.8650],
            ['city' => 'Bandung', 'province' => 'Jawa Barat', 'latitude' => -6.9175, 'longitude' => 107.6191],
            ['city' => 'Surabaya', 'province' => 'Jawa Timur', 'latitude' => -7.2575, 'longitude' => 112.7521],
            ['city' => 'Yogyakarta', 'province' => 'DI Yogyakarta', 'latitude' => -7.7956, 'longitude' => 110.3695],
            ['city' => 'Malang', 'province' => 'Jawa Timur', 'latitude' => -7.9666, 'longitude' => 112.6326],
            ['city' => 'Medan', 'province' => 'Sumatera Utara', 'latitude' => 3.5952, 'longitude' => 98.6722],
            ['city' => 'Denpasar', 'province' => 'Bali', 'latitude' => -8.6705, 'longitude' => 115.2126],
            ['city' => 'Makassar', 'province' => 'Sulawesi Selatan', 'latitude' => -5.1477, 'longitude' => 119.4327],
        ];

        $kostTypes = ['putra', 'putri', 'campur'];

        $kosts = collect($kostSeeds)->map(function (array $seed, int $idx) use ($owners, $kostTypes) {
            $owner = $owners->random();

            return Kost::create([
                'owner_id' => $owner->id,
                'name' => 'Kost '.$seed['city'].' #'.($idx + 1),
                'description' => 'Kost nyaman di '.$seed['city'].'.',
                'address' => 'Jl. '.Str::title(fake()->words(2, true)).' No. '.fake()->numberBetween(1, 200),
                'city' => $seed['city'],
                'province' => $seed['province'],
                'latitude' => $seed['latitude'],
                'longitude' => $seed['longitude'],
                'type' => fake()->randomElement($kostTypes),
            ]);
        });

        // Attach random facilities to kosts
        foreach ($kosts as $kost) {
            $kost->facilities()->sync(
                $facilities->random(fake()->numberBetween(3, 6))->pluck('id')->all()
            );
        }

        // Create rooms
        $rooms = collect();
        for ($i = 1; $i <= 20; $i++) {
            $kost = $kosts->random();

            $room = Room::create([
                'kost_id' => $kost->id,
                'name' => 'Kamar '.$i,
                'price' => fake()->numberBetween(500000, 3000000),
                'is_available' => fake()->boolean(80),
                'size' => fake()->optional()->numberBetween(9, 25),
                'capacity' => fake()->randomElement([1, 1, 1, 2]),
                'description' => 'Kamar bersih, ventilasi baik, dan aman.',
            ]);

            $room->facilities()->sync(
                $facilities->random(fake()->numberBetween(2, 5))->pluck('id')->all()
            );

            $rooms->push($room);
        }

        // Create room photos (dummy URLs)
        foreach ($rooms as $room) {
            for ($p = 1; $p <= 2; $p++) {
                RoomPhoto::create([
                    'room_id' => $room->id,
                    'photo_url' => '/storage/room_photos/dummy_room_'.$room->id.'_'.$p.'.jpg',
                    'is_primary' => $p === 1,
                ]);
            }
        }

        // Create a few favorites for testing
        foreach (range(1, 5) as $_) {
            $seeker = $seekers->random();
            $kost = $kosts->random();

            Favorite::firstOrCreate([
                'user_id' => $seeker->id,
                'kost_id' => $kost->id,
            ]);
        }

    }
}
