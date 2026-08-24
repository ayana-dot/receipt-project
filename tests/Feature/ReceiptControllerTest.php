<?php

use App\Models\Receipt;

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
