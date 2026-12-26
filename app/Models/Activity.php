<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    use HasFactory;

    public const MODES = ['sepeda', 'lari', 'jalan', 'motor', 'mobil'];

    public const MODE_LABELS = [
        'sepeda' => 'Sepeda',
        'lari' => 'Lari',
        'jalan' => 'Jalan',
        'motor' => 'Motor',
        'mobil' => 'Mobil',
    ];

    protected $fillable = [
        'user_id',
        'title',
        'sport_type',
        'start_time',
        'duration_seconds',
        'distance_meters',
        'avg_speed_kmh',
        'max_speed_kmh',
        'elevation_gain_meters',
        'stopped_seconds',
        'source',
        'points_json',
        'calories',
        'max_elevation_m',
    ];

    protected $hidden = [
        'points_json',
    ];

    protected $appends = [
        'mode',
        'mode_label',
        'distance_km',
        'elevation_gain_m',
        'route_points',
        'started_at',
    ];

    protected function casts(): array
    {
        return [
            'distance_meters' => 'float',
            'avg_speed_kmh' => 'float',
            'max_speed_kmh' => 'float',
            'elevation_gain_meters' => 'float',
            'start_time' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getModeAttribute(): string
    {
        return strtolower((string) ($this->sport_type ?? 'sepeda'));
    }

    public function getModeLabelAttribute(): string
    {
        return self::MODE_LABELS[$this->mode] ?? ucfirst($this->mode);
    }

    public function getDistanceKmAttribute(): float
    {
        return round(((float) ($this->distance_meters ?? 0)) / 1000, 2);
    }

    public function getElevationGainMAttribute(): int
    {
        return (int) round((float) ($this->elevation_gain_meters ?? 0));
    }

    public function getStartedAtAttribute()
    {
        return $this->start_time;
    }

    public function getCaloriesAttribute($value): int
    {
        if ((int) $value > 0) {
            return (int) $value;
        }
        if (in_array($this->mode, ['motor', 'mobil'], true)) {
            return 0;
        }

        return (int) round($this->distance_km * 45);
    }

    public function getRoutePointsAttribute(): array
    {
        $raw = json_decode((string) ($this->points_json ?? '[]'), true);
        if (! is_array($raw)) {
            return [];
        }

        $points = [];
        foreach ($raw as $pt) {
            if (is_array($pt) && isset($pt['lat'], $pt['lng'])) {
                $points[] = [(float) $pt['lat'], (float) $pt['lng']];
            } elseif (is_array($pt) && isset($pt[0], $pt[1])) {
                $points[] = [(float) $pt[0], (float) $pt[1]];
            }
        }

        return $points;
    }
}
