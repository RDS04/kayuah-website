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
 * Akun user contoh:  user@kayuh.id / password
 * Akun pengguna contoh: pengguna1@contoh.kayuh.id .. pengguna18@contoh.kayuh.id / password
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(20261224); // deterministik: hasil seed selalu sama

        User::updateOrCreate(
            ['email' => 'admin@kayuh.id'],
            ['name' => 'Admin Kayuh', 'password' => Hash::make('password'), 'role' => 'admin', 'email_verified_at' => now()]
        );

        $demoUser = User::updateOrCreate(
            ['email' => 'user@kayuh.id'],
            ['name' => 'Pengguna Kayuh', 'password' => Hash::make('password'), 'role' => 'user', 'email_verified_at' => now()]
        );

        $contohUser = User::updateOrCreate(
            ['email' => 'contoh@kayuh.id'],
            ['name' => 'Contoh Pengguna', 'password' => Hash::make('password'), 'role' => 'user', 'email_verified_at' => now()]
        );

        $names = [
            'Rani Puspita', 'Budi Santoso', 'Sari Dewi', 'Andi Pratama', 'Maya Putri',
            'Fajar Ramadhan', 'Intan Permata', 'Rizki Ananda', 'Dewi Lestari', 'Hendra Gunawan',
            'Putri Ayu', 'Yoga Saputra', 'Nina Kartika', 'Eko Wijaya', 'Lia Amelia',
            'Bagas Nugroho', 'Tia Rahmawati', 'Dimas Aditya',
        ];

        $users = collect($names)->map(fn (string $name, int $i) => User::updateOrCreate(
            ['email' => 'pengguna'.($i + 1).'contoh@kayuh.id'],
            ['name' => $name, 'password' => Hash::make('password'), 'role' => 'user']
        ));

        $seedTargets = collect([$demoUser, $contohUser])->merge($users);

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

        foreach ($seedTargets as $user) {
            if ($user->activities()->count() > 0) {
                continue;
            }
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

    /** Garis rute contoh mengikuti koridor jalan nyata di daratan Kota Padang. */
    private function routeAroundPadang(float $distanceKm): array
    {
        $corridors = [
            // Pantai Padang (Jl. Samudra) -> Muara -> Jembatan Siti Nurbaya -> Pondok
            [[-0.9285, 100.3502], [-0.9354, 100.3516], [-0.9438, 100.3532], [-0.9532, 100.3548], [-0.9615, 100.3578], [-0.9642, 100.3621], [-0.9565, 100.3612]],
            // Jl. Khatib Sulaiman -> Ulak Karang -> Air Tawar (UNP) -> Tabing
            [[-0.9368, 100.3605], [-0.9255, 100.3578], [-0.9142, 100.3535], [-0.9035, 100.3512], [-0.8920, 100.3498], [-0.8780, 100.3475]],
            // GOR H. Agus Salim -> Lapai -> Siteba -> Nanggalo
            [[-0.9295, 100.3592], [-0.9210, 100.3638], [-0.9118, 100.3672], [-0.9012, 100.3712], [-0.8935, 100.3745]],
            // Simpang Andalas -> Kuranji -> By Pass -> Limau Manis (Unand)
            [[-0.9395, 100.3745], [-0.9310, 100.3885], [-0.9215, 100.4020], [-0.9165, 100.4210], [-0.9145, 100.4455]],
            // Simpang Haru -> Sawahan -> Lubuk Begalung -> Teluk Bayur
            [[-0.9412, 100.3675], [-0.9498, 100.3718], [-0.9595, 100.3765], [-0.9715, 100.3792], [-0.9850, 100.3755]],
        ];

        $base = $corridors[array_rand($corridors)];
        $latShift = mt_rand(-15, 15) / 10000;
        $lngShift = mt_rand(-15, 15) / 10000;
        $points = [];
        $segments = count($base) - 1;
        for ($i = 0; $i < $segments; $i++) {
            $a = $base[$i];
            $b = $base[$i + 1];
            for ($s = 0; $s < 4; $s++) {
                $t = $s / 4;
                $points[] = [
                    round($a[0] + ($b[0] - $a[0]) * $t + $latShift, 6),
                    round($a[1] + ($b[1] - $a[1]) * $t + $lngShift, 6),
                ];
            }
        }
        $last = end($base);
        $points[] = [round($last[0] + $latShift, 6), round($last[1] + $lngShift, 6)];

        return $points;
    }
}
