<?php

namespace App\Http\Controllers;

use App\Models\Income;
use Illuminate\Http\Request;

class IncomeController extends Controller
{
    public function index(Request $request)
    {
        $query = Income::with('payment');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('description', 'like', '%' . $request->search . '%')
                    ->orWhere('reference', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('month')) {
            $query->whereMonth('date', $request->month);
        }

        if ($request->filled('year')) {
            $query->whereYear('date', $request->year);
        }

        $incomes = $query->latest()->paginate(10)->withQueryString();
        $total = $incomes->sum('amount');

        return view('incomes.index', compact('incomes', 'total'));
    }

    public function create()
    {
        return view('incomes.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'category' => 'required|in:rent,deposit,late_fee,laundry,parking,other',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'reference' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        Income::create($request->only([
            'category', 'date', 'amount', 'description', 'reference', 'notes'
        ]));

        return redirect()->route('incomes.index')->with('success', 'Pemasukan berhasil dicatat.');
    }

    public function show(string $id)
    {
        $income = Income::with('payment')->findOrFail($id);
        return view('incomes.show', compact('income'));
    }
}