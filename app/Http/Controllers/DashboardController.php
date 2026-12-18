<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Income;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $rooms = Room::all();
        $totalRooms = $rooms->count();
        $availableRooms = $rooms->where('status', 'available')->count();
        $occupiedRooms = $rooms->where('status', 'occupied')->count();
        $maintenanceRooms = $rooms->where('status', 'maintenance')->count();

        $activeTenants = Tenant::where('status', 'active')->count();
        $newTenants = Tenant::where('created_at', '>=', Carbon::now()->startOfMonth())->count();

        $availableRoomsList = Room::where('status', 'available')->orderBy('room_number')->get();

        // Non-owner (admin penyewa & tenant) hanya melihat statistik ringkas
        if (!in_array(auth()->user()->role, ['owner', 'admin'])) {
            $unpaidCount = 0;

            if (auth()->user()->role === 'tenant') {
                $unpaidCount = Invoice::where('tenant_id', optional(auth()->user()->ownTenantProfile())->id)
                    ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                    ->count();
            }

            return view('dashboard.limited', compact(
                'totalRooms', 'availableRooms', 'occupiedRooms', 'maintenanceRooms',
                'activeTenants', 'newTenants', 'availableRoomsList', 'unpaidCount'
            ));
        }

        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        $monthlyIncome = Income::whereBetween('date', [$monthStart, $monthEnd])->sum('amount');
        $monthlyExpense = Expense::whereBetween('date', [$monthStart, $monthEnd])->sum('amount');
        $netIncome = $monthlyIncome - $monthlyExpense;

        $unpaidInvoices = Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('total_amount');

        $latestPayments = Payment::with(['tenant', 'invoice'])->orderBy('payment_date', 'desc')->limit(5)->get();

        $dueSoon = Invoice::where('status', 'unpaid')
            ->whereBetween('due_date', [Carbon::today(), Carbon::today()->addDays(7)])
            ->count();

        $overdue = Invoice::where('status', 'overdue')->count();

        $incomeYearStart = Carbon::now()->startOfYear();
        $incomeByMonth = Income::where('date', '>=', $incomeYearStart)
            ->get()
            ->groupBy(fn ($row) => $row->date->month)
            ->map(fn ($rows) => $rows->sum('amount'))
            ->toArray();

        $expenseByMonth = Expense::where('date', '>=', $incomeYearStart)
            ->get()
            ->groupBy(fn ($row) => $row->date->month)
            ->map(fn ($rows) => $rows->sum('amount'))
            ->toArray();

        $monthLabels = [];
        $incomeData = [];
        $expenseData = [];
        $netData = [];

        for ($i = 1; $i <= 12; $i++) {
            $monthLabels[] = Carbon::create()->month($i)->format('M');
            $incomeData[] = (float) ($incomeByMonth[$i] ?? 0);
            $expenseData[] = (float) ($expenseByMonth[$i] ?? 0);
            $netData[] = (float) (($incomeByMonth[$i] ?? 0) - ($expenseByMonth[$i] ?? 0));
        }

        $invoiceStatus = Invoice::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 2) : 0;

        $inactiveRooms = $rooms->where('status', 'inactive')->count();
        $pendingPayments = Payment::where('status', 'pending')->count();

        $dueSoonList = Invoice::with('tenant')
            ->where('status', 'unpaid')
            ->whereBetween('due_date', [Carbon::today(), Carbon::today()->addDays(14)])
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        $pendingList = Payment::with('tenant')
            ->where('status', 'pending')
            ->orderBy('payment_date', 'desc')
            ->limit(3)
            ->get();

        $topRooms = Room::where('status', 'occupied')
            ->orderBy('room_number')
            ->limit(5)
            ->get();

        $recentActivities = collect();
        Tenant::latest()->limit(3)->get()->each(function ($t) use ($recentActivities) {
            $recentActivities->push(['icon' => 'bi-person-plus', 'tone' => 'green', 'text' => 'Penghuni baru: ' . $t->name, 'time' => $t->created_at]);
        });
        Invoice::latest()->limit(3)->get()->each(function ($i) use ($recentActivities) {
            $recentActivities->push(['icon' => 'bi-receipt', 'tone' => 'blue', 'text' => 'Tagihan dibuat: ' . $i->invoice_number, 'time' => $i->created_at]);
        });
        Payment::latest()->limit(3)->get()->each(function ($p) use ($recentActivities) {
            $recentActivities->push(['icon' => 'bi-cash-coin', 'tone' => 'cyan', 'text' => 'Pembayaran: ' . ($p->tenant->name ?? '-'), 'time' => $p->created_at]);
        });
        Expense::latest()->limit(2)->get()->each(function ($e) use ($recentActivities) {
            $recentActivities->push(['icon' => 'bi-cart-x', 'tone' => 'orange', 'text' => 'Pengeluaran: ' . ($e->description ?? $e->vendor ?? '-'), 'time' => $e->created_at]);
        });
        $recentActivities = $recentActivities->sortByDesc('time')->take(6)->values();

        $prevMonth = Carbon::now()->subMonthNoOverflow();
        $prevMonthIncome = Income::whereBetween('date', [$prevMonth->copy()->startOfMonth(), $prevMonth->copy()->endOfMonth()])->sum('amount');
        $prevMonthExpense = Expense::whereBetween('date', [$prevMonth->copy()->startOfMonth(), $prevMonth->copy()->endOfMonth()])->sum('amount');
        $incomeTrend = $prevMonthIncome > 0 ? round((($monthlyIncome - $prevMonthIncome) / $prevMonthIncome) * 100) : 0;
        $expenseTrend = $prevMonthExpense > 0 ? round((($monthlyExpense - $prevMonthExpense) / $prevMonthExpense) * 100) : 0;

        $lastMonthTenants = Tenant::whereBetween('created_at', [$prevMonth->copy()->startOfMonth(), $prevMonth->copy()->endOfMonth()])->count();
        $tenantTrend = $lastMonthTenants > 0 ? round((($newTenants - $lastMonthTenants) / $lastMonthTenants) * 100) : 0;

        $statusCounts = [
            'occupied' => $occupiedRooms,
            'available' => $availableRooms,
            'maintenance' => $maintenanceRooms,
            'inactive' => $inactiveRooms,
        ];

        return view('dashboard.index', compact(
            'totalRooms', 'availableRooms', 'occupiedRooms', 'maintenanceRooms', 'inactiveRooms',
            'activeTenants', 'newTenants',
            'monthlyIncome', 'monthlyExpense', 'netIncome', 'unpaidInvoices',
            'latestPayments', 'dueSoon', 'overdue',
            'monthLabels', 'incomeData', 'expenseData', 'netData',
            'invoiceStatus', 'occupancyRate', 'availableRoomsList',
            'pendingPayments', 'dueSoonList', 'pendingList', 'topRooms', 'recentActivities',
            'incomeTrend', 'expenseTrend', 'tenantTrend', 'statusCounts'
        ));
    }
}