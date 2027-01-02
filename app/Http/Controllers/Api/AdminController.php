<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    /** Rekap ringkas untuk kartu + grafik dashboard admin. */
    public function summary(Request $request): JsonResponse
    {
        $query = $this->filteredActivities($request);

        $totals = (clone $query)->selectRaw(
            'COUNT(*) as total_activities, COALESCE(SUM(distance_meters) / 1000, 0) as total_distance_km, '
            .'COALESCE(SUM(duration_seconds), 0) as total_duration_seconds, COALESCE(SUM(calories), 0) as total_calories, '
            .'COUNT(DISTINCT user_id) as active_users'
        )->first();

        // Grafik 12 bulan terakhir (atau mengikuti rentang bila lebih pendek tetap 12 titik bulan).
        $monthly = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = Carbon::now()->startOfMonth()->subMonths($i);
            $row = (clone $query)
                ->whereBetween('start_time', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->selectRaw('COUNT(*) as activities, COALESCE(SUM(distance_meters) / 1000, 0) as distance_km')
                ->first();
            $monthly[] = [
                'month' => $month->format('Y-m'),
                'label' => $month->translatedFormat('M y'),
                'activities' => (int) $row->activities,
                'distance_km' => round((float) $row->distance_km, 2),
            ];
        }

        $byMode = (clone $query)
            ->selectRaw('LOWER(sport_type) as mode, COUNT(*) as activities, COALESCE(SUM(distance_meters) / 1000, 0) as distance_km')
            ->groupByRaw('LOWER(sport_type)')->get()
            ->map(fn ($r) => [
                'mode' => $r->mode,
                'label' => Activity::MODE_LABELS[$r->mode] ?? ucfirst($r->mode),
                'activities' => (int) $r->activities,
                'distance_km' => round((float) $r->distance_km, 2),
            ])->values();

        $topUsers = (clone $query)
            ->join('users', 'users.id', '=', 'activities.user_id')
            ->selectRaw('users.id, users.name, users.email, COUNT(*) as activities, COALESCE(SUM(activities.distance_meters) / 1000, 0) as distance_km')
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('distance_km')->limit(5)->get()
            ->map(fn ($r) => [
                'id' => $r->id, 'name' => $r->name, 'email' => $r->email,
                'activities' => (int) $r->activities,
                'distance_km' => round((float) $r->distance_km, 2),
            ]);

        $metrics = [];
        try {
            $metrics = DB::table('site_metrics')->pluck('metric_value', 'metric_key')->all();
        } catch (\Throwable) {
            $metrics = [];
        }

        $totalFeedbacks = 0;
        try {
            $totalFeedbacks = DB::table('app_feedbacks')->count();
        } catch (\Throwable) {
            $totalFeedbacks = 0;
        }

        return response()->json([
            'data' => [
                'total_users' => User::where('role', 'user')->count(),
                'active_users' => (int) $totals->active_users,
                'total_activities' => (int) $totals->total_activities,
                'total_distance_km' => round((float) $totals->total_distance_km, 2),
                'total_duration_seconds' => (int) $totals->total_duration_seconds,
                'total_calories' => (int) $totals->total_calories,
                'total_offline_maps' => DB::table('offline_maps')->count(),
                'total_messages' => DB::table('user_messages')->count(),
                'total_feedbacks' => $totalFeedbacks,
                'total_follows' => DB::table('user_follows')->count(),
                'total_website_visits' => (int) ($metrics['website_visits'] ?? 0),
                'total_apk_downloads' => (int) ($metrics['apk_downloads'] ?? 0),
                'monthly' => $monthly,
                'by_mode' => $byMode,
                'top_users' => $topUsers,
            ],
        ]);
    }

    /** Tabel semua aktivitas pengguna: filter range/mode/search, urut, pagination. */
    public function activities(Request $request): JsonResponse
    {
        $query = $this->filteredActivities($request)->with('user:id,name,email,role');

        match ($request->query('sort', 'latest')) {
            'oldest' => $query->orderBy('start_time'),
            'distance' => $query->orderByDesc('distance_meters'),
            'calories' => $query->orderByDesc('calories'),
            'duration' => $query->orderByDesc('duration_seconds'),
            default => $query->orderByDesc('start_time'),
        };

        return response()->json(
            $query->paginate(min((int) $request->query('per_page', 15), 100))
        );
    }

    public function activity(Activity $activity): JsonResponse
    {
        return response()->json(['data' => $activity->load('user:id,name,email,role')]);
    }

    /** Daftar pengguna + rekap per pengguna. */
    public function users(Request $request): JsonResponse
    {
        $query = User::query()
            ->withCount(['activities', 'followers', 'following'])
            ->withSum('activities as activities_sum_distance_meters', 'distance_meters')
            ->withSum('activities', 'calories');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(fn (Builder $q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        $paginator = $query->orderByDesc('activities_sum_distance_meters')
            ->paginate(min((int) $request->query('per_page', 20), 100));

        $offlineCounts = DB::table('offline_maps')
            ->selectRaw('user_id, COUNT(*) as cnt')
            ->groupBy('user_id')
            ->pluck('cnt', 'user_id');

        $paginator->getCollection()->transform(function (User $u) use ($offlineCounts) {
            $u->activities_sum_distance_km = round(((float) ($u->activities_sum_distance_meters ?? 0)) / 1000, 2);
            $u->offline_maps_count = (int) ($offlineCounts[$u->id] ?? 0);

            return $u;
        });

        return response()->json($paginator);
    }

    /** Detail lengkap satu pengguna beserta daftar semua aktivitasnya. */
    public function userDetail(User $user): JsonResponse
    {
        $user->loadCount(['activities', 'followers', 'following']);

        $totals = $user->activities()->selectRaw(
            'COALESCE(SUM(distance_meters) / 1000, 0) as total_distance_km, '
            .'COALESCE(SUM(duration_seconds), 0) as total_duration_seconds, '
            .'COALESCE(SUM(calories), 0) as total_calories'
        )->first();

        $activities = $user->activities()
            ->orderByDesc('start_time')
            ->limit(100)
            ->get();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'activities_count' => (int) $user->activities_count,
                'followers_count' => (int) $user->followers_count,
                'following_count' => (int) $user->following_count,
                'offline_maps_count' => DB::table('offline_maps')->where('user_id', $user->id)->count(),
                'total_distance_km' => round((float) ($totals->total_distance_km ?? 0), 2),
                'total_duration_seconds' => (int) ($totals->total_duration_seconds ?? 0),
                'total_calories' => (int) ($totals->total_calories ?? 0),
                'activities' => $activities,
            ],
        ]);
    }

    /** Semua notifikasi & pesan dari aplikasi HP (perangkat, follow, pencapaian). */
    public function messages(Request $request): JsonResponse
    {
        $query = DB::table('user_messages')
            ->join('users', 'users.id', '=', 'user_messages.user_id')
            ->select(
                'user_messages.id',
                'user_messages.type',
                'user_messages.title',
                'user_messages.body',
                'user_messages.is_read',
                'user_messages.created_at',
                'users.name as user_name',
                'users.email as user_email'
            );

        if ($type = trim((string) $request->query('type', ''))) {
            $query->where('user_messages.type', $type);
        }

        $status = trim((string) $request->query('status', ''));
        if ($status === 'unread') {
            $query->where('user_messages.is_read', 0);
        } elseif ($status === 'read') {
            $query->where('user_messages.is_read', 1);
        }

        if ($userFilter = trim((string) $request->query('user', ''))) {
            $query->where(function ($q) use ($userFilter) {
                $q->where('users.name', 'like', "%{$userFilter}%")
                    ->orWhere('users.email', 'like', "%{$userFilter}%");
            });
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('user_messages.title', 'like', "%{$search}%")
                    ->orWhere('user_messages.body', 'like', "%{$search}%")
                    ->orWhere('users.name', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%");
            });
        }

        return response()->json(
            $query->orderByDesc('user_messages.created_at')
                ->orderByDesc('user_messages.id')
                ->paginate(min((int) $request->query('per_page', 30), 100))
        );
    }

    /** Semua area peta offline yang diunduh pengguna di aplikasi HP. */
    public function offlineMaps(Request $request): JsonResponse
    {
        $query = DB::table('offline_maps')
            ->join('users', 'users.id', '=', 'offline_maps.user_id')
            ->select(
                'offline_maps.id',
                'offline_maps.area_id',
                'offline_maps.name',
                'offline_maps.detail',
                'offline_maps.size_mb',
                'offline_maps.downloaded_at',
                'users.name as user_name',
                'users.email as user_email'
            );

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('offline_maps.name', 'like', "%{$search}%")
                    ->orWhere('offline_maps.detail', 'like', "%{$search}%")
                    ->orWhere('users.name', 'like', "%{$search}%");
            });
        }

        return response()->json(
            $query->orderByDesc('offline_maps.downloaded_at')
                ->paginate(min((int) $request->query('per_page', 30), 100))
        );
    }

    /** Daftar foto & tulisan galeri landing page. */
    public function landingSlides(): JsonResponse
    {
        $slides = DB::table('landing_slides')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(function ($s) {
                $s->image_url = asset(ltrim((string) $s->image_path, '/'));

                return $s;
            });

        return response()->json(['data' => $slides]);
    }

    /** Tambah foto & tulisan baru untuk landing page. */
    public function storeLandingSlide(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'subtitle' => ['nullable', 'string', 'max:320'],
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'title.required' => 'Judul wajib diisi.',
            'image.required' => 'Gambar wajib dipilih.',
            'image.image' => 'File harus berupa gambar (JPG, PNG, WEBP).',
            'image.mimes' => 'Format gambar yang diizinkan hanya JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $file = $request->file('image');
        $dir = public_path('uploads/landing-slides');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $ext = strtolower((string) ($file->guessExtension() ?: 'jpg'));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }
        $filename = bin2hex(random_bytes(16)).'.'.$ext;
        $file->move($dir, $filename);
        $relativePath = 'uploads/landing-slides/'.$filename;

        $id = DB::table('landing_slides')->insertGetId([
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? '',
            'image_path' => $relativePath,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $slide = DB::table('landing_slides')->where('id', $id)->first();
        if ($slide) {
            $slide->image_url = asset($relativePath);
        }

        return response()->json(['message' => 'Slide landing berhasil ditambahkan.', 'data' => $slide], 201);
    }

    /** Hapus foto & tulisan dari landing page. */
    public function destroyLandingSlide(int $id): JsonResponse
    {
        $slide = DB::table('landing_slides')->where('id', $id)->first();
        if (! $slide) {
            return response()->json(['message' => 'Slide tidak ditemukan.'], 404);
        }

        $fullPath = public_path(ltrim((string) $slide->image_path, '/'));
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }

        DB::table('landing_slides')->where('id', $id)->delete();

        return response()->json(['message' => 'Slide landing dihapus.']);
    }

    /** Daftar rating & pesan masukan untuk APK dari landing page. */
    public function feedbacks(Request $request): JsonResponse
    {
        $query = DB::table('app_feedbacks');

        $rating = (int) $request->query('rating', 0);
        if ($rating >= 1 && $rating <= 5) {
            $query->where('rating', $rating);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $stats = DB::table('app_feedbacks')
            ->selectRaw('COUNT(*) as total_count, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        $paginator = $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(min((int) $request->query('per_page', 50), 100));

        return response()->json([
            'data' => $paginator->items(),
            'total_count' => (int) ($stats->total_count ?? 0),
            'avg_rating' => round((float) ($stats->avg_rating ?? 0), 1),
        ]);
    }

    /** Hapus rating/ulasan tertentu. */
    public function destroyFeedback(int $id): JsonResponse
    {
        $deleted = DB::table('app_feedbacks')->where('id', $id)->delete();
        if (! $deleted) {
            return response()->json(['message' => 'Ulasan tidak ditemukan.'], 404);
        }

        return response()->json(['message' => 'Ulasan dihapus.']);
    }

    /** Ekspor CSV aktivitas sesuai filter yang sama. */
    public function exportCsv(Request $request): StreamedResponse
    {
        $rows = $this->filteredActivities($request)
            ->with('user:id,name,email')
            ->orderByDesc('start_time')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Pengguna', 'Email', 'Judul', 'Mode', 'Tanggal', 'Jarak (km)', 'Durasi (detik)', 'Kecepatan rata-rata (km/j)', 'Kalori', 'Kenaikan elevasi (m)', 'Elevasi maks (m)'], ';');
            foreach ($rows as $a) {
                fputcsv($out, [
                    $a->user?->name, $a->user?->email, $a->title, $a->mode_label,
                    $a->started_at->format('Y-m-d H:i'), $a->distance_km, $a->duration_seconds,
                    $a->avg_speed_kmh, $a->calories, $a->elevation_gain_m, $a->max_elevation_m,
                ], ';');
            }
            fclose($out);
        }, 'rekap-aktivitas-kayuh.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredActivities(Request $request): Builder
    {
        $query = Activity::query();

        $range = $request->query('range', 'all');
        $from = match ($range) {
            'week' => Carbon::now()->startOfWeek(),
            'month' => Carbon::now()->startOfMonth(),
            'year' => Carbon::now()->startOfYear(),
            default => null,
        };
        if ($from) {
            $query->where('start_time', '>=', $from);
        }

        if (in_array($request->query('mode'), Activity::MODES, true)) {
            $query->whereRaw('LOWER(sport_type) = ?', [$request->query('mode')]);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(fn (Builder $q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $u) => $u
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")));
        }

        return $query;
    }
}
