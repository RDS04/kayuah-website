<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    /** Aktivitas milik pengguna yang sedang login (untuk aplikasi HP). */
    public function index(Request $request): JsonResponse
    {
        $activities = $request->user()->activities()
            ->latest('start_time')
            ->paginate(min((int) $request->query('per_page', 20), 100));

        return response()->json($activities);
    }

    /** Catat aktivitas baru dari aplikasi HP. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'mode' => ['required', Rule::in(Activity::MODES)],
            'distance_km' => ['required', 'numeric', 'min:0'],
            'duration_seconds' => ['required', 'integer', 'min:0'],
            'avg_speed_kmh' => ['nullable', 'numeric', 'min:0'],
            'calories' => ['nullable', 'integer', 'min:0'],
            'elevation_gain_m' => ['nullable', 'integer', 'min:0'],
            'max_elevation_m' => ['nullable', 'integer', 'min:0'],
            'route_points' => ['nullable', 'array'],
            'route_points.*' => ['array', 'size:2'],
            'route_points.*.0' => ['numeric', 'between:-90,90'],
            'route_points.*.1' => ['numeric', 'between:-180,180'],
            'started_at' => ['required', 'date'],
        ], [
            'title.required' => 'Judul aktivitas wajib diisi.',
            'mode.required' => 'Mode aktivitas wajib dipilih.',
            'mode.in' => 'Mode harus salah satu dari: '.implode(', ', Activity::MODES).'.',
            'distance_km.required' => 'Jarak wajib diisi.',
            'duration_seconds.required' => 'Durasi wajib diisi.',
            'started_at.required' => 'Waktu mulai wajib diisi.',
        ]);

        if (empty($data['avg_speed_kmh']) && $data['duration_seconds'] > 0) {
            $data['avg_speed_kmh'] = round($data['distance_km'] / ($data['duration_seconds'] / 3600), 2);
        }

        $points = collect($data['route_points'] ?? [])->map(fn ($pt) => [
            'lat' => (float) $pt[0],
            'lng' => (float) $pt[1],
            'elevation' => 0,
            'timestamp' => $data['started_at'],
        ])->values()->all();

        $activity = $request->user()->activities()->create([
            'title' => $data['title'],
            'sport_type' => Activity::MODE_LABELS[$data['mode']] ?? ucfirst($data['mode']),
            'start_time' => $data['started_at'],
            'duration_seconds' => $data['duration_seconds'],
            'distance_meters' => round($data['distance_km'] * 1000, 2),
            'avg_speed_kmh' => $data['avg_speed_kmh'] ?? 0,
            'max_speed_kmh' => $data['avg_speed_kmh'] ?? 0,
            'elevation_gain_meters' => $data['elevation_gain_m'] ?? 0,
            'stopped_seconds' => 0,
            'source' => 'manual',
            'points_json' => json_encode($points),
            'calories' => $data['calories'] ?? 0,
            'max_elevation_m' => $data['max_elevation_m'] ?? 0,
        ]);

        return response()->json([
            'message' => 'Aktivitas tersimpan.',
            'activity' => $activity,
        ], 201);
    }
}
