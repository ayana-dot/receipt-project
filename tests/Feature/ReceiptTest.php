<?php

use App\Models\Receipt;
use Database\Factories\ReceiptFactory;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

describe('index', function () {
    test('returns paginated list of receipts', function () {
        ReceiptFactory::new()->count(20)->create();

        $response = getJson('/api/receipts');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [['id', 'number', 'customer_name', 'amount', 'status']],
                'meta' => ['current_page', 'per_page', 'total'],
            ])
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 20);
    });

    test('filters receipts by status', function () {
        ReceiptFactory::new()->count(3)->paid()->create();
        ReceiptFactory::new()->count(2)->pending()->create();

        $response = getJson('/api/receipts?status=paid');

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 3);
    });

    test('filters receipts by customer_name', function () {
        ReceiptFactory::new()->create(['customer_name' => 'Juan Perez']);
        ReceiptFactory::new()->create(['customer_name' => 'Maria Lopez']);

        $response = getJson('/api/receipts?customer_name=Juan');

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.customer_name', 'Juan Perez');
    });

    test('empty filter values do not filter', function () {
        ReceiptFactory::new()->count(3)->create();

        $response = getJson('/api/receipts?status=');

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 3);
    });
});

describe('store', function () {
    test('creates a receipt with valid data', function () {
        $data = ReceiptFactory::new()->raw();

        $response = postJson('/api/receipts', $data);

        $response->assertStatus(201)
            ->assertJsonPath('data.number', $data['number']);

        assertDatabaseHas('receipts', ['number' => $data['number']]);
    });

    test('validates required fields', function () {
        $response = postJson('/api/receipts', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'number', 'customer_name', 'amount', 'currency', 'issued_at',
            ]);
    });

    test('validates unique number', function () {
        $receipt = ReceiptFactory::new()->create();

        $response = postJson('/api/receipts', ReceiptFactory::new()->raw([
            'number' => $receipt->number,
        ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['number']);
    });

    test('validates currency enum', function () {
        $response = postJson('/api/receipts', ReceiptFactory::new()->raw([
            'currency' => 'GBP',
        ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['currency']);
    });

    test('validates email format', function () {
        $response = postJson('/api/receipts', ReceiptFactory::new()->raw([
            'customer_email' => 'not-an-email',
        ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['customer_email']);
    });

    test('rejects negative amount', function () {
        $response = postJson('/api/receipts', ReceiptFactory::new()->raw([
            'amount' => -50.00,
        ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    });
});

describe('show', function () {
    test('returns an existing receipt', function () {
        $receipt = ReceiptFactory::new()->create();

        $response = getJson("/api/receipts/{$receipt->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $receipt->id)
            ->assertJsonPath('data.number', $receipt->number);
    });

    test('returns 404 for non-existent receipt', function () {
        getJson('/api/receipts/99999')->assertStatus(404);
    });
});

describe('update', function () {
    test('updates a receipt with valid data', function () {
        $receipt = ReceiptFactory::new()->create();

        $response = putJson("/api/receipts/{$receipt->id}", [
            'number' => $receipt->number,
            'customer_name' => 'Updated Name',
            'amount' => 999.99,
            'currency' => 'EUR',
            'issued_at' => '2025-01-15T10:00:00Z',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.customer_name', 'Updated Name')
            ->assertJsonPath('data.amount', '999.99')
            ->assertJsonPath('data.currency', 'EUR');

        assertDatabaseHas('receipts', ['id' => $receipt->id, 'customer_name' => 'Updated Name']);
    });

    test('returns 404 for non-existent receipt', function () {
        putJson('/api/receipts/99999', ReceiptFactory::new()->raw())->assertStatus(404);
    });

    test('validates unique number excluding self', function () {
        $receipt = ReceiptFactory::new()->create();

        $response = putJson("/api/receipts/{$receipt->id}", ReceiptFactory::new()->raw([
            'number' => $receipt->number,
        ]));

        $response->assertStatus(200);
    });

    test('rejects number from another receipt', function () {
        $receiptA = ReceiptFactory::new()->create();
        $receiptB = ReceiptFactory::new()->create();

        $response = putJson("/api/receipts/{$receiptA->id}", ReceiptFactory::new()->raw([
            'number' => $receiptB->number,
        ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['number']);
    });

    test('supports partial patch with only status', function () {
        $receipt = ReceiptFactory::new()->create();

        $response = patchJson("/api/receipts/{$receipt->id}", [
            'status' => 'paid',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'paid');

        assertDatabaseHas('receipts', ['id' => $receipt->id, 'status' => 'paid']);
    });
});

describe('destroy', function () {
    test('deletes a receipt', function () {
        $receipt = ReceiptFactory::new()->create();

        $response = deleteJson("/api/receipts/{$receipt->id}");

        $response->assertStatus(204);
        assertDatabaseMissing('receipts', ['id' => $receipt->id]);
    });

    test('returns 404 for non-existent receipt', function () {
        deleteJson('/api/receipts/99999')->assertStatus(404);
    });
});
