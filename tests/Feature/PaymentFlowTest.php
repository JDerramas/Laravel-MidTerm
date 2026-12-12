<?php

namespace Tests\Feature;

use App\Models\PaymentSession;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\SystemUser;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private array $student = ['name' => 'ICS Checkout Tester', 'student_id' => 'TEST-ICS-26', 'email' => 'checkout@example.test', 'department' => 'AIS', 'year_level' => '2nd Year', 'avatar' => 'images/ics-logo.png', 'onepass_authenticated' => true];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.paymongo.sandbox_enabled' => true, 'services.paymongo.secret_key' => 'sk_test_mock']);
        Http::preventStrayRequests();
        Product::create(['item_code' => 'TEST-POLO', 'name' => 'ICS test polo', 'category' => 'general', 'price' => 150.25, 'current_stock' => 8, 'initial_stock' => 8, 'sizes' => ['M' => 5, 'L' => 3], 'is_active' => true]);
        Student::create(['student_id' => 'TEST-ICS-26', 'name' => 'ICS Checkout Tester', 'email' => 'checkout@example.test', 'department' => 'AIS', 'year_level' => '2nd Year', 'status' => 'Enrolled']);
    }

    private function items(int $quantity = 1): array
    {
        return [['productId' => 'TEST-POLO', 'size' => 'M', 'quantity' => $quantity, 'price' => 0.01, 'name' => 'Forged name']];
    }

    private function createPayment(string $method = 'GCash Online'): string
    {
        return $this->withSession(['student_user' => $this->student])->postJson('/api/payment/sandbox/create', ['method' => $method, 'items' => $this->items(), 'amount' => 1])
            ->assertOk()->assertJsonPath('session.amount_centavos', 16025)->json('token');
    }

    private function reservation(array $overrides = []): array
    {
        return array_replace(['student_name' => $this->student['name'], 'student_id' => $this->student['student_id'], 'department' => 'AIS', 'year_level' => '2nd Year', 'contact' => null,
            'items' => $this->items(), 'total_amount' => 0.01, 'payment_method' => 'Cash on Pickup'], $overrides);
    }

    private function tinyPng(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/Y8sAAAAASUVORK5CYII=', true);
    }

    public function test_checkout_requires_a_signed_in_student(): void
    {
        $this->postJson('/api/payment/sandbox/create', ['method' => 'GCash Online', 'items' => $this->items()])->assertUnauthorized();
        $this->postJson('/api/reservations', $this->reservation())->assertUnauthorized();
    }

    public function test_server_prices_and_stock_are_authoritative(): void
    {
        $this->withSession(['student_user' => $this->student])->postJson('/api/reservations', $this->reservation())
            ->assertOk()->assertJsonPath('reservation.total_amount', 160.25)->assertJsonPath('reservation.items.0.name', 'ICS test polo')->assertJsonPath('reservation.payment_status', 'Unpaid');
        $this->assertDatabaseHas('products', ['item_code' => 'TEST-POLO', 'current_stock' => 7, 'units_reserved' => 1]);
        $this->assertSame(4, Product::first()->sizes['M']);
    }

    public function test_negative_quantities_invalid_sizes_and_aggregate_overbooking_are_rejected(): void
    {
        foreach ([$this->items(-1), [['productId' => 'TEST-POLO', 'size' => 'XXL', 'quantity' => 1]], array_merge($this->items(3), $this->items(3))] as $items) {
            $this->withSession(['student_user' => $this->student])->postJson('/api/reservations', $this->reservation(['items' => $items]))->assertUnprocessable();
        }
        $this->assertDatabaseCount('reservations', 0);
        $this->assertDatabaseHas('products', ['current_stock' => 8]);
    }

    public function test_identity_and_status_cannot_be_forged(): void
    {
        $token = $this->createPayment();
        $this->postJson("/api/payment/sandbox/$token/step", ['status' => 'paid'])->assertUnprocessable();
        $this->postJson("/api/payment/sandbox/$token/step", ['student_id' => 'OTHER', 'student_name' => 'Forged'])->assertOk()->assertJsonPath('session.student_id', $this->student['student_id']);
        $this->postJson('/api/reservations', $this->reservation(['student_id' => 'OTHER']))->assertForbidden();
    }

    public function test_return_url_and_receipt_do_not_mark_an_unpaid_session_paid(): void
    {
        $token = $this->createPayment();
        $this->get("/payment/sandbox/$token?paymongo_success=1")->assertOk()->assertSee('Continue to PayMongo');
        $this->getJson("/api/payment/sandbox/$token/status")->assertJsonPath('status', 'pending');
        $this->postJson('/api/reservations', $this->reservation(['payment_method' => 'GCash Online', 'payment_reference' => 'MANUAL-123', 'payment_verified' => true]))
            ->assertOk()->assertJsonPath('reservation.payment_status', 'Pending Verification')
            ->assertJsonPath('reservation.payment_provider', 'manual')->assertJsonPath('reservation.wallet_reference', null)
            ->assertJsonPath('reservation.payment_reference_label', 'GCash Ref');
    }

    public function test_test_payment_is_idempotent_and_can_only_fund_its_own_cart(): void
    {
        $token = $this->createPayment();
        $first = $this->postJson("/api/payment/sandbox/$token/complete", ['reference_number' => 'FORGED'])->assertOk()->json('session.reference_number');
        $this->assertStringStartsWith('TEST-', $first);
        $this->postJson("/api/payment/sandbox/$token/complete")->assertJsonPath('session.reference_number', $first);
        $this->postJson('/api/reservations', $this->reservation(['payment_method' => 'GCash Online', 'payment_token' => $token, 'items' => $this->items(2)]))->assertUnprocessable();
        $payload = $this->reservation(['payment_method' => 'GCash Online', 'payment_token' => $token]);
        $id = $this->postJson('/api/reservations', $payload)->assertOk()->assertJsonPath('reservation.payment_status', 'Test Payment')->json('reservation.id');
        $this->postJson('/api/reservations', $payload)->assertOk()->assertJsonPath('reservation.id', $id)->assertJsonPath('is_duplicate', true);
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseHas('products', ['current_stock' => 7, 'units_reserved' => 1]);
        Reservation::find($id)->delete();
        $this->postJson('/api/reservations', $payload)->assertUnprocessable();
    }

    public function test_unknown_expired_and_disabled_sandbox_sessions_fail(): void
    {
        $this->get('/payment/sandbox/nonexistent')->assertNotFound();
        $this->postJson('/api/payment/sandbox/pay_'.str_repeat('a', 32).'/complete')->assertNotFound();
        $token = $this->createPayment();
        config(['services.paymongo.sandbox_enabled' => false]);
        $this->postJson("/api/payment/sandbox/$token/complete")->assertForbidden();
        config(['services.paymongo.sandbox_enabled' => true]);
        PaymentSession::where('token', $token)->update(['expires_at' => now()->subMinute()]);
        $this->getJson("/api/payment/sandbox/$token/status")->assertStatus(410);
    }

    public function test_card_requires_verified_payment_and_receipts_must_be_images(): void
    {
        $this->withSession(['student_user' => $this->student])->postJson('/api/reservations', $this->reservation(['payment_method' => 'Debit/Credit Card', 'payment_reference' => 'CARD-FAKE']))->assertUnprocessable();
        $this->postJson('/api/reservations', $this->reservation(['payment_method' => 'GCash Online', 'receipt_image' => 'data:image/png;base64,'.base64_encode('<?php echo 1; ?>')]))->assertUnprocessable();
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_base64_receipts_are_saved_in_the_database(): void
    {
        $bytes = $this->tinyPng();
        $receipt = 'data:image/png;base64,'.base64_encode($bytes);
        $id = $this->withSession(['student_user' => $this->student])->postJson('/api/reservations', $this->reservation([
            'payment_method' => 'GCash Online', 'payment_reference' => 'MANUAL-123', 'receipt_image' => $receipt,
        ]))->assertOk()->json('reservation.id');

        $this->assertSame($receipt, Reservation::findOrFail($id)->receipt_image);
    }

    public function test_uploaded_receipt_files_are_saved_in_the_database(): void
    {
        $id = $this->withSession(['student_user' => $this->student])->post('/api/reservations', $this->reservation([
            'payment_method' => 'Maya Online', 'payment_reference' => 'MANUAL-123',
            'receipt_file' => UploadedFile::fake()->createWithContent('receipt.png', $this->tinyPng()),
        ]))->assertOk()->assertJsonPath('reservation.payment_status', 'Pending Verification')
            ->assertJsonPath('reservation.payment_reference_label', 'Maya Ref')->json('reservation.id');

        $receipt = Reservation::findOrFail($id)->receipt_image;
        $this->assertStringStartsWith('data:image/png;base64,', $receipt);
        $this->assertSame($this->tinyPng(), base64_decode(substr($receipt, strlen('data:image/png;base64,')), true));
    }

    public function test_payment_token_submission_keeps_the_uploaded_receipt(): void
    {
        $token = $this->createPayment();
        $this->postJson("/api/payment/sandbox/$token/complete")->assertOk();
        $receipt = 'data:image/png;base64,'.base64_encode($this->tinyPng());
        $id = $this->postJson('/api/reservations', $this->reservation([
            'payment_method' => 'GCash Online', 'payment_token' => $token, 'receipt_image' => $receipt,
        ]))->assertOk()->json('reservation.id');

        $this->assertSame($receipt, Reservation::findOrFail($id)->receipt_image);
    }

    private function providerPayment(
        int $amount = 16025,
        string $currency = 'PHP',
        string $status = 'paid',
        string $method = 'card',
        string $source = 'card',
        ?string $walletReference = null,
    ): array {
        return ['data' => ['id' => 'cs_test', 'attributes' => [
            'payment_method_used' => $method,
            'payments' => [['id' => 'pay_provider', 'attributes' => [
                'status' => $status,
                'amount' => $amount,
                'currency' => $currency,
                'source' => ['type' => $source],
                'external_reference_number' => $walletReference,
            ]]],
        ]]];
    }

    public function test_provider_checks_the_exact_amount_and_selected_method(): void
    {
        $sequence = Http::sequence()
            ->push($this->providerPayment(amount: 1))
            ->push($this->providerPayment(currency: 'USD'))
            ->push($this->providerPayment(status: 'pending'))
            ->push($this->providerPayment(method: 'gcash'))
            ->push($this->providerPayment(source: 'gcash'))
            ->push($this->providerPayment(source: 'token'));
        Http::fake([
            'api.paymongo.com/v1/checkout_sessions' => Http::response(['data' => ['id' => 'cs_test', 'attributes' => ['checkout_url' => 'https://checkout.paymongo.com/test']]]),
            'api.paymongo.com/v1/checkout_sessions/cs_test' => $sequence,
        ]);
        $token = $this->createPayment('Debit/Credit Card');
        $this->app['env'] = 'production';
        $this->withSession(['_token' => 'demo-csrf'])->withHeader('X-CSRF-TOKEN', 'demo-csrf');
        $this->get("/payment/sandbox/$token/paymongo")->assertRedirect('https://checkout.paymongo.com/test');
        Http::assertSent(fn ($request) => $request['data']['attributes']['line_items'][0]['amount'] === 16025 && $request['data']['attributes']['payment_method_types'] === ['card']);
        $this->postJson("/api/payment/sandbox/$token/complete")->assertConflict();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->getJson("/api/payment/sandbox/$token/status")->assertJsonPath('status', 'scanned');
        }
        $this->getJson("/api/payment/sandbox/$token/status")->assertJsonPath('status', 'paid')->assertJsonPath('session.reference_number', 'pay_provider')->assertJsonPath('session.is_test', true);
    }

    public static function providerMethods(): array
    {
        return [
            'GCash' => ['GCash Online', 'gcash', 'gcash', ' 01234567890 ', '01234567890', 'GCash Ref'],
            'Maya' => ['Maya Online', 'paymaya', 'maya', 'MAYA-DEMO-001', 'MAYA-DEMO-001', 'Maya Ref'],
            'Maya without a wallet ref' => ['Maya Online', 'paymaya', 'paymaya', null, null, 'PayMongo Payment ID'],
            'Card' => ['Debit/Credit Card', 'card', 'card', 'PROCESSOR-001', null, 'PayMongo Payment ID'],
        ];
    }

    #[DataProvider('providerMethods')]
    public function test_provider_receipts_keep_the_reservation_code_and_payment_reference_separate(
        string $method, string $requestedMethod, string $providerMethod, ?string $externalReference, ?string $walletReference, string $label,
    ): void {
        Http::fake([
            'api.paymongo.com/v1/checkout_sessions' => Http::response(['data' => ['id' => 'cs_test', 'attributes' => ['checkout_url' => 'https://checkout.paymongo.com/test']]]),
            'api.paymongo.com/v1/checkout_sessions/cs_test' => Http::response($this->providerPayment(
                method: $providerMethod, source: $providerMethod, walletReference: $externalReference,
            )),
        ]);
        $token = $this->createPayment($method);
        $this->get("/payment/sandbox/$token/paymongo")->assertRedirect();
        Http::assertSent(fn ($request) => $request['data']['attributes']['payment_method_types'] === [$requestedMethod]);
        $this->getJson("/api/payment/sandbox/$token/status")->assertOk()->assertJsonPath('status', 'paid')
            ->assertJsonPath('session.method', $method)->assertJsonPath('session.wallet_reference', $walletReference);
        $this->get("/payment/sandbox/$token")->assertOk()->assertSee($walletReference ?? 'pay_provider');

        $reservation = $this->postJson('/api/reservations', $this->reservation([
            'payment_method' => $method, 'payment_token' => $token, 'payment_reference' => 'CLIENT-SUPPLIED',
        ]))->assertOk()
            ->assertJsonPath('reservation.payment_status', 'Test Payment')
            ->assertJsonPath('reservation.payment_method', $method)
            ->assertJsonPath('reservation.payment_reference', 'pay_provider')
            ->assertJsonPath('reservation.wallet_reference', $walletReference)
            ->assertJsonPath('reservation.payment_reference_label', $label)
            ->json('reservation');
        $this->assertStringStartsWith('ICS-', $reservation['ref_code']);
        $this->assertDatabaseHas('reservations', [
            'id' => $reservation['id'], 'payment_provider' => 'paymongo', 'wallet_reference' => $walletReference,
        ]);
    }

    public function test_hosted_demo_checkout_works_without_a_provider_key_and_disables_simulation_for_a_live_key(): void
    {
        $demo = $this->createPayment();
        $live = $this->createPayment();
        $this->app['env'] = 'production';
        $this->withSession(['_token' => 'demo-csrf'])->withHeader('X-CSRF-TOKEN', 'demo-csrf');

        config(['services.paymongo.secret_key' => '']);
        $this->get("/payment/sandbox/$demo")->assertOk()->assertSee('Demo Pay ₱160.25')->assertDontSee('Continue to PayMongo');
        $this->postJson("/api/payment/sandbox/$demo/complete")->assertOk()->assertJsonPath('session.is_test', true);
        $this->postJson('/api/reservations', $this->reservation(['payment_method' => 'GCash Online', 'payment_token' => $demo]))
            ->assertOk()->assertJsonPath('reservation.payment_status', 'Test Payment');

        config(['services.paymongo.secret_key' => 'sk_live_mock']);
        $this->get("/payment/sandbox/$live")->assertOk()->assertSee('Continue to PayMongo')->assertDontSee('Demo Pay ₱160.25');
        $this->postJson("/api/payment/sandbox/$live/complete")->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_provider_failure_is_recoverable_without_fake_success(): void
    {
        Http::fake(['api.paymongo.com/*' => Http::response(['errors' => [['detail' => 'Unavailable']]], 503)]);
        $token = $this->createPayment();
        $this->get("/payment/sandbox/$token/paymongo")->assertRedirect("/payment/sandbox/$token")->assertSessionHas('error');
        $this->getJson("/api/payment/sandbox/$token/status")->assertJsonPath('status', 'pending');
    }

    public function test_only_officers_can_verify_payments_and_unpaid_orders_cannot_be_released(): void
    {
        $id = $this->withSession(['student_user' => $this->student])->postJson('/api/reservations', $this->reservation(['payment_method' => 'GCash Online', 'payment_reference' => 'MANUAL-123']))->assertOk()->json('reservation.id');
        $this->patchJson("/api/reservations/$id/status", ['status' => 'Ready for Pickup', 'payment_status' => 'Verified'])->assertForbidden();
        SystemUser::create(['name' => 'ICS Test Officer', 'email' => 'officer@example.test', 'user_code' => 'TEST-OFFICER', 'status' => 'Active', 'role' => 'Officer']);
        $this->withSession(['student_user' => ['name' => 'ICS Test Officer', 'email' => 'officer@example.test', 'student_id' => 'TEST-OFFICER', 'avatar' => 'images/ics-logo.png', 'onepass_authenticated' => true]]);
        $this->patchJson("/api/reservations/$id/status", ['status' => 'Claimed'])->assertUnprocessable();
        $this->patchJson("/api/reservations/$id/status", ['status' => 'Ready for Pickup', 'payment_status' => 'Verified'])->assertOk();
        $this->assertDatabaseHas('reservations', ['id' => $id, 'status' => 'Ready for Pickup', 'payment_status' => 'Verified']);
    }

    public function test_students_can_cancel_only_their_own_unclaimed_reservations(): void
    {
        $id = $this->withSession(['student_user' => $this->student])->postJson('/api/reservations', $this->reservation())->assertOk()->json('reservation.id');
        $this->patchJson("/api/reservations/$id/status", ['status' => 'Cancelled', 'payment_status' => 'Verified'])->assertForbidden();
        $this->withSession(['student_user' => array_replace($this->student, ['student_id' => 'OTHER'])])->patchJson("/api/reservations/$id/status", ['status' => 'Cancelled'])->assertForbidden();
        $this->withSession(['student_user' => $this->student])->patchJson("/api/reservations/$id/status", ['status' => 'Cancelled'])->assertOk();
        $this->assertDatabaseHas('products', ['current_stock' => 8, 'units_reserved' => 0]);
        $this->assertSame(5, Product::first()->sizes['M']);
    }

    public function test_store_admin_and_payment_views_render_with_compiled_assets(): void
    {
        $token = $this->createPayment();
        $portal = $this->get("/payment/sandbox/$token")->assertOk()->assertSee('Pay ₱160.25')->assertSee('Demo payment — no money charged')->assertSee('ics-payment.css')->assertDontSee('Online checkout is currently unavailable')->assertDontSee('card-number-input', false);
        $paid = $this->postJson("/api/payment/sandbox/$token/complete")->assertOk()->json("session");
        $this->postJson('/api/reservations', $this->reservation(['payment_method' => 'GCash Online', 'payment_token' => $token]))
            ->assertOk()->assertJsonPath('reservation.payment_reference_label', 'Demo Reference');
        $home = $this->get('/')->assertOk()->assertSee('Made for campus.')->assertSee('ics-ui.css')->assertDontSee('cdn.tailwindcss.com', false);
        $this->get("/payment/sandbox/$token")->assertOk()->assertSee("Demo payment complete. No money was charged.")->assertSee($paid["reference_number"])->assertSee($paid["paid_display"])->assertSee("is-paid");
        SystemUser::create(['name' => $this->student['name'], 'email' => $this->student['email'], 'user_code' => $this->student['student_id'], 'status' => 'Active', 'role' => 'Officer']);
        $this->withSession(['student_user' => array_replace($this->student, ['onepass_authenticated' => true])]);
        $admin = $this->get('/admin')->assertOk()->assertSee('Your store, at a glance.')->assertSee('Demo Reference')->assertSee('View payment receipt');
        \Illuminate\Support\Facades\File::ensureDirectoryExists(base_path('scratch'));
        foreach (['storefront' => $home, 'payment' => $portal, 'admin' => $admin] as $name => $response) {
            file_put_contents(base_path("scratch/verified-$name.html"), $response->getContent());
        }
    }
}
