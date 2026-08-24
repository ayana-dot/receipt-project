<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReceiptRequest;
use App\Http\Requests\UpdateReceiptRequest;
use App\Http\Resources\ReceiptResource;
use App\Models\Receipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReceiptController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Receipt::query()
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->input('customer_name'), function ($q, $name) {
                $escaped = str_replace(['%', '_'], ['\%', '\_'], $name);
                $q->where('customer_name', 'like', "%{$escaped}%");
            });

        return ReceiptResource::collection($query->paginate(15));
    }

    public function store(StoreReceiptRequest $request): JsonResponse
    {
        $receipt = Receipt::create($request->validated());

        return (new ReceiptResource($receipt))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Receipt $receipt): ReceiptResource
    {
        return new ReceiptResource($receipt);
    }

    public function update(UpdateReceiptRequest $request, Receipt $receipt): ReceiptResource
    {
        $receipt->update($request->validated());

        return new ReceiptResource($receipt);
    }

    public function destroy(Receipt $receipt): Response
    {
        $receipt->delete();

        return response()->noContent();
    }
}
