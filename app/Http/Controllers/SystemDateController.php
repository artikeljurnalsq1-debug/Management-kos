<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\SystemDate;
use Illuminate\Http\Request;

/**
 * Menu "Tanggal Sistem" (uji coba) — mengubah tanggal yang dipakai seluruh
 * aplikasi sehingga alur jatuh tempo pembayaran bisa diuji tanpa menunggu
 * waktu nyata. Tersedia untuk semua role.
 */
class SystemDateController extends Controller
{
    public function edit()
    {
        $pastDue = Invoice::withoutGlobalScope('belongs_to_kos')
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('due_date', '<', now()->toDateString())
            ->count();

        return view('settings.system-date', [
            'simulated' => SystemDate::simulated(),
            'systemNow' => SystemDate::now(),
            'realNow' => SystemDate::realNow(),
            'pastDue' => $pastDue,
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'date' => [
                'nullable', 'date', 'required_without:preset',
                'after_or_equal:2020-01-01', 'before_or_equal:2035-12-31',
            ],
            'preset' => ['nullable', 'required_without:date', 'integer', 'in:-7,-1,1,7,14,30,90'],
        ], [
            'date.after_or_equal' => 'Tanggal uji coba minimal 01 Januari 2020.',
            'date.before_or_equal' => 'Tanggal uji coba maksimal 31 Desember 2035.',
        ]);

        $date = $request->filled('preset')
            ? SystemDate::now()->startOfDay()->addDays((int) $request->preset)->toDateString()
            : $request->date;

        SystemDate::set($date);

        // Sinkronkan status jatuh tempo sesuai tanggal baru (maju: jadi overdue,
        // mundur: kembali ke belum bayar bila belum ada pembayaran terverifikasi).
        $sync = Invoice::syncOverdueStatus();

        $message = "Tanggal sistem diatur ke {$date}.";
        if ($sync['overdue'] > 0) {
            $message .= " {$sync['overdue']} tagihan melewati jatuh tempo.";
        }
        if ($sync['reverted'] > 0) {
            $message .= " {$sync['reverted']} tagihan kembali ke belum bayar.";
        }

        return redirect()->route('system-date.edit')->with('success', $message);
    }

    public function destroy()
    {
        SystemDate::set(null);

        $sync = Invoice::syncOverdueStatus();

        $message = 'Tanggal sistem dikembalikan ke waktu nyata.';
        if ($sync['overdue'] > 0) {
            $message .= " {$sync['overdue']} tagihan melewati jatuh tempo.";
        }
        if ($sync['reverted'] > 0) {
            $message .= " {$sync['reverted']} tagihan kembali ke belum bayar.";
        }

        return redirect()->route('system-date.edit')->with('success', $message);
    }
}
