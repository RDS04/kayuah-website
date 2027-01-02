<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

// Helper pencatat metrik unik per akun / pengunjung (tidak dihitung ganda)
$incrementSiteMetric = static function (Request $request, string $key): void {
    $cookieFlag = 'kayuh_counted_'.$key;
    if ($request->cookie($cookieFlag) === '1') {
        return;
    }

    $vid = trim((string) $request->cookie('kayuh_vid', ''));
    if ($vid === '') {
        $vid = bin2hex(random_bytes(16));
        Cookie::queue(Cookie::forever('kayuh_vid', $vid));
    }
    Cookie::queue(Cookie::forever($cookieFlag, '1'));

    $visitorKey = Auth::check() ? 'user:'.Auth::id() : 'guest:'.$vid;

    try {
        $inserted = DB::affectingStatement(
            'INSERT IGNORE INTO site_metric_events (metric_key, visitor_key, created_at) VALUES (?, ?, NOW())',
            [$key, $visitorKey]
        );
        if ($inserted > 0) {
            DB::statement(
                'INSERT INTO site_metrics (metric_key, metric_value, updated_at) VALUES (?, 1, NOW()) '
                .'ON DUPLICATE KEY UPDATE metric_value = metric_value + 1, updated_at = NOW()',
                [$key]
            );
        }
    } catch (\Throwable) {
    }
};

// Helper ambil info rilis APK terbaru dari GitHub Releases (otomatis terupdate saat rilis baru)
$getLatestApkRelease = static function (): array {
    $cached = Cache::get('kayuah_latest_apk_release');
    if (is_array($cached) && ! empty($cached['apk_url'])) {
        return $cached;
    }

    $result = ['version' => null, 'apk_url' => null, 'size_mb' => null];

    try {
        $resp = Http::timeout(5)
            ->withHeaders([
                'Accept' => 'application/vnd.github+json',
                'User-Agent' => 'KAYUAH-Web',
            ])
            ->get('https://api.github.com/repos/RDS04/kayuah/releases/latest');

        if ($resp->successful()) {
            $data = $resp->json();
            $tag = trim((string) ($data['tag_name'] ?? ''));
            $assets = is_array($data['assets'] ?? null) ? $data['assets'] : [];
            foreach ($assets as $asset) {
                $name = strtolower((string) ($asset['name'] ?? ''));
                if (str_ends_with($name, '.apk') && ! empty($asset['browser_download_url'])) {
                    $size = (int) ($asset['size'] ?? 0);
                    $result = [
                        'version' => $tag !== '' ? (str_starts_with(strtolower($tag), 'v') ? $tag : 'v'.$tag) : null,
                        'apk_url' => (string) $asset['browser_download_url'],
                        'size_mb' => $size > 0 ? round($size / 1048576, 1) : null,
                    ];
                    break;
                }
            }
        }
    } catch (\Throwable) {
    }

    if (empty($result['apk_url'])) {
        try {
            $resp = Http::timeout(4)->get('https://raw.githubusercontent.com/RDS04/kayuah/main/version.json');
            if ($resp->successful()) {
                $data = $resp->json();
                $ver = trim((string) ($data['version'] ?? ''));
                $url = trim((string) ($data['apk_url'] ?? ''));
                if ($url !== '') {
                    $result = [
                        'version' => $ver !== '' ? (str_starts_with(strtolower($ver), 'v') ? $ver : 'v'.$ver) : null,
                        'apk_url' => $url,
                        'size_mb' => null,
                    ];
                }
            }
        } catch (\Throwable) {
        }
    }

    if (! empty($result['apk_url'])) {
        Cache::put('kayuah_latest_apk_release', $result, now()->addMinutes(3));
    }

    return $result;
};

// Landing page KAYUAH
Route::get('/', function (Request $request) use ($incrementSiteMetric, $getLatestApkRelease) {
    $incrementSiteMetric($request, 'website_visits');

    $landingSlides = collect();
    $appFeedbacks = collect();
    try {
        $landingSlides = DB::table('landing_slides')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();
    } catch (\Throwable) {
        $landingSlides = collect();
    }
    try {
        $appFeedbacks = DB::table('app_feedbacks')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();
    } catch (\Throwable) {
        $appFeedbacks = collect();
    }

    $apkRelease = $getLatestApkRelease();

    return view('welcome', [
        'landingSlides' => $landingSlides,
        'appFeedbacks' => $appFeedbacks,
        'latestApkVersion' => $apkRelease['version'],
        'latestApkSizeMb' => $apkRelease['size_mb'],
    ]);
})->name('welcome');

// Unduh file APK Android KAYUAH (selalu versi terbaru dari GitHub Releases, fallback lokal)
Route::get('/unduh-apk', function (Request $request) use ($incrementSiteMetric, $getLatestApkRelease) {
    $apkRelease = $getLatestApkRelease();
    if (! empty($apkRelease['apk_url'])) {
        $incrementSiteMetric($request, 'apk_downloads');

        return redirect()->away($apkRelease['apk_url']);
    }

    $path = public_path('downloads/kayuah.apk');
    abort_unless(is_file($path), 404, 'File APK belum tersedia di server.');
    $incrementSiteMetric($request, 'apk_downloads');

    return response()->download($path, 'kayuah.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
    ]);
})->name('apk.download');

// Kirim rating & pesan untuk APK KAYUAH dari landing page
Route::post('/feedback-apk', function (Request $request) {
    $data = $request->validate([
        'name' => ['required', 'string', 'max:120'],
        'city' => ['nullable', 'string', 'max:120'],
        'rating' => ['required', 'integer', 'min:1', 'max:5'],
        'message' => ['required', 'string', 'max:1000'],
    ], [
        'name.required' => 'Nama wajib diisi.',
        'rating.required' => 'Rating wajib dipilih.',
        'message.required' => 'Pesan atau ulasan wajib diisi.',
    ]);

    $id = DB::table('app_feedbacks')->insertGetId([
        'name' => $data['name'],
        'city' => $data['city'] ?? '',
        'rating' => (int) $data['rating'],
        'message' => $data['message'],
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return response()->json([
        'ok' => true,
        'message' => 'Terima kasih! Rating dan masukanmu sudah tersimpan.',
        'feedback' => [
            'id' => $id,
            'name' => $data['name'],
            'city' => $data['city'] ?? '',
            'rating' => (int) $data['rating'],
            'message' => $data['message'],
        ],
    ], 201);
})->middleware('throttle:5,1')->name('apk.feedback');

// Splash animasi KAYUAH + login user biasa & admin
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/sso-login', [AuthController::class, 'ssoLogin'])->middleware('throttle:20,1')->name('sso.login');
Route::post('/auth/google', [AuthController::class, 'googleLogin'])->middleware('throttle:10,1')->name('auth.google');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Login & registrasi khusus admin
Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'adminLogin'])->middleware('throttle:10,1')->name('admin.login.post');
Route::get('/admin/register', [AuthController::class, 'showAdminRegister'])->name('admin.register');
Route::post('/admin/register', [AuthController::class, 'adminRegister'])->middleware('throttle:10,1')->name('admin.register.post');

// Lupa kata sandi: UI saja untuk saat ini (pengiriman email belum diaktifkan).
Route::get('/lupa-kata-sandi', fn () => view('auth.forgot'))->name('password.request');

Route::middleware('auth')->group(function () {
    Route::get('/beranda', [DashboardController::class, 'home'])->name('home');
    Route::get('/admin', [DashboardController::class, 'index'])
        ->middleware('admin')->name('admin.dashboard');
});
