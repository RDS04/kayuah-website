<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Helper pencatat metrik kunjungan & unduhan APK
$incrementSiteMetric = static function (string $key): void {
    try {
        DB::statement(
            'INSERT INTO site_metrics (metric_key, metric_value, updated_at) VALUES (?, 1, NOW()) '
            .'ON DUPLICATE KEY UPDATE metric_value = metric_value + 1, updated_at = NOW()',
            [$key]
        );
    } catch (\Throwable) {
    }
};

// Landing page KAYUAH
Route::get('/', function (Request $request) use ($incrementSiteMetric) {
    if (! $request->session()->has('counted_visit')) {
        $request->session()->put('counted_visit', true);
        $incrementSiteMetric('website_visits');
    }

    $landingSlides = collect();
    try {
        $landingSlides = DB::table('landing_slides')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();
    } catch (\Throwable) {
        $landingSlides = collect();
    }

    return view('welcome', ['landingSlides' => $landingSlides]);
})->name('welcome');

// Unduh file APK Android KAYUAH
Route::get('/unduh-apk', function () use ($incrementSiteMetric) {
    $path = public_path('downloads/kayuah.apk');
    abort_unless(is_file($path), 404, 'File APK belum tersedia di server.');
    $incrementSiteMetric('apk_downloads');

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

    DB::table('app_feedbacks')->insert([
        'name' => $data['name'],
        'city' => $data['city'] ?? '',
        'rating' => (int) $data['rating'],
        'message' => $data['message'],
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return response()->json(['ok' => true, 'message' => 'Terima kasih! Rating dan masukanmu sudah tersimpan.'], 201);
})->name('apk.feedback');

// Splash animasi KAYUAH + login user biasa & admin
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/sso-login', [AuthController::class, 'ssoLogin'])->name('sso.login');
Route::post('/auth/google', [AuthController::class, 'googleLogin'])->name('auth.google');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Login & registrasi khusus admin
Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'adminLogin'])->name('admin.login.post');
Route::get('/admin/register', [AuthController::class, 'showAdminRegister'])->name('admin.register');
Route::post('/admin/register', [AuthController::class, 'adminRegister'])->name('admin.register.post');

// Lupa kata sandi: UI saja untuk saat ini (pengiriman email belum diaktifkan).
Route::get('/lupa-kata-sandi', fn () => view('auth.forgot'))->name('password.request');

Route::middleware('auth')->group(function () {
    Route::get('/beranda', [DashboardController::class, 'home'])->name('home');
    Route::get('/admin', [DashboardController::class, 'index'])
        ->middleware('admin')->name('admin.dashboard');
});
