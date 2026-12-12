<?php

namespace App\Http\Controllers;

use App\Models\NotifikasiWhatsapp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiWhatsappController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:menunggu,sudah_dibuka,diabaikan'],
            'jenis' => ['nullable', 'in:'.implode(',', array_keys(NotifikasiWhatsapp::JENIS))],
        ]);

        $notifikasi = NotifikasiWhatsapp::with(['penyewaan', 'pelanggan', 'pembuka'])
            ->when($data['status'] ?? null,
                fn ($q, $status) => $q->where('status', $status))
            ->when($data['jenis'] ?? null,
                fn ($q, $jenis) => $q->where('jenis', $jenis))
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.notifikasi-whatsapp.index', [
            'notifikasi' => $notifikasi,
            'filterStatus' => $data['status'] ?? null,
            'filterJenis' => $data['jenis'] ?? null,
            'daftarJenis' => NotifikasiWhatsapp::JENIS,
            'daftarStatus' => NotifikasiWhatsapp::STATUS,
            'jumlahMenunggu' => NotifikasiWhatsapp::where('status', 'menunggu')->count(),
        ]);
    }

    /**
     * Catat dibuka lalu arahkan ke WhatsApp. Pesan baru terkirim
     * setelah staf menekan kirim di WhatsApp.
     */
    public function buka(Request $request, NotifikasiWhatsapp $notifikasi): RedirectResponse
    {
        if ($notifikasi->status === 'menunggu') {
            $notifikasi->update([
                'status' => 'sudah_dibuka',
                'dibuka_oleh' => $request->user()->id,
                'dibuka_pada' => now(),
            ]);
        }

        return redirect()->away($notifikasi->tautanWa());
    }

    public function abaikan(NotifikasiWhatsapp $notifikasi): RedirectResponse
    {
        if ($notifikasi->status === 'menunggu') {
            $notifikasi->update(['status' => 'diabaikan']);
        }

        return back()->with('success', 'Notifikasi WhatsApp diabaikan.');
    }
}
