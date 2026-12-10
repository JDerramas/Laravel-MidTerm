<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="referrer" content="same-origin">
  <title>Payment | ICS Merch</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  @vite('resources/css/app.css')
  <link rel="stylesheet" href="{{ asset('css/ics-ui.css') }}">
  <link rel="stylesheet" href="{{ asset('css/ics-payment.css') }}">
</head>
@php
  $isPaid = ($paymentData['status'] ?? '') === 'paid';
  $canDemo = $sandboxEnabled && empty($paymentData['paymongo_session_id']);
  $isDemo = $paymentData['is_test'] ?? (!$isPaid && ($canDemo || str_starts_with(config('services.paymongo.secret_key'), 'sk_test_')));
  $methodLabel = str_replace(' Online', '', $paymentData['method']);
@endphp
<body class="payment-page{{ $isPaid ? ' is-paid' : '' }}">
  <main class="payment-shell">
    <nav class="wallet-nav" aria-label="Checkout navigation">
      <a href="{{ route('home') }}" class="wallet-back" aria-label="Back to store"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m14 6-6 6 6 6"/></svg></a>
      <span>ICS Merch checkout</span>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/></svg>
    </nav>
    <section class="wallet-sheet" aria-labelledby="payment-title">
      <header class="wallet-heading">
        <div class="wallet-symbol" aria-hidden="true">
          <svg class="wallet-pending-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M19 8V5a2 2 0 0 0-2-2H6a3 3 0 0 0 0 6h14v11H6a3 3 0 0 1-3-3V6"/><path d="M20 12h-5v5h5m-3-2.5h.01"/></svg>
          <svg class="wallet-paid-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 4 4L19 6"/></svg>
        </div>
        <p class="wallet-channel">{{ $methodLabel }} payment</p>
        <h1 id="payment-title">{{ $isPaid ? 'Payment complete' : 'Review your payment' }}</h1>
        <p id="payment-heading-help">{{ $isPaid ? 'Your payment receipt is ready.' : 'Your campus essentials are almost yours.' }}</p>
      </header>
      <div class="wallet-content">
        @if(session('error'))
          <p class="payment-notice payment-notice-error" role="alert">{{ session('error') }}</p>
        @endif
        @if(request()->boolean('cancelled'))
          <p class="payment-notice" role="status">Checkout was cancelled. Your payment has not been confirmed. You can try again below.</p>
        @endif
        <div class="wallet-merchant">
          <img src="{{ asset('images/ics-logo.png') }}" alt="" width="44" height="44">
          <div><small>Payment to</small><strong>ICS Apparel &amp; Merch</strong></div>
          <span class="wallet-method">{{ $methodLabel }}</span>
        </div>
        <div class="wallet-amount">
          <p id="payment-amount-label">{{ $isPaid ? 'Total amount' : 'Total to pay' }}</p>
          <strong><span>PHP</span> {{ number_format($paymentData['amount'], 2) }}</strong>
          <small>Includes the ₱10 reservation fee</small>
        </div>
        @if($isDemo)
          <p class="wallet-demo-note">Demo payment — no money charged</p>
        @endif
        <section class="wallet-order" aria-labelledby="order-summary-title">
          <h2 id="order-summary-title">Order summary</h2>
          <div class="wallet-lines">
            @foreach($paymentData['items'] as $item)
              <div><span>{{ $item['name'] }}<small>{{ $item['size'] }} / Qty {{ $item['quantity'] }}</small></span><strong>₱{{ number_format($item['price'] * $item['quantity'], 2) }}</strong></div>
            @endforeach
            <div class="wallet-fee"><span>Reservation fee</span><strong>₱10.00</strong></div>
          </div>
        </section>
        <dl class="wallet-account">
          <div><dt>Reserved by</dt><dd>{{ $paymentData['student_name'] }}</dd></div>
          <div><dt>Student ID</dt><dd>{{ $paymentData['student_id'] }}</dd></div>
        </dl>
        <div id="payment-success" class="wallet-receipt{{ $isPaid ? '' : ' hidden' }}" role="status">
          <strong id="payment-success-title">{{ !empty($paymentData['is_test']) ? 'Demo payment complete. No money was charged.' : 'Payment confirmed.' }}</strong>
          <dl><div><dt id="payment-reference-label">Payment Reference</dt><dd id="payment-reference">{{ $paymentData['wallet_reference'] ?? $paymentData['reference_number'] ?? '' }}</dd></div><div><dt>Completed on</dt><dd id="payment-date">{{ $paymentData['paid_display'] ?? '' }}</dd></div></dl>
          <p>Return to the store and confirm your reservation to get your claim slip.</p>
        </div>
        <div id="payment-actions" class="{{ $isPaid ? 'hidden' : '' }}">
          @if($providerConfigured)
            <a class="wallet-pay" href="{{ route('payment.sandbox.paymongo', $token) }}">Continue to PayMongo</a>
            <p class="wallet-help">{{ $isDemo ? 'Use test payment details on PayMongo’s checkout page.' : 'Enter your wallet or card details on PayMongo’s checkout page.' }}</p>
          @endif
          @if($canDemo)
            <button type="button" id="test-payment-button" class="{{ $providerConfigured ? 'wallet-alternative' : 'wallet-pay' }}" aria-describedby="payment-demo-help">Demo Pay ₱{{ number_format($paymentData['amount'], 2) }}</button>
            <p id="payment-demo-help" class="wallet-help">Try the checkout. No wallet login or real charge.</p>
          @elseif(!$providerConfigured)
            <p class="payment-notice">Online checkout is currently unavailable. Return to the store to choose cash on pickup or submit a wallet receipt for council verification.</p>
          @endif
          <p id="payment-error" class="hidden payment-notice payment-notice-error" role="alert"></p>
          <button type="button" id="check-payment-button" class="payment-check">Check payment status</button>
          <p id="payment-status" class="wallet-help" aria-live="polite"></p>
        </div>
        <button type="button" id="return-button" class="payment-return">Return to store</button>
      </div>
    </section>
    <p class="wallet-footer">ICS Merch / Campus reservations</p>
  </main>
  <script src="{{ asset('js/ics-receipt.js') }}"></script>
  <script>
    const STATUS_URL = @json(route('api.payment.sandbox.status', $token));
    const COMPLETE_URL = @json(route('api.payment.sandbox.complete', $token));
    const STORE_URL = @json(route('home'));
    const STORE_ORIGIN = new URL(STORE_URL).origin;
    let paymentData = @json($paymentData);
    let checking = false;
    let pollTimer;
    const errorBox = document.getElementById('payment-error');
    function showPaid(data) {
      paymentData = data;
      clearInterval(pollTimer);
      document.body.classList.add('is-paid');
      document.getElementById('payment-title').textContent = 'Payment complete';
      document.getElementById('payment-heading-help').textContent = 'Your payment receipt is ready.';
      document.getElementById('payment-amount-label').textContent = 'Total amount';
      document.getElementById('payment-actions').classList.add('hidden');
      document.getElementById('payment-success').classList.remove('hidden');
      document.getElementById('payment-success-title').textContent = data.is_test ? 'Demo payment complete. No money was charged.' : 'Payment confirmed.';
      const [label, reference] = window.icsReceipt.reference(window.icsReceipt.fromSession(data));
      document.getElementById('payment-reference-label').textContent = label;
      document.getElementById('payment-reference').textContent = reference;
      document.getElementById('payment-date').textContent = data.paid_display || '';
      const message = {type: 'ICS_PAYMENT_SUCCESS', token: data.token};
      if (window.opener && !window.opener.closed) window.opener.postMessage(message, STORE_ORIGIN);
      if (typeof BroadcastChannel !== 'undefined') {
        const channel = new BroadcastChannel('ics_payment_channel');
        channel.postMessage(message);
        channel.close();
      }
    }
    async function checkPayment(manual = false) {
      if (checking || paymentData.status === 'paid') return;
      checking = true;
      const button = document.getElementById('check-payment-button');
      button.disabled = true;
      button.setAttribute('aria-busy', 'true');
      errorBox.classList.add('hidden');
      try {
        const response = await fetch(STATUS_URL, {headers: {'Accept': 'application/json'}, cache: 'no-store'});
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Could not check payment. Please retry.');
        if (data.session.status === 'paid') showPaid(data.session);
        else if (manual) document.getElementById('payment-status').textContent = 'Payment is still awaiting confirmation. You can check again shortly.';
      } catch (error) {
        if (manual) {errorBox.textContent = error.message; errorBox.classList.remove('hidden');}
      } finally {checking = false; button.disabled = false; button.removeAttribute('aria-busy');}
    }
    document.getElementById('check-payment-button').addEventListener('click', () => checkPayment(true));
    document.getElementById('test-payment-button')?.addEventListener('click', async (event) => {
      const button = event.currentTarget;
      const label = button.textContent;
      button.disabled = true;
      button.setAttribute('aria-busy', 'true');
      button.textContent = 'Processing payment…';
      errorBox.classList.add('hidden');
      try {
        const response = await fetch(COMPLETE_URL, {method: 'POST', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content}, body: '{}'});
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Could not complete payment. Please retry.');
        showPaid(data.session);
      } catch (error) {errorBox.textContent = error.message; errorBox.classList.remove('hidden');}
      finally {button.disabled = false; button.removeAttribute('aria-busy'); button.textContent = label;}
    });
    document.getElementById('return-button').addEventListener('click', () => {
      if (window.opener && !window.opener.closed) {window.opener.focus(); window.close();}
      else window.location.assign(STORE_URL);
    });
    if (paymentData.status === 'paid') showPaid(paymentData);
    else if (paymentData.paymongo_session_id) {checkPayment(); pollTimer = setInterval(() => checkPayment(), 5000);}
  </script>
</body>
</html>
