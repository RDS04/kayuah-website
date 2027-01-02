<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Endpoint kompatibel aplikasi HP Flutter (`kayuh`) agar dapat langsung
 * terhubung ke domain hosting Laravel (`https://kayuah.paradiseofmath.com`)
 * tanpa harus menjalankan server Node.js terpisah di port 3000.
 */
class MobileApiController extends Controller
{
    public function signup(Request $request): JsonResponse
    {
        $name = trim((string) $request->input('name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');

        if ($name === '' || $email === '' || strlen($password) < 6) {
            return response()->json([
                'ok' => false,
                'message' => 'Nama, email, dan password (minimal 6 karakter) wajib diisi.',
            ], 400);
        }

        if (User::where('email', $email)->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'Email sudah terdaftar. Silakan masuk (Login).',
            ], 409);
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => 'user',
        ]);

        $token = $user->createToken('kayuh-mobile')->plainTextToken;

        return response()->json([
            'ok' => true,
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatarUrl' => $user->avatar_url,
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');

        if ($email === '' || $password === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Email dan password wajib diisi.',
            ], 400);
        }

        $throttleKey = 'mobile-login:'.$email.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'ok' => false,
                'message' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ], 429);
        }

        $user = User::where('email', $email)->first();
        if (! $user || ! Hash::check($password, (string) $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return response()->json([
                'ok' => false,
                'message' => 'Email atau password salah.',
            ], 401);
        }

        RateLimiter::clear($throttleKey);
        $token = $user->createToken('kayuh-mobile')->plainTextToken;

        return response()->json([
            'ok' => true,
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatarUrl' => $user->avatar_url,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['ok' => true, 'message' => 'Keluar berhasil. Token dicabut.']);
    }

    public function googleExchange(Request $request): JsonResponse
    {
        $code = trim((string) $request->input('code', ''));
        $redirectUri = trim((string) $request->input('redirectUri', 'http://localhost:3000/api/auth/google/callback'));
        if ($code === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Kode otorisasi Google tidak ditemukan.',
            ], 400);
        }

        $clientId = trim((string) (config('services.google.client_id') ?: env('GOOGLE_CLIENT_ID', '')));
        $clientSecret = trim((string) (config('services.google.client_secret') ?: env('GOOGLE_CLIENT_SECRET', '')));
        if ($clientId === '' || $clientSecret === '') {
            return response()->json([
                'ok' => false,
                'message' => 'GOOGLE_CLIENT_ID atau GOOGLE_CLIENT_SECRET belum diisi di .env server.',
            ], 500);
        }

        $tokenRes = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        $tokenJson = $tokenRes->json();
        if (! $tokenRes->successful() || empty($tokenJson['access_token'])) {
            $errCode = (string) ($tokenJson['error'] ?? '');
            $errDesc = (string) ($tokenJson['error_description'] ?? '');
            $errMsg = trim($errCode.($errDesc !== '' ? ': '.$errDesc : ''));

            return response()->json([
                'ok' => false,
                'message' => $errMsg !== '' ? $errMsg : 'Gagal menukar kode Google.',
            ], 400);
        }

        $profile = [];
        if (! empty($tokenJson['id_token'])) {
            $parts = explode('.', (string) $tokenJson['id_token']);
            if (count($parts) >= 2) {
                $decoded = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
                if (is_array($decoded)) {
                    $profile = $decoded;
                }
            }
        }

        if (empty($profile['email'])) {
            $profileRes = Http::withToken($tokenJson['access_token'])
                ->timeout(10)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');
            if ($profileRes->successful() && is_array($profileRes->json())) {
                $profile = array_merge($profile, $profileRes->json());
            }
        }

        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $name = trim((string) ($profile['name'] ?? ($email !== '' ? explode('@', $email)[0] : 'Pengguna Google')));
        $avatarUrl = trim((string) ($profile['picture'] ?? ''));

        if ($email === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Akun Google tidak memiliki alamat email.',
            ], 400);
        }

        $user = User::where('email', $email)->first();
        if ($user) {
            $updates = [];
            if (! $user->name && $name !== '') {
                $updates['name'] = $name;
            }
            if ($avatarUrl !== '' && $user->avatar_url !== $avatarUrl) {
                $updates['avatar_url'] = $avatarUrl;
            }
            if ($updates !== []) {
                $user->update($updates);
            }
        } else {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'avatar_url' => $avatarUrl !== '' ? $avatarUrl : null,
                'password' => Str::random(32),
                'role' => 'user',
                'email_verified_at' => now(),
            ]);
        }

        $token = $user->createToken('kayuh-mobile')->plainTextToken;

        return response()->json([
            'ok' => true,
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatarUrl' => $user->avatar_url,
            ],
        ]);
    }

    public function googleCallback(Request $request)
    {
        $code = trim((string) $request->query('code', ''));
        $state = trim((string) $request->query('state', ''));
        $errParam = trim((string) $request->query('error', ''));
        $scheme = ($request->isSecure() || str_starts_with((string) config('app.url'), 'https://') || $request->header('X-Forwarded-Proto') === 'https')
            ? 'https'
            : $request->getScheme();
        $redirectUri = $scheme.'://'.$request->getHttpHost().'/api/auth/google/callback';

        if ($errParam !== '' || $code === '') {
            if ($state !== '') {
                Cache::put("google_oauth:{$state}", [
                    'status' => 'error',
                    'message' => $errParam !== '' ? $errParam : 'Login Google dibatalkan.',
                ], now()->addMinutes(3));
            }

            return response('<html><body><h2>Login Google dibatalkan.</h2><a href="kayuh://oauth-done">Kembali ke Kayuh</a></body></html>', 400)
                ->header('Content-Type', 'text/html; charset=utf-8');
        }

        if ($state !== '' && Cache::has("google_oauth_ok:{$state}")) {
            return response('<html><body style="font-family:sans-serif;text-align:center;padding:32px;"><h2 style="color:#D94F1E">Berhasil masuk dengan Google!</h2><p>Kembali ke aplikasi Kayuh...</p><a href="kayuh://oauth-done" style="display:inline-block;padding:12px 24px;background:#D94F1E;color:#fff;border-radius:999px;text-decoration:none;font-weight:bold;">Buka Kayuh</a><script>setTimeout(function(){window.location.href="kayuh://oauth-done";},300);</script></body></html>', 200)
                ->header('Content-Type', 'text/html; charset=utf-8');
        }

        $exchange = $this->googleExchange(new Request([
            'code' => $code,
            'redirectUri' => $redirectUri,
        ]));
        $payload = $exchange->getData(true);

        if (! ($payload['ok'] ?? false)) {
            $errMsg = (string) ($payload['message'] ?? 'Gagal verifikasi akun Google.');
            if ($state !== '') {
                Cache::put("google_oauth:{$state}", [
                    'status' => 'error',
                    'message' => $errMsg,
                ], now()->addMinutes(3));
            }

            return response('<html><body style="font-family:sans-serif;padding:24px;"><h2>Gagal memverifikasi akun Google.</h2><p>'.e($errMsg).'</p><a href="kayuh://oauth-done">Kembali ke Kayuh</a></body></html>', 500)
                ->header('Content-Type', 'text/html; charset=utf-8');
        }

        if ($state !== '') {
            Cache::put("google_oauth_ok:{$state}", true, now()->addMinutes(3));
            Cache::put("google_oauth:{$state}", [
                'status' => 'done',
                'token' => $payload['token'] ?? null,
                'user' => $payload['user'],
            ], now()->addMinutes(3));
        }

        return response('<html><body style="font-family:sans-serif;text-align:center;padding:32px;"><h2 style="color:#D94F1E">Berhasil masuk dengan Google!</h2><p>Kembali ke aplikasi Kayuh...</p><a href="kayuh://oauth-done" style="display:inline-block;padding:12px 24px;background:#D94F1E;color:#fff;border-radius:999px;text-decoration:none;font-weight:bold;">Buka Kayuh</a><script>setTimeout(function(){window.location.href="kayuh://oauth-done";},300);</script></body></html>', 200)
            ->header('Content-Type', 'text/html; charset=utf-8');
    }

    public function googleStatus(Request $request): JsonResponse
    {
        $state = trim((string) $request->query('state', ''));
        if ($state === '') {
            return response()->json(['ok' => true, 'status' => 'pending']);
        }

        $entry = Cache::pull("google_oauth:{$state}");
        if (! is_array($entry)) {
            return response()->json(['ok' => true, 'status' => 'pending']);
        }

        if (($entry['status'] ?? '') === 'done') {
            return response()->json([
                'ok' => true,
                'status' => 'done',
                'token' => $entry['token'] ?? null,
                'token_type' => 'Bearer',
                'user' => $entry['user'],
            ]);
        }

        return response()->json([
            'ok' => false,
            'status' => 'error',
            'message' => $entry['message'] ?? 'Login Google gagal.',
        ], 400);
    }

    public function activitiesIndex(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        if ($request->query('page') || $request->query('mode') || $request->query('per_page')) {
            return app(ActivityController::class)->index($request);
        }

        $rows = DB::table('activities')
            ->where('user_id', $userId)
            ->orderByDesc('start_time')
            ->get()
            ->map(function ($row) {
                if (! empty($row->start_time)) {
                    $row->start_time = Carbon::parse($row->start_time)->toIso8601String();
                }

                return $row;
            });

        return response()->json(['ok' => true, 'activities' => $rows]);
    }

    public function activitiesStore(Request $request): JsonResponse
    {
        if (! $request->has('title') || $request->has('distance_km')) {
            return app(ActivityController::class)->store($request);
        }

        $userId = (int) $request->user()->id;

        $title = trim((string) $request->input('title', 'Aktivitas')) ?: 'Aktivitas';
        $sportType = trim((string) $request->input('sportType', 'Sepeda')) ?: 'Sepeda';
        $startTime = Carbon::parse($request->input('startTime', now()));
        $durationSeconds = (int) $request->input('durationSeconds', 0);
        $distanceMeters = (float) $request->input('distanceMeters', 0);
        $avgSpeedKmh = (float) $request->input('avgSpeedKmh', 0);
        $maxSpeedKmh = (float) $request->input('maxSpeedKmh', 0);
        $elevationGainMeters = (float) $request->input('elevationGainMeters', 0);
        $stoppedSeconds = (int) $request->input('stoppedSeconds', 0);
        $source = (string) $request->input('source', 'manual');
        $pointsJson = (string) $request->input('pointsJson', '[]');

        $existing = DB::table('activities')
            ->where('user_id', $userId)
            ->where('title', $title)
            ->whereBetween('start_time', [
                $startTime->copy()->subSeconds(2),
                $startTime->copy()->addSeconds(2),
            ])
            ->first();

        if ($existing) {
            return response()->json(['ok' => true, 'id' => $existing->id, 'duplicate' => true]);
        }

        $calories = (int) round((float) $request->input('calories', 0));
        $modeLower = strtolower($sportType);
        if ($calories <= 0 && ! in_array($modeLower, ['motor', 'mobil'], true) && $durationSeconds > 0) {
            $met = $modeLower === 'lari' ? 9.8 : ($modeLower === 'jalan' ? 3.8 : 7.5);
            $calories = (int) round($met * 70 * ($durationSeconds / 3600));
        }

        $maxElevationM = (int) round((float) $request->input('maxElevationM', 0));
        if ($maxElevationM <= 0) {
            $pts = json_decode($pointsJson, true);
            if (is_array($pts)) {
                foreach ($pts as $pt) {
                    $elev = (float) ($pt['elevation'] ?? 0);
                    if ($elev > $maxElevationM) {
                        $maxElevationM = (int) round($elev);
                    }
                }
            }
        }

        $activity = Activity::create([
            'user_id' => $userId,
            'title' => $title,
            'sport_type' => $sportType,
            'start_time' => $startTime,
            'duration_seconds' => $durationSeconds,
            'distance_meters' => $distanceMeters,
            'avg_speed_kmh' => $avgSpeedKmh,
            'max_speed_kmh' => $maxSpeedKmh,
            'elevation_gain_meters' => $elevationGainMeters,
            'stopped_seconds' => $stoppedSeconds,
            'source' => $source,
            'points_json' => $pointsJson,
            'calories' => $calories,
            'max_elevation_m' => $maxElevationM,
        ]);

        $kmText = number_format($distanceMeters / 1000, 2, '.', '');
        DB::table('user_messages')->insert([
            'user_id' => $userId,
            'type' => 'activity',
            'title' => "Pencapaian {$sportType}: {$title}",
            'body' => "Jarak {$kmText} km dengan kecepatan rata-rata ".number_format($avgSpeedKmh, 1, '.', '').' km/j.',
            'is_read' => false,
            'created_at' => now(),
        ]);

        return response()->json(['ok' => true, 'id' => $activity->id], 201);
    }

    public function activitiesDestroy(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $title = trim((string) $request->query('title', ''));
        $startTimeRaw = (string) $request->query('startTime', '');

        if ($title === '' || $startTimeRaw === '') {
            return response()->json(['ok' => false, 'message' => 'title dan startTime wajib diisi.'], 400);
        }

        $startTime = Carbon::parse($startTimeRaw);
        DB::table('activities')
            ->where('user_id', $userId)
            ->where('title', $title)
            ->whereBetween('start_time', [
                $startTime->copy()->subSeconds(2),
                $startTime->copy()->addSeconds(2),
            ])
            ->delete();

        return response()->json(['ok' => true]);
    }

    public function offlineMapsIndex(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $maps = DB::table('offline_maps')
            ->select('area_id', 'name', 'detail', 'size_mb', 'downloaded_at')
            ->where('user_id', $userId)
            ->orderByDesc('downloaded_at')
            ->get();

        return response()->json(['ok' => true, 'maps' => $maps]);
    }

    public function offlineMapsStore(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $areaId = trim((string) $request->input('areaId', ''));
        if ($areaId === '') {
            return response()->json(['ok' => false, 'message' => 'areaId wajib diisi.'], 400);
        }

        DB::table('offline_maps')->updateOrInsert(
            ['user_id' => $userId, 'area_id' => $areaId],
            [
                'name' => (string) $request->input('name', 'Area Peta'),
                'detail' => (string) $request->input('detail', ''),
                'size_mb' => (float) $request->input('sizeMb', 0),
                'downloaded_at' => Carbon::parse($request->input('downloadedAt', now())),
                'created_at' => now(),
            ]
        );

        return response()->json(['ok' => true], 201);
    }

    public function offlineMapsDestroy(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $areaId = trim((string) $request->query('areaId', ''));
        if ($areaId === '') {
            return response()->json(['ok' => false, 'message' => 'areaId wajib diisi.'], 400);
        }

        DB::table('offline_maps')
            ->where('user_id', $userId)
            ->where('area_id', $areaId)
            ->delete();

        return response()->json(['ok' => true]);
    }

    public function profileFollows(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $followingCount = DB::table('user_follows')->where('follower_id', $userId)->count();
        $followersCount = DB::table('user_follows')->where('following_id', $userId)->count();

        $otherUsers = DB::select(
            "SELECT u.id, u.name, u.avatar_url,
                (SELECT COUNT(*) FROM user_follows uf1 WHERE uf1.following_id = u.id) AS followers_count,
                (SELECT COUNT(*) FROM user_follows uf2 WHERE uf2.follower_id = u.id) AS following_count,
                (SELECT COUNT(*) FROM activities a WHERE a.user_id = u.id) AS activities_count,
                (SELECT a2.sport_type FROM activities a2 WHERE a2.user_id = u.id ORDER BY a2.start_time DESC LIMIT 1) AS favorite_sport,
                EXISTS(SELECT 1 FROM user_follows uf3 WHERE uf3.follower_id = ? AND uf3.following_id = u.id) AS is_following
             FROM users u
             WHERE u.id != ?
               AND (u.role IS NULL OR u.role = 'user')
               AND u.email NOT LIKE '%contoh@kayuh.id'
               AND u.email != 'user@kayuh.id'
             ORDER BY u.id DESC
             LIMIT 50",
            [$userId, $userId]
        );

        $userIds = collect($otherUsers)->pluck('id')->all();
        $recentActivitiesByUser = [];
        if (! empty($userIds)) {
            $actRows = DB::table('activities')
                ->whereIn('user_id', $userIds)
                ->orderByDesc('start_time')
                ->limit(150)
                ->get();
            foreach ($actRows as $act) {
                $uid = (int) $act->user_id;
                if (count($recentActivitiesByUser[$uid] ?? []) >= 5) {
                    continue;
                }
                $recentActivitiesByUser[$uid][] = [
                    'id' => (int) $act->id,
                    'title' => $act->title,
                    'sport_type' => $act->sport_type,
                    'start_time' => $act->start_time ? Carbon::parse($act->start_time)->toIso8601String() : null,
                    'duration_seconds' => (int) $act->duration_seconds,
                    'distance_meters' => (float) $act->distance_meters,
                    'avg_speed_kmh' => (float) $act->avg_speed_kmh,
                    'max_speed_kmh' => (float) $act->max_speed_kmh,
                    'elevation_gain_meters' => (float) $act->elevation_gain_meters,
                    'stopped_seconds' => (int) $act->stopped_seconds,
                    'source' => $act->source,
                    'points_json' => $act->points_json,
                ];
            }
        }

        $followersRows = DB::table('user_follows as uf')
            ->join('users as u', 'u.id', '=', 'uf.follower_id')
            ->select('u.id', 'u.name', 'u.avatar_url', 'uf.created_at as followed_at')
            ->where('uf.following_id', $userId)
            ->orderByDesc('uf.created_at')
            ->limit(30)
            ->get();

        $initialsOf = static function (?string $name): string {
            $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
            $out = '';
            foreach (array_slice($parts, 0, 2) as $p) {
                if ($p !== '') {
                    $out .= strtoupper(substr($p, 0, 1));
                }
            }

            return $out !== '' ? $out : 'K';
        };

        return response()->json([
            'ok' => true,
            'followingCount' => $followingCount,
            'followersCount' => $followersCount,
            'followers' => $followersRows->map(fn ($f) => [
                'id' => (int) $f->id,
                'name' => $f->name,
                'avatar' => $initialsOf($f->name),
                'avatarUrl' => $f->avatar_url ?: null,
                'followedAt' => $f->followed_at ? Carbon::parse($f->followed_at)->toIso8601String() : null,
            ]),
            'users' => collect($otherUsers)->map(fn ($u) => [
                'id' => (int) $u->id,
                'name' => $u->name,
                'avatar' => $initialsOf($u->name),
                'avatarUrl' => $u->avatar_url ?: null,
                'favoriteSport' => $u->favorite_sport ?: 'Sepeda',
                'followersCount' => (int) $u->followers_count,
                'followingCount' => (int) $u->following_count,
                'activitiesCount' => (int) $u->activities_count,
                'isFollowing' => (bool) $u->is_following,
                'activities' => $recentActivitiesByUser[(int) $u->id] ?? [],
            ]),
        ]);
    }

    public function profileFollowToggle(Request $request): JsonResponse
    {
        $followerId = (int) $request->user()->id;
        $followingId = (int) $request->input('followingId', 0);
        if ($followingId <= 0 || $followerId === $followingId || ! User::where('id', $followingId)->exists()) {
            return response()->json(['ok' => false, 'message' => 'followingId tidak valid.'], 400);
        }

        $existing = DB::table('user_follows')
            ->where('follower_id', $followerId)
            ->where('following_id', $followingId)
            ->first();

        if ($existing) {
            DB::table('user_follows')->where('id', $existing->id)->delete();
            $isFollowing = false;
        } else {
            DB::table('user_follows')->insert([
                'follower_id' => $followerId,
                'following_id' => $followingId,
                'created_at' => now(),
            ]);
            $isFollowing = true;

            $follower = User::find($followerId);
            $followerName = $follower?->name ?: 'Pengguna Kayuah';
            DB::table('user_messages')->insert([
                'user_id' => $followingId,
                'type' => 'follow',
                'title' => "{$followerName} mengikuti akunmu",
                'body' => "{$followerName} mulai mengikuti akun KAYUAH kamu.",
                'is_read' => false,
                'created_at' => now(),
            ]);
        }

        return response()->json([
            'ok' => true,
            'isFollowing' => $isFollowing,
            'followingCount' => DB::table('user_follows')->where('follower_id', $followerId)->count(),
            'followersCount' => DB::table('user_follows')->where('following_id', $followingId)->count(),
        ]);
    }

    public function messagesIndex(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $rows = DB::table('user_messages')
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $unreadCount = $rows->where('is_read', 0)->count();

        return response()->json([
            'ok' => true,
            'unreadCount' => $unreadCount,
            'messages' => $rows->map(fn ($r) => [
                'id' => (int) $r->id,
                'userId' => (int) $r->user_id,
                'type' => $r->type,
                'title' => $r->title,
                'body' => $r->body,
                'isRead' => (bool) $r->is_read,
                'createdAt' => $r->created_at ? Carbon::parse($r->created_at)->toIso8601String() : null,
            ])->values(),
        ]);
    }

    public function messagesStore(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $type = trim((string) $request->input('type', 'info'));
        $title = trim((string) $request->input('title', ''));
        $body = trim((string) $request->input('body', ''));

        if ($title === '') {
            return response()->json(['ok' => false, 'message' => 'title wajib diisi.'], 400);
        }

        $id = DB::table('user_messages')->insertGetId([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'is_read' => false,
            'created_at' => now(),
        ]);

        return response()->json(['ok' => true, 'id' => $id], 201);
    }

    public function messagesRead(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        DB::table('user_messages')
            ->where('user_id', $userId)
            ->where('is_read', 0)
            ->update(['is_read' => 1]);

        return response()->json(['ok' => true]);
    }

    public function webSsoToken(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $token = bin2hex(random_bytes(24));
        DB::table('web_sso_tokens')->insert([
            'user_id' => $userId,
            'token' => $token,
            'expires_at' => now()->addMinutes(5),
            'created_at' => now(),
        ]);

        return response()->json(['ok' => true, 'token' => $token], 201);
    }
}
