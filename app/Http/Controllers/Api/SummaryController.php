<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SummaryController extends Controller
{
    public function __invoke(Request $request)
    {
        $query = $request->user()->transactions()->with('category');

        if ($request->filled('from')) {
            $query->whereDate('transaction_date', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('transaction_date', '<=', $request->input('to'));
        }

        $transactions = $query->get();

        $income = $transactions
            ->filter(fn ($t) => $t->category->type === 'ingreso')
            ->sum('amount');

        $expenses = $transactions
            ->filter(fn ($t) => $t->category->type === 'egreso')
            ->sum('amount');

        return response()->json([
            'income' => round((float) $income, 2),
            'expenses' => round((float) $expenses, 2),
            'balance' => round((float) ($income - $expenses), 2),
        ]);
    }
}