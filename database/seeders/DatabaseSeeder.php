<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data contoh KAYUAH (Padang) untuk pratinjau dashboard.
 * Ini BUKAN data pengguna asli — hapus/ganti sebelum dipakai produksi.
 *
 * Akun admin contoh: admin@kayuh.id / password  (WAJIB diganti!)
 * Akun pengguna contoh: nama@contoh.kayuh.id / password
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(20261224); // deterministik: hasil seed selalu sama

        User::updateOrCreate(
            ['email' => 'admin@kayuh.id'],
            ['name' => 'Admin Kayuh', 'password' => Hash::make('password'), 'role' => 'admin']
        );

        $names = [
            'Rani Puspita', 'Budi Santoso', 'Sari Dewi', 'Andi Pratama', 'Maya Putri',
            'Fajar Ramadhan', 'Intan Permata', 'Rizki Ananda', 'Dewi Lestari', 'Hendra Gunawan',
            'Putri Ayu', 'Yoga Saputra', 'Nina Kartika', 'Eko Wijaya', 'Lia Amelia',
            'Bagas Nugroho', 'Tia Rahmawati', 'Dimas Aditya',
        ];

        $users = collect($names)->map(fn (string $name, int $i) => User::updateOrCreate(
            ['email' => 'pengguna'.($i + 1).'pengguna@contoh.kayuh.id'],
            ['name' => $name, 'password' => Hash::make('password'), 'role' => 'user']
        ));

        if (Activity::count() > 0) {
            return; // jangan menggandakan aktivitas contoh saat seed diulang
        }

        $titles = [
            'sepeda' => ['Bersepeda Pagi', 'Gowes ke Pantai Padang', 'Keliling Ulak Karang', 'Gowes Santai Sore', 'Loop Lapai - Purus'],
            'lari' => ['Lari Pagi', 'Jogging Pantai', 'Lari Interval', 'Recovery Run'],
            'jalan' => ['Jalan Pagi', 'Jalan Santai', 'Jalan ke Pasar', 'Evening Walk'],
            'motor' => ['Motoran ke Teluk Bayur', 'Perjalanan ke Kampus', 'Motoran Sore'],
            'mobil' => ['Mobil ke Bandara Minangkabau', 'Perjalanan Keluarga', 'Ke Bukittinggi'],
        ];
        $modeWeights = ['sepeda' => 55, 'lari' => 20, 'jalan' => 15, 'motor' => 6, 'mobil' => 4];
        $speedRange = ['sepeda' => [12, 26], 'lari' => [7, 12], 'jalan' => [4, 6], 'motor' => [25, 45], 'mobil' => [30, 60]];
        $distanceRange = ['sepeda' => [5, 45], 'lari' => [3, 15], 'jalan' => [1, 8], 'motor' => [5, 40], 'mobil' => [10, 90]];

        foreach ($users as $user) {
            $count = mt_rand(6, 18);
            for ($i = 0; $i < $count; $i++) {
                $mode = $this->weightedMode($modeWeights);
                $distance = mt_rand($distanceRange[$mode][0] * 10, $distanceRange[$mode][1] * 10) / 10;
                $speed = mt_rand($speedRange[$mode][0] * 10, $speedRange[$mode][1] * 10) / 10;
                $duration = (int) round($distance / $speed * 3600);
                $startedAt = Carbon::now()
                    ->subDays(mt_rand(0, 364))
                    ->setTime(mt_rand(5, 19), mt_rand(0, 59));

                $points = array_map(fn (array $pt) => [
                    'lat' => $pt[0],
                    'lng' => $pt[1],
                    'elevation' => 0,
                    'timestamp' => $startedAt->toIso8601String(),
                ], $this->routeAroundPadang($distance));

                Activity::create([
                    'user_id' => $user->id,
                    'title' => $titles[$mode][array_rand($titles[$mode])],
                    'sport_type' => Activity::MODE_LABELS[$mode] ?? ucfirst($mode),
                    'start_time' => $startedAt,
                    'duration_seconds' => $duration,
                    'distance_meters' => round($distance * 1000, 2),
                    'avg_speed_kmh' => $speed,
                    'max_speed_kmh' => round($speed * 1.25, 1),
                    'elevation_gain_meters' => mt_rand(5, 180),
                    'stopped_seconds' => 0,
                    'source' => 'manual',
                    'points_json' => json_encode($points),
                    'calories' => in_array($mode, ['motor', 'mobil'], true) ? 0 : (int) round($distance * mt_rand(35, 60)),
                    'max_elevation_m' => mt_rand(8, 60),
                ]);
            }
        }
    }

    private function weightedMode(array $weights): string
    {
        $pick = mt_rand(1, array_sum($weights));
        foreach ($weights as $mode => $weight) {
            if (($pick -= $weight) <= 0) {
                return $mode;
            }
        }

        return 'sepeda';
    }

    /** Garis rute contoh (loop acak) di sekitar Padang: -0.9492, 100.3543. */
    private function routeAroundPadang(float $distanceKm): array
    {
        $lat = -0.9492 + mt_rand(-300, 300) / 10000;
        $lng = 100.3543 + mt_rand(-200, 200) / 10000;
        $points = [];
        $steps = 24;
        $radius = max(0.004, min(0.05, $distanceKm / 220));

        for ($i = 0; $i <= $steps; $i++) {
            $angle = ($i / $steps) * 2 * M_PI;
            $wobble = 1 + mt_rand(-25, 25) / 100;
            $points[] = [
                round($lat + sin($angle) * $radius * $wobble, 6),
                round($lng + cos($angle) * $radius * 0.8 * $wobble, 6),
            ];
        }

        return $points;
    }
}
