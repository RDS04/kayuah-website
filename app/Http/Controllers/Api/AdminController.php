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

        return response()->json([
            'data' => [
                'total_users' => User::where('role', 'user')->count(),
                'active_users' => (int) $totals->active_users,
                'total_activities' => (int) $totals->total_activities,
                'total_distance_km' => round((float) $totals->total_distance_km, 2),
                'total_duration_seconds' => (int) $totals->total_duration_seconds,
                'total_calories' => (int) $totals->total_calories,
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

        $paginator->getCollection()->transform(function (User $u) {
            $u->activities_sum_distance_km = round(((float) ($u->activities_sum_distance_meters ?? 0)) / 1000, 2);

            return $u;
        });

        return response()->json($paginator);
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
