<?php

namespace App\Http\Controllers;

use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    // GET /api/transactions
    public function index(Request $request)
    {
        $query = $request->user()->transactions()->with('category');

        // Filter opsional by type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Filter opsional by bulan
        if ($request->has('month') && $request->has('year')) {
            $query->whereMonth('transaction_date', $request->month)
                  ->whereYear('transaction_date', $request->year);
        }

        $transactions = $query->latest('transaction_date')->get();

        return response()->json([
            'success' => true,
            'data'    => TransactionResource::collection($transactions),
        ]);
    }

    // POST /api/transactions
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id'      => 'required|exists:categories,id',
            'title'            => 'required|string|max:255',
            'amount'           => 'required|numeric|min:0',
            'type'             => 'required|in:income,expense',
            'transaction_date' => 'required|date',
            'note'             => 'nullable|string|max:1000',
        ]);

        // Validate user login
        $request->user()->categories()->findOrFail($validated['category_id']);

        $validated['user_id'] = $request->user()->id;
        $transaction = Transaction::create($validated);
        $transaction->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil ditambahkan',
            'data'    => new TransactionResource($transaction),
        ], 201);
    }

    // GET /api/transactions/{id}
    public function show(Request $request, $id)
    {
        $transaction = $request->user()->transactions()
                                ->with('category')
                                ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => new TransactionResource($transaction),
        ]);
    }

    // PUT /api/transactions/{id}
    public function update(Request $request, $id)
    {
        $transaction = $request->user()->transactions()->findOrFail($id);

        $validated = $request->validate([
            'category_id'      => 'sometimes|required|exists:categories,id',
            'title'            => 'sometimes|required|string|max:255',
            'amount'           => 'sometimes|required|numeric|min:0',
            'type'             => 'sometimes|required|in:income,expense',
            'transaction_date' => 'sometimes|required|date',
            'note'             => 'nullable|string|max:1000',
        ]);

        $transaction->update($validated);
        $transaction->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil diperbarui',
            'data'    => new TransactionResource($transaction),
        ]);
    }

    // DELETE /api/transactions/{id}
    public function destroy(Request $request, $id)
    {
        $transaction = $request->user()->transactions()->findOrFail($id);
        $transaction->delete();

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil dihapus',
        ]);
    }
}