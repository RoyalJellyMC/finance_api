<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // GET /api/dashboard
    public function index(Request $request)
    {
        $user = $request->user();

        // Ambil bulan & tahun skrg kalau ga ada filter
        $month = $request->get('month', now()->month);
        $year  = $request->get('year', now()->year);

        $transactions = $user->transactions()
                             ->whereMonth('transaction_date', $month)
                             ->whereYear('transaction_date', $year)
                             ->with('category')
                             ->get();

        $totalIncome  = $transactions->where('type', 'income')->sum('amount');
        $totalExpense = $transactions->where('type', 'expense')->sum('amount');
        $balance      = $totalIncome - $totalExpense;

        // Transaksi new (5 data)
        $recentTransactions = $user->transactions()
                                   ->with('category')
                                   ->latest('transaction_date')
                                   ->take(5)
                                   ->get();

        // Pengeluaran per kategori
        $expenseByCategory = $user->transactions()
                                  ->where('type', 'expense')
                                  ->whereMonth('transaction_date', $month)
                                  ->whereYear('transaction_date', $year)
                                  ->with('category')
                                  ->get()
                                  ->groupBy('category.name')
                                  ->map(fn($items) => $items->sum('amount'));

        return response()->json([
            'success' => true,
            'data'    => [
                'period' => [
                    'month' => (int) $month,
                    'year'  => (int) $year,
                ],
                'summary' => [
                    'total_income'  => (float) $totalIncome,
                    'total_expense' => (float) $totalExpense,
                    'balance'       => (float) $balance,
                ],
                'expense_by_category' => $expenseByCategory,
                'recent_transactions' => $recentTransactions->map(fn($t) => [
                    'id'               => $t->id,
                    'title'            => $t->title,
                    'amount'           => (float) $t->amount,
                    'type'             => $t->type,
                    'transaction_date' => $t->transaction_date->toDateString(),
                    'category'         => $t->category->name,
                ]),
            ],
        ]);
    }
}