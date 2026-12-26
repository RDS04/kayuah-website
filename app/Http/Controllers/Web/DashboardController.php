<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Dashboard admin desktop; data dimuat JavaScript dari /api/admin/... */
    public function index(Request $request): View
    {
        return view('dashboard.index', [
            'apiToken' => $request->session()->get('api_token', ''),
        ]);
    }

    /** Halaman sederhana untuk pengguna biasa yang login lewat web. */
    public function home(Request $request): View
    {
        return view('dashboard.home', [
            'apiToken' => $request->session()->get('api_token', ''),
        ]);
    }
}
