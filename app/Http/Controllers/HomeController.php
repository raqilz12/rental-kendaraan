<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Homepage publik RENTALKU.
     *
     * Pengguna yang sudah login diarahkan ke dashboard sesuai role
     * (perilaku lama dipertahankan), sedangkan tamu melihat homepage
     * beserta katalog kendaraan yang tersedia.
     */
    public function index(): View|RedirectResponse
    {
        if (auth()->check()) {
            return match (auth()->user()->role) {
                'admin' => redirect()->route('admin.dashboard'),
                'petugas' => redirect()->route('petugas.dashboard'),
                'customer' => redirect()->route('customer.dashboard'),
                default => abort(403),
            };
        }

        $kendaraans = Kendaraan::where('status', 'tersedia')
            ->latest()
            ->take(9)
            ->get();

        return view('welcome', compact('kendaraans'));
    }
}
