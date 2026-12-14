<?php

namespace App\Http\Controllers;

use App\Models\PaymentSession;
use App\Services\CheckoutCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentSandboxController extends Controller
{
    public static function sandboxEnabled(): bool
    {
        return config('services.paymongo.sandbox_enabled')
            && !str_starts_with(config('services.paymongo.secret_key'), 'sk_live_');
    }

    public static function providerConfigured(): bool
    {
        return Str::startsWith(config('services.paymongo.secret_key'), ['sk_live_', 'sk_test_']);
    }

    public static function onlinePaymentAvailable(): bool
    {
        return self::sandboxEnabled() || self::providerConfigured();
    }

    private function providerMethod(string $method): string
    {
        return match ($method) {
            'Maya Online' => 'paymaya',
            'Debit/Credit Card' => 'card',
            default => 'gcash',
        };
    }

    protected function findSession(string $token, bool $lock = false, bool $allowExpired = false): PaymentSession
    {
        abort_unless(preg_match('/^pay_[a-zA-Z0-9]{32}$/', $token), 404);
        $query = PaymentSession::where('token', $token);
        $payment = $lock ? $query->lockForUpdate()->firstOrFail() : $query->firstOrFail();
        abort_if(!$allowExpired && $payment->isExpired(), 410, 'This payment session expired. Reopen checkout to try again.');

        return $payment;
    }

    protected function detectLanUrl(Request $request, string $path): string
    {
        if (in_array($request->getHost(), ['localhost', '127.0.0.1', '::1'])) {
            foreach (gethostbynamel(gethostname()) ?: [] as $ip) {
                if (preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $ip)) {
                    $port = in_array($request->getPort(), [80, 443]) ? '' : ':'.$request->getPort();
                    return $request->getScheme().'://'.$ip.$port.$request->getBaseUrl().$path;
                }
            }
        }

        return url($path);
    }

    public function createSession(Request $request, CheckoutCart $cart)
    {
        $student = $request->session()->get('student_user');
        abort_unless(!empty($student['student_id']), 401, 'Please sign in before paying.');
        abort_unless(($student['onepass_authenticated'] ?? false) === true, 401, 'Please sign in with OnePass before paying.');
        abort_unless(self::onlinePaymentAvailable(), 503, 'Online payments are currently unavailable. Please choose cash on pickup.');
        $studentRecord = \App\Models\Student::resolveForCheckout($student);
        abort_unless($studentRecord, 403, 'Student record not found. Please sign in again.');
        abort_if($studentRecord->isBanned(), 403, 'This account cannot make reservations. Please contact the ICS council.');
        abort_if($studentRecord->isSnoozed(), 403, 'Your account is temporarily snoozed. Ordering is locked for now.');
        abort_unless($studentRecord->status === 'Enrolled', 403, 'Your account is pending admin approval. Ordering is locked for now.');
        $validated = $request->validate(['method' => 'required|in:GCash Online,Maya Online,Debit/Credit Card', 'items' => 'required|array|min:1|max:100']);
        $quote = $cart->quote($validated['items']);
        $token = 'pay_'.Str::random(32);
        $path = '/payment/sandbox/'.$token;
        $payload = [
            'token' => $token, 'status' => 'pending', 'method' => $validated['method'],
            'amount' => $quote['amount_centavos'] / 100, 'amount_centavos' => $quote['amount_centavos'],
            'student_name' => $student['name'], 'student_id' => $student['student_id'],
            'email' => $student['email'] ?? null, 'contact' => $student['contact'] ?? null,
            'items' => $quote['items'], 'cart_signature' => CheckoutCart::signature($quote['items']),
            'sandbox_url' => url($path), 'qr_scan_url' => $this->detectLanUrl($request, $path),
            'paymongo_session_id' => null, 'paymongo_checkout_url' => null,
            'reference_number' => null, 'receipt_image' => null, 'provider' => null,
            'created_at' => now()->toIso8601String(),
        ];
        PaymentSession::create(['token' => $token, 'payload' => $payload, 'expires_at' => now()->addMinutes(30)]);

        return response()->json(['success' => true, 'token' => $token, 'sandbox_url' => $payload['sandbox_url'], 'qr_scan_url' => $payload['qr_scan_url'], 'session' => $payload]);
    }

    public function showPortal(Request $request, string $token)
    {
        $payment = $this->findSession($token, false, true);
        // The return URL only triggers a provider check; it never proves payment.
        if ($request->boolean('paymongo_success')) {
            $this->syncProviderPayment($payment);
            $payment->refresh();
        }
        abort_if($payment->isExpired(), 410, 'This payment session expired. Reopen checkout to try again.');

        return view('payment_sandbox', ['token' => $token, 'paymentData' => $payment->payload,
            'sandboxEnabled' => self::sandboxEnabled(), 'providerConfigured' => self::providerConfigured()]);
    }

    public function createPayMongoRedirect(Request $request, string $token)
    {
        return DB::transaction(function () use ($token) {
            $payment = $this->findSession($token, true);
            $data = $payment->payload;
            if ($data['status'] === 'paid') {
                return redirect()->route('payment.sandbox.portal', $token);
            }
            $key = config('services.paymongo.secret_key');
            if (!self::providerConfigured()) {
                return redirect()->route('payment.sandbox.portal', $token)->with('error', 'Online checkout is not configured for payments. Use cash on pickup or contact the ICS council.');
            }
            if (!empty($data['paymongo_checkout_url'])) {
                return redirect()->away($data['paymongo_checkout_url']);
            }
            try {
                $attributes = [
                    'send_email_receipt' => false, 'show_description' => true, 'show_line_items' => true,
                    'description' => 'ICS merchandise reservation',
                    'line_items' => [['currency' => 'PHP', 'amount' => $data['amount_centavos'], 'name' => 'ICS merchandise (including PHP 10 reservation fee)', 'quantity' => 1]],
                    'payment_method_types' => [$this->providerMethod($data['method'])],
                    'success_url' => route('payment.sandbox.portal', ['token' => $token, 'paymongo_success' => 1]),
                    'cancel_url' => route('payment.sandbox.portal', ['token' => $token, 'cancelled' => 1]),
                ];
                if (filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                    $attributes['billing'] = ['name' => $data['student_name'], 'email' => $data['email']];
                }
                $response = Http::withBasicAuth($key, '')->timeout(12)->post('https://api.paymongo.com/v1/checkout_sessions', ['data' => ['attributes' => $attributes]]);
                $id = $response->json('data.id');
                $checkoutUrl = $response->json('data.attributes.checkout_url');
                if (!$response->successful() || !$id || !is_string($checkoutUrl) || !str_starts_with($checkoutUrl, 'https://checkout.paymongo.com/')) {
                    throw new \RuntimeException('PayMongo could not create a checkout session (HTTP '.$response->status().').');
                }
                $data['paymongo_session_id'] = $id;
                $data['paymongo_checkout_url'] = $checkoutUrl;
                $data['provider'] = 'paymongo';
                $data['is_test'] = str_starts_with($key, 'sk_test_');
                $data['status'] = 'scanned';
                $payment->update(['payload' => $data]);

                return redirect()->away($checkoutUrl);
            } catch (\Throwable $error) {
                report($error);
                $message = self::sandboxEnabled()
                    ? 'PayMongo is unavailable right now. Choose Demo Pay to continue.'
                    : 'PayMongo is unavailable right now. Your payment was not confirmed. Please retry.';

                return redirect()->route('payment.sandbox.portal', $token)->with('error', $message);
            }
        });
    }

    public function updateStep(Request $request, string $token)
    {
        $validated = $request->validate(['status' => 'nullable|in:scanned,authenticated', 'method' => 'nullable|in:GCash Online,Maya Online,Debit/Credit Card']);

        return DB::transaction(function () use ($token, $validated) {
            $payment = $this->findSession($token, true);
            $data = $payment->payload;
            abort_if(!empty($data['paymongo_session_id']) && isset($validated['method']) && $validated['method'] !== $data['method'], 409, 'Complete or cancel the existing provider checkout before switching payment methods.');
            if ($data['status'] !== 'paid' && empty($data['paymongo_session_id'])) {
                $data['status'] = $validated['status'] ?? $data['status'];
                $data['method'] = $validated['method'] ?? $data['method'];
                $payment->update(['payload' => $data]);
            }

            return response()->json(['success' => true, 'session' => $data]);
        });
    }

    protected function validateSandboxCard(Request $request): array
    {
        $holder = trim((string) $request->input('card_holder', ''));
        $rawNumber = preg_replace('/\D+/', '', (string) $request->input('card_number', '')) ?? '';
        $expiryRaw = trim((string) $request->input('card_expiry', ''));
        if (preg_match('/^(\d{1,2})\s*\/\s*(\d{2}|\d{4})$/', $expiryRaw, $em)) {
            $expiry = str_pad($em[1], 2, '0', STR_PAD_LEFT).'/'.substr($em[2], -2);
        } elseif (preg_match('/^(\d{2})(\d{2})$/', $expiryRaw, $em)) {
            $expiry = $em[1].'/'.$em[2];
        } else {
            $expiry = $expiryRaw;
        }
        $cvc = preg_replace('/\D+/', '', (string) $request->input('card_cvc', '')) ?? '';

        if (mb_strlen($holder) < 2 || mb_strlen($holder) > 80) {
            throw ValidationException::withMessages(['card_holder' => 'Enter the cardholder name (at least 2 characters).']);
        }
        if (!preg_match('/^\d{16}$/', $rawNumber) || $rawNumber === str_repeat('0', 16)) {
            throw ValidationException::withMessages(['card_number' => 'Card number must be exactly 16 digits (cannot be all zeros).']);
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiry, $m)) {
            throw ValidationException::withMessages(['card_expiry' => 'Expiry date must be in MM/YY format with month 01–12.']);
        }

        $expMonth = (int) $m[1];
        $expYear = 2000 + (int) $m[2];
        $nowYear = (int) now()->format('Y');
        $nowMonth = (int) now()->format('n');
        $maxYear = $nowYear + 10;

        if ($expYear < $nowYear || ($expYear === $nowYear && $expMonth < $nowMonth)) {
            throw ValidationException::withMessages(['card_expiry' => 'Card is expired. Enter a current or future expiry date.']);
        }
        if ($expYear > $maxYear) {
            throw ValidationException::withMessages(['card_expiry' => "Expiry year cannot exceed {$maxYear}."]);
        }
        if (!preg_match('/^\d{3}$/', $cvc)) {
            throw ValidationException::withMessages(['card_cvc' => 'CVV / CVC must be exactly 3 digits.']);
        }

        $prefix2 = (int) substr($rawNumber, 0, 2);
        $prefix4 = (int) substr($rawNumber, 0, 4);
        $brand = str_starts_with($rawNumber, '4')
            ? 'Visa'
            : (($prefix2 >= 51 && $prefix2 <= 55) || ($prefix4 >= 2221 && $prefix4 <= 2720) ? 'Mastercard' : 'Sandbox Card');

        return [
            'card_brand'  => $brand,
            'card_last4'  => substr($rawNumber, -4),
            'card_expiry' => $expiry,
        ];
    }

    public function completePayment(Request $request, string $token)
    {
        abort_unless(self::sandboxEnabled(), 403, 'Test payments are disabled.');

        return DB::transaction(function () use ($request, $token) {
            $payment = $this->findSession($token, true);
            $data = $payment->payload;
            abort_if(!empty($data['paymongo_session_id']), 409, 'Complete this payment through PayMongo.');
            if ($data['status'] !== 'paid') {
                if (($data['method'] ?? '') === 'Debit/Credit Card') {
                    $cardMeta = $this->validateSandboxCard($request);
                    $data['card_brand'] = $cardMeta['card_brand'];
                    $data['card_last4'] = $cardMeta['card_last4'];
                    $data['card_expiry'] = $cardMeta['card_expiry'];
                }
                $data['status'] = 'paid';
                $data['provider'] = 'sandbox';
                $data['is_test'] = true;
                $data['reference_number'] = 'TEST-'.strtoupper(Str::random(16));
                $data['paid_at'] = now()->toIso8601String();
                $data['paid_display'] = now()->format('M d, Y h:i:s A');
                $payment->update(['payload' => $data]);
            }

            return response()->json(['success' => true, 'message' => 'Test payment completed. No money was charged.', 'session' => $data]);
        });
    }

    protected function syncProviderPayment(PaymentSession $payment): void
    {
        $data = $payment->payload;
        if ($data['status'] === 'paid' || empty($data['paymongo_session_id'])) {
            return;
        }
        try {
            $response = Http::withBasicAuth(config('services.paymongo.secret_key'), '')->timeout(5)->get('https://api.paymongo.com/v1/checkout_sessions/'.$data['paymongo_session_id']);
            if (!$response->successful() || $response->json('data.id') !== $data['paymongo_session_id']) {
                return;
            }
            $method = $this->providerMethod($data['method']);
            $acceptedMethods = $method === 'paymaya' ? ['paymaya', 'maya'] : [$method];
            $checkoutMethod = $response->json('data.attributes.payment_method_used');
            if ($checkoutMethod && !in_array($checkoutMethod, $acceptedMethods, true)) {
                return;
            }
            $paid = collect($response->json('data.attributes.payments') ?? [])->first(fn ($p) => data_get($p, 'attributes.status') === 'paid'
                && data_get($p, 'attributes.currency') === 'PHP' && (int) data_get($p, 'attributes.amount') === $data['amount_centavos']
                && in_array(data_get($p, 'attributes.source.type') ?: null, [...$acceptedMethods, 'source', 'token', null], true)
                && !empty($p['id']));
            if (!$paid) {
                return;
            }
            $walletReference = data_get($paid, 'attributes.external_reference_number');
            DB::transaction(function () use ($payment, $paid, $method, $walletReference) {
                $locked = PaymentSession::whereKey($payment->id)->lockForUpdate()->firstOrFail();
                $current = $locked->payload;
                if ($current['status'] !== 'paid') {
                    $current['status'] = 'paid';
                    $current['reference_number'] = $paid['id'];
                    if ($method !== 'card' && is_string($walletReference) && filled($walletReference) && strlen($walletReference) <= 255) {
                        $current['wallet_reference'] = trim($walletReference);
                    }
                    $current['is_test'] ??= str_starts_with(config('services.paymongo.secret_key'), 'sk_test_');
                    $current['paid_at'] = now()->toIso8601String();
                    $current['paid_display'] = now()->format('M d, Y h:i:s A');
                    $locked->update(['payload' => $current]);
                }
            });
        } catch (\Throwable $error) {
            report($error);
        }
    }

    public function checkStatus(Request $request, string $token)
    {
        $payment = $this->findSession($token, false, true);
        $this->syncProviderPayment($payment);
        $payment->refresh();
        abort_if($payment->isExpired(), 410, 'This payment session expired. Reopen checkout to try again.');
        $data = $payment->payload;

        return response()->json(['success' => true, 'status' => $data['status'], 'session' => $data])->header('Cache-Control', 'no-store');
    }
}
