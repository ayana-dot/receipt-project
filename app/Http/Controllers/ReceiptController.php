<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReceiptRequest;
use App\Http\Requests\UpdateReceiptRequest;
use App\Models\Receipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ReceiptController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $receipts = Receipt::paginate(15);

        return response()->json($receipts);
    }

    public function store(StoreReceiptRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (isset($data['order_id'])) {
            $result = $this->processOrder($data);

            if ($result instanceof JsonResponse) {
                return $result;
            }

            $data = $result;
        }

        $receipt = Receipt::create($data);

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

    private function processOrder(array $data): JsonResponse|array
    {
        $orderData = $this->fetchOrder($data['order_id']);

        if ($orderData === null) {
            return $this->orderNotFoundResponse($data['order_id']);
        }

        if (!is_array($orderData)) {
            return response()->json(['message' => 'Orders API is unavailable.'], 502);
        }

        $error = $this->validateOrderData($data['order_id'], $orderData);

        if ($error !== null) {
            return $error;
        }

        return $this->mergeOrderData($data, $orderData);
    }

    private function fetchOrder(int $orderId): array|null|false
    {
        $url = config('services.orders_api.url') . "/api/orders/{$orderId}";

        try {
            $response = Http::timeout(5)->get($url);
        } catch (\Throwable) {
            return false;
        }

        return $this->parseOrderResponse($response);
    }

    private function parseOrderResponse($response): array|null|false
    {
        if ($response->status() === 404) {
            return null;
        }

        if (!$response->ok()) {
            return false;
        }

        return $response->json();
    }

    private function validateOrderData(int $orderId, array $order): ?JsonResponse
    {
        if (($order['customer_name'] ?? null) === null) {
            return $this->orderValidationError(
                $orderId,
                "Order #{$orderId} has no customer name."
            );
        }

        $total = $order['total'] ?? null;

        if ($total === null) {
            return $this->orderValidationError(
                $orderId,
                "Order #{$orderId} has no total."
            );
        }

        if (!is_numeric($total) || floatval($total) <= 0) {
            return $this->orderValidationError(
                $orderId,
                "Order #{$orderId} has an invalid total."
            );
        }

        return null;
    }

    private function mergeOrderData(array $data, array $order): array
    {
        return array_merge($this->orderDefaults($data['order_id'], $order), $data);
    }

    private function orderDefaults(int $orderId, array $order): array
    {
        return [
            'number' => 'REC-' . $orderId . '-' . now()->format('YmdHis') . '-' . Str::random(6),
            'issuer_name' => 'Orders System',
            'issuer_tax_id' => null,
            'recipient_name' => $order['customer_name'],
            'recipient_tax_id' => null,
            'amount' => $order['total'],
            'currency' => 'USD',
            'issue_date' => now()->toDateString(),
            'notes' => $order['notes'] ?? "Generated from order #{$orderId}",
            'status' => 'issued',
        ];
    }

    private function orderNotFoundResponse(int $orderId): JsonResponse
    {
        return $this->orderValidationError($orderId, "Order #{$orderId} was not found.");
    }

    private function orderValidationError(int $orderId, string $message): JsonResponse
    {
        return response()->json([
            'message' => 'The given data was invalid.',
            'errors' => ['order_id' => [$message]],
        ], 422);
    }
}
