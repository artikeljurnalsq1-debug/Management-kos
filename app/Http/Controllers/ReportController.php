<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Income;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function roomsReport()
    {
        $rooms = Room::withCount('rentals')->get();
        $totalRooms = $rooms->count();
        $availableRooms = $rooms->where('status', 'available')->count();
        $occupiedRooms = $rooms->where('status', 'occupied')->count();
        $maintenanceRooms = $rooms->where('status', 'maintenance')->count();
        $inactiveRooms = $rooms->where('status', 'inactive')->count();
        $occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 2) : 0;

        return view('reports.rooms', compact(
            'rooms', 'totalRooms', 'availableRooms', 'occupiedRooms',
            'maintenanceRooms', 'inactiveRooms', 'occupancyRate'
        ));
    }

    public function tenantsReport(Request $request)
    {
        $query = Tenant::query();

        $totalTenants = Tenant::count();
        $activeTenants = Tenant::where('status', 'active')->count();
        $inactiveTenants = Tenant::where('status', 'inactive')->count();

        $start = null;
        $end = null;

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start = $request->start_date;
            $end = $request->end_date;
            $query->whereBetween('created_at', [$start, $end]);
        }

        $newTenants = $query->count();
        $tenantsQuery = clone $query;
        $tenants = $tenantsQuery->withCount('rentals')->orderBy('name')->paginate(10)->withQueryString();

        return view('reports.tenants', compact(
            'tenants', 'totalTenants', 'activeTenants', 'inactiveTenants',
            'newTenants', 'start', 'end'
        ));
    }

    public function paymentsReport(Request $request)
    {
        $query = Payment::with(['tenant', 'invoice']);

        $this->applyDateFilter($query, $request, 'payment_date');

        $payments = $query->latest()->paginate(10)->withQueryString();
        $totalPayments = $payments->sum('amount');
        $verifiedPayments = $payments->where('status', 'verified')->sum('amount');

        $verifiedCount = Payment::count();
        $pendingCount = Payment::where('status', 'pending')->count();
        $rejectedCount = Payment::where('status', 'rejected')->count();

        $paidInvoices = Invoice::where('status', 'paid')->count();
        $unpaidInvoices = Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->count();
        $overdueInvoices = Invoice::where('status', 'overdue')->count();

        return view('reports.payments', compact(
            'payments', 'totalPayments', 'verifiedPayments',
            'verifiedCount', 'pendingCount', 'rejectedCount',
            'paidInvoices', 'unpaidInvoices', 'overdueInvoices'
        ))->with('start', $request->start_date ?? null)->with('end', $request->end_date ?? null);
    }

    public function financeReport(Request $request)
    {
        $incomeQuery = Income::query();
        $expenseQuery = Expense::query();

        $this->applyDateFilter($incomeQuery, $request, 'date');
        $this->applyDateFilter($expenseQuery, $request, 'date');

        $incomes = $incomeQuery->latest()->get();
        $expenses = $expenseQuery->latest()->get();

        $totalIncome = $incomes->sum('amount');
        $totalExpense = $expenses->sum('amount');
        $netIncome = $totalIncome - $totalExpense;

        $incomeByCategory = Income::query();
        $expenseByCategory = Expense::query();
        $this->applyDateFilter($incomeByCategory, $request, 'date');
        $this->applyDateFilter($expenseByCategory, $request, 'date');

        $incomeByCategory = $incomeByCategory->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')->pluck('total', 'category')->toArray();
        $expenseByCategory = $expenseByCategory->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')->pluck('total', 'category')->toArray();

        $start = $request->start_date ?? null;
        $end = $request->end_date ?? null;

        return view('reports.finance', compact(
            'incomes', 'expenses', 'totalIncome', 'totalExpense', 'netIncome',
            'incomeByCategory', 'expenseByCategory', 'start', 'end'
        ));
    }

    private function applyDateFilter($query, Request $request, string $column): void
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