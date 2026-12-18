<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Income;
use App\Models\Room;
use App\Models\Tenant;
use App\Support\KosContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class FinanceAnalysisController extends Controller
{
    public const INCOME_LABELS = [
        'rent' => 'Pendapatan Hasil Kos (Sewa)',
        'deposit' => 'Deposit',
        'late_fee' => 'Denda Keterlambatan',
        'laundry' => 'Laundry',
        'parking' => 'Parkir',
        'other' => 'Pemasukan Lainnya',
    ];

    public const EXPENSE_LABELS = [
        'maintenance' => 'Perawatan Kos',
        'cleaning' => 'Jasa Bersih Kos',
        'electricity' => 'Listrik',
        'water' => 'Air',
        'internet' => 'Internet',
        'salary' => 'Gaji Petugas',
        'security' => 'Keamanan',
        'tax' => 'Pajak',
        'equipment' => 'Peralatan',
        'other' => 'Lain-lain',
    ];

    public function index(Request $request)
    {
        $incomeQuery = Income::query();
        $expenseQuery = Expense::query();
        $this->applyFilter($incomeQuery, $request, 'date');
        $this->applyFilter($expenseQuery, $request, 'date');

        $incomes = $incomeQuery->get();
        $expenses = $expenseQuery->get();

        $totalIncome = (float) $incomes->sum('amount');
        $totalExpense = (float) $expenses->sum('amount');
        $netIncome = $totalIncome - $totalExpense;
        $marginPercent = $totalIncome > 0 ? round(($netIncome / $totalIncome) * 100, 1) : 0.0;
        $expenseRatio = $totalIncome > 0 ? round(($totalExpense / $totalIncome) * 100, 1) : 0.0;

        $incomeByCategory = $this->breakdown($incomes, self::INCOME_LABELS, $totalIncome);
        $expenseByCategory = $this->breakdown($expenses, self::EXPENSE_LABELS, $totalExpense);

        $rentIncome = (float) $incomes->where('category', 'rent')->sum('amount');
        $otherIncome = $totalIncome - $rentIncome;
        $rentShare = $totalIncome > 0 ? round(($rentIncome / $totalIncome) * 100, 1) : 0.0;

        $monthsCount = max(1, $incomes->concat($expenses)
            ->map(fn ($row) => $row->date->format('Y-m'))
            ->unique()
            ->count());

        $avgMonthlyIncome = $totalIncome / $monthsCount;
        $avgMonthlyExpense = $totalExpense / $monthsCount;
        $avgMonthlyNet = $avgMonthlyIncome - $avgMonthlyExpense;

        $topExpense = $expenseByCategory->first();

        // Tren 12 bulan terakhir (selalu tanpa filter agar terlihat perkembangan)
        [$monthLabels, $incomeData, $expenseData, $netData] = $this->trend($incomes, $expenses);

        // Okupansi kamar & hunian sebagai penunjang analisis
        $rooms = Room::all();
        $totalRooms = $rooms->count();
        $occupiedRooms = $rooms->where('status', 'occupied')->count();
        $availableRooms = $rooms->where('status', 'available')->count();
        $occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0.0;
        $activeTenants = Tenant::where('status', 'active')->count();

        $insights = $this->insights([
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netIncome' => $netIncome,
            'marginPercent' => $marginPercent,
            'expenseRatio' => $expenseRatio,
            'rentShare' => $rentShare,
            'rentIncome' => $rentIncome,
            'monthsCount' => $monthsCount,
            'topExpense' => $topExpense,
            'avgMonthlyIncome' => $avgMonthlyIncome,
            'avgMonthlyExpense' => $avgMonthlyExpense,
            'avgMonthlyNet' => $avgMonthlyNet,
            'occupancyRate' => $occupancyRate,
            'totalRooms' => $totalRooms,
            'occupiedRooms' => $occupiedRooms,
            'availableRooms' => $availableRooms,
            'activeTenants' => $activeTenants,
            'hasData' => $incomes->isNotEmpty() || $expenses->isNotEmpty(),
        ]);

        $recentIncomes = $incomes->sortByDesc('date')->take(5)->values();
        $recentExpenses = $expenses->sortByDesc('date')->take(5)->values();

        $start = $request->start_date ?? null;
        $end = $request->end_date ?? null;
        $period = $request->period ?? null;
        $month = $request->month ?? null;
        $year = $request->year ?? null;

        return view('finance.analysis', compact(
            'totalIncome', 'totalExpense', 'netIncome', 'marginPercent', 'expenseRatio',
            'incomeByCategory', 'expenseByCategory',
            'rentIncome', 'otherIncome', 'rentShare',
            'avgMonthlyIncome', 'avgMonthlyExpense', 'avgMonthlyNet', 'monthsCount',
            'topExpense', 'monthLabels', 'incomeData', 'expenseData', 'netData',
            'totalRooms', 'occupiedRooms', 'availableRooms', 'occupancyRate', 'activeTenants',
            'insights', 'recentIncomes', 'recentExpenses',
            'start', 'end', 'period', 'month', 'year'
        ))->with('activeKos', KosContext::active());
    }

    /** Rincian per kategori: label, total, jumlah transaksi, persentase. */
    private function breakdown($rows, array $labels, float $total): Collection
    {
        return $rows->groupBy('category')
            ->map(function ($group, $key) use ($labels, $total) {
                $amount = (float) $group->sum('amount');

                return [
                    'key' => $key,
                    'label' => $labels[$key] ?? ucfirst(str_replace('_', ' ', (string) $key)),
                    'total' => $amount,
                    'count' => $group->count(),
                    'percent' => $total > 0 ? round(($amount / $total) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('total')
            ->values();
    }

    /** Seri pemasukan/pengeluaran 12 bulan terakhir. */
    private function trend($incomes, $expenses): array
    {
        $incomeByMonth = $incomes->groupBy(fn ($row) => $row->date->format('Y-m'));
        $expenseByMonth = $expenses->groupBy(fn ($row) => $row->date->format('Y-m'));

        $labels = [];
        $income = [];
        $expense = [];
        $net = [];

        for ($i = 11; $i >= 0; $i--) {
            $key = Carbon::now()->startOfMonth()->subMonths($i)->format('Y-m');
            $inc = (float) ($incomeByMonth->get($key)?->sum('amount') ?? 0);
            $exp = (float) ($expenseByMonth->get($key)?->sum('amount') ?? 0);

            $labels[] = Carbon::createFromFormat('Y-m', $key)->locale('id')->isoFormat('MMM YY');
            $income[] = $inc;
            $expense[] = $exp;
            $net[] = $inc - $exp;
        }

        return [$labels, $income, $expense, $net];
    }

    /** Analisis & rekomendasi otomatis untuk membantu manajemen keuangan owner. */
    private function insights(array $d): array
    {
        if (!$d['hasData']) {
            return [[
                'type' => 'secondary',
                'text' => 'Belum ada data pemasukan maupun pengeluaran pada periode ini. '
                    . 'Catat pemasukan dan pengeluaran terlebih dahulu agar analisis dapat dihitung.',
            ]];
        }

        $list = [];
        $rp = fn (float $v) => 'Rp ' . number_format($v, 0, ',', '.');

        $list[] = [
            'type' => $d['netIncome'] >= 0 ? 'success' : 'danger',
            'text' => sprintf(
                'Posisi keuangan periode ini %s sebesar %s (pemasukan %s - pengeluaran %s).',
                $d['netIncome'] >= 0 ? 'SURPLUS' : 'RUGI',
                $rp(abs($d['netIncome'])),
                $rp($d['totalIncome']),
                $rp($d['totalExpense'])
            ),
        ];

        if ($d['totalIncome'] > 0) {
            $ratioType = $d['expenseRatio'] <= 70 ? 'success' : ($d['expenseRatio'] <= 90 ? 'warning' : 'danger');
            $list[] = [
                'type' => $ratioType,
                'text' => sprintf(
                    'Rasio pengeluaran terhadap pemasukan %.1f%% (margin bersih %.1f%%). %s',
                    $d['expenseRatio'],
                    $d['marginPercent'],
                    $d['expenseRatio'] <= 70
                        ? 'Kondisi sehat - masih ada cadangan laba yang cukup.'
                        : 'Perlu ditekan: idealnya pengeluaran di bawah 70% pemasukan.'
                ),
            ];
        }

        if ($d['topExpense']) {
            $list[] = [
                'type' => 'info',
                'text' => sprintf(
                    'Pengeluaran terbesar: %s %s (%.1f%% dari total pengeluaran, %d transaksi). '
                    . 'Periksa kembali apakah pos ini bisa dioptimalkan.',
                    $d['topExpense']['label'],
                    $rp($d['topExpense']['total']),
                    $d['topExpense']['percent'],
                    $d['topExpense']['count']
                ),
            ];
        }

        if ($d['totalIncome'] > 0) {
            $list[] = [
                'type' => $d['rentShare'] >= 60 ? 'success' : 'warning',
                'text' => sprintf(
                    'Pendapatan hasil kos (sewa kamar) menyumbang %.1f%% dari total pemasukan (%s), sisanya %s dari laundry, denda, deposit, dll.',
                    $d['rentShare'],
                    $rp($d['rentIncome']),
                    $rp($d['totalIncome'] - $d['rentIncome'])
                ),
            ];
        }

        $list[] = [
            'type' => 'secondary',
            'text' => sprintf(
                'Rata-rata per bulan: pemasukan %s, pengeluaran %s, laba bersih %s (dihitung dari %d bulan berdata).',
                $rp($d['avgMonthlyIncome']),
                $rp($d['avgMonthlyExpense']),
                $rp($d['avgMonthlyNet']),
                $d['monthsCount'] ?? 1
            ),
        ];

        if ($d['totalRooms'] > 0) {
            $list[] = [
                'type' => $d['occupancyRate'] >= 70 ? 'success' : 'warning',
                'text' => sprintf(
                    'Okupansi kamar %.1f%% (%d dari %d kamar terisi, %d kosong, %d penyewa aktif). %s',
                    $d['occupancyRate'],
                    $d['occupiedRooms'],
                    $d['totalRooms'],
                    $d['availableRooms'],
                    $d['activeTenants'],
                    $d['occupancyRate'] >= 70
                        ? 'Tingkat hunian baik - jaga pelayanan agar penyewa bertahan.'
                        : 'Masih banyak kamar kosong - pertimbangkan promosi atau penyesuaian tarif untuk menaikkan pemasukan.'
                ),
            ];
        }

        return $list;
    }

    private function applyFilter($query, Request $request, string $column): void
    {
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween($column, [$request->start_date, $request->end_date]);
        } elseif ($request->filled('month') && $request->filled('year')) {
            $query->whereMonth($column, $request->month)->whereYear($column, $request->year);
        } elseif ($request->filled('year')) {
            $query->whereYear($column, $request->year);
        } elseif ($request->filled('period')) {
            match ($request->period) {
                'today' => $query->whereDate($column, today()),
                'week' => $query->whereBetween($column, [now()->startOfWeek(), now()->endOfWeek()]),
                'month' => $query->whereBetween($column, [now()->startOfMonth(), now()->endOfMonth()]),
                'year' => $query->whereYear($column, now()->year),
                default => null,
            };
        }
    }
}
