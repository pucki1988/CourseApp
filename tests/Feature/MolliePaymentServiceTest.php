<?php

use App\Events\CourseBookingCreate;
use App\Exceptions\PaymentFailedException;
use App\Models\Course\CourseBooking;
use App\Models\Payment\Payment;
use App\Models\Shop\Order;
use App\Models\User;
use App\Services\Payments\MolliePaymentService;
use Illuminate\Support\Facades\Event;
use Mollie\Api\Fake\MockResponse;
use Mollie\Api\Fake\SequenceMockResponse;
use Mollie\Api\Http\PendingRequest;
use Mollie\Api\Http\Requests\CreatePaymentRefundRequest;
use Mollie\Api\Http\Requests\CreatePaymentRequest;
use Mollie\Api\Http\Requests\DynamicGetRequest;
use Mollie\Api\Http\Requests\GetPaymentRequest;
use Mollie\Laravel\Facades\Mollie;

function mollieTestBookingPayment(): Payment
{
    $booking = CourseBooking::create([
        'user_id' => User::factory()->create()->id,
        'total_price' => 10,
        'booking_type' => 'per_slot',
    ]);

    return $booking->payments()->create([
        'amount' => 10,
        'currency' => 'EUR',
        'method' => 'ideal',
        'provider' => 'mollie',
        'provider_payment_id' => 'tr_test',
        'status' => 'open',
    ]);
}

test('creates a mollie payment with booking or order metadata and stores the checkout', function (bool $isBooking) {
    if ($isBooking) {
        $payment = mollieTestBookingPayment();
        $source = $payment->source;
    } else {
        $source = Order::create([
            'user_id' => User::factory()->create()->id,
            'status' => 'pending_payment',
            'customer_email' => 'customer@example.test',
            'currency' => 'EUR',
            'subtotal_amount' => 10,
            'total_amount' => 10,
        ]);
        $payment = $source->payments()->create([
            'amount' => 10,
            'currency' => 'EUR',
            'provider' => 'mollie',
            'method' => 'ideal',
            'status' => 'open',
        ]);
    }

    config(['services.mollie.webhook_url_dev' => 'https://example.test/mollie-webhook']);
    $client = Mollie::fake([
        CreatePaymentRequest::class => new MockResponse([
            'id' => 'tr_created',
            'method' => null,
            '_links' => ['checkout' => ['href' => 'https://www.mollie.com/checkout/test']],
        ]),
    ]);

    $result = app(MolliePaymentService::class)->createPayment($payment);

    expect($result->transactionId)->toBe('tr_created')
        ->and($result->checkoutUrl)->toBe('https://www.mollie.com/checkout/test')
        ->and($payment->fresh()->provider_payment_id)->toBe('tr_created')
        ->and($payment->fresh()->method)->toBe('ideal');

    $client->assertSent(function (PendingRequest $request) use ($payment, $source, $isBooking) {
        $body = json_decode((string) $request->createPsrRequest()->getBody(), true);
        $expectedMetadata = ['payment_id' => $payment->id];
        if ($isBooking) {
            $expectedMetadata['booking_id'] = $source->id;
        }

        return $request->getRequest() instanceof CreatePaymentRequest
            && $body['amount'] === ['currency' => 'EUR', 'value' => '10.00']
            && $body['metadata'] === $expectedMetadata
            && $body['webhookUrl'] === 'https://example.test/mollie-webhook'
            && str_contains($body['redirectUrl'], $isBooking ? 'bookingId='.$source->id : 'orderId='.$source->id);
    });
})->with([true, false]);

test('rejects a payment without a supported source', function () {
    $payment = mollieTestBookingPayment();
    $payment->setRelation('source', null);
    $client = Mollie::fake();

    expect(fn () => app(MolliePaymentService::class)->createPayment($payment))
        ->toThrow(PaymentFailedException::class, 'wird nicht unterstützt');
    $client->assertSentCount(0);
});

test('creates a partial refund using the mollie v3 payment resource', function () {
    $payment = mollieTestBookingPayment();
    $client = Mollie::fake([
        GetPaymentRequest::class => new MockResponse(['id' => 'tr_test', 'mode' => 'test']),
        CreatePaymentRefundRequest::class => new MockResponse(['id' => 're_test', 'status' => 'pending']),
    ]);

    $result = app(MolliePaymentService::class)->refund($payment, 3.25);

    expect($result->refundId)->toBe('re_test')->and($result->status)->toBe('pending');
    $client->assertSent(fn (PendingRequest $request) => $request->getRequest() instanceof CreatePaymentRefundRequest
        && str_ends_with($request->url(), '/payments/tr_test/refunds')
        && json_decode((string) $request->createPsrRequest()->getBody(), true)['amount'] === ['currency' => 'EUR', 'value' => '3.25']
        && json_decode((string) $request->createPsrRequest()->getBody(), true)['testmode'] === true
        && json_decode((string) $request->createPsrRequest()->getBody(), true)['metadata'] === [
            'payment_id' => $payment->id,
            'booking_id' => $payment->source_id,
        ]);
});

test('retains the underlying mollie error when a refund request fails', function () {
    $payment = mollieTestBookingPayment();
    Mollie::fake([GetPaymentRequest::class => MockResponse::notFound()]);

    try {
        app(MolliePaymentService::class)->refund($payment, 3.25);
        $this->fail('Expected refund to fail.');
    } catch (PaymentFailedException $exception) {
        expect($exception->getPrevious())->not->toBeNull();
    }
});

test('refunds can use the legacy booking transaction id', function () {
    $payment = mollieTestBookingPayment();
    $payment->source->update(['payment_transaction_id' => 'tr_legacy']);
    $payment->update(['provider_payment_id' => null]);
    $client = Mollie::fake([
        GetPaymentRequest::class => new MockResponse(['id' => 'tr_legacy', 'mode' => 'live']),
        CreatePaymentRefundRequest::class => new MockResponse(['id' => 're_legacy', 'status' => 'queued']),
    ]);

    $result = app(MolliePaymentService::class)->refund($payment->fresh(), 2);

    expect($result->refundId)->toBe('re_legacy')->and($result->status)->toBe('queued');
    $client->assertSent(fn (PendingRequest $request) => $request->getRequest() instanceof GetPaymentRequest
        && str_ends_with($request->url(), '/payments/tr_legacy'));
});

test('rejects refund requests without a provider payment id', function () {
    $payment = mollieTestBookingPayment();
    $payment->update(['provider_payment_id' => null]);
    Mollie::fake();

    expect(fn () => app(MolliePaymentService::class)->refund($payment->fresh(), 2))
        ->toThrow(PaymentFailedException::class, 'Keine Provider-Payment-ID');
});

test('a paid webhook processes the payment returned by mollie', function () {
    Event::fake([CourseBookingCreate::class]);
    $payment = mollieTestBookingPayment();
    Mollie::fake([
        GetPaymentRequest::class => new MockResponse([
            'id' => 'tr_test',
            'status' => 'paid',
            'paidAt' => '2026-01-01T10:00:00+00:00',
            'method' => 'creditcard',
            'metadata' => ['payment_id' => $payment->id],
            '_links' => [],
        ]),
    ]);

    $this->postJson('/api/webhooks/mollie', ['id' => 'tr_test'])->assertNoContent();

    expect($payment->fresh()->status)->toBe('paid')
        ->and($payment->fresh()->method)->toBe('creditcard');
    Event::assertDispatched(CourseBookingCreate::class);
});

test('refund webhooks process every page before canceling missing refunds', function () {
    $payment = mollieTestBookingPayment();
    $payment->refunds()->create([
        'amount' => 2,
        'currency' => 'EUR',
        'provider_refund_id' => 're_second',
        'status' => 'pending',
    ]);
    $payment->refunds()->create([
        'amount' => 1,
        'currency' => 'EUR',
        'provider_refund_id' => 're_missing',
        'status' => 'pending',
    ]);
    $client = Mollie::fake([
        GetPaymentRequest::class => new MockResponse([
            'id' => 'tr_test',
            'metadata' => ['payment_id' => $payment->id],
            '_links' => ['refunds' => ['href' => 'https://api.mollie.com/v2/payments/tr_test/refunds']],
        ]),
        DynamicGetRequest::class => new SequenceMockResponse(
            new MockResponse([
                '_embedded' => ['refunds' => [[
                    'id' => 're_first', 'status' => 'refunded', 'amount' => ['value' => '3.00', 'currency' => 'EUR'],
                ]]],
                '_links' => ['next' => ['href' => 'https://api.mollie.com/v2/payments/tr_test/refunds?from=re_second']],
            ]),
            new MockResponse([
                '_embedded' => ['refunds' => [[
                    'id' => 're_second', 'status' => 'queued', 'amount' => ['value' => '2.00', 'currency' => 'EUR'],
                ]]],
                '_links' => ['next' => null],
            ]),
        ),
    ]);

    $this->postJson('/api/webhooks/mollie', ['id' => 'tr_test'])->assertNoContent();

    $this->assertDatabaseHas('refunds', ['payment_id' => $payment->id, 'provider_refund_id' => 're_first', 'status' => 'refunded']);
    $this->assertDatabaseHas('refunds', ['payment_id' => $payment->id, 'provider_refund_id' => 're_second', 'status' => 'queued']);
    $this->assertDatabaseHas('refunds', ['payment_id' => $payment->id, 'provider_refund_id' => 're_missing', 'status' => 'canceled']);
    $client->assertSentCount(3);
});

test('refund webhooks do not cancel missing refunds when a later page fails', function () {
    $payment = mollieTestBookingPayment();
    $payment->refunds()->create([
        'amount' => 2,
        'currency' => 'EUR',
        'provider_refund_id' => 're_second',
        'status' => 'pending',
    ]);
    Mollie::fake([
        GetPaymentRequest::class => new MockResponse([
            'id' => 'tr_test',
            'metadata' => ['booking_id' => $payment->source_id],
            '_links' => ['refunds' => ['href' => 'https://api.mollie.com/v2/payments/tr_test/refunds']],
        ]),
        DynamicGetRequest::class => new SequenceMockResponse(
            new MockResponse([
                '_embedded' => ['refunds' => [[
                    'id' => 're_first', 'status' => 'pending', 'amount' => ['value' => '3.00', 'currency' => 'EUR'],
                ]]],
                '_links' => ['next' => ['href' => 'https://api.mollie.com/v2/payments/tr_test/refunds?from=re_second']],
            ]),
            MockResponse::error(500, 'Server Error', 'Temporary failure'),
        ),
    ]);

    $this->postJson('/api/webhooks/mollie', ['id' => 'tr_test'])->assertStatus(500);

    $this->assertDatabaseHas('refunds', ['payment_id' => $payment->id, 'provider_refund_id' => 're_second', 'status' => 'pending']);
});
