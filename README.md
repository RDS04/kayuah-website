# KAYUAH — Dashboard Admin (Laravel 12)

Website desktop **Dashboard Admin Kayuh/KAYUAH** dalam bentuk **Laravel 12**,
terpisah dari aplikasi HP Flutter, dan **terhubung menggunakan API**:
aplikasi HP dan website admin mengonsumsi API yang sama dari backend ini.

Isinya: splash animasi loading KAYUAH (huruf rebah tidur digiling pesepeda,
burnout berasap, logo belah ketupat membesar), login/register, dan dashboard
admin desktop (Ringkasan, Aktivitas, Pengguna, Peta/Rute Padang, API,
Pengaturan) dengan rekap semua aktivitas pengguna: kartu total
pengguna/aktivitas/jarak/waktu/kalori, grafik 12 bulan (saklar
Aktivitas/Jarak), sebaran mode Sepeda/Lari/Jalan/Motor/Mobil, peringkat
teraktif, tabel filter rentang waktu + mode + pencarian, urut, pagination,
detail aktivitas dengan garis rute dari atas, daftar pengguna, peta
Leaflet/OpenStreetMap, dan ekspor CSV.

Dashboard web mengambil data lewat `fetch()` ke endpoint `/api/admin/...`
memakai token **Laravel Sanctum** sesi login — endpoint yang sama yang
dipakai aplikasi HP. Aset CSS/JS statis di `public/css` dan `public/js`,
jadi **tidak perlu `npm install` / Vite build** untuk menjalankannya.

## Syarat

- PHP **8.2+** (dengan ekstensi bawaan: mbstring, xml, curl, zip, sqlite3, bcmath, intl)
- Composer 2
- Internet untuk `composer install` pertama kali, dan untuk tile peta OpenStreetMap

## Cara menjalankan di Windows (PowerShell)

Ekstrak ZIP, lalu di dalam folder proyek jalankan di **PowerShell**:

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Lalu buka <http://127.0.0.1:8000> di browser.

Catatan: database bawaan **SQLite** (`database/database.sqlite` dibuat
otomatis saat migrasi). Tidak perlu MySQL untuk mencoba.

## Akun contoh (dari seeder)

| Role | Email | Kata sandi |
|---|---|---|
| Admin | `admin@kayuh.id` | `password` |
| Pengguna contoh | `pengguna1@contoh.kayuh.id` s.d. `pengguna18@contoh.kayuh.id` | `password` |

> ⚠️ **WAJIB diganti** sebelum dipakai sungguhan. Data 18 pengguna dan
> ±190 aktivitas Padang dari seeder adalah **data contoh pratinjau**,
> bukan data pengguna asli. Hapus dengan `php artisan migrate:fresh`
> (tanpa `--seed`) bila ingin mulai dari kosong, lalu buat admin sendiri.

Ganti kata sandi admin contoh:

```powershell
php artisan tinker
```

```php
$u = App\Models\User::where('email', 'admin@kayuh.id')->first();
$u->password = 'kata-sandi-baru-yang-kuat';
$u->save();
```

## Endpoint API

Base URL lokal: `http://127.0.0.1:8000/api`
Autentikasi: header `Authorization: Bearer <token>` (Laravel Sanctum).

| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/api/auth/register` | Daftar, balasan berisi `token` |
| POST | `/api/auth/login` | Masuk, balasan berisi `token` |
| POST | `/api/auth/logout` | Keluar, token dicabut |
| GET | `/api/auth/me` | Profil pemilik token |
| GET | `/api/activities` | Aktivitas milik sendiri (aplikasi HP) |
| POST | `/api/activities` | Catat aktivitas dari HP, termasuk `route_points` `[[lat,lng],…]` |
| GET | `/api/admin/summary` | Rekap kartu + grafik + sebaran mode + teraktif (admin) |
| GET | `/api/admin/activities` | Tabel semua aktivitas (admin): `?range=week\|month\|year&mode=sepeda&search=&sort=latest\|oldest\|distance\|calories\|duration&page=1&per_page=15` |
| GET | `/api/admin/activities/{id}` | Detail aktivitas + rute (admin) |
| GET | `/api/admin/users` | Pengguna + rekap per pengguna (admin) |
| GET | `/api/admin/activities/export.csv` | Ekspor CSV sesuai filter (admin) |

Mode aktivitas: `sepeda`, `lari`, `jalan`, `motor`, `mobil`.

### Contoh dari aplikasi Flutter

```dart
// 1. Login, simpan token
final res = await http.post(
  Uri.parse('http://10.0.2.2:8000/api/auth/login'), // emulator Android -> laptop
  headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
  body: jsonEncode({'email': email, 'password': password, 'device_name': 'kayuh-android'}),
);
final token = jsonDecode(res.body)['token'];

// 2. Kirim aktivitas selesai rekam
await http.post(
  Uri.parse('http://10.0.2.2:8000/api/activities'),
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'Authorization': 'Bearer $token',
  },
  body: jsonEncode({
    'title': 'Bersepeda Pagi',
    'mode': 'sepeda',
    'distance_km': 22.61,
    'duration_seconds': 6480,
    'calories': 1218,
    'elevation_gain_m': 67,
    'max_elevation_m': 14,
    'route_points': [[-0.9492, 100.3543], [-0.94, 100.36]],
    'started_at': '2026-12-24 06:00:00',
  }),
);
```

Di HP asli (satu Wi-Fi dengan laptop), ganti `10.0.2.2` dengan IP laptop,
mis. `http://192.168.1.10:8000`, dan jalankan server dengan
`php artisan serve --host=0.0.0.0`.

## Struktur penting

- `routes/api.php` — endpoint API (Sanctum + middleware `admin`)
- `routes/web.php` — splash+login, register, dashboard admin
- `app/Http/Controllers/Api/` — Auth, Activity, Admin (rekap)
- `app/Models/Activity.php`, `app/Models/User.php` (kolom `role`: admin/user)
- `database/seeders/DatabaseSeeder.php` — admin + data contoh Padang
- `resources/views/` — Blade login/register/dashboard
- `public/js/splash.js` — animasi loading KAYUAH
- `public/js/dashboard.js` — dashboard mengambil data dari API
- `public/css/kayuh.css` — gaya putih + oranye tanda `#D94F1E`

## Pengujian

```powershell
php artisan test
```

Test mencakup register → catat aktivitas → daftar aktivitas, rekap admin
(pengguna biasa ditolak 403, tanpa token 401), dan halaman login/dashboard.

## Batasan jujur

- Login Google dan pengiriman email lupa kata sandi **belum aktif**
  (tombol/halaman UI saja, berlabel jelas).
- Peta butuh internet (tile OpenStreetMap via Leaflet CDN).
- Ini backend + website admin; aplikasi HP Flutter tetap proyek terpisah
  yang tinggal diarahkan ke API ini.
# kayuah-website
