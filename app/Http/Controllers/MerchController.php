<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\ActivityLog;
use App\Models\SystemUser;
use App\Models\SupportTicket;
use App\Models\SupportMessage;
use App\Models\PaymentSession;
use App\Services\CheckoutCart;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

class MerchController extends Controller
{
    /**
     * MAIN PAGE: Displays the ICS Merchandise & Reservation System.
     * Retrieves data from database models and passes it to the blade view.
     */
    public function index(Request $request)
    {
        $this->recordSiteVisit($request);

        // 1. Fetch active merchandise products for the catalog
        $products = Product::where('is_active', true)->orderBy('id', 'asc')->get();

        // 2. Check for active student session and sync avatar if available in database
        $studentUser = session('student_user');
        $isOnepassVerified = is_array($studentUser) && (($studentUser['onepass_authenticated'] ?? false) === true);
        if ($isOnepassVerified && empty($studentUser['avatar'])) {
            try {
                $userEmail = $studentUser['email'] ?? '';
                $stuId = $studentUser['student_id'] ?? '';
                $localStu = \App\Models\Student::where(function ($q) use ($userEmail, $stuId) {
                    if ($stuId) $q->where('student_id', $stuId);
                    if ($userEmail) $q->orWhere('email', $userEmail);
                })->whereNotNull('avatar')->where('avatar', '!=', '')->first();

                if ($localStu && !empty($localStu->avatar)) {
                    $studentUser['avatar'] = $localStu->avatar;
                    session(['student_user' => $studentUser]);
                } else {
                    $supaAvatar = $this->fetchAvatarFromSupabase($userEmail, $stuId);
                    if ($supaAvatar) {
                        $studentUser['avatar'] = $supaAvatar;
                        session(['student_user' => $studentUser]);
                        // Cache it locally so subsequent page loads don't make remote API calls
                        \App\Models\Student::where(function ($q) use ($userEmail, $stuId) {
                            if ($stuId) $q->where('student_id', $stuId);
                            if ($userEmail) $q->orWhere('email', $userEmail);
                        })->update(['avatar' => $supaAvatar]);
                    }
                }
            } catch (\Throwable $e) {}
        }

        // 3. User-to-User Privacy Guard: Fetch reservations ONLY for the currently logged-in student
        if ($isOnepassVerified && !empty($studentUser['student_id'])) {
            $reservations = Reservation::where('student_id', $studentUser['student_id'])
                ->where(function ($q) {
                    $q->where('status', '!=', 'Cancelled')
                      ->orWhere('updated_at', '>=', now()->subMinutes(10));
                })->orderBy('created_at', 'desc')->get();
        } else {
            // Unauthenticated or unverified guest: empty list so other students' orders are NEVER visible
            $reservations = collect([]);
        }

        // 4. Fetch Helpdesk Tickets & active count for student support
        if ($isOnepassVerified && !empty($studentUser['student_id'])) {
            $supportTickets = SupportTicket::with(['messages', 'reservation'])
                ->where('student_id', $studentUser['student_id'])
                ->orderBy('created_at', 'desc')
                ->take(20)
                ->get();
            $openTicketsCount = SupportTicket::where('student_id', $studentUser['student_id'])
                ->whereIn('status', ['Open', 'In Progress'])->count();
        } else {
            $supportTickets = collect([]);
            $openTicketsCount = 0;
        }

        // 5. Verified student roster (empty collection for storefront to optimize database query speed)
        $studentsList = collect([]);

        // 6. Check if current student has active admin privileges strictly in system_users database table
        $isAdminUser = false;
        if ($isOnepassVerified && $studentUser) {
            $userEmailLower = strtolower(trim($studentUser['email'] ?? ''));
            $userCodeLower  = strtolower(trim($studentUser['student_id'] ?? ''));
            $isAdminUser = SystemUser::where(function ($q) use ($userEmailLower, $userCodeLower) {
                    if ($userEmailLower) {
                        $q->whereRaw('LOWER(TRIM(email)) = ?', [$userEmailLower]);
                    }
                    if ($userCodeLower) {
                        $q->orWhereRaw('LOWER(TRIM(user_code)) = ?', [$userCodeLower]);
                    }
                })
                ->where('status', 'Active')
                ->exists();
        }

        $visitorStats = $this->getVisitorStats();
        $adminFooterStats = null;
        if ($isAdminUser) {
            $totalRevenue = 0;
            foreach ($products as $p) {
                $totalRevenue += ($p->units_sold * $p->price);
            }
            $adminFooterStats = [
                'total_products' => $products->count(),
                'total_stock'    => (int) $products->sum('current_stock'),
                'total_sold'     => (int) $products->sum('units_sold'),
                'total_reserved' => (int) $products->sum('units_reserved'),
                'total_revenue'  => $totalRevenue,
            ];
        }

        // 7. Return the student view
        return view('merch', compact(
            'products',
            'reservations',
            'supportTickets',
            'openTicketsCount',
            'studentUser',
            'studentsList',
            'isAdminUser',
            'visitorStats',
            'adminFooterStats'
        ));
    }


    /**
     * DEDICATED ADMIN PORTAL: Renders admin.blade.php with all management modules
     * (Dashboard KPIs, Products CRUD, Reservations Queue, Reports, Users, Logs, Helpdesk)
     */
    public function admin(Request $request)
    {
        // 0. ACCESS CONTROL GUARD: Check OnePass authenticated student/user session
        $studentUser = session('student_user');
        if (!$studentUser) {
            return redirect()->route('oauth.login')->with('info', 'Please sign in with your OnePass campus account to access the Admin Console.');
        }
        if (($studentUser['onepass_authenticated'] ?? false) !== true) {
            return redirect()->route('oauth.login')->with('info', 'Please sign in with OnePass again to access the Admin Console.');
        }

        // Sync avatar for admin if missing
        if (empty($studentUser['avatar'])) {
            try {
                $userEmail = $studentUser['email'] ?? '';
                $stuId = $studentUser['student_id'] ?? '';
                $userName = $studentUser['name'] ?? '';
                $localStu = \App\Models\Student::where(function ($q) use ($userEmail, $stuId, $userName) {
                    if ($userEmail) $q->where('email', $userEmail);
                    if ($stuId) $q->orWhere('student_id', $stuId);
                    if ($userName) $q->orWhere('name', $userName);
                })->whereNotNull('avatar')->where('avatar', '!=', '')->first();

                if ($localStu && !empty($localStu->avatar)) {
                    $studentUser['avatar'] = $localStu->avatar;
                    session(['student_user' => $studentUser]);
                } else {
                    $supaAvatar = $this->fetchAvatarFromSupabase($userEmail, $stuId, $userName);
                    if ($supaAvatar) {
                        $studentUser['avatar'] = $supaAvatar;
                        session(['student_user' => $studentUser]);
                    }
                }
            } catch (\Throwable $e) {}
        }

        $userEmail = strtolower(trim($studentUser['email'] ?? ''));
        $userCode  = strtolower(trim($studentUser['student_id'] ?? ''));

        // Check if user's email or user_code exists in User Management (system_users) and is Active
        $adminUser = SystemUser::where(function ($q) use ($userEmail, $userCode) {
                if ($userEmail) {
                    $q->whereRaw('LOWER(TRIM(email)) = ?', [$userEmail]);
                }
                if ($userCode) {
                    $q->orWhereRaw('LOWER(TRIM(user_code)) = ?', [$userCode]);
                }
            })
            ->where('status', 'Active')
            ->first();

        if ((!$userEmail && !$userCode) || !$adminUser) {
            return redirect()->route('home')->with('error', "Access Denied: Your account ({$userEmail}) is not authorized as an Administrator in User Management.");
        }

        // Store authoritative admin session state so real-time sync / admin operations always recognize admin
        session([
            'admin_authorized'    => true,
            'admin_authorized_id' => $adminUser->id,
            'admin_user_code'     => $adminUser->user_code,
            'admin_user_name'     => $adminUser->name,
            'admin_user_email'    => $adminUser->email,
            'is_admin_session'    => true,
            'admin_user'          => $adminUser->toArray(),
        ]);

        // Audit Trail: Record Admin Login once per session
        if (!session('admin_audit_logged')) {
            try {
                ActivityLog::record(
                    'LOGIN',
                    "Admin [{$adminUser->name} ({$adminUser->user_code})] authenticated and accessed the Admin Console.",
                    $adminUser->user_code,
                    $adminUser->name,
                    'Admin Console'
                );
                session(['admin_audit_logged' => true]);
            } catch (\Throwable $e) {}
        }

        // 1. Fetch records from each database table using Eloquent queries
        $products = Product::where('is_active', true)->orderBy('id', 'asc')->get();
        $reservations = Reservation::with('activeTicket')
            ->where(function ($q) {
                $q->where('status', '!=', 'Cancelled')
                  ->orWhere('updated_at', '>=', now()->subMinutes(10));
            })
            ->orderByRaw("CASE WHEN status = 'Pending' THEN 1 WHEN status = 'Ready for Pickup' THEN 2 ELSE 3 END ASC, created_at DESC")
            ->get();
        $reservations->makeVisible('ip_address');
        $activityLogs = ActivityLog::orderBy('created_at', 'desc')->take(200)->get();
        $users = SystemUser::orderBy('id', 'asc')->get();

        // 2. Compute Dashboard KPI summary metrics
        $totalProducts = $products->count();
        $totalStockUnits = $products->sum('current_stock');
        $totalSoldUnits = $products->sum('units_sold');
        $totalReservedUnits = $products->sum('units_reserved');

        $totalRevenue = 0;
        foreach ($products as $p) {
            $totalRevenue += ($p->units_sold * $p->price);
        }

        $pendingReservationsCount = $reservations->where('status', 'Pending')->count();
        $readyReservationsCount   = $reservations->where('status', 'Ready for Pickup')->count();
        $claimedReservationsCount = $reservations->where('status', 'Claimed')->count();

        // 3. Compute Sales vs Stock per item & buyers ledger
        $salesVsStock = [];
        foreach ($products as $p) {
            $initial = $p->initial_stock > 0 ? $p->initial_stock : ($p->current_stock + $p->units_sold + $p->units_reserved);
            $stockPct = $initial > 0 ? round(($p->current_stock / $initial) * 100) : 0;
            $soldPct  = $initial > 0 ? round(($p->units_sold / $initial) * 100) : 0;

            $statusText = 'In Stock';
            if ($p->current_stock <= 0) {
                $statusText = 'Out of Stock';
            } elseif ($p->current_stock < 20) {
                $statusText = 'Low Stock';
            }

            // Extract matching buyers for this merchandise item
            $matchedBuyers = $this->getBuyersForProduct($p, $reservations);

            $salesVsStock[] = [
                'id'            => $p->id,
                'item_code'     => $p->item_code,
                'name'          => $p->name,
                'category'      => $p->category,
                'price'         => $p->price,
                'initial_stock' => $initial,
                'current_stock' => $p->current_stock,
                'units_sold'    => $p->units_sold,
                'units_reserved' => $p->units_reserved,
                'revenue'       => $p->units_sold * $p->price,
                'stock_pct'     => $stockPct,
                'sold_pct'      => $soldPct,
                'image_path'    => $p->image_path,
                'status'        => $statusText,
                'buyer_count'   => count($matchedBuyers),
                'buyers'        => $matchedBuyers,
            ];
        }

        $totalInitialStock = 0;
        foreach ($salesVsStock as $item) {
            $totalInitialStock += $item['initial_stock'];
        }

        // 4. Fetch Support Helpdesk Tickets
        $supportTickets = SupportTicket::with(['messages', 'reservation'])->orderBy('created_at', 'desc')->get();
        $openTicketsCount = $supportTickets->whereIn('status', ['Open', 'In Progress'])->count();

        // 5. Category Performance Stats for Admin Charts
        $categoryStats = [
            'general'     => ['label' => 'Collegiate',    'stock' => 0, 'sold' => 0],
            'pe'          => ['label' => 'Athletics & PE', 'stock' => 0, 'sold' => 0],
            'department'  => ['label' => 'Dept Apparel',  'stock' => 0, 'sold' => 0],
            'accessory'   => ['label' => 'Accessories',   'stock' => 0, 'sold' => 0],
        ];
        foreach ($products as $p) {
            $cat = strtolower(trim($p->category));
            if ($cat === 'accessories') $cat = 'accessory';
            if (!isset($categoryStats[$cat])) {
                $categoryStats[$cat] = ['label' => ucfirst($cat), 'stock' => 0, 'sold' => 0];
            }
            $categoryStats[$cat]['stock'] += intval($p->current_stock);
            $categoryStats[$cat]['sold'] += intval($p->units_sold);
        }

        // 6. Fetch verified students for Student Directory (Excluding Admins)
        $adminEmails = SystemUser::where('role', 'like', '%Admin%')
            ->pluck('email')
            ->map(fn($e) => strtolower(trim($e)))
            ->filter()
            ->toArray();

        if ($adminUser && !empty($adminUser->email)) {
            $adminEmails[] = strtolower(trim($adminUser->email));
        }

        // ALL USERS EXCEPT ADMIN (Student role only / non-admins)
        $studentUsers = \App\Models\Student::all()->filter(function ($s) use ($adminEmails) {
            $sEmail = strtolower(trim($s->email ?? ''));
            return !in_array($sEmail, $adminEmails);
        })->sortBy('name')->values();

        $verifiedStudents = $studentUsers;

        // 7. Fetch official claimed orders ledger for physical pickup tracking & sign-off audit
        $claimedReservations = Reservation::where('status', 'Claimed')
            ->orderBy('claimed_at', 'desc')
            ->orderBy('updated_at', 'desc')
            ->get();
        $claimedReservations->makeVisible('ip_address');

        // 8. Return dedicated admin blade view
        return view('admin', compact(
            'products',
            'reservations',
            'claimedReservations',
            'activityLogs',
            'users',
            'studentUsers',
            'adminUser',
            'studentUser',
            'verifiedStudents',
            'supportTickets',
            'openTicketsCount',
            'totalProducts',
            'totalStockUnits',
            'totalSoldUnits',
            'totalReservedUnits',
            'totalInitialStock',
            'totalRevenue',
            'pendingReservationsCount',
            'readyReservationsCount',
            'claimedReservationsCount',
            'salesVsStock',
            'categoryStats'
        ));
    }

    /**
     * API: Retrieve list of catalog items in JSON format
     */
    public function getCatalog()
    {
        $products = Product::where('is_active', true)
            ->get(['id', 'item_code', 'name', 'category', 'dept', 'gender', 'price', 'material', 'description', 'image_path', 'sizes', 'current_stock', 'units_reserved', 'units_sold']);
        return response()->json($products)->header('Cache-Control', 'public, max-age=30');
    }

    /**
     * STUDENT CHECKOUT: Save new student reservation into database
     */
    public function storeReservation(Request $request, CheckoutCart $cart)
    {
        $student = $request->session()->get('student_user');
        abort_unless(is_array($student) && (($student['onepass_authenticated'] ?? false) === true) && !empty($student['student_id']), 401, 'Please sign in with OnePass before reserving merchandise.');
        $validated = $request->validate([
            'student_name' => 'required|string|max:255', 'student_id' => 'required|string|max:50',
            'department' => 'required|string|max:255', 'year_level' => 'required|string|max:50',
            'contact' => 'nullable|string|max:50', 'pickup_date' => 'nullable|date|after_or_equal:today',
            'pickup_slot' => 'nullable|string|max:255', 'items' => 'required|array|min:1|max:100',
            'total_amount' => 'required|numeric|min:0', 'notes' => 'nullable|string|max:2000',
            'payment_method' => 'required|in:Cash on Pickup,GCash Online,Maya Online,Debit/Credit Card',
            'payment_reference' => 'nullable|string|max:255', 'payment_token' => 'nullable|string|max:64',
            'receipt_image' => 'nullable|string|max:7000000', 'receipt_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        abort_unless($validated['student_id'] === $student['student_id'], 403, 'You can only place reservations for your signed-in account.');
        $studentRecord = \App\Models\Student::resolveForCheckout($student);
        abort_unless($studentRecord, 403, 'Student record not found. Please sign in again.');
        abort_if($studentRecord->isBanned(), 403, 'This account cannot place reservations. Please contact the ICS council.');
        abort_if($studentRecord->isSnoozed(), 403, 'Your account is temporarily snoozed. Ordering is locked for now.');
        abort_unless($studentRecord->status === 'Enrolled', 403, 'Your account is pending admin approval. Ordering is locked for now.');
        $validated['department'] = $studentRecord->department ?: ($student['department'] ?? 'N/A');
        $validated['year_level'] = $studentRecord->year_level ?: ($student['year_level'] ?? 'N/A');
        $validated['student_name'] = $studentRecord->name;

        return DB::transaction(function () use ($request, $validated, $student, $cart) {
            $payment = null;
            $paymentData = [];
            $method = $validated['payment_method'];
            if (!empty($validated['payment_token'])) {
                $payment = PaymentSession::where('token', $validated['payment_token'])->lockForUpdate()->first();
                $paymentData = $payment?->payload ?? [];
                if (!$payment || $paymentData['student_id'] !== $student['student_id'] || $paymentData['method'] !== $method
                    || ($paymentData['status'] ?? '') !== 'paid' || $payment->isExpired()) {
                    throw ValidationException::withMessages(['payment_token' => 'Payment could not be verified for this account and method. Please complete checkout first.']);
                }
                if ($payment->reservation_id) {
                    $existing = Reservation::find($payment->reservation_id);
                    if ($existing && CheckoutCart::signature($validated['items']) === $paymentData['cart_signature']) {
                        return response()->json(['success' => true, 'reservation' => $existing, 'is_duplicate' => true, 'message' => 'Your reservation is already recorded.']);
                    }
                    throw ValidationException::withMessages(['payment_token' => 'This payment has already been used for a reservation.']);
                }
            }

            $quote = $cart->quote($validated['items'], true);
            if ($payment && ($paymentData['cart_signature'] !== CheckoutCart::signature($quote['items']) || $paymentData['amount_centavos'] !== $quote['amount_centavos'])) {
                throw ValidationException::withMessages(['payment_token' => 'Your cart changed after payment. Restore the paid items or contact the ICS council.']);
            }
            $reference = $method === 'Cash on Pickup' ? null : ($paymentData['reference_number'] ?? trim($validated['payment_reference'] ?? ''));
            if ($reference && $method !== 'Cash on Pickup') {
                $referenceTaken = Reservation::where('payment_method', $method)
                    ->where('payment_reference', $reference)
                    ->exists();
                if ($referenceTaken) {
                    throw ValidationException::withMessages([
                        'payment_reference' => 'This payment reference is already recorded. Please check your transaction or contact the ICS council.',
                    ]);
                }
            }
            $receipt = $paymentData['receipt_image'] ?? null;
            $rawReceipt = $validated['receipt_image'] ?? null;
            if ($method !== 'Cash on Pickup' && $rawReceipt) {
                if (!preg_match('/^data:image\/(png|jpeg|webp);base64,(.+)$/s', $rawReceipt, $match)) {
                    throw ValidationException::withMessages(['receipt_image' => 'Please upload a JPG, PNG or WebP receipt image.']);
                }
                $bytes = base64_decode($match[2], true);
                $imageInfo = $bytes === false ? false : @getimagesizefromstring($bytes);
                if (!$imageInfo || strlen($bytes) > 5 * 1024 * 1024 || !in_array($imageInfo['mime'], ['image/png', 'image/jpeg', 'image/webp'])) {
                    throw ValidationException::withMessages(['receipt_image' => 'The receipt must be a valid image smaller than 5 MB.']);
                }
                $receipt = 'data:'.$imageInfo['mime'].';base64,'.base64_encode($bytes);
            } elseif ($method !== 'Cash on Pickup' && $request->hasFile('receipt_file')) {
                $file = $request->file('receipt_file');
                $receipt = 'data:'.$file->getMimeType().';base64,'.base64_encode($file->get());
            }
            if ($method === 'Debit/Credit Card' && !$payment) {
                throw ValidationException::withMessages(['payment_token' => 'Complete card payment through the payment portal first.']);
            }
            if ($method !== 'Cash on Pickup' && !$payment && !$reference && !$receipt) {
                throw ValidationException::withMessages(['payment_reference' => 'Complete online payment or provide a reference number or receipt for council verification.']);
            }
            $paymentStatus = $method === 'Cash on Pickup' ? 'Unpaid' : ($payment ? (!empty($paymentData['is_test']) ? 'Test Payment' : 'Verified') : 'Pending Verification');
            $recent = Reservation::where('student_id', $student['student_id'])->where('status', 'Pending')
                ->where('created_at', '>=', now()->subSeconds(10))->latest('id')->first();
            if (!$payment && $recent && $recent->payment_method === $method && $recent->items === $quote['items'] && $recent->payment_reference === ($reference ?: null)) {
                return response()->json(['success' => true, 'reservation' => $recent, 'is_duplicate' => true, 'message' => 'Your reservation is already recorded.']);
            }
            $buyerIp = ActivityLog::resolveClientIp($request);
            try {
                $reservation = Reservation::create([
                    'ref_code' => 'ICS-'.date('Y').'-'.strtoupper(Str::random(8)),
                    'student_name' => $student['name'], 'student_id' => $student['student_id'],
                    'ip_address' => $buyerIp,
                    'department' => $validated['department'], 'year_level' => $validated['year_level'],
                    'contact' => ($validated['contact'] ?? null) ?: 'Not provided',
                    'pickup_date' => $validated['pickup_date'] ?? now()->addDays(2)->toDateString(),
                    'pickup_slot' => $validated['pickup_slot'] ?? '10:30 AM - 12:30 PM (Batch 2 Midday)',
                    'items' => $quote['items'], 'total_amount' => $quote['amount_centavos'] / 100,
                    'status' => 'Pending', 'payment_method' => $method, 'payment_status' => $paymentStatus,
                    'payment_reference' => $reference ?: null, 'receipt_image' => $receipt,
                    'payment_provider' => $paymentData['provider'] ?? (!$payment && $method !== 'Cash on Pickup' ? 'manual' : null),
                    'wallet_reference' => $paymentData['wallet_reference'] ?? null,
                    'notes' => $validated['notes'] ?? 'Online Reservation',
                ]);
            } catch (QueryException $e) {
                if ((string) $e->getCode() === '23000') {
                    throw ValidationException::withMessages([
                        'payment_reference' => 'This payment reference is already recorded. Please check your transaction or contact the ICS council.',
                    ]);
                }
                throw $e;
            }
            foreach ($quote['products'] as $id => $product) {
                $product->current_stock -= $quote['quantities'][$id];
                $product->units_reserved += $quote['quantities'][$id];
                if (is_array($product->sizes)) {
                    $sizes = $product->sizes;
                    foreach ($quote['sizes'][$id] as $size => $quantity) {
                        $sizes[$size] -= $quantity;
                    }
                    $product->sizes = $sizes;
                }
                $product->save();
            }
            if ($payment) {
                $payment->update(['reservation_id' => $reservation->id]);
            }
            ActivityLog::record('CREATE', "Reservation [{$reservation->ref_code}] via {$method}: {$paymentStatus}. Total PHP ".number_format($reservation->total_amount, 2), $student['student_id'], $student['name'], 'Reservations');

            return response()->json(['success' => true, 'message' => 'Your reservation has been placed successfully!', 'reservation' => $reservation]);
        }, 3);
    }

    /**
     * ADMIN: Update status of Reservation (Pending -> Ready for Pickup -> Claimed)
     */
    public function updateReservationStatus(Request $request, $id)
    {
        $actor = session('student_user') ?? [];
        $authorized = $this->isAuthorizedAdmin($request);
        $validated = $request->validate([
            'status' => 'required|in:Pending,Ready for Pickup,Claimed,Cancelled',
            'payment_status' => 'nullable|in:Unpaid,Pending Verification,Verified,Paid on Pickup',
        ]);
        $newStatus = $validated['status'];

        return DB::transaction(function () use ($request, $validated, $id, $actor, $authorized, $newStatus) {
            $reservation = is_numeric($id)
                ? Reservation::whereKey($id)->lockForUpdate()->first()
                : Reservation::where('ref_code', $id)->lockForUpdate()->first();
            if (!$reservation) {
                $reservation = Reservation::where('ref_code', $id)->lockForUpdate()->first();
            }
            if (!$reservation) {
                $reservation = Reservation::whereKey($id)->lockForUpdate()->firstOrFail();
            }

            $oldStatus = $reservation->status;
            $actorOnepass = is_array($actor) && (($actor['onepass_authenticated'] ?? false) === true);
            $ownerCancellation = $newStatus === 'Cancelled' && $oldStatus !== 'Claimed'
                && $actorOnepass
                && (string) $reservation->student_id === (string) ($actor['student_id'] ?? '')
                && !$request->has('payment_status');
            abort_unless($authorized || $ownerCancellation, 403, 'Only authorized ICS officers can update payment or order status.');

            // Conflict prevention: If there is an unresolved support ticket for this reservation, block claiming/readying
            if (in_array($newStatus, ['Claimed', 'Ready for Pickup'])) {
                $activeTicket = SupportTicket::where('reservation_ref', $reservation->ref_code)
                    ->whereIn('status', ['Open', 'In Progress'])
                    ->lockForUpdate()
                    ->first();

                if ($activeTicket) {
                    return response()->json([
                        'success' => false,
                        'message' => "Cannot mark as {$newStatus}: This reservation has an active Helpdesk Support Ticket [{$activeTicket->ticket_code} - {$activeTicket->reason}]. Please resolve or address the ticket first to prevent conflicts.",
                    ], 422);
                }
            }

            $paymentStatus = $reservation->payment_status;
            if ($paymentStatus !== 'Test Payment' && $request->filled('payment_status')) {
                $paymentStatus = $validated['payment_status'];
                if ($paymentStatus === 'Verified' && !$reservation->payment_reference && !$reservation->receipt_image) {
                    throw ValidationException::withMessages(['payment_status' => 'Payment needs a transaction reference or receipt before verification.']);
                }
            }
            if (in_array($newStatus, ['Ready for Pickup', 'Claimed']) && $reservation->payment_method !== 'Cash on Pickup'
                && !in_array($paymentStatus, ['Verified', 'Test Payment'])) {
                throw ValidationException::withMessages(['payment_status' => 'Verify the online payment before preparing or releasing this order.']);
            }
            if ($newStatus === 'Claimed' && $reservation->payment_method === 'Cash on Pickup') {
                $paymentStatus = 'Paid on Pickup';
            }
            $reservation->status = $newStatus;
            $reservation->payment_status = $paymentStatus;

            // Set or clear physical pickup claim timestamp & releasing officer
            if ($newStatus === 'Claimed') {
                if (!$reservation->claimed_at) {
                    $reservation->claimed_at = now();
                }
                $currentAdminName = session('student_user.name') ?? session('admin_user.name') ?? 'ICS Officer';
                $reservation->claimed_by = $request->input('claimed_by', $currentAdminName);
            } elseif ($oldStatus === 'Claimed' && $newStatus !== 'Claimed') {
                $reservation->claimed_at = null;
                $reservation->claimed_by = null;
            }

            $reservation->save();

            // If changed to 'Claimed': move item count from reserved to sold
            if ($oldStatus !== 'Claimed' && $newStatus === 'Claimed') {
                if (is_array($reservation->items)) {
                    foreach ($reservation->items as $item) {
                        $productKey = $item['productId'] ?? '';
                        $prod = Product::where(function ($q) use ($productKey) {
                            if ($productKey !== '' && $productKey !== null) {
                                $q->where('item_code', $productKey);
                                if (is_numeric($productKey)) {
                                    $q->orWhere('id', (int) $productKey);
                                }
                            } else {
                                $q->whereRaw('1 = 0');
                            }
                        })->lockForUpdate()->first();
                        if ($prod) {
                            $qty = intval($item['quantity'] ?? 1);
                            $prod->units_reserved = max(0, ($prod->units_reserved ?? 0) - $qty);
                            $prod->units_sold = ($prod->units_sold ?? 0) + $qty;
                            $prod->save();
                        }
                    }
                }
            }

            // If changed to 'Cancelled': return reserved quantity back to available stock
            if ($oldStatus !== 'Cancelled' && $newStatus === 'Cancelled') {
                if (is_array($reservation->items)) {
                    foreach ($reservation->items as $item) {
                        $productKey = $item['productId'] ?? '';
                        $prod = Product::where(function ($q) use ($productKey) {
                            if ($productKey !== '' && $productKey !== null) {
                                $q->where('item_code', $productKey);
                                if (is_numeric($productKey)) {
                                    $q->orWhere('id', (int) $productKey);
                                }
                            } else {
                                $q->whereRaw('1 = 0');
                            }
                        })->lockForUpdate()->first();
                        if ($prod) {
                            $qty = intval($item['quantity'] ?? 1);
                            $prod->units_reserved = max(0, ($prod->units_reserved ?? 0) - $qty);
                            $prod->current_stock = ($prod->current_stock ?? 0) + $qty;

                            // Also restore size count
                            if (is_array($prod->sizes) && isset($item['size']) && isset($prod->sizes[$item['size']])) {
                                $sizes = $prod->sizes;
                                $sizes[$item['size']] = ($sizes[$item['size']] ?? 0) + $qty;
                                $prod->sizes = $sizes;
                            }

                            $prod->save();
                        }
                    }
                }
            }

            // Record in Audit Trail log
            $operatorCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';
            $operatorName = session('student_user.name') ?? session('admin_user.name') ?? 'ICS Officer';

            if ($newStatus === 'Claimed') {
                // Detailed physical release log entry with item breakdown & timestamps
                $itemListSummary = [];
                if (is_array($reservation->items)) {
                    foreach ($reservation->items as $it) {
                        $qty = $it['quantity'] ?? 1;
                        $itemName = $it['name'] ?? $it['productId'] ?? 'Item';
                        $size = isset($it['size']) && !empty($it['size']) ? " ({$it['size']})" : '';
                        $itemListSummary[] = "{$qty}x {$itemName}{$size}";
                    }
                }
                $itemsText = !empty($itemListSummary) ? implode(', ', $itemListSummary) : 'Merchandise Items';
                $purchasedDateStr = $reservation->created_at ? $reservation->created_at->format('M d, Y h:i A') : 'N/A';
                $claimedDateStr = $reservation->claimed_at ? $reservation->claimed_at->format('M d, Y h:i A') : now()->format('M d, Y h:i A');

                ActivityLog::record(
                    'CLAIM',
                    "CLAIMED/RELEASED [{$reservation->ref_code}] to {$reservation->student_name} ({$reservation->student_id}). Purchased: {$purchasedDateStr} | Claimed: {$claimedDateStr} | Items: {$itemsText} | Total: PHP " . number_format($reservation->total_amount, 2) . " | Released By: {$reservation->claimed_by}",
                    $operatorCode,
                    $operatorName,
                    'Releases & Claiming'
                );
            } else {
                ActivityLog::record(
                    'UPDATE',
                    "Updated reservation [{$reservation->ref_code}] status: '{$oldStatus}' -> '{$newStatus}'",
                    $operatorCode,
                    $operatorName,
                    'Reservations'
                );
            }

            return response()->json([
                'success' => true,
                'message' => "Reservation status updated to {$newStatus}",
                'reservation' => $reservation,
            ]);
        }, 3);
    }
    /**
     * ADMIN: Permanently Delete Reservation from database and UI
     */
    public function destroyReservation($id)
    {
        $request = request();
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $reservation = is_numeric($id) ? Reservation::find($id) : Reservation::where('ref_code', $id)->first();
        if (!$reservation) {
            $reservation = Reservation::where('ref_code', $id)->first() ?? Reservation::findOrFail($id);
        }
        $refCode = $reservation->ref_code;
        $status = $reservation->status;

        // If not already Claimed or Cancelled, restore reserved units back to available stock
        if ($status !== 'Claimed' && $status !== 'Cancelled') {
            if (is_array($reservation->items)) {
                foreach ($reservation->items as $item) {
                    $prod = Product::where('item_code', $item['productId'] ?? '')
                        ->orWhere('id', $item['productId'] ?? 0)
                        ->first();
                    if ($prod) {
                        $qty = intval($item['quantity'] ?? 1);
                        $prod->units_reserved = max(0, ($prod->units_reserved ?? 0) - $qty);
                        $prod->current_stock = ($prod->current_stock ?? 0) + $qty;
                        if (is_array($prod->sizes) && isset($item['size']) && isset($prod->sizes[$item['size']])) {
                            $sizes = $prod->sizes;
                            $sizes[$item['size']] = ($sizes[$item['size']] ?? 0) + $qty;
                            $prod->sizes = $sizes;
                        }
                        $prod->save();
                    }
                }
            }
        }

        // Delete any related support tickets
        SupportTicket::where('reservation_ref', $refCode)->delete();

        // Delete the reservation from database
        $reservation->delete();

        // Record in Audit Trail log
        $operatorCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';
        $operatorName = session('student_user.name') ?? session('admin_user.name') ?? 'ICS Officer';
        ActivityLog::record(
            'DELETE',
            "Permanently deleted reservation [{$refCode}] ({$status}) from database records",
            $operatorCode,
            $operatorName,
            'Reservations'
        );

        return response()->json([
            'success' => true,
            'message' => "Reservation [{$refCode}] permanently deleted from database.",
            'deleted_id' => $id,
            'ref_code' => $refCode
        ]);
    }

    /**
     * ADMIN: Bulk Delete Selected Reservations (e.g. from Claimed Ledger)
     */
    public function bulkDeleteReservations(Request $request)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $ids = $request->input('ids', []);
        if (empty($ids) || !is_array($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'No reservations selected for deletion.'
            ], 422);
        }

        $deletedCount = 0;
        $deletedRefs = [];

        foreach ($ids as $id) {
            $reservation = Reservation::find($id);
            if (!$reservation) continue;

            $refCode = $reservation->ref_code;
            $status = $reservation->status;

            // If not already Claimed or Cancelled, restore reserved units back to stock
            if ($status !== 'Claimed' && $status !== 'Cancelled') {
                if (is_array($reservation->items)) {
                    foreach ($reservation->items as $item) {
                        $prod = Product::where('item_code', $item['productId'] ?? '')
                            ->orWhere('id', $item['productId'] ?? 0)
                            ->first();
                        if ($prod) {
                            $qty = intval($item['quantity'] ?? 1);
                            $prod->units_reserved = max(0, ($prod->units_reserved ?? 0) - $qty);
                            $prod->current_stock = ($prod->current_stock ?? 0) + $qty;
                            if (is_array($prod->sizes) && isset($item['size']) && isset($prod->sizes[$item['size']])) {
                                $sizes = $prod->sizes;
                                $sizes[$item['size']] = ($sizes[$item['size']] ?? 0) + $qty;
                                $prod->sizes = $sizes;
                            }
                            $prod->save();
                        }
                    }
                }
            }

            // Delete support tickets
            SupportTicket::where('reservation_ref', $refCode)->delete();

            $reservation->delete();
            $deletedCount++;
            $deletedRefs[] = $refCode;
        }

        $operatorCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';
        $operatorName = session('student_user.name') ?? session('admin_user.name') ?? 'ICS Officer';
        ActivityLog::record(
            'DELETE',
            "Bulk deleted {$deletedCount} reservation(s) [" . implode(', ', array_slice($deletedRefs, 0, 5)) . ($deletedCount > 5 ? '...' : '') . "] from database records",
            $operatorCode,
            $operatorName,
            'Reservations'
        );

        return response()->json([
            'success' => true,
            'message' => "Successfully deleted {$deletedCount} reservation(s).",
            'deleted_count' => $deletedCount,
            'deleted_ids' => $ids
        ]);
    }

    /**
     * ADMIN: Delete All Claimed Reservations from Release Ledger
     */
    public function deleteAllClaimedReservations(Request $request)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $claimed = Reservation::where('status', 'Claimed')->get();
        $count = $claimed->count();

        if ($count === 0) {
            return response()->json([
                'success' => true,
                'message' => 'No claimed reservations to delete.',
                'deleted_count' => 0
            ]);
        }

        foreach ($claimed as $r) {
            SupportTicket::where('reservation_ref', $r->ref_code)->delete();
            $r->delete();
        }

        $operatorCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';
        $operatorName = session('student_user.name') ?? session('admin_user.name') ?? 'ICS Officer';
        ActivityLog::record(
            'DELETE',
            "Deleted all {$count} claimed reservation(s) from release ledger.",
            $operatorCode,
            $operatorName,
            'Claimed Ledger'
        );

        return response()->json([
            'success' => true,
            'message' => "Successfully deleted all {$count} claimed reservation(s).",
            'deleted_count' => $count
        ]);
    }


    /**
     * ADMIN: Add new Merchandise Item (supports picture upload)
     */
    public function storeProduct(Request $request)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $validated = $request->validate([
            'item_code'    => 'required|string|unique:products,item_code|max:50',
            'name'         => 'required|string|max:255',
            'category'     => 'required|string|max:50',
            'dept'         => 'nullable|string|max:50',
            'gender'       => 'nullable|string|max:50',
            'price'        => 'required|numeric|min:0',
            'material'     => 'nullable|string|max:255',
            'description'  => 'nullable|string',
            'sizes'        => 'nullable',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'image_preset' => 'nullable|string',
        ]);

        $imagePath = 'images/male_polo.jpg'; // default image path

        // Handle file upload if an image was uploaded from local computer
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $fileName = time() . '_' . Str::slug($validated['name']) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/products'), $fileName);
            $imagePath = 'uploads/products/' . $fileName;
        } elseif (!empty($validated['image_preset'])) {
            $imagePath = $validated['image_preset'];
        }

        // Sizes inventory breakdown
        $sizes = ['XS' => 10, 'S' => 20, 'M' => 30, 'L' => 25, 'XL' => 15, '2XL' => 5, '3XL' => 2];
        if (!empty($validated['sizes'])) {
            if (is_array($validated['sizes'])) {
                $sizes = $validated['sizes'];
            } elseif (is_string($validated['sizes'])) {
                $decoded = json_decode($validated['sizes'], true);
                if (is_array($decoded)) $sizes = $decoded;
            }
        }

        $totalStock = array_sum($sizes);

        $product = Product::create([
            'item_code'      => strtoupper(trim($validated['item_code'])),
            'name'           => $validated['name'],
            'category'       => $validated['category'],
            'dept'           => $validated['dept'] ?? 'all',
            'gender'         => $validated['gender'] ?? 'Unisex',
            'price'          => $validated['price'],
            'material'       => $validated['material'] ?? '',
            'description'    => $validated['description'] ?? '',
            'image_path'     => $imagePath,
            'sizes'          => $sizes,
            'initial_stock'  => $totalStock,
            'current_stock'  => $totalStock,
            'units_sold'     => 0,
            'units_reserved' => 0,
            'is_active'      => true,
        ]);

        $operatorCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';
        $operatorName = session('student_user.name') ?? session('admin_user.name') ?? 'ICS Officer';

        ActivityLog::record(
            'CREATE',
            "Added new merchandise item: '{$product->name}' [{$product->item_code}] with initial stock: {$totalStock}",
            $operatorCode,
            $operatorName,
            'Information Management'
        );

        return response()->json([
            'success' => true,
            'message' => 'Merchandise item created successfully!',
            'product' => $product,
        ]);
    }

    /**
     * ADMIN: Update Product details and replace image (Edit Photo & Details)
     */
    public function updateProduct(Request $request, $id)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'category'     => 'required|string|max:50',
            'dept'         => 'nullable|string|max:50',
            'gender'       => 'nullable|string|max:50',
            'price'        => 'required|numeric|min:0',
            'material'     => 'nullable|string|max:255',
            'description'  => 'nullable|string',
            'sizes'        => 'nullable',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'image_preset' => 'nullable|string',
        ]);

        // Replace picture if a new image was uploaded
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $fileName = time() . '_' . Str::slug($validated['name']) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/products'), $fileName);
            $product->image_path = 'uploads/products/' . $fileName;
        } elseif (!empty($validated['image_preset'])) {
            $product->image_path = $validated['image_preset'];
        }

        $product->name = $validated['name'];
        $product->category = $validated['category'];
        if (isset($validated['dept'])) $product->dept = $validated['dept'];
        if (isset($validated['gender'])) $product->gender = $validated['gender'];
        $product->price = $validated['price'];
        if (isset($validated['material'])) $product->material = $validated['material'];
        if (isset($validated['description'])) $product->description = $validated['description'];

        // Update sizes inventory breakdown if submitted
        if (!empty($validated['sizes'])) {
            if (is_array($validated['sizes'])) {
                $product->sizes = $validated['sizes'];
                $product->current_stock = array_sum($validated['sizes']);
            } elseif (is_string($validated['sizes'])) {
                $decoded = json_decode($validated['sizes'], true);
                if (is_array($decoded)) {
                    $product->sizes = $decoded;
                    $product->current_stock = array_sum($decoded);
                }
            }
        }

        $product->save();

        $operatorCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';
        $operatorName = session('student_user.name') ?? session('admin_user.name') ?? 'ICS Officer';

        ActivityLog::record(
            'UPDATE',
            "Updated details and photo for item: '{$product->name}' [{$product->item_code}]",
            $operatorCode,
            $operatorName,
            'Information Management'
        );

        return response()->json([
            'success' => true,
            'message' => 'Product and photo updated successfully!',
            'product' => $product,
        ]);
    }

    /**
     * ADMIN: Delete Product
     */
    public function deleteProduct($id)
    {
        $request = request();
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $product = Product::findOrFail($id);
        $name = $product->name;
        $code = $product->item_code;
        $product->delete();

        $operatorCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';
        $operatorName = session('student_user.name') ?? session('admin_user.name') ?? 'ICS Officer';

        ActivityLog::record(
            'DELETE',
            "Deleted merchandise item: '{$name}' [{$code}]",
            $operatorCode,
            $operatorName,
            'Information Management'
        );

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully.',
        ]);
    }

    /**
     * ADMIN: Add New User (User Management CRUD)
     * Strictly verifies email against the OnePass student database
     */
    public function storeUser(Request $request)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $validated = $request->validate([
            'user_code'  => 'required|string|unique:system_users,user_code|max:50',
            'name'       => 'nullable|string|max:255',
            'email'      => 'required|email|unique:system_users,email|max:255',
            'role'       => 'required|string|max:50',
            'department' => 'nullable|string|max:100',
        ]);

        $searchEmail = strtolower(trim($validated['email']));

        // Database Guard: Verify that the email exists in the verified students database
        $student = \App\Models\Student::whereRaw('LOWER(TRIM(email)) = ?', [$searchEmail])->first();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => "Hindi mahanap ang email [{$validated['email']}] sa database. Kailangang rehistrado o nakapag-login na ang estudyante sa OnePass gamit ang exactong email na ito bago mabigyan ng admin access.",
            ], 422);
        }

        // Auto-match exact student attributes if name or dept wasn't provided
        $userName = !empty($validated['name']) ? trim($validated['name']) : $student->name;
        $userDept = !empty($validated['department']) ? trim($validated['department']) : ($student->department ?: 'AIS');

        // Ensure the promoted student is also marked Enrolled so ordering is never blocked.
        if ($student->status !== 'Enrolled' && !$student->isBanned()) {
            $student->update(['status' => 'Enrolled', 'snoozed_until' => null]);
        }

        $user = SystemUser::create([
            'user_code'  => strtoupper(trim($validated['user_code'])),
            'name'       => $userName,
            'email'      => $searchEmail,
            'role'       => $validated['role'],
            'department' => $userDept,
            'status'     => 'Active',
        ]);

        $adminName = session('student_user.name') ?? 'Admin';
        $adminCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';

        ActivityLog::record(
            'CREATE',
            "Registered system user account: '{$user->name}' ({$user->role}) [{$user->user_code}] linked to OnePass email [{$user->email}]",
            $adminCode,
            $adminName,
            'User Management'
        );

        return response()->json([
            'success' => true,
            'message' => "User account matagumpay na na-create para kay {$user->name} ({$user->email})!",
            'user' => $user,
        ]);
    }

    /**
     * ADMIN: Update User
     * Strictly verifies email against the OnePass student database
     */
    public function updateUser(Request $request, $id)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $user = SystemUser::findOrFail($id);

        $validated = $request->validate([
            'name'       => 'nullable|string|max:255',
            'email'      => 'required|email|max:255|unique:system_users,email,' . $id,
            'role'       => 'required|string|max:50',
            'department' => 'nullable|string|max:100',
            'status'     => 'required|in:Active,Inactive',
        ]);

        $searchEmail = strtolower(trim($validated['email']));

        // Database Guard: Ensure updated email exists in students (or keep existing admin email).
        $student = \App\Models\Student::whereRaw('LOWER(TRIM(email)) = ?', [$searchEmail])->first();
        if (!$student && $searchEmail !== strtolower(trim((string) $user->email))) {
            return response()->json([
                'success' => false,
                'message' => "Hindi mahanap ang email [{$validated['email']}] sa database. Kailangang rehistrado sa OnePass ang account na ito.",
            ], 422);
        }

        $validated['email'] = $searchEmail;
        if (empty($validated['name'])) {
            $validated['name'] = $student ? $student->name : $user->name;
        }

        $user->update($validated);

        $adminName = session('student_user.name') ?? 'Admin';
        $adminCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';

        ActivityLog::record(
            'UPDATE',
            "Updated account info for '{$user->name}' [{$user->user_code}]",
            $adminCode,
            $adminName,
            'User Management'
        );

        return response()->json([
            'success' => true,
            'message' => 'User account updated successfully!',
            'user' => $user,
        ]);
    }

    /**
     * ADMIN: Delete User
     */
    public function deleteUser($id)
    {
        $request = request();
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $user = SystemUser::findOrFail($id);
        $actorEmail = strtolower(trim((string) (session('student_user.email') ?? session('admin_user.email') ?? '')));
        $actorRole = strtolower(trim((string) (session('admin_user.role') ?? '')));
        $targetRole = strtolower(trim((string) $user->role));
        $isMasterRole = static fn (string $role): bool => str_contains($role, 'super') || str_contains($role, 'master');

        if ($actorEmail !== '' && $actorEmail === strtolower(trim((string) $user->email))) {
            return response()->json(['success' => false, 'message' => 'You cannot delete your own active administrator account.'], 403);
        }
        if ($isMasterRole($targetRole) && !$isMasterRole($actorRole)) {
            return response()->json(['success' => false, 'message' => 'Only a Master/Super Admin can remove another Master/Super Admin account.'], 403);
        }

        $name = $user->name;
        $code = $user->user_code;
        $user->delete();

        $adminName = session('student_user.name') ?? session('admin_user.name') ?? 'Admin';
        $adminCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';

        ActivityLog::record(
            'DELETE',
            "Deleted user account: '{$name}' [{$code}]",
            $adminCode,
            $adminName,
            'User Management'
        );

        return response()->json([
            'success' => true,
            'message' => 'User account deleted successfully.',
        ]);
    }

    /**
     * Helper: Extract student buyers for a specific product.
     */
    public function getBuyersForProduct($product, $reservations = null)
    {
        if ($reservations === null) {
            $reservations = Reservation::where('status', '!=', 'Cancelled')
                ->orderBy('created_at', 'desc')
                ->get();
        }

        $buyers = [];
        foreach ($reservations as $r) {
            if (!is_array($r->items)) continue;
            foreach ($r->items as $it) {
                $itId = $it['productId'] ?? $it['id'] ?? null;
                $itName = $it['name'] ?? $it['productName'] ?? null;

                $match = false;
                if ($itId && ($itId == $product->id || strtolower((string)$itId) === strtolower((string)$product->item_code))) {
                    $match = true;
                } elseif ($itName && strtolower(trim((string)$itName)) === strtolower(trim((string)$product->name))) {
                    $match = true;
                }

                if ($match) {
                    $qty = intval($it['quantity'] ?? 1);
                    $price = floatval($it['price'] ?? $product->price);
                    $buyers[] = [
                        'reservation_id' => $r->id,
                        'ref_code'       => $r->ref_code,
                        'student_id'     => $r->student_id,
                        'student_name'   => $r->student_name,
                        'department'     => $r->department ?? 'ICS',
                        'year_level'     => $r->year_level ?? 'N/A',
                        'contact'        => $r->contact ?? 'N/A',
                        'quantity'       => $qty,
                        'size'           => $it['size'] ?? 'Standard',
                        'unit_price'     => $price,
                        'subtotal'       => $qty * $price,
                        'ordered_at'     => $r->created_at ? $r->created_at->format('Y-m-d h:i A') : 'N/A',
                        'ordered_display'=> $r->created_at ? $r->created_at->format('M d, Y h:i A') : 'N/A',
                        'claimed_at'     => $r->claimed_at ? $r->claimed_at->format('Y-m-d h:i A') : ($r->status === 'Claimed' && $r->updated_at ? $r->updated_at->format('Y-m-d h:i A') : 'Pending Pickup'),
                        'claimed_display'=> $r->claimed_at ? $r->claimed_at->format('M d, Y h:i A') : ($r->status === 'Claimed' && $r->updated_at ? $r->updated_at->format('M d, Y h:i A') : 'Pending Pickup'),
                        'status'         => $r->status,
                        'payment_method' => $r->payment_method ?? 'Cash on Pickup',
                        'payment_status' => $r->payment_status ?? 'Paid',
                        'claimed_by'     => $r->claimed_by ?? ($r->status === 'Claimed' ? 'Admin Officer' : 'N/A'),
                    ];
                }
            }
        }
        return $buyers;
    }

    /**
     * REPORTS: Download Sales vs Stock CSV file
     * Supports:
     * - Single Item Download: ?product_id=X (includes inventory summary + full buyer breakdown)
     * - Selected Items Download: ?product_ids=1,2,3
     * - All Merchandise Master Download (default)
     */
    public function exportReportCsv(Request $request)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $productId = $request->query('product_id');
        $productIds = $request->query('product_ids');

        $adminCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';
        $adminName = session('student_user.name') ?? session('admin_user.name') ?? 'Admin';

        // 1. Single Product Export ("makikita don kung ilan bumili or ano")
        if (!empty($productId) && $productId !== 'all') {
            $product = Product::where('id', $productId)
                ->orWhere('item_code', $productId)
                ->firstOrFail();

            $buyers = $this->getBuyersForProduct($product);
            $initial = $product->initial_stock > 0 ? $product->initial_stock : ($product->current_stock + $product->units_sold + $product->units_reserved);
            $status = $product->current_stock <= 0 ? 'Out of Stock' : ($product->current_stock < 20 ? 'Low Stock' : 'In Stock');
            $revenue = $product->units_sold * $product->price;

            $cleanCode = preg_replace('/[^A-Za-z0-9_-]/', '_', $product->item_code);
            $filename = "ICS_Sales_Report_{$cleanCode}_" . date('Ymd_His') . '.csv';

            $headers = [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($product, $buyers, $initial, $status, $revenue) {
                $handle = fopen('php://output', 'w');
                // Write UTF-8 BOM for Microsoft Excel Philippine Peso (₱) symbol support
                fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

                fputcsv($handle, ['========================================================================================']);
                fputcsv($handle, ['NAVOTAS POLYTECHNIC COLLEGE - INSTITUTE OF COMPUTER STUDIES']);
                fputcsv($handle, ['OFFICIAL SINGLE PRODUCT SALES & STUDENT BUYERS DISTRIBUTION AUDIT REPORT']);
                fputcsv($handle, ['Report Generated: ' . date('Y-m-d h:i:s A')]);
                fputcsv($handle, ['========================================================================================']);
                fputcsv($handle, []);

                // 1. Inventory & Financial Specifications
                fputcsv($handle, ['[1. PRODUCT INVENTORY & SALES SPECIFICATIONS]']);
                fputcsv($handle, ['Item Code', 'Product Name', 'Category', 'Unit Price (PHP)', 'Initial Stock', 'Claimed (Sold)', 'Reserved', 'Available Stock', 'Total Revenue (PHP)', 'Stock Status']);
                fputcsv($handle, [
                    $product->item_code,
                    $product->name,
                    strtoupper($product->category),
                    number_format($product->price, 2),
                    $initial,
                    $product->units_sold,
                    $product->units_reserved,
                    $product->current_stock,
                    number_format($revenue, 2),
                    $status
                ]);
                fputcsv($handle, []);

                // 2. Buyer Summary Metrics ("Makikita don kung ilan bumili")
                $totalOrderedUnits = array_sum(array_column($buyers, 'quantity'));
                $totalOrderValue = array_sum(array_column($buyers, 'subtotal'));

                fputcsv($handle, ['[2. BUYER SUMMARY METRICS - ILAN ANG BUMILI]']);
                fputcsv($handle, ['Total Student Orders / Purchases Registered:', count($buyers)]);
                fputcsv($handle, ['Total Units Sold / Claimed (Physical Pickups):', $product->units_sold]);
                fputcsv($handle, ['Total Units Currently Reserved (Pending Pickup):', $product->units_reserved]);
                fputcsv($handle, ['Total Units Ordered Across All Statuses:', $totalOrderedUnits]);
                fputcsv($handle, ['Total Remitted Revenue (PHP):', number_format($revenue, 2)]);
                fputcsv($handle, []);

                // 3. Official Buyers Ledger ("Sinu-sino at Ilan ang Bumili")
                fputcsv($handle, ['[3. OFFICIAL STUDENT BUYERS & DISTRIBUTION LEDGER]']);
                fputcsv($handle, [
                    '#',
                    'Student Number (ID)',
                    'Student Buyer Name',
                    'Department / Program',
                    'Year Level',
                    'Contact Number',
                    'Quantity Purchased',
                    'Size',
                    'Unit Price (PHP)',
                    'Subtotal Amount (PHP)',
                    'Order Ref Code',
                    'Date Ordered',
                    'Date Claimed (Pickup)',
                    'Order Status',
                    'Payment Method',
                    'Released By'
                ]);

                if (empty($buyers)) {
                    fputcsv($handle, ['No student orders recorded for this merchandise item yet.']);
                } else {
                    foreach ($buyers as $i => $b) {
                        fputcsv($handle, [
                            $i + 1,
                            $b['student_id'],
                            $b['student_name'],
                            $b['department'],
                            $b['year_level'],
                            $b['contact'],
                            $b['quantity'],
                            $b['size'],
                            number_format($b['unit_price'], 2),
                            number_format($b['subtotal'], 2),
                            $b['ref_code'],
                            $b['ordered_at'],
                            $b['claimed_at'],
                            $b['status'],
                            $b['payment_method'],
                            $b['claimed_by']
                        ]);
                    }
                }

                fputcsv($handle, []);
                fputcsv($handle, ['TOTAL BUYERS RECORDED:', count($buyers)]);
                fputcsv($handle, ['TOTAL UNITS ORDERED:', $totalOrderedUnits]);
                fputcsv($handle, ['TOTAL SALES VALUE (PHP):', number_format($totalOrderValue, 2)]);

                fclose($handle);
            };

            ActivityLog::record(
                'READ',
                "Downloaded Single Product Sales & Buyers CSV Report for [{$product->name} ({$product->item_code})]",
                $adminCode,
                $adminName,
                'Reports'
            );

            return response()->stream($callback, 200, $headers);
        }

        // 2. Selected Products or All Products
        if (!empty($productIds)) {
            $ids = is_array($productIds) ? $productIds : explode(',', $productIds);
            $products = Product::whereIn('id', $ids)->get();
        } else {
            $products = Product::all();
        }

        $allReservations = Reservation::where('status', '!=', 'Cancelled')
            ->orderBy('created_at', 'desc')
            ->get();

        $filename = 'ICS_Sales_vs_Stock_' . (!empty($productIds) ? 'Selected_Items_' : 'Master_Report_') . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $self = $this;
        $callback = function () use ($products, $allReservations, $self) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['========================================================================================']);
            fputcsv($handle, ['NAVOTAS POLYTECHNIC COLLEGE - INSTITUTE OF COMPUTER STUDIES']);
            fputcsv($handle, ['OFFICIAL MERCHANDISE SALES VS STOCK & BUYERS AUDIT REPORT']);
            fputcsv($handle, ['Report Generated: ' . date('Y-m-d h:i:s A')]);
            fputcsv($handle, ['========================================================================================']);
            fputcsv($handle, []);

            // Summary Table
            fputcsv($handle, ['[1. MERCHANDISE SALES & STOCK INVENTORY MASTER SUMMARY]']);
            fputcsv($handle, ['Item Code', 'Product Name', 'Category', 'Price (PHP)', 'Initial Stock', 'Claimed (Sold)', 'Reserved', 'Available Stock', 'Total Revenue (PHP)', 'Stock Status']);

            $totalInitial = 0;
            $totalSold = 0;
            $totalReserved = 0;
            $totalStock = 0;
            $totalRev = 0;

            foreach ($products as $p) {
                $initial = $p->initial_stock > 0 ? $p->initial_stock : ($p->current_stock + $p->units_sold + $p->units_reserved);
                $status = $p->current_stock <= 0 ? 'Out of Stock' : ($p->current_stock < 20 ? 'Low Stock' : 'In Stock');
                $rev = $p->units_sold * $p->price;

                $totalInitial += $initial;
                $totalSold += $p->units_sold;
                $totalReserved += $p->units_reserved;
                $totalStock += $p->current_stock;
                $totalRev += $rev;

                fputcsv($handle, [
                    $p->item_code,
                    $p->name,
                    strtoupper($p->category),
                    number_format($p->price, 2),
                    $initial,
                    $p->units_sold,
                    $p->units_reserved,
                    $p->current_stock,
                    number_format($rev, 2),
                    $status
                ]);
            }

            fputcsv($handle, [
                'TOTALS',
                count($products) . ' Items',
                '',
                '',
                $totalInitial,
                $totalSold,
                $totalReserved,
                $totalStock,
                number_format($totalRev, 2),
                '100% Audited'
            ]);
            fputcsv($handle, []);

            // Breakdown by Product
            fputcsv($handle, ['[2. DETAILED STUDENT BUYERS BREAKDOWN BY ITEM]']);
            fputcsv($handle, ['Product Code', 'Product Name', 'Student ID', 'Student Name', 'Program / Dept', 'Qty', 'Size', 'Subtotal (PHP)', 'Status', 'Date Ordered', 'Date Claimed', 'Claim Ref']);

            foreach ($products as $p) {
                $buyers = $self->getBuyersForProduct($p, $allReservations);
                if (empty($buyers)) {
                    fputcsv($handle, [$p->item_code, $p->name, 'NO BUYERS YET', '', '', '', '', '', '', '', '', '']);
                } else {
                    foreach ($buyers as $b) {
                        fputcsv($handle, [
                            $p->item_code,
                            $p->name,
                            $b['student_id'],
                            $b['student_name'],
                            $b['department'] . ' - ' . $b['year_level'],
                            $b['quantity'],
                            $b['size'],
                            number_format($b['subtotal'], 2),
                            $b['status'],
                            $b['ordered_at'],
                            $b['claimed_at'],
                            $b['ref_code']
                        ]);
                    }
                }
            }

            fclose($handle);
        };

        ActivityLog::record(
            'READ',
            'Downloaded Merchandise Sales vs Stock CSV Report (' . count($products) . ' products)',
            $adminCode,
            $adminName,
            'Reports'
        );

        return response()->stream($callback, 200, $headers);
    }

    /**
     * REPORTS: Export Official Merchandise Sales & Distribution as Printable PDF Document
     * Formatted with institutional header, single item or master breakdown, student buyer records, and certifying signatures.
     */
    public function exportReportPdf(Request $request)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $productId = $request->query('product_id');
        $productIds = $request->query('product_ids');

        $operatorName = session('student_user.name') ?? session('admin_user.name') ?? 'ICS Officer';
        $operatorCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';

        // 1. Single Product View ("makikita don kung ilan bumili or ano")
        if (!empty($productId) && $productId !== 'all') {
            $product = Product::where('id', $productId)
                ->orWhere('item_code', $productId)
                ->firstOrFail();

            $buyers = $this->getBuyersForProduct($product);
            $initial = $product->initial_stock > 0 ? $product->initial_stock : ($product->current_stock + $product->units_sold + $product->units_reserved);

            $metrics = [
                'total_buyers'  => count($buyers),
                'total_ordered' => array_sum(array_column($buyers, 'quantity')),
                'claimed_units' => $product->units_sold,
                'pending_units' => $product->units_reserved,
                'revenue'       => $product->units_sold * $product->price,
                'gross_sales'   => array_sum(array_column($buyers, 'subtotal')),
                'initial_stock' => $initial,
            ];

            ActivityLog::record(
                'READ',
                "Generated and viewed Single Product Sales & Buyers PDF Report for [{$product->name} ({$product->item_code})]",
                $operatorCode,
                $operatorName,
                'Reports'
            );

            $isSingle = true;
            $pageTitle = "Sales & Buyers Report - {$product->name}";
            $reportTitle = "Official Product Sales & Student Distribution Report";

            return view('reports.sales_pdf', compact('product', 'buyers', 'metrics', 'operatorName', 'operatorCode', 'isSingle', 'pageTitle', 'reportTitle'));
        }

        // 2. Selected Products or All Products View
        if (!empty($productIds)) {
            $ids = is_array($productIds) ? $productIds : explode(',', $productIds);
            $products = Product::whereIn('id', $ids)->get();
        } else {
            $products = Product::where('is_active', true)->orderBy('id', 'asc')->get();
        }

        $allReservations = Reservation::where('status', '!=', 'Cancelled')
            ->orderBy('created_at', 'desc')
            ->get();

        $salesVsStock = [];
        $totalInitialStock = 0;
        $totalSoldUnits = 0;
        $totalReservedUnits = 0;
        $totalStockUnits = 0;
        $totalRevenue = 0;

        foreach ($products as $p) {
            $initial = $p->initial_stock > 0 ? $p->initial_stock : ($p->current_stock + $p->units_sold + $p->units_reserved);
            $statusText = $p->current_stock <= 0 ? 'Out of Stock' : ($p->current_stock < 20 ? 'Low Stock' : 'In Stock');
            $rev = $p->units_sold * $p->price;

            $totalInitialStock += $initial;
            $totalSoldUnits += $p->units_sold;
            $totalReservedUnits += $p->units_reserved;
            $totalStockUnits += $p->current_stock;
            $totalRevenue += $rev;

            $salesVsStock[] = [
                'id'            => $p->id,
                'item_code'     => $p->item_code,
                'name'          => $p->name,
                'category'      => $p->category,
                'price'         => $p->price,
                'initial_stock' => $initial,
                'current_stock' => $p->current_stock,
                'units_sold'    => $p->units_sold,
                'units_reserved' => $p->units_reserved,
                'revenue'       => $rev,
                'status'        => $statusText,
            ];
        }

        ActivityLog::record(
            'READ',
            'Generated and viewed Master Sales vs Stock PDF Report (' . count($products) . ' products)',
            $operatorCode,
            $operatorName,
            'Reports'
        );

        $isSingle = false;
        $pageTitle = 'Master Merchandise Sales vs Stock Report';
        $reportTitle = 'Official Master Sales vs Stock Inventory & Distribution Report';

        return view('reports.sales_pdf', compact(
            'products',
            'salesVsStock',
            'operatorName',
            'operatorCode',
            'isSingle',
            'pageTitle',
            'reportTitle',
            'totalInitialStock',
            'totalSoldUnits',
            'totalReservedUnits',
            'totalStockUnits',
            'totalRevenue'
        ));
    }

    /**
     * API: Retrieve official Claimed orders and physical pickup release logs.
     * Filterable by search term (ref_code, student_name, student_id, contact).
     */
    public function getClaimedLogs(Request $request)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');

        $query = Reservation::where('status', 'Claimed');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('ref_code', 'LIKE', "%{$s}%")
                  ->orWhere('student_name', 'LIKE', "%{$s}%")
                  ->orWhere('student_id', 'LIKE', "%{$s}%")
                  ->orWhere('contact', 'LIKE', "%{$s}%");
            });
        }

        $claimed = $query->orderBy('claimed_at', 'desc')
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'count'   => $claimed->count(),
            'logs'    => $claimed->map(function ($r) {
                $itemStrings = [];
                if (is_array($r->items)) {
                    foreach ($r->items as $it) {
                        $qty = $it['quantity'] ?? 1;
                        $name = $it['name'] ?? $it['productId'] ?? 'Item';
                        $size = isset($it['size']) && !empty($it['size']) ? " ({$it['size']})" : '';
                        $itemStrings[] = "{$qty}x {$name}{$size}";
                    }
                }

                return [
                    'id'                => $r->id,
                    'ref_code'          => $r->ref_code,
                    'student_name'      => $r->student_name,
                    'student_id'        => $r->student_id,
                    'ip_address'        => $r->ip_address,
                    'department'        => $r->department,
                    'year_level'        => $r->year_level,
                    'contact'           => $r->contact,
                    'items'             => $r->items,
                    'items_summary'     => implode(', ', $itemStrings),
                    'total_amount'      => $r->total_amount,
                    'payment_method'    => $r->payment_method,
                    'payment_status'    => $r->payment_status,
                    'payment_reference' => $r->payment_reference,
                    'purchased_at'      => $r->created_at ? $r->created_at->format('Y-m-d H:i:s') : null,
                    'purchased_display' => $r->created_at ? $r->created_at->format('M d, Y h:i A') : 'N/A',
                    'claimed_at'        => $r->claimed_at ? $r->claimed_at->format('Y-m-d H:i:s') : ($r->updated_at ? $r->updated_at->format('Y-m-d H:i:s') : null),
                    'claimed_display'   => $r->claimed_at ? $r->claimed_at->format('M d, Y h:i A') : ($r->updated_at ? $r->updated_at->format('M d, Y h:i A') : 'N/A'),
                    'claimed_by'        => $r->claimed_by ?? 'ICS Officer',
                ];
            }),
        ]);
    }

    /**
     * REPORTS: Export Official Claimed Releases & Pickup Logsheet (CSV)
     * Provides an unalterable digital audit ledger to resolve disputes against physical sign-off sheets or manual spreadsheets.
     */
    public function exportClaimedLedgerCsv()
    {
        $request = request();
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $claimed = Reservation::where('status', 'Claimed')
            ->orderBy('claimed_at', 'desc')
            ->orderBy('updated_at', 'desc')
            ->get();

        $filename = 'ICS_Claimed_Releases_Logsheet_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($claimed) {
            $handle = fopen('php://output', 'w');
            // Write UTF-8 BOM so Microsoft Excel correctly displays Philippine Peso (₱) and accents
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // CSV Header Row (Highlighting Student Number, Name, Items, Price, and Date/Time)
            fputcsv($handle, [
                'Student Number (Student ID)',
                'Student Buyer Name',
                'Items Purchased (Name & Sizes)',
                'Total Price (PHP)',
                'Date & Time Purchased (Ordered)',
                'Date & Time Claimed (Released)',
                'Claim Reference Code',
                'Department / Program',
                'Year Level',
                'Contact Number',
                'Payment Method',
                'Payment Status',
                'Released By (Officer / Admin)'
            ]);

            foreach ($claimed as $r) {
                // Format item breakdown string
                $itemStrings = [];
                if (is_array($r->items)) {
                    foreach ($r->items as $it) {
                        $qty = $it['quantity'] ?? 1;
                        $name = $it['name'] ?? $it['productName'] ?? $it['productId'] ?? 'Item';
                        $size = isset($it['size']) && !empty($it['size']) ? " [Size: {$it['size']}]" : '';
                        $price = isset($it['price']) ? " @ PHP " . number_format($it['price'], 2) : '';
                        $itemStrings[] = "{$qty}x {$name}{$size}{$price}";
                    }
                }
                $itemsBreakdown = !empty($itemStrings) ? implode('; ', $itemStrings) : 'N/A';

                $purchasedAt = $r->created_at ? $r->created_at->format('Y-m-d h:i:s A') : 'N/A';
                $claimedAt = $r->claimed_at ? $r->claimed_at->format('Y-m-d h:i:s A') : ($r->updated_at ? $r->updated_at->format('Y-m-d h:i:s A') : 'N/A');
                $releasedBy = $r->claimed_by ?? 'ICS Officer';

                fputcsv($handle, [
                    $r->student_id,
                    $r->student_name,
                    $itemsBreakdown,
                    number_format($r->total_amount, 2, '.', ''),
                    $purchasedAt,
                    $claimedAt,
                    $r->ref_code,
                    $r->department ?? 'ICS',
                    $r->year_level ?? 'N/A',
                    $r->contact ?? 'N/A',
                    $r->payment_method ?? 'Cash on Pickup',
                    $r->payment_status ?? 'Paid',
                    $releasedBy
                ]);
            }

            fclose($handle);
        };

        $adminCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';
        $adminName = session('student_user.name') ?? session('admin_user.name') ?? 'Admin Officer';

        ActivityLog::record(
            'READ',
            'Downloaded Official Claimed Releases & Pickup Logsheet (CSV)',
            $adminCode,
            $adminName,
            'Reports & Releases'
        );

        return response()->stream($callback, 200, $headers);
    }

    /**
     * REPORTS: Export Official Claimed Releases & Distribution Ledger as Printable PDF Document
     * Formatted with institutional header, student numbers, item breakdown, prices, dual timestamps, and certifying signatures.
     */
    public function exportClaimedPdf(Request $request)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $claimed = Reservation::where('status', 'Claimed')
            ->orderBy('claimed_at', 'desc')
            ->orderBy('updated_at', 'desc')
            ->get();

        $operatorName = session('student_user.name') ?? session('admin_user.name') ?? 'ICS Officer';
        $operatorCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';

        ActivityLog::record(
            'READ',
            'Generated and viewed Official Claimed Releases PDF & Distribution Report',
            $operatorCode,
            $operatorName,
            'Reports & Releases'
        );

        $totalRevenue = $claimed->sum('total_amount');
        $totalItems = 0;
        foreach ($claimed as $r) {
            if (is_array($r->items)) {
                foreach ($r->items as $it) {
                    $totalItems += intval($it['quantity'] ?? 1);
                }
            }
        }

        return view('reports.claimed_pdf', compact('claimed', 'operatorName', 'operatorCode', 'totalRevenue', 'totalItems'));
    }

    // =========================================================================
    // MODULE: SUPPORT TICKETS & CHAT HELPDESK (STUDENT & ADMIN)
    // =========================================================================

    /**
     * API: Get support tickets.
     * Enforces privacy: Students can only view their own tickets.
     */
    public function getSupportTickets(Request $request)
    {
        $isAdmin = $this->isAuthorizedAdmin($request);
        $studentUser = $request->session()->get('student_user');
        $wantsAdminScope = $request->query('scope') === 'admin' || $request->boolean('admin');

        if ($wantsAdminScope) {
            abort_unless($isAdmin, 403, 'Administrator access required.');
            $query = SupportTicket::with(['messages', 'reservation'])->orderBy('created_at', 'desc');
        } else {
            abort_unless($studentUser && !empty($studentUser['student_id']), 401, 'Please sign in to view your support tickets.');
            $query = SupportTicket::with(['messages', 'reservation'])
                ->where('student_id', (string) $studentUser['student_id'])
                ->orderBy('created_at', 'desc');
        }

        return response()->json([
            'success' => true,
            'tickets' => $query->get(),
        ]);
    }
    /**
     * API: Create a new support ticket.
     * Prevents spam by checking for active duplicate tickets.
     */
    public function storeSupportTicket(Request $request)
    {
        $studentUser = $request->session()->get('student_user');
        abort_unless($studentUser && (($studentUser['onepass_authenticated'] ?? false) === true) && !empty($studentUser['student_id']), 401, 'Please sign in with OnePass before opening a ticket.');

        $studentId = (string) $studentUser['student_id'];
        $studentName = (string) ($studentUser['name'] ?? 'Student');
        $studentRecord = \App\Models\Student::where('student_id', $studentId)->first();

        if ($studentRecord && $studentRecord->isBanned()) {
            return response()->json([
                'success' => false,
                'message' => 'Banned Account: Hindi ka pinapayagang mag-file ng support ticket dahil sa paglabag sa alituntunin.',
            ], 403);
        }
        if ($studentRecord && $studentRecord->isSnoozed()) {
            $untilStr = $studentRecord->snoozed_until ? $studentRecord->snoozed_until->diffForHumans() : 'pansamantala';
            return response()->json([
                'success' => false,
                'message' => "Naka-snooze ang iyong account ({$untilStr}) dahil sa warning. Hindi ka muna makakapag-submit ng bagong ticket.",
            ], 403);
        }
        if (!$studentRecord || $studentRecord->status !== 'Enrolled') {
            return response()->json([
                'success' => false,
                'message' => 'Pending pa ang account mo. Kailangan munang i-approve ng ICS officer bago ka makapag-file ng ticket.',
            ], 403);
        }

        $request->validate([
            'reason'       => 'required|string|max:100',
            'subject'      => 'required|string|max:255',
            'message'      => 'required|string|max:5000',
            'department'   => 'nullable|string|max:100',
            'reservation_ref' => 'nullable|string|max:100',
        ]);

        // Daily Limit: Maximum 5 tickets per day per student
        $todayTicketsCount = SupportTicket::where('student_id', $studentId)
            ->whereDate('created_at', today())
            ->count();

        if ($todayTicketsCount >= 5) {
            return response()->json([
                'success' => false,
                'message' => 'Nakaabot ka na sa limit na 5 tickets ngayong araw (Maximum 5 tickets per day). Pakisubukan muli bukas.',
            ], 429);
        }

        // Anti-spam rule 1: If student already has an unresolved ticket for this specific reservation
        if ($request->filled('reservation_ref')) {
            $existingActive = SupportTicket::where('student_id', $studentId)
                ->where('reservation_ref', $request->reservation_ref)
                ->whereIn('status', ['Open', 'In Progress'])
                ->first();

            if ($existingActive) {
                return response()->json([
                    'success' => false,
                    'message' => "You already have an active ticket ({$existingActive->ticket_code}) for this reservation. Please use your existing conversation.",
                    'existing_ticket' => $existingActive->load('messages'),
                ], 422);
            }
        }

        // Anti-spam rule 2: Limit rapid ticket creation within 5 minutes
        $recentTicket = SupportTicket::where('student_id', $studentId)
            ->where('created_at', '>=', now()->subMinutes(5))
            ->whereIn('status', ['Open', 'In Progress'])
            ->first();

        if ($recentTicket && !$request->filled('reservation_ref')) {
            return response()->json([
                'success' => false,
                'message' => "Please wait before creating another ticket. You have an active ticket ({$recentTicket->ticket_code}) currently waiting for response.",
                'existing_ticket' => $recentTicket->load('messages'),
            ], 429);
        }

        // Generate clean unique ticket code: TCK-2026-XXXX
        $count = SupportTicket::count() + 1;
        $ticketCode = 'TCK-' . date('Y') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        while (SupportTicket::where('ticket_code', $ticketCode)->exists()) {
            $count++;
            $ticketCode = 'TCK-' . date('Y') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        }

        $priority = ($request->reason === 'Cancel Reservation') ? 'Urgent' : 'Normal';

        $ticket = SupportTicket::create([
            'ticket_code'     => $ticketCode,
            'student_id'      => $studentId,
            'student_name'    => $studentName,
            'department'      => $studentRecord->department ?: ($request->department ?? 'General'),
            'reservation_ref' => $request->reservation_ref ?: null,
            'reason'          => $request->reason,
            'subject'         => $request->subject,
            'priority'        => $priority,
            'status'          => 'Open',
        ]);

        // Create initial opening message
        SupportMessage::create([
            'ticket_id'   => $ticket->id,
            'sender_type' => 'student',
            'sender_name' => $studentName,
            'sender_id'   => $studentId,
            'message'     => $request->message,
            'is_system'   => false,
        ]);

        // Audit Trail Activity Log
        ActivityLog::record(
            'CREATE',
            "Student {$studentName} ({$studentId}) opened support ticket {$ticketCode}: '{$request->reason}'",
            $studentId,
            $studentName,
            'Support Helpdesk'
        );

        return response()->json([
            'success' => true,
            'message' => 'Support ticket created successfully! An admin officer will reply shortly.',
            'ticket'  => $ticket->load(['messages', 'reservation']),
        ]);
    }
    /**
     * API: Get messages for a ticket.
     * Enforces privacy: Verifies student ownership if student_id is sent.
     */
    public function getTicketMessages(Request $request, $id)
    {
        $isAdmin = $this->isAuthorizedAdmin($request);
        $studentUser = $request->session()->get('student_user');
        $isPolling = $request->filled('after_id');
        $ticket = $isPolling
            ? SupportTicket::select('id', 'student_id', 'status', 'subject', 'reason')->findOrFail($id)
            : SupportTicket::with('reservation')->findOrFail($id);

        if (!$isAdmin) {
            abort_unless(
                $studentUser
                && (($studentUser['onepass_authenticated'] ?? false) === true)
                && !empty($studentUser['student_id'])
                && (string) $ticket->student_id === (string) $studentUser['student_id'],
                403,
                'Unauthorized: You do not have access to this conversation.'
            );
        }

        $query = $ticket->messages()->orderBy('id', 'asc');

        if ($isPolling) {
            $query->select('id', 'ticket_id', 'sender_type', 'sender_name', 'message', 'is_system', 'created_at')
                  ->where('id', '>', (int)$request->query('after_id'));
        }

        $messages = $query->get();

        return response()->json([
            'success'       => true,
            'ticket'        => $ticket,
            'ticket_status' => $ticket->status,
            'messages'      => $messages,
            'last_id'       => $messages->last()?->id ?? (int)$request->query('after_id', 0),
        ]);
    }
    /**
     * API: Post a new message in ticket conversation.
     */
    public function storeTicketMessage(Request $request, $id)
    {
        $ticket = SupportTicket::findOrFail($id);
        $isAdmin = $this->isAuthorizedAdmin($request);
        $studentUser = $request->session()->get('student_user');

        $request->validate([
            'message' => 'required|string|max:5000',
        ]);

        if ($isAdmin) {
            $senderType = 'admin';
            $senderName = (string) ($studentUser['name'] ?? 'ICS Admin Support');
            $senderId = (string) ($studentUser['student_id'] ?? '');
        } else {
            abort_unless(
                $studentUser
                && (($studentUser['onepass_authenticated'] ?? false) === true)
                && !empty($studentUser['student_id'])
                && (string) $ticket->student_id === (string) $studentUser['student_id'],
                403,
                'Unauthorized.'
            );
            $senderType = 'student';
            $senderName = (string) ($studentUser['name'] ?? 'Student');
            $senderId = (string) $studentUser['student_id'];
        }

        // Anti-spam rule: Prevent student replies to resolved tickets, but auto-reopen if admin replies
        if ($ticket->status === 'Resolved') {
            if ($senderType === 'admin') {
                $ticket->update([
                    'status'      => 'In Progress',
                    'resolved_by' => null,
                    'resolved_at' => null,
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'This support ticket has been resolved and closed. Please open a new ticket or request an officer to reopen it.',
                ], 422);
            }
        }

        $msg = SupportMessage::create([
            'ticket_id'   => $ticket->id,
            'sender_type' => $senderType,
            'sender_name' => $senderName,
            'sender_id'   => $senderId ?: null,
            'message'     => $request->message,
            'is_system'   => false,
        ]);

        // If admin replies and ticket was 'Open', mark as 'In Progress'; otherwise bump updated_at cleanly
        if ($senderType === 'admin' && $ticket->status === 'Open') {
            $ticket->update(['status' => 'In Progress']);
        } else {
            $ticket->touch();
        }

        return response()->json([
            'success'        => true,
            'message'        => $msg,
            'message_record' => $msg,
            'ticket'         => $ticket,
        ]);
    }
    /**
     * API: Update ticket status (e.g. Mark as Resolved / Done or Reopen).
     */
    public function updateTicketStatus(Request $request, $id)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $ticket = SupportTicket::findOrFail($id);

        $request->validate([
            'status' => 'required|in:Open,In Progress,Resolved',
        ]);

        $newStatus = $request->status;
        $adminName = session('student_user.name') ?? 'ICS Admin Support';

        if ($newStatus === 'Resolved') {
            $ticket->update([
                'status'      => 'Resolved',
                'resolved_by' => $adminName,
                'resolved_at' => now(),
            ]);

            // Add system notification in the chat
            SupportMessage::create([
                'ticket_id'   => $ticket->id,
                'sender_type' => 'system',
                'sender_name' => 'System',
                'message'     => "Ticket was marked as Resolved and closed by {$adminName}.",
                'is_system'   => true,
            ]);

            $adminCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';
            ActivityLog::record(
                'UPDATE',
                "Admin {$adminName} marked support ticket {$ticket->ticket_code} as Resolved",
                $adminCode,
                $adminName,
                'Support Helpdesk'
            );
        } else {
            $ticket->update([
                'status'      => $newStatus,
                'resolved_by' => null,
                'resolved_at' => null,
            ]);

            SupportMessage::create([
                'ticket_id'   => $ticket->id,
                'sender_type' => 'system',
                'sender_name' => 'System',
                'message'     => "Ticket status changed to {$newStatus}.",
                'is_system'   => true,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "Ticket status updated to {$newStatus}.",
            'ticket'  => $ticket->fresh(['messages', 'reservation']),
        ]);
    }

    /**
     * API: Admin 1-Click Action to Cancel Reservation directly from Chat Support
     * Automatically restocks inventory, marks reservation as Cancelled,
     * updates the ticket status to Resolved, and sends a system chat receipt.
     */
    public function cancelReservationFromTicket(Request $request, $id)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $ticket = SupportTicket::findOrFail($id);

        if (!$ticket->reservation_ref) {
            return response()->json([
                'success' => false,
                'message' => 'This ticket is not linked to any specific reservation reference.',
            ], 422);
        }

        $reservation = Reservation::where('ref_code', $ticket->reservation_ref)->first();
        if (!$reservation) {
            return response()->json([
                'success' => false,
                'message' => "Reservation [{$ticket->reservation_ref}] was not found in the system.",
            ], 404);
        }

        if ($reservation->status === 'Cancelled') {
            return response()->json([
                'success' => false,
                'message' => "Reservation [{$reservation->ref_code}] is already cancelled.",
            ], 422);
        }

        // 1. Restore product inventory
        $items = is_string($reservation->items) ? json_decode($reservation->items, true) : $reservation->items;
        if (is_array($items)) {
            foreach ($items as $item) {
                $product = Product::where('item_code', $item['productId'] ?? '')
                    ->orWhere('id', $item['productId'] ?? ($item['id'] ?? 0))
                    ->first();
                if ($product) {
                    $qty = (int)($item['quantity'] ?? 1);
                    $product->current_stock += $qty;
                    $product->units_reserved = max(0, ($product->units_reserved ?? 0) - $qty);

                    // Also restore size count
                    if (is_array($product->sizes) && isset($item['size']) && isset($product->sizes[$item['size']])) {
                        $sizes = $product->sizes;
                        $sizes[$item['size']] = ($sizes[$item['size']] ?? 0) + $qty;
                        $product->sizes = $sizes;
                    }

                    $product->save();
                }
            }
        }

        // 2. Mark reservation as Cancelled
        $reservation->status = 'Cancelled';
        $reservation->save();

        $adminName = session('student_user.name') ?? 'ICS Admin Support';

        // 3. Post system confirmation message in the chat
        SupportMessage::create([
            'ticket_id'   => $ticket->id,
            'sender_type' => 'system',
            'sender_name' => 'System',
            'message'     => "Reservation [{$reservation->ref_code}] was successfully CANCELLED by Admin. Reserved apparel units have been restored to inventory.",
            'is_system'   => true,
        ]);

        // 4. Mark ticket as Resolved
        $ticket->update([
            'status'      => 'Resolved',
            'resolved_by' => $adminName,
            'resolved_at' => now(),
        ]);

        // 5. Activity Log
        $adminCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';
        ActivityLog::record(
            'UPDATE',
            "Admin approved cancellation for reservation {$reservation->ref_code} through Support Ticket {$ticket->ticket_code}",
            $adminCode,
            $adminName,
            'Reservation Logistics'
        );

        return response()->json([
            'success'     => true,
            'message'     => "Reservation {$reservation->ref_code} cancelled and stock restored! Ticket marked as Resolved.",
            'ticket'      => $ticket->fresh(['messages', 'reservation']),
            'reservation' => $reservation,
        ]);
    }

    /**
     * API: Edit Reservation Items / Size from Support Ticket
     * Allows Admin to adjust size or item specifications directly from support ticket.
     */
    public function editReservationFromTicket(Request $request, $id)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $ticket = SupportTicket::findOrFail($id);

        if (!$ticket->reservation_ref) {
            return response()->json([
                'success' => false,
                'message' => 'This ticket is not linked to any specific reservation reference.',
            ], 422);
        }

        $reservation = Reservation::where('ref_code', $ticket->reservation_ref)->first();
        if (!$reservation) {
            return response()->json([
                'success' => false,
                'message' => "Reservation [{$ticket->reservation_ref}] was not found in the system.",
            ], 404);
        }

        if ($reservation->status === 'Cancelled') {
            return response()->json([
                'success' => false,
                'message' => "Cannot edit items: Reservation [{$reservation->ref_code}] is already cancelled.",
            ], 422);
        }

        $validated = $request->validate([
            'new_size'   => 'nullable|string',
            'remarks'    => 'nullable|string',
            'admin_name' => 'nullable|string',
        ]);

        $newSize = trim($validated['new_size'] ?? '');
        $remarks = trim($validated['remarks'] ?? '');
        $adminName = session('student_user.name') ?? 'ICS Support Officer';

        $items = is_string($reservation->items) ? json_decode($reservation->items, true) : $reservation->items;
        $oldSize = 'N/A';
        $itemTitle = 'Apparel';

        if (is_array($items) && count($items) > 0 && !empty($newSize)) {
            $oldSize = $items[0]['size'] ?? 'N/A';
            $itemTitle = $items[0]['name'] ?? ($items[0]['title'] ?? 'Apparel');

            if ($oldSize !== $newSize) {
                // Adjust size stocks if product exists
                $product = Product::where('item_code', $items[0]['productId'] ?? '')
                    ->orWhere('id', $items[0]['productId'] ?? ($items[0]['id'] ?? 0))
                    ->first();

                if ($product && is_array($product->sizes)) {
                    $sizes = $product->sizes;
                    if (isset($sizes[$oldSize])) {
                        $sizes[$oldSize] = ($sizes[$oldSize] ?? 0) + 1;
                    }
                    if (isset($sizes[$newSize])) {
                        $sizes[$newSize] = max(0, ($sizes[$newSize] ?? 0) - 1);
                    }
                    $product->sizes = $sizes;
                    $product->save();
                }

                $items[0]['size'] = $newSize;
                $reservation->items = $items;
                $reservation->save();
            }
        }

        $auditDesc = "Size changed from [{$oldSize}] to [{$newSize}] for {$itemTitle}";
        if (!empty($remarks)) {
            $auditDesc .= " (Note: {$remarks})";
        }

        // Post system message in support chat
        SupportMessage::create([
            'ticket_id'   => $ticket->id,
            'sender_type' => 'system',
            'sender_name' => 'System',
            'message'     => "Reservation [{$reservation->ref_code}] details UPDATED by {$adminName}: {$auditDesc}.",
            'is_system'   => true,
        ]);

        // Activity log
        $adminCode = session('student_user.student_id') ?? session('admin_user.user_code') ?? 'ADMIN';
        ActivityLog::record(
            'UPDATE',
            "Admin edited items for reservation {$reservation->ref_code} through Support Ticket {$ticket->ticket_code}: {$auditDesc}",
            $adminCode,
            $adminName,
            'Reservation Logistics'
        );

        return response()->json([
            'success'     => true,
            'message'     => "Reservation {$reservation->ref_code} updated successfully! {$auditDesc}",
            'ticket'      => $ticket->fresh(['messages', 'reservation']),
            'reservation' => $reservation,
        ]);
    }

    /**
     * API: Delete Resolved Support Ticket
     * Only allowed if ticket status is 'Resolved'.
     * If user is student, verifies that ticket belongs to that student.
     * Prevents accidental deletion of active/pending tickets.
     */
    public function deleteTicket(Request $request, $id)
    {
        $ticket = SupportTicket::findOrFail($id);

        // Strict rule: Only allow deletion if ticket is already Resolved
        if ($ticket->status !== 'Resolved') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete ticket: Ticket must be marked as Resolved before deletion to prevent accidental loss of active support inquiries.',
            ], 422);
        }

        $isAdmin = $this->isAuthorizedAdmin($request);
        $studentUser = $request->session()->get('student_user');
        $studentId = (string) ($studentUser['student_id'] ?? '');

        if (!$isAdmin) {
            abort_unless($studentId && (string) $ticket->student_id === $studentId, 403, 'Unauthorized: You can only delete your own resolved support tickets.');
        }

        $code = $ticket->ticket_code;
        $deleterName = $isAdmin ? (string) ($studentUser['name'] ?? 'ICS Admin Support') : ($ticket->student_name ?: 'Student');

        // Delete associated messages first
        $ticket->messages()->delete();
        $ticket->delete();

        $operatorCode = $isAdmin ? ($studentId ?: 'ADMIN') : $studentId;

        ActivityLog::record(
            'DELETE',
            "Deleted resolved support ticket [{$code}] by {$deleterName}",
            $operatorCode,
            $deleterName,
            'Support Helpdesk'
        );

        return response()->json([
            'success' => true,
            'message' => "Resolved support ticket [{$code}] has been successfully deleted.",
        ]);
    }
    /**
     * API: Retrieve single reservation record by ID or Ref Code
     */
    public function getReservation(Request $request, $id)
    {
        $cleanId = trim((string) $id);
        $reservation = is_numeric($cleanId)
            ? Reservation::with('activeTicket')->find($cleanId)
            : Reservation::with('activeTicket')->where('ref_code', $cleanId)->first();

        if (!$reservation) {
            $reservation = Reservation::with('activeTicket')->where('ref_code', $cleanId)->first();
        }

        if (!$reservation) {
            return response()->json([
                'success' => false,
                'message' => "Reservation #{$cleanId} not found in database records."
            ], 404);
        }

        $isAdmin = $this->isAuthorizedAdmin($request);
        $studentUser = $request->session()->get('student_user');

        if (!$isAdmin) {
            abort_unless($studentUser && (($studentUser['onepass_authenticated'] ?? false) === true) && !empty($studentUser['student_id']), 401, 'Please sign in to view this reservation.');
            abort_unless((string) $reservation->student_id === (string) $studentUser['student_id'], 403, 'Unauthorized: This reservation is not yours.');
        } else {
            $reservation->makeVisible('ip_address');
        }

        return response()->json([
            'success'     => true,
            'reservation' => $reservation,
        ]);
    }
    /**
     * ADMIN: Look up approximate public-IP location on demand.
     * This deliberately avoids querying providers for private/local addresses.
     */
    public function fetchIpLocation(Request $request)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');

        $validated = $request->validate(['ip' => 'required|string|max:45']);
        $ip = trim($validated['ip']);
        abort_unless(filter_var($ip, FILTER_VALIDATE_IP) !== false, 422, 'Enter a valid IP address.');

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
            return response()->json([
                'success' => false,
                'message' => 'Local or private IP addresses do not have a public geolocation.',
            ], 422);
        }

        try {
            $location = \Illuminate\Support\Facades\Cache::remember(
                'buyer-ip-location:'.hash('sha256', $ip),
                now()->addHour(),
                function () use ($ip) {
                    $url = str_replace('{ip}', rawurlencode($ip), config('services.ip_geolocation.url'));
                    $response = \Illuminate\Support\Facades\Http::acceptJson()
                        ->connectTimeout(3)
                        ->timeout(7)
                        ->get($url);

                    $data = $response->json();
                    if (!$response->successful() || !is_array($data) || !empty($data['error'])
                        || ($data['success'] ?? true) === false || empty($data['country_code'])) {
                        throw new \RuntimeException('Location provider could not resolve this IP address.');
                    }

                    return [
                        'city' => $data['city'] ?? null,
                        'region' => $data['region'] ?? null,
                        'country' => $data['country_name'] ?? $data['country'] ?? null,
                        'country_code' => $data['country_code'] ?? null,
                        'timezone' => is_string($data['timezone'] ?? null) ? $data['timezone'] : data_get($data, 'timezone.id'),
                        'latitude' => $data['latitude'] ?? null,
                        'longitude' => $data['longitude'] ?? null,
                        'organization' => data_get($data, 'connection.org') ?? $data['org'] ?? null,
                        'approximate' => true,
                    ];
                }
            );

            return response()->json(['success' => true, 'ip' => $ip, 'location' => $location]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Could not fetch the approximate location right now. Please try again later.',
            ], 502);
        }
    }

    /** Check an authenticated admin session against the active officer record. */
    private function isAuthorizedAdmin(Request $request): bool
    {
        $student = $request->session()->get('student_user', []);
        if (($student['onepass_authenticated'] ?? false) !== true) return false;
        $email = strtolower(trim($student['email'] ?? ''));
        $code = strtolower(trim($student['student_id'] ?? ''));
        if (!$email && !$code) return false;

        return SystemUser::where(function ($query) use ($email, $code) {
            if ($email) $query->whereRaw('LOWER(TRIM(email)) = ?', [$email]);
            if ($code) $query->orWhereRaw('LOWER(TRIM(user_code)) = ?', [$code]);
        })->where('status', 'Active')->exists();
    }

    /**
     * API: Admin messages a student buyer regarding their reservation.
     * Reuses an active linked SupportTicket or creates a new conversation with the admin inquiry.
     */
    public function messageBuyerFromReservation(Request $request, $id)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        $request->validate([
            'message' => 'required|string|min:2',
            'subject' => 'nullable|string',
        ]);

        $cleanId = trim((string) $id);
        $reservation = is_numeric($cleanId)
            ? Reservation::with('activeTicket')->find($cleanId)
            : Reservation::with('activeTicket')->where('ref_code', $cleanId)->first();

        if (!$reservation) {
            $reservation = Reservation::with('activeTicket')->where('ref_code', $cleanId)->first();
        }

        if (!$reservation) {
            return response()->json([
                'success' => false,
                'message' => "Reservation #{$cleanId} not found in records."
            ], 404);
        }

        $adminUserSession = session('admin_user');
        $studentUserSession = session('student_user');
        $adminName = (is_array($adminUserSession) ? ($adminUserSession['name'] ?? null) : null)
            ?: (is_array($studentUserSession) ? ($studentUserSession['name'] ?? null) : null)
            ?: session('admin_user_name')
            ?: 'ICS Council Officer';

        $adminCode = (is_array($adminUserSession) ? ($adminUserSession['user_code'] ?? null) : null)
            ?: (is_array($studentUserSession) ? ($studentUserSession['student_id'] ?? null) : null)
            ?: session('admin_user_code')
            ?: '251505';

        // 1. Check for existing open or in-progress ticket linked to this reservation
        $ticket = SupportTicket::where('reservation_ref', $reservation->ref_code)
            ->whereIn('status', ['Open', 'In Progress'])
            ->latest()
            ->first();

        // 2. If no open ticket, check for existing resolved ticket to reopen
        if (!$ticket) {
            $resolvedTicket = SupportTicket::where('reservation_ref', $reservation->ref_code)
                ->where('status', 'Resolved')
                ->latest()
                ->first();
            if ($resolvedTicket) {
                $ticket = $resolvedTicket;
                $ticket->update([
                    'status'      => 'In Progress',
                    'resolved_by' => null,
                    'resolved_at' => null,
                ]);
            }
        }

        $isNew = false;
        if (!$ticket) {
            $isNew = true;
            $ticketCode = 'TCK-' . date('Ymd') . '-' . strtoupper(Str::random(5));
            $subject = $request->input('subject') ?: "Inquiry regarding Reservation {$reservation->ref_code}";

            $ticket = SupportTicket::create([
                'ticket_code'     => $ticketCode,
                'student_id'      => $reservation->student_id ?: 'Student',
                'student_name'    => $reservation->student_name ?: 'Student Buyer',
                'department'      => $reservation->department ?: 'Associate in Information Systems (AIS)',
                'reservation_ref' => $reservation->ref_code,
                'reason'          => 'Admin Inquiry / Order Clarification',
                'subject'         => $subject,
                'status'          => 'In Progress',
                'priority'        => 'Normal',
            ]);
        }

        // 2. Create the message
        $msg = SupportMessage::create([
            'ticket_id'   => $ticket->id,
            'sender_type' => 'admin',
            'sender_name' => $adminName,
            'sender_id'   => $adminCode,
            'message'     => $request->message,
            'is_system'   => false,
        ]);

        // 3. Record in Activity Log
        ActivityLog::record(
            'CREATE',
            "Admin {$adminName} sent inquiry to buyer {$reservation->student_name} for order {$reservation->ref_code}",
            $adminCode,
            $adminName,
            'Support Helpdesk'
        );

        // Reload fresh reservation with newly created/linked active ticket
        $reservation->load('activeTicket');

        return response()->json([
            'success'      => true,
            'is_new'       => $isNew,
            'message'      => "Message successfully sent to {$reservation->student_name}!",
            'ticket'       => $ticket->load(['messages', 'reservation']),
            'reservation'  => $reservation,
            'sent_message' => $msg,
        ]);
    }

    /**
     * FUNCTION 19: REALTIME LIVE SYNC API
     * Returns lightweight JSON with latest products (stock), reservations (queue & status),
     * support tickets & chat messages, and admin dashboard KPI metrics.
     * Polled automatically by frontend without requiring page reloads.
     */
    public function getRealtimeSync(Request $request)
    {
        $scope = $request->query('scope');
        if ($scope === 'admin') {
            abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');
        }

        // 1. Fetch active products with current stock and sizing inventory
        $products = Product::where('is_active', true)
            ->select('id', 'item_code', 'name', 'category', 'gender', 'price', 'initial_stock', 'current_stock', 'units_sold', 'units_reserved', 'sizes', 'image_path')
            ->orderBy('id', 'asc')
            ->get();

        // 2. Fetch latest reservations with privacy & role scoping
        $trackingCode = $request->query('tracking_code');
        $studentUser = session('student_user');
        $isOnepassVerified = is_array($studentUser) && (($studentUser['onepass_authenticated'] ?? false) === true);

        if ($scope === 'admin') {
            $reservations = Reservation::with('activeTicket')
                ->where(function ($q) {
                    $q->where('status', '!=', 'Cancelled')
                      ->orWhere('updated_at', '>=', now()->subMinutes(10));
                })
                ->orderByRaw("CASE WHEN status = 'Pending' THEN 1 WHEN status = 'Ready for Pickup' THEN 2 ELSE 3 END ASC, created_at DESC")
                ->get();
            $reservations->makeVisible('ip_address');
        } else {
            // Student storefront scope: strictly filter by the verified OnePass student_id only
            if ($isOnepassVerified && !empty($studentUser['student_id'])) {
                $reservations = Reservation::where('student_id', $studentUser['student_id'])
                    ->where(function ($q) {
                        $q->where('status', '!=', 'Cancelled')
                          ->orWhere('updated_at', '>=', now()->subMinutes(10));
                    })->with('activeTicket')->orderBy('created_at', 'desc')->take(20)->get();
            } else {
                $reservations = collect([]);
            }
        }

        // Specific tracked reservation if student is tracking an order
        $trackedReservation = null;
        if (!empty($trackingCode) && ($scope === 'admin' || $isOnepassVerified)) {
            $trackedReservation = Reservation::where('ref_code', $trackingCode);

            // Students can only track their own order; guests get nothing.
            if ($scope !== 'admin') {
                $trackedReservation = $trackedReservation->where('student_id', $studentUser['student_id'] ?? '');
            }
            $trackedReservation = $trackedReservation->first();
        }

        // 3. Support Tickets & chat messages
        $activeTicketId = $request->query('ticket_id');
        $activeTicket = null;
        if (!empty($activeTicketId)) {
            $candidate = SupportTicket::with('messages')->find($activeTicketId);
            $isOwner = $isOnepassVerified
                && $candidate
                && (string) $candidate->student_id === (string) ($studentUser['student_id'] ?? '');
            if ($candidate && ($scope === 'admin' || $isOwner)) {
                $activeTicket = $candidate;
            }
        }

        if ($scope === 'admin') {
            $supportTickets = SupportTicket::with(['messages', 'reservation'])->orderBy('created_at', 'desc')->take(30)->get();
            $openTicketsCount = SupportTicket::whereIn('status', ['Open', 'In Progress'])->count();
            $pendingCount = Reservation::where('status', 'Pending')->count();
            $readyCount   = Reservation::where('status', 'Ready for Pickup')->count();
            $claimedCount = Reservation::where('status', 'Claimed')->count();
        } else {
            // Student storefront scope: return only the verified OnePass student's own tickets
            if ($isOnepassVerified && !empty($studentUser['student_id'])) {
                $supportTickets = SupportTicket::with(['messages', 'reservation'])
                    ->where('student_id', $studentUser['student_id'])
                    ->orderBy('created_at', 'desc')->take(10)->get();
                $openTicketsCount = SupportTicket::where('student_id', $studentUser['student_id'])
                    ->whereIn('status', ['Open', 'In Progress'])->count();
            } else {
                $supportTickets = collect([]);
                $openTicketsCount = 0;
            }
            $pendingCount = 0;
            $readyCount   = 0;
            $claimedCount = 0;
        }

        // 4. Compute live KPI summary metrics for Admin Dashboard
        $totalStockUnits = $products->sum('current_stock');
        $totalSoldUnits  = $products->sum('units_sold');
        $totalReservedUnits = $products->sum('units_reserved');

        $totalRevenue = 0;
        foreach ($products as $p) {
            $totalRevenue += ($p->units_sold * $p->price);
        }

        $categoryStats = [
            'general'     => ['label' => 'Collegiate',    'stock' => 0, 'sold' => 0],
            'pe'          => ['label' => 'Athletics & PE', 'stock' => 0, 'sold' => 0],
            'department'  => ['label' => 'Dept Apparel',  'stock' => 0, 'sold' => 0],
            'accessory'   => ['label' => 'Accessories',   'stock' => 0, 'sold' => 0],
        ];
        foreach ($products as $p) {
            $cat = strtolower(trim($p->category));
            if ($cat === 'accessories') $cat = 'accessory';
            if (!isset($categoryStats[$cat])) {
                $categoryStats[$cat] = ['label' => ucfirst($cat), 'stock' => 0, 'sold' => 0];
            }
            $categoryStats[$cat]['stock'] += intval($p->current_stock);
            $categoryStats[$cat]['sold'] += intval($p->units_sold);
        }

        $activityLogs = [];
        $claimedReservations = [];
        if ($scope === 'admin') {
            $activityLogs = ActivityLog::orderBy('created_at', 'desc')->take(200)->get();
            $claimedReservations = Reservation::where('status', 'Claimed')
                ->orderBy('claimed_at', 'desc')
                ->orderBy('updated_at', 'desc')
                ->take(50)
                ->get();
            $claimedReservations->makeVisible('ip_address');
        }

        return response()->json([
            'success'              => true,
            'timestamp'            => now()->toIso8601String(),
            'products'             => $products,
            'reservations'         => $reservations,
            'claimed_reservations' => $claimedReservations,
            'tracked_reservation'  => $trackedReservation,
            'support_tickets'      => $supportTickets,
            'active_ticket'        => $activeTicket,
            'open_tickets_count'   => $openTicketsCount,
            'activity_logs'        => $activityLogs,
            'visitor_stats'        => $this->getVisitorStats(),
            'metrics'              => [
                'total_products'   => $products->count(),
                'total_stock'      => $totalStockUnits,
                'total_sold'       => $totalSoldUnits,
                'total_reserved'   => $totalReservedUnits,
                'total_revenue'    => $scope === 'admin' ? $totalRevenue : null,
                'pending_count'    => $pendingCount,
                'ready_count'      => $readyCount,
                'claimed_count'    => $claimedCount,
                'category_stats'   => $categoryStats,
            ]
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    /**
     * Dedicated Admin Console Sign Out with Audit Logging
     */
    public function adminLogout(Request $request)
    {
        $studentUser = session('student_user');
        $userEmail = strtolower(trim($studentUser['email'] ?? ''));
        $adminUser = $userEmail ? SystemUser::whereRaw('LOWER(TRIM(email)) = ?', [$userEmail])->first() : null;

        $operatorCode = $adminUser->user_code ?? $studentUser['student_id'] ?? 'ADMIN';
        $operatorName = $adminUser->name ?? $studentUser['name'] ?? 'Administrator';

        try {
            ActivityLog::record(
                'LOGOUT',
                "Admin [{$operatorName} ({$operatorCode})] signed out of the Admin Console.",
                $operatorCode,
                $operatorName,
                'Admin Console'
            );
        } catch (\Throwable $e) {}

        session()->forget([
            'student_user', 'student_last_activity', 'admin_audit_logged',
            'admin_authorized', 'admin_authorized_id', 'admin_user',
            'admin_user_code', 'admin_user_name', 'admin_user_email', 'is_admin_session',
        ]);
        cookie()->queue(cookie()->forget(\App\Http\Middleware\PersistentStudentDeviceSession::COOKIE_NAME));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Admin session signed out successfully.',
                'redirect' => route('home')
            ]);
        }

        return redirect()->route('home')->with('info', "Admin session signed out successfully.");
    }

    /**
     * API: Clear all activity audit logs to avoid database overload.
     * Truncates the logs table and records a fresh administrative purge log.
     */
    public function clearActivityLogs(Request $request)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');

        $studentUser = session('student_user');
        $adminName = $studentUser['name'] ?? 'ICS Admin';
        $adminCode = $studentUser['student_id'] ?? session('admin_user.user_code') ?? 'ADMIN';

        // Purge existing activity logs
        ActivityLog::truncate();

        // Record the purge action itself as the initial log entry
        ActivityLog::record(
            'DELETE',
            "All activity audit trail logs were cleared by {$adminName}",
            $adminCode,
            $adminName,
            'Activity Logs'
        );

        $freshLogs = ActivityLog::orderBy('created_at', 'desc')->take(200)->get();

        return response()->json([
            'success' => true,
            'message' => 'All activity audit logs have been successfully cleared.',
            'logs'    => $freshLogs,
        ]);
    }

    /**
     * API: Fetch latest activity audit logs (up to 200 items)
     */
    public function getActivityLogs(Request $request)
    {
        abort_unless($this->isAuthorizedAdmin($request), 403, 'Administrator access required.');

        $logs = ActivityLog::orderBy('created_at', 'desc')->take(200)->get();

        return response()->json([
            'success' => true,
            'logs'    => $logs,
        ]);
    }

    /**
     * MODERATION: Snooze / warn a student (temporary timeout / restriction)
     */
    public function snoozeStudent(Request $request, $id)
    {
        if (!$this->isAuthorizedAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized. Active admin session required.'], 403);
        }
        $student = \App\Models\Student::findOrFail($id);
        $hours = intval($request->input('hours', 24));
        if ($hours <= 0) $hours = 24;

        $student->status = 'Snoozed';
        $student->snoozed_until = now()->addHours($hours);
        $student->warning_count = ($student->warning_count ?? 0) + 1;
        $student->save();

        // Audit Trail
        $adminUser = session('student_user');
        $adminName = $adminUser['name'] ?? 'Admin';
        $adminCode = $adminUser['student_id'] ?? 'ADM-01';

        ActivityLog::record(
            'UPDATE',
            "Student [{$student->name} ({$student->student_id})] was SNOOZED for {$hours}h (Warning #{$student->warning_count}) by {$adminName}",
            $adminCode,
            $adminName,
            'User Moderation'
        );

        return response()->json([
            'success' => true,
            'message' => "Student {$student->name} has been snoozed for {$hours} hours (Warning Count: {$student->warning_count}).",
            'student' => $student,
        ]);
    }

    /**
     * MODERATION: Ban a student (blocks reservations and tickets)
     */
    public function banStudent(Request $request, $id)
    {
        if (!$this->isAuthorizedAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized. Active admin session required.'], 403);
        }
        $student = \App\Models\Student::findOrFail($id);
        $reason = $request->input('reason', 'Policy violation / spamming');

        $student->status = 'Banned';
        $student->ban_reason = $reason;
        $student->save();

        // Audit Trail
        $adminUser = session('student_user');
        $adminName = $adminUser['name'] ?? 'Admin';
        $adminCode = $adminUser['student_id'] ?? 'ADM-01';

        ActivityLog::record(
            'UPDATE',
            "Student [{$student->name} ({$student->student_id})] was BANNED (Reason: {$reason}) by {$adminName}",
            $adminCode,
            $adminName,
            'User Moderation'
        );

        return response()->json([
            'success' => true,
            'message' => "Student {$student->name} has been BANNED.",
            'student' => $student,
        ]);
    }

    /**
     * MODERATION: Unban / restore student to Active/Enrolled status
     */
    public function unbanStudent(Request $request, $id)
    {
        if (!$this->isAuthorizedAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized. Active admin session required.'], 403);
        }
        $student = \App\Models\Student::findOrFail($id);

        $student->status = 'Enrolled';
        $student->snoozed_until = null;
        $student->ban_reason = null;
        $student->save();

        // Audit Trail
        $adminUser = session('student_user');
        $adminName = $adminUser['name'] ?? 'Admin';
        $adminCode = $adminUser['student_id'] ?? 'ADM-01';

        ActivityLog::record(
            'UPDATE',
            "Student [{$student->name} ({$student->student_id})] was UNBANNED / RESTORED by {$adminName}",
            $adminCode,
            $adminName,
            'User Moderation'
        );

        return response()->json([
            'success' => true,
            'message' => "Student {$student->name} has been restored to Active / Enrolled status.",
            'student' => $student,
        ]);
    }

    /**
     * MODERATION: Approve a pending student so they can order
     */
    public function approveStudent(Request $request, $id)
    {
        if (!$this->isAuthorizedAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized. Active admin session required.'], 403);
        }

        $student = \App\Models\Student::findOrFail($id);
        $student->status = 'Enrolled';
        $student->snoozed_until = null;
        $student->ban_reason = null;
        $student->save();

        $adminUser = session('student_user');
        $adminName = $adminUser['name'] ?? 'ICS Officer';
        $adminCode = $adminUser['student_id'] ?? ($adminUser['email'] ?? 'ADMIN');

        ActivityLog::record(
            'UPDATE',
            'Student [' . $student->name . ' (' . $student->student_id . ')] was APPROVED for ordering by ' . $adminName,
            $adminCode,
            $adminName,
            'User Moderation'
        );

        return response()->json([
            'success' => true,
            'message' => 'Student ' . $student->name . ' is now approved and can place orders.',
            'student' => $student,
        ]);
    }

    /**
     * MODERATION: Permanently delete a single student account from the Student Directory
     */
    public function deleteStudent(Request $request, $id)
    {
        if (!$this->isAuthorizedAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized. Active admin session required.'], 403);
        }

        $student = \App\Models\Student::findOrFail($id);
        $name = $student->name;
        $studentId = $student->student_id;
        $student->delete();

        $adminUser = session('student_user');
        $adminName = $adminUser['name'] ?? 'ICS Officer';
        $adminCode = $adminUser['student_id'] ?? ($adminUser['email'] ?? 'ADMIN');

        ActivityLog::record(
            'DELETE',
            'Deleted student account [' . $name . ' (' . $studentId . ')] from User Management by ' . $adminName,
            $adminCode,
            $adminName,
            'User Moderation'
        );

        return response()->json([
            'success' => true,
            'message' => 'Student account ' . $name . ' deleted.',
        ]);
    }

    /**
     * MODERATION: Bulk delete selected student accounts from the Student Directory
     */
    public function bulkDeleteStudents(Request $request)
    {
        if (!$this->isAuthorizedAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized. Active admin session required.'], 403);
        }

        $validated = $request->validate([
            'ids'   => 'required|array|min:1|max:500',
            'ids.*' => 'integer',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $deletedCount = \App\Models\Student::whereIn('id', $ids)->delete();

        $adminUser = session('student_user');
        $adminName = $adminUser['name'] ?? 'ICS Officer';
        $adminCode = $adminUser['student_id'] ?? ($adminUser['email'] ?? 'ADMIN');

        ActivityLog::record(
            'DELETE',
            'Bulk deleted ' . $deletedCount . ' student account(s) from User Management by ' . $adminName,
            $adminCode,
            $adminName,
            'User Moderation'
        );

        return response()->json([
            'success' => true,
            'deleted_count' => $deletedCount,
            'message' => 'Deleted ' . $deletedCount . ' selected student account(s).',
        ]);
    }

    /**
     * MODERATION: Reset Student Directory (deletes all non-admin student records; keeps System Staff & Admins intact)
     */
    public function resetStudents(Request $request)
    {
        if (!$this->isAuthorizedAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized. Active admin session required.'], 403);
        }

        $adminEmails = SystemUser::pluck('email')
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->filter()
            ->values()
            ->all();

        $query = \App\Models\Student::query();
        if (!empty($adminEmails)) {
            $query->whereNotIn(DB::raw('LOWER(TRIM(email))'), $adminEmails);
        }
        $deletedCount = $query->delete();

        $adminUser = session('student_user');
        $adminName = $adminUser['name'] ?? 'ICS Officer';
        $adminCode = $adminUser['student_id'] ?? ($adminUser['email'] ?? 'ADMIN');

        ActivityLog::record(
            'DELETE',
            'Reset Student Directory: removed ' . $deletedCount . ' non-admin student account(s) by ' . $adminName,
            $adminCode,
            $adminName,
            'User Moderation'
        );

        return response()->json([
            'success' => true,
            'deleted_count' => $deletedCount,
            'message' => 'Student Directory reset complete (' . $deletedCount . ' account(s) deleted).',
        ]);
    }

    protected function isLikelyBotRequest(Request $request): bool
    {
        $ua = trim((string) $request->userAgent());
        if ($ua === '' || strlen($ua) < 8) {
            return true;
        }

        $purpose = strtolower(trim((string) ($request->header('Sec-Purpose') ?? $request->header('Purpose') ?? $request->header('X-Purpose') ?? '')));
        if (str_contains($purpose, 'prefetch') || str_contains($purpose, 'preview')) {
            return true;
        }

        return (bool) preg_match(
            '/bot\b|crawler|spider|slurp|curl|wget|python|httpx|axios|node-fetch|go-http-client|headless|phantom|playwright|puppeteer|lighthouse|uptimerobot|pingdom|datadog|statuscake|monitor|scanner|facebookexternalhit|whatsapp|telegrambot|discordbot|slackbot|bingpreview/i',
            $ua
        );
    }

    protected function recordSiteVisit(Request $request): void
    {
        try {
            if ($this->isLikelyBotRequest($request)) {
                return;
            }

            $now = now();
            $today = now('Asia/Manila')->toDateString();
            $clientIp = ActivityLog::resolveClientIp($request) ?? '0.0.0.0';
            $ua = substr(trim((string) $request->userAgent()), 0, 160);

            $cookieDeviceId = trim((string) $request->cookie('ics_visitor_id', ''));
            if (!preg_match('/^[a-f0-9]{32,64}$/i', $cookieDeviceId)) {
                $cookieDeviceId = hash('sha256', (string) config('app.key') . '|fp|' . $clientIp . '|' . $ua);
                cookie()->queue(cookie(
                    'ics_visitor_id',
                    $cookieDeviceId,
                    60 * 24 * 365,
                    '/',
                    null,
                    $request->isSecure(),
                    true,
                    false,
                    'lax'
                ));
            }

            $visitorHash = hash('sha256', (string) config('app.key') . '|dev|' . strtolower($cookieDeviceId));

            // Strict 24-hour rolling cooldown per device: refresh online heartbeat only, never double-count.
            $recentVisit = DB::table('site_visits')
                ->where('visitor_hash', $visitorHash)
                ->orderByDesc('created_at')
                ->first();

            if ($recentVisit && $recentVisit->created_at && \Illuminate\Support\Carbon::parse($recentVisit->created_at)->gt($now->copy()->subHours(24))) {
                DB::table('site_visits')
                    ->where('id', $recentVisit->id)
                    ->update([
                        'last_seen_at' => $now,
                        'updated_at'   => $now,
                    ]);
                return;
            }

            $updated = DB::table('site_visits')
                ->where('visit_date', $today)
                ->where('visitor_hash', $visitorHash)
                ->update([
                    'views_count'  => DB::raw('views_count + 1'),
                    'last_seen_at' => $now,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);

            if ($updated === 0) {
                DB::table('site_visits')->insertOrIgnore([
                    'visit_date'   => $today,
                    'visitor_hash' => $visitorHash,
                    'views_count'  => 1,
                    'last_seen_at' => $now,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }
        } catch (\Throwable $e) {
            // Non-blocking: never break page rendering if site_visits is unavailable.
        }
    }

    protected function getVisitorStats(): array
    {
        try {
            $nowPht = now('Asia/Manila');
            $today = $nowPht->toDateString();
            $weekStart = $nowPht->copy()->startOfWeek()->toDateString();
            $monthStart = $nowPht->copy()->startOfMonth()->toDateString();
            $yearStart = $nowPht->copy()->startOfYear()->toDateString();
            $onlineCutoff = now()->subMinutes(5);

            return [
                'today'       => (int) DB::table('site_visits')->where('visit_date', $today)->count(),
                'week'        => (int) DB::table('site_visits')->where('visit_date', '>=', $weekStart)->distinct()->count('visitor_hash'),
                'month'       => (int) DB::table('site_visits')->where('visit_date', '>=', $monthStart)->distinct()->count('visitor_hash'),
                'year'        => (int) DB::table('site_visits')->where('visit_date', '>=', $yearStart)->distinct()->count('visitor_hash'),
                'total'       => (int) DB::table('site_visits')->distinct()->count('visitor_hash'),
                'views_today' => (int) DB::table('site_visits')->where('visit_date', $today)->sum('views_count'),
                'total_views' => (int) DB::table('site_visits')->sum('views_count'),
                'online_now'  => (int) DB::table('site_visits')->where('last_seen_at', '>=', $onlineCutoff)->distinct()->count('visitor_hash'),
            ];
        } catch (\Throwable $e) {
            return [
                'today' => 0, 'week' => 0, 'month' => 0, 'year' => 0,
                'total' => 0, 'views_today' => 0, 'total_views' => 0, 'online_now' => 0,
            ];
        }
    }

    /**
     * Fetch avatar from Supabase Auth user metadata
     */
    protected function fetchAvatarFromSupabase($email = null, $studentId = null): ?string
    {
        $supabaseUrl = rtrim(config('services.supabase.url', ''), '/');
        $serviceKey = config('services.supabase.service_role_key');
        if (!$supabaseUrl || !$serviceKey) return null;

        try {
            $res = \Illuminate\Support\Facades\Http::withHeaders([
                'apikey'        => $serviceKey,
                'Authorization' => "Bearer {$serviceKey}",
            ])->timeout(3)->get("{$supabaseUrl}/auth/v1/admin/users");

            if ($res->successful()) {
                $users = $res->json()['users'] ?? [];
                foreach ($users as $u) {
                    $uEmail = strtolower($u['email'] ?? '');
                    $meta = $u['user_metadata'] ?? [];
                    $mStuId = $meta['student_id'] ?? '';

                    $matched = false;
                    if ($email && strtolower($email) === $uEmail) $matched = true;
                    if ($studentId && (string)$studentId === (string)$mStuId) $matched = true;

                    if ($matched && !empty($meta['avatar'])) {
                        return $meta['avatar'];
                    }
                }
            }
        } catch (\Throwable $t) {}
        return null;
    }
}
