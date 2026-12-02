<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()->transactions()->with('category');

        if ($request->filled('type')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('type', $request->input('type'));
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('from')) {
            $query->whereDate('transaction_date', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('transaction_date', '<=', $request->input('to'));
        }

        if ($request->filled('search')) {
            $query->whereRaw('LOWER(description) LIKE ?', ['%'.strtolower($request->input('search')).'%']);
        }

        $transactions = $query->latest('transaction_date')->paginate(15);

        return TransactionResource::collection($transactions);
    }

    public function store(StoreTransactionRequest $request)
    {
        if (! $request->user()->tokenCan('transactions:write')) {
            return response()->json(['message' => 'Este token no tiene permiso de escritura.'], 403);
        }

        $transaction = $request->user()->transactions()->create($request->validated());
        $transaction->load('category');

        return new TransactionResource($transaction);
    }

    public function show(Request $request, Transaction $transaction)
    {
        $this->authorize('view', $transaction);
        $transaction->load('category');

        return new TransactionResource($transaction);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction)
    {
        if (! $request->user()->tokenCan('transactions:write')) {
            return response()->json(['message' => 'Este token no tiene permiso de escritura.'], 403);
        }

        $this->authorize('update', $transaction);

        $transaction->update($request->validated());
        $transaction->load('category');

        return new TransactionResource($transaction);
    }

    public function destroy(Request $request, Transaction $transaction)
    {
        if (! $request->user()->tokenCan('transactions:write')) {
            return response()->json(['message' => 'Este token no tiene permiso de escritura.'], 403);
        }

        $this->authorize('delete', $transaction);

        $transaction->delete();

        return response()->json(null, 204);
    }
}