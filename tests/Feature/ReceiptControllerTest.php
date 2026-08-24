<?php

use App\Models\Receipt;
use Illuminate\Support\Facades\Http;

describe('index', function () {
    test('returns paginated list of receipts', function () {
        Receipt::factory()->count(20)->create();

        $response = $this->getJson('/api/receipts');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [['id', 'number', 'issuer_name', 'amount', 'currency', 'status']],
                'current_page',
                'per_page',
                'total',
            ])
            ->assertJsonPath('per_page', 15)
            ->assertJsonPath('total', 20)
            ->assertJsonPath('current_page', 1);
    });

    test('returns empty page when no receipts exist', function () {
        $response = $this->getJson('/api/receipts');

        $response->assertStatus(200)
            ->assertJsonPath('total', 0)
            ->assertJsonPath('data', []);
    });
});

describe('store', function () {
    test('creates a receipt and returns 201', function () {
        $data = Receipt::factory()->make()->toArray();

        $response = $this->postJson('/api/receipts', $data);

        $response->assertStatus(201)
            ->assertJsonPath('number', $data['number'])
            ->assertJsonPath('issuer_name', $data['issuer_name'])
            ->assertJsonPath('amount', $data['amount'])
            ->assertJsonPath('currency', $data['currency']);

        $this->assertDatabaseHas('receipts', ['number' => $data['number']]);
    });

    test('applies default currency and status', function () {
        $data = Receipt::factory()->make(['currency' => 'USD', 'status' => 'issued'])->toArray();

        $response = $this->postJson('/api/receipts', $data);

        $response->assertStatus(201)
            ->assertJsonPath('currency', 'USD')
            ->assertJsonPath('status', 'issued');
    });

    test('validates required fields', function () {
        $response = $this->postJson('/api/receipts', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'number', 'issuer_name', 'recipient_name', 'amount', 'currency', 'issue_date',
            ]);
    });

    test('validates number is unique', function () {
        $existing = Receipt::factory()->create();

        $data = Receipt::factory()->raw(['number' => $existing->number]);

        $response = $this->postJson('/api/receipts', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['number']);
    });

    test('validates amount is greater than zero', function () {
        $data = Receipt::factory()->make(['amount' => 0])->toArray();

        $response = $this->postJson('/api/receipts', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    });

    test('validates amount must be numeric', function () {
        $data = Receipt::factory()->raw(['amount' => 'not-a-number']);

        $response = $this->postJson('/api/receipts', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    });

    test('validates currency is in allowed list', function () {
        $data = Receipt::factory()->make(['currency' => 'XYZ'])->toArray();

        $response = $this->postJson('/api/receipts', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['currency']);
    });

    test('validates issue_date is a valid date', function () {
        $data = Receipt::factory()->raw(['issue_date' => 'not-a-date']);

        $response = $this->postJson('/api/receipts', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['issue_date']);
    });

    test('validates status is in allowed list when provided', function () {
        $data = Receipt::factory()->make(['status' => 'invalid'])->toArray();

        $response = $this->postJson('/api/receipts', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    });

    test('accepts nullable fields as null', function () {
        $data = Receipt::factory()->raw([
            'issuer_tax_id' => null,
            'recipient_tax_id' => null,
            'notes' => null,
        ]);

        $response = $this->postJson('/api/receipts', $data);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'issued');
    });

    test('creates a receipt from a valid order_id', function () {
        Http::fake([
            'localhost:8000/api/orders/5' => Http::response([
                'id' => 5,
                'customer_name' => 'Jane Doe',
                'customer_email' => 'jane@example.com',
                'status' => 'completed',
                'total' => '150.00',
                'notes' => 'Express shipping',
            ], 200),
        ]);

        $response = $this->postJson('/api/receipts', ['order_id' => 5]);

        $response->assertStatus(201)
            ->assertJsonPath('order_id', 5)
            ->assertJsonPath('issuer_name', 'Orders System')
            ->assertJsonPath('recipient_name', 'Jane Doe')
            ->assertJsonPath('amount', '150.00')
            ->assertJsonPath('currency', 'USD')
            ->assertJsonPath('status', 'issued')
            ->assertJsonPath('notes', 'Express shipping');

        $this->assertStringStartsWith('REC-5-', $response->json('number'));
        $this->assertDatabaseHas('receipts', ['order_id' => 5]);
    });

    test('uses placeholder notes when order has no notes', function () {
        Http::fake([
            'localhost:8000/api/orders/3' => Http::response([
                'id' => 3,
                'customer_name' => 'John Smith',
                'customer_email' => null,
                'status' => 'pending',
                'total' => '99.99',
                'notes' => null,
            ], 200),
        ]);

        $response = $this->postJson('/api/receipts', ['order_id' => 3]);

        $response->assertStatus(201)
            ->assertJsonPath('notes', 'Generated from order #3');
    });

    test('returns 422 when order_id does not exist', function () {
        Http::fake([
            'localhost:8000/api/orders/999' => Http::response([], 404),
        ]);

        $response = $this->postJson('/api/receipts', ['order_id' => 999]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['order_id']);
    });

    test('returns 502 when orders API is unreachable', function () {
        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('Connection refused');
        });

        $response = $this->postJson('/api/receipts', ['order_id' => 1]);

        $response->assertStatus(502)
            ->assertJsonPath('message', 'Orders API is unavailable.');
    });

    test('returns 502 when orders API returns 500', function () {
        Http::fake([
            'localhost:8000/api/orders/1' => Http::response([], 500),
        ]);

        $response = $this->postJson('/api/receipts', ['order_id' => 1]);

        $response->assertStatus(502)
            ->assertJsonPath('message', 'Orders API is unavailable.');
    });

    test('returns 422 when order has null customer_name', function () {
        Http::fake([
            'localhost:8000/api/orders/7' => Http::response([
                'id' => 7,
                'customer_name' => null,
                'total' => '150.00',
            ], 200),
        ]);

        $response = $this->postJson('/api/receipts', ['order_id' => 7]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['order_id'])
            ->assertJsonPath('errors.order_id.0', 'Order #7 has no customer name.');
    });

    test('returns 422 when order has null total', function () {
        Http::fake([
            'localhost:8000/api/orders/8' => Http::response([
                'id' => 8,
                'customer_name' => 'Jane Doe',
                'total' => null,
            ], 200),
        ]);

        $response = $this->postJson('/api/receipts', ['order_id' => 8]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['order_id'])
            ->assertJsonPath('errors.order_id.0', 'Order #8 has no total.');
    });

    test('returns 422 when order has negative total', function () {
        Http::fake([
            'localhost:8000/api/orders/9' => Http::response([
                'id' => 9,
                'customer_name' => 'Jane Doe',
                'total' => '-10.00',
            ], 200),
        ]);

        $response = $this->postJson('/api/receipts', ['order_id' => 9]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['order_id'])
            ->assertJsonPath('errors.order_id.0', 'Order #9 has an invalid total.');
    });

    test('returns 422 when order has zero total', function () {
        Http::fake([
            'localhost:8000/api/orders/10' => Http::response([
                'id' => 10,
                'customer_name' => 'Jane Doe',
                'total' => '0.00',
            ], 200),
        ]);

        $response = $this->postJson('/api/receipts', ['order_id' => 10]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['order_id'])
            ->assertJsonPath('errors.order_id.0', 'Order #10 has an invalid total.');
    });

    test('returns 422 when order total is non-numeric string', function () {
        Http::fake([
            'localhost:8000/api/orders/12' => Http::response([
                'id' => 12,
                'customer_name' => 'Jane Doe',
                'total' => 'N/A',
            ], 200),
        ]);

        $response = $this->postJson('/api/receipts', ['order_id' => 12]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['order_id'])
            ->assertJsonPath('errors.order_id.0', 'Order #12 has an invalid total.');
    });

    test('two receipts from same order_id have distinct numbers', function () {
        Http::fake([
            'localhost:8000/api/orders/13' => Http::response([
                'id' => 13,
                'customer_name' => 'Jane Doe',
                'total' => '150.00',
            ], 200),
        ]);

        $first = $this->postJson('/api/receipts', ['order_id' => 13]);
        $second = $this->postJson('/api/receipts', ['order_id' => 13]);

        $first->assertStatus(201);
        $second->assertStatus(201);
        $this->assertNotEquals($first->json('number'), $second->json('number'));
    });

    test('respects user-provided amount over order total', function () {
        Http::fake([
            'localhost:8000/api/orders/11' => Http::response([
                'id' => 11,
                'customer_name' => 'Jane Doe',
                'total' => '150.00',
            ], 200),
        ]);

        $response = $this->postJson('/api/receipts', [
            'order_id' => 11,
            'amount' => '200.00',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('amount', '200.00')
            ->assertJsonPath('recipient_name', 'Jane Doe');
    });

    test('creates receipt without order_id uses current behavior', function () {
        $data = Receipt::factory()->make(['order_id' => null])->toArray();

        $response = $this->postJson('/api/receipts', $data);

        $response->assertStatus(201)
            ->assertJsonPath('number', $data['number']);
    });
});

describe('show', function () {
    test('returns a single receipt', function () {
        $receipt = Receipt::factory()->create();

        $response = $this->getJson("/api/receipts/{$receipt->id}");

        $response->assertStatus(200)
            ->assertJsonPath('id', $receipt->id)
            ->assertJsonPath('number', $receipt->number);
    });

    test('returns 404 for non-existent receipt', function () {
        $response = $this->getJson('/api/receipts/999');

        $response->assertStatus(404);
    });
});

describe('update', function () {
    test('updates a receipt and returns fresh model', function () {
        $receipt = Receipt::factory()->create();
        $newName = 'Updated Issuer Name';

        $response = $this->putJson("/api/receipts/{$receipt->id}", [
            'number' => $receipt->number,
            'issuer_name' => $newName,
            'recipient_name' => $receipt->recipient_name,
            'amount' => $receipt->amount,
            'currency' => $receipt->currency,
            'issue_date' => $receipt->issue_date->format('Y-m-d'),
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('issuer_name', $newName);

        $this->assertDatabaseHas('receipts', [
            'id' => $receipt->id,
            'issuer_name' => $newName,
        ]);
    });

    test('validates required fields on update', function () {
        $receipt = Receipt::factory()->create();

        $response = $this->putJson("/api/receipts/{$receipt->id}", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'number', 'issuer_name', 'recipient_name', 'amount', 'currency', 'issue_date',
            ]);
    });

    test('ignores unique rule for current receipt on update', function () {
        $receipt = Receipt::factory()->create();

        $data = array_merge(Receipt::factory()->make()->toArray(), [
            'number' => $receipt->number,
            'issue_date' => $receipt->issue_date->format('Y-m-d'),
        ]);

        $response = $this->putJson("/api/receipts/{$receipt->id}", $data);

        $response->assertStatus(200)
            ->assertJsonPath('number', $receipt->number);
    });

    test('rejects duplicate number from another receipt on update', function () {
        $receiptA = Receipt::factory()->create();
        $receiptB = Receipt::factory()->create();

        $data = array_merge(Receipt::factory()->make()->toArray(), [
            'number' => $receiptB->number,
            'issue_date' => $receiptA->issue_date->format('Y-m-d'),
        ]);

        $response = $this->putJson("/api/receipts/{$receiptA->id}", $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['number']);
    });

    test('returns 404 for non-existent receipt on update', function () {
        $data = Receipt::factory()->make()->toArray();

        $response = $this->putJson('/api/receipts/999', $data);

        $response->assertStatus(404);
    });
});

describe('destroy', function () {
    test('deletes a receipt and returns 204', function () {
        $receipt = Receipt::factory()->create();

        $response = $this->deleteJson("/api/receipts/{$receipt->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('receipts', ['id' => $receipt->id]);
    });

    test('returns 404 for non-existent receipt on destroy', function () {
        $response = $this->deleteJson('/api/receipts/999');

        $response->assertStatus(404);
    });
});
