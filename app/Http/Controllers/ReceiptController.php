<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReceiptRequest;
use App\Http\Requests\UpdateReceiptRequest;
use App\Models\Receipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReceiptController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $receipts = Receipt::paginate(15);

        return response()->json($receipts);
    }

    public function store(StoreReceiptRequest $request): JsonResponse
    {
        $receipt = Receipt::create($request->validated());

        return response()->json($receipt->fresh(), 201);
    }

    public function show(Receipt $receipt): JsonResponse
    {
        return response()->json($receipt);
    }

    public function update(UpdateReceiptRequest $request, Receipt $receipt): JsonResponse
    {
        $receipt->update($request->validated());

        return response()->json($receipt->fresh());
    }

    public function destroy(Receipt $receipt): Response
    {
        $receipt->delete();

        return response()->noContent();
    }
}
