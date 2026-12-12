<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function dashboard()
    {
        $kendaraans = Kendaraan::where('status', 'tersedia')
            ->latest()
            ->get();

        return view('customer.dashboard', compact('kendaraans'));
    }
}
