<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KayuhApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_login_dan_catat_aktivitas_dari_hp(): void
    {
        $register = $this->postJson('/api/auth/register', [
            'name' => 'Pengguna Uji',
            'email' => 'uji@contoh.kayuh.id',
            'password' => 'password-kuat',
            'password_confirmation' => 'password-kuat',
            'device_name' => 'flutter-test',
        ])->assertCreated()->assertJsonStructure(['user', 'token']);

        $token = $register->json('token');

        $this->withToken($token)->postJson('/api/activities', [
            'title' => 'Bersepeda Pagi',
            'mode' => 'sepeda',
            'distance_km' => 22.61,
            'duration_seconds' => 6480,
            'calories' => 1218,
            'elevation_gain_m' => 67,
            'max_elevation_m' => 14,
            'route_points' => [[-0.9492, 100.3543], [-0.94, 100.36]],
            'started_at' => now()->toDateTimeString(),
        ])->assertCreated();

        $this->withToken($token)->getJson('/api/activities')
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_admin_bisa_rekap_pengguna_biasa_ditolak(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        Activity::create([
            'user_id' => $user->id, 'title' => 'Gowes', 'mode' => 'sepeda',
            'distance_km' => 10, 'duration_seconds' => 1800, 'avg_speed_kmh' => 20,
            'calories' => 400, 'elevation_gain_m' => 20, 'max_elevation_m' => 12,
            'route_points' => [[-0.9492, 100.3543], [-0.94, 100.36]],
            'started_at' => now(),
        ]);

        $this->getJson('/api/admin/summary')->assertUnauthorized();
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/summary')
            ->assertOk()->assertJsonPath('data.total_activities', 1);
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/activities?mode=sepeda')
            ->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($user, 'sanctum')->getJson('/api/admin/summary')->assertForbidden();
    }

    public function test_halaman_login_dan_dashboard_admin(): void
    {
        $this->get('/')->assertOk()->assertSee('KAYUAH');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Ringkasan');
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }
}
