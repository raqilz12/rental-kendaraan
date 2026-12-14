<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat pengembalian dibuat tiap pagi; staf yang membuka
// WhatsApp dan menekan kirim dari menu Notifikasi WhatsApp.
Schedule::command('rentalku:notifikasi-pengingat-pengembalian')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta');

