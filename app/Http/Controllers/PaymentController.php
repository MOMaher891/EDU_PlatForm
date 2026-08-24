<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Payment;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\CourseEnrollment;
use App\Services\Payment\Drivers\KashierDriver;
use App\Services\SectionAccessService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    protected $sectionAccessService;
    protected $paymentGatewayService;

    public function __construct(SectionAccessService $sectionAccessService, PaymentGatewayService $paymentGatewayService)
    {
        $this->middleware('auth')->except(['webhook']);
        $this->sectionAccessService = $sectionAccessService;
        $this->paymentGatewayService = $paymentGatewayService;
    }

    /**
     * Show checkout page for course or section.
     */
    public function checkout(Course $course, CourseSection $section = null)
    {
        try {
            $user = Auth::user();

            if ($section) {
                // Section purchase
                return $this->checkoutSection($course, $section, $user);
            } else {
                // Full course purchase
                return $this->checkoutCourse($course, $user);
            }
        } catch (\Exception $e) {
            Log::error('Error in checkout: ' , [
                'user_id' => Auth::id(),
                'course_id' => $course->id ?? null,
                'section_id' => $section->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل صفحة الدفع. يرجى المحاولة مرة أخرى.');
        }
    }

    private function checkoutCourse(Course $course, $user)
    {
        try {
            // Check if already enrolled
            if ($user->enrollments()->where('course_id', $course->id)->exists()) {
                return redirect()->route('student.courses.show', $course)
                    ->with('info', 'أنت مسجل في هذا الكورس بالفعل');
            }

            // If course is free, enroll directly
            if ($course->getEffectivePrice() == 0) {
                return $this->enrollFree($course);
            }

            $activeGateways = PaymentGateway::where('is_active', true)->orderBy('sort_order', 'asc')->get();

            // If only Kashier is active, bypass checkout and go directly to gateway
            if ($activeGateways->count() === 1 && $activeGateways->first()->code === 'kashier') {
                return $this->processKashierPayment(request(), $course, $user);
            }

            return view('payment.checkout', compact('course', 'activeGateways'));
        } catch (\Exception $e) {
            Log::error('Error in checkout course: ' , [
                'user_id' => $user->id ?? null,
                'course_id' => $course->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل صفحة دفع الكورس. يرجى المحاولة مرة أخرى.');
        }
    }

    private function checkoutSection(Course $course, CourseSection $section, $user)
    {
        try {
            // Check if section is purchasable
            if (!$section->isPurchasable()) {
                return redirect()->route('student.courses.show', $course)
                    ->with('error', 'This section is not available for individual purchase.');
            }

            // Check if already has access
            if ($this->sectionAccessService->hasAccess($user, $section)) {
                return redirect()->route('student.courses.show', $course)
                    ->with('info', 'You already have access to this section.');
            }

            // If section is free, grant access directly
            if ($section->getEffectivePrice() == 0) {
                return $this->grantFreeSectionAccess($course, $section);
            }

            $activeGateways = PaymentGateway::where('is_active', true)->orderBy('sort_order', 'asc')->get();

            // If only Kashier is active, bypass checkout and go directly to gateway
            if ($activeGateways->count() === 1 && $activeGateways->first()->code === 'kashier') {
                return $this->processKashierPayment(request(), $section, $user);
            }

            return view('payment.checkout', compact('course', 'section', 'activeGateways'));
        } catch (\Exception $e) {
            Log::error('Error in checkout section: ' , [
                'user_id' => $user->id ?? null,
                'course_id' => $course->id ?? null,
                'section_id' => $section->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل صفحة دفع القسم. يرجى المحاولة مرة أخرى.');
        }
    }

    /**
     * Process checkout request.
     */
    public function process(Request $request, Course $course, CourseSection $section = null)
    {
        try {
            $request->validate([
                'gateway' => 'required|in:stripe,paypal,paymob,kashier',
            ]);

            Log::info('Payment request received', [
                'request_data' => $request->all(),
                'course_id' => $course->id,
                'user_id' => auth()->id()
            ]);

            $user = $request->user() ?? Auth::user();
            $payable = $section ?: $course;

            if ($request->gateway === 'kashier') {
                return $this->processKashierPayment($request, $payable, $user);
            }

            if ($section) {
                return $this->processSectionPayment($request, $course, $section, $user);
            } else {
                return $this->processCoursePayment($request, $course, $user);
            }
        } catch (\Exception $e) {
            Log::error('Error in process payment: ' , [
                'user_id' => Auth::id(),
                'course_id' => $course->id ?? null,
                'section_id' => $section->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء معالجة الدفع. يرجى المحاولة مرة أخرى.');
        }
    }

    /**
     * Process Kashier Payment with Double-Click & Race Condition Prevention
     */
    private function processKashierPayment(Request $request, $payable, $user)
    {
        $lockKey = "checkout_kashier_user_{$user->id}_" . md5(get_class($payable) . '_' . $payable->id);
        $lock = Cache::lock($lockKey, 10);

        if (!$lock->get()) {
            sleep(1);
            $existingOrder = Order::where('user_id', $user->id)
                ->where('payable_type', get_class($payable))
                ->where('payable_id', $payable->id)
                ->where('status', 'PENDING')
                ->latest()
                ->first();

            if ($existingOrder) {
                $result = app(KashierDriver::class)->charge($existingOrder);
                return response()->json($result);
            }
        }

        try {
            // Prevent duplicate pending orders created within last 3 minutes
            $order = Order::where('user_id', $user->id)
                ->where('payable_type', get_class($payable))
                ->where('payable_id', $payable->id)
                ->where('status', 'PENDING')
                ->where('created_at', '>=', now()->subMinutes(3))
                ->latest()
                ->first();

            $gatewayModel = PaymentGateway::where('code', 'kashier')->first();
            $currency = $gatewayModel ? ($gatewayModel->credentials['currency'] ?? 'EGP') : 'EGP';

            $settings = \App\Models\Setting::getCached();
            $platformCurrency = $settings->default_currency ?? 'USD';
            $commissionRate = (float) ($settings->commission_rate ?? 0) / 100;
            $totalAmountPlatform = $payable->getEffectivePrice() * (1 + $commissionRate);
            $convertedAmount = \App\Models\Setting::convert($totalAmountPlatform, $platformCurrency, $currency);

            if (!$order) {
                $order = Order::create([
                    'user_id' => $user->id,
                    'order_number' => 'ORD-' . strtoupper(Str::random(10)),
                    'total_amount' => $convertedAmount,
                    'currency' => $currency,
                    'status' => 'PENDING',
                    'payable_type' => get_class($payable),
                    'payable_id' => $payable->id,
                ]);
            } else {
                $order->update([
                    'total_amount' => $convertedAmount,
                    'currency' => $currency,
                ]);
            }

            $result = app(KashierDriver::class)->charge($order);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json($result);
            }

            if (!empty($result['redirect_url'])) {
                return redirect($result['redirect_url']);
            }

            return redirect()->back()->with('error', $result['message'] ?? 'فشل في تشغيل بوابة Kashier.');
        } finally {
            optional($lock)->release();
        }
    }

    private function processCoursePayment(Request $request, Course $course, $user)
    {
        try {
            // Create pending payment record
            $gatewayModel = PaymentGateway::where('code', $request->gateway)->first();
            $currency = $gatewayModel ? ($gatewayModel->credentials['currency'] ?? \App\Models\Setting::getCached()->default_currency ?? 'USD') : (\App\Models\Setting::getCached()->default_currency ?? 'USD');

            $settings = \App\Models\Setting::getCached();
            $platformCurrency = $settings->default_currency ?? 'USD';
            $commissionRate = (float) ($settings->commission_rate ?? 0) / 100;
            $totalAmountPlatform = $course->getEffectivePrice() * (1 + $commissionRate);
            $convertedAmount = \App\Models\Setting::convert($totalAmountPlatform, $platformCurrency, $currency);

            $payment = Payment::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'amount' => $convertedAmount,
                'currency' => $currency,
                'payment_method' => $request->gateway,
                'payment_id' => 'PAY-' . Str::random(10),
                'status' => 'pending',
                'transaction_data' => [
                    'course_title' => $course->title,
                    'original_price' => $course->price,
                    'discount_price' => $course->discount_price,
                    'effective_price' => $course->getEffectivePrice(),
                    'platform_currency' => $platformCurrency,
                    'original_amount' => $totalAmountPlatform,
                ]
            ]);

            // Process payment through resolved gateway strategy
            $result = $this->paymentGatewayService->processPayment($payment, $request, $request->gateway);

            if ($result['success']) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json($result);
                }

                // If gateway requires client redirect (like Paymob/PayPal)
                if (isset($result['data']['redirect_url'])) {
                    return redirect($result['data']['redirect_url']);
                }

                // If processed synchronously
                $this->completePaymentAndEnroll($payment, $result['data'] ?? []);

                return redirect()->route('payment.success', $payment)
                    ->with('success', 'تم الدفع بنجاح! يمكنك الآن الوصول للكورس.');
            } else {
                $payment->update(['status' => 'failed']);

                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json($result, 400);
                }

                return redirect()->route('payment.failed', $payment)
                    ->with('error', 'فشل في الدفع: ' . $result['message']);
            }
        } catch (\Exception $e) {
            Log::error('Error in process course payment: ' , [
                'user_id' => $user->id ?? null,
                'course_id' => $course->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء معالجة دفع الكورس. يرجى المحاولة مرة أخرى.');
        }
    }

    private function processSectionPayment(Request $request, Course $course, CourseSection $section, $user)
    {
        try {
            // Create pending payment record
            $gatewayModel = PaymentGateway::where('code', $request->gateway)->first();
            $currency = $gatewayModel ? ($gatewayModel->credentials['currency'] ?? \App\Models\Setting::getCached()->default_currency ?? 'USD') : (\App\Models\Setting::getCached()->default_currency ?? 'USD');

            $settings = \App\Models\Setting::getCached();
            $platformCurrency = $settings->default_currency ?? 'USD';
            $commissionRate = (float) ($settings->commission_rate ?? 0) / 100;
            $totalAmountPlatform = $section->getEffectivePrice() * (1 + $commissionRate);
            $convertedAmount = \App\Models\Setting::convert($totalAmountPlatform, $platformCurrency, $currency);

            $payment = Payment::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'amount' => $convertedAmount,
                'currency' => $currency,
                'payment_method' => $request->gateway,
                'payment_id' => 'PAY-' . Str::random(10),
                'status' => 'pending',
                'transaction_data' => [
                    'course_title' => $course->title,
                    'section_title' => $section->title,
                    'section_id' => $section->id,
                    'original_price' => $section->price,
                    'discount_price' => $section->discount_price,
                    'effective_price' => $section->getEffectivePrice(),
                    'platform_currency' => $platformCurrency,
                    'original_amount' => $totalAmountPlatform,
                ]
            ]);

            // Process payment through resolved gateway strategy
            $result = $this->paymentGatewayService->processPayment($payment, $request, $request->gateway);

            if ($result['success']) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json($result);
                }

                // If gateway requires client redirect (like Paymob/PayPal)
                if (isset($result['data']['redirect_url'])) {
                    return redirect($result['data']['redirect_url']);
                }

                // If processed synchronously
                $this->completePaymentAndEnroll($payment, $result['data'] ?? []);

                return redirect()->route('payment.success', $payment)
                    ->with('success', 'تم الدفع بنجاح! يمكنك الآن الوصول للقسم.');
            } else {
                $payment->update(['status' => 'failed']);

                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json($result, 400);
                }

                return redirect()->route('payment.failed', $payment)
                    ->with('error', 'فشل في الدفع: ' . $result['message']);
            }
        } catch (\Exception $e) {
            Log::error('Error in process section payment: ' , [
                'user_id' => $user->id ?? null,
                'course_id' => $course->id ?? null,
                'section_id' => $section->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء معالجة دفع القسم. يرجى المحاولة مرة أخرى.');
        }
    }

    /**
     * Handle unified redirect callbacks from payment gateways.
     */
    public function callback(Request $request, string $gateway)
    {
        try {
            Log::info("Callback received from {$gateway}");

            $result = $this->paymentGatewayService->handleCallback($request, $gateway);

            if ($result['success']) {
                $payment = Payment::where('payment_id', $result['payment_id'])
                    ->orWhere('id', $result['payment_id'])
                    ->first();

                if ($payment) {
                    $this->completePaymentAndEnroll($payment, $result['transaction_data'] ?? []);
                    return redirect()->route('payment.success', $payment)
                        ->with('success', 'تم الدفع بنجاح! تم تفعيل اشتراكك.');
                }
            }

            $paymentId = $result['payment_id'] ?? null;
            $payment = $paymentId ? Payment::where('payment_id', $paymentId)->orWhere('id', $paymentId)->first() : null;

            if ($payment) {
                $payment->update(['status' => 'failed']);
                return redirect()->route('payment.failed', $payment)
                    ->with('error', 'فشلت عملية الدفع أو تم إلغاؤها: ' . ($result['message'] ?? ''));
            }

            return redirect()->route('student.courses.index')
                ->with('error', 'فشلت عملية الدفع أو تم إلغاؤها: ' . ($result['message'] ?? ''));
        } catch (\Exception $e) {
            Log::error("Error handling callback for {$gateway}: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->route('student.courses.index')->with('error', 'حدث خطأ غير متوقع أثناء معالجة الدفع.');
        }
    }

    /**
     * Unified Webhook router for payment gateways.
     */
    public function webhook(Request $request, $gateway)
    {
        try {
            Log::info("Webhook received from {$gateway}");

            $result = $this->paymentGatewayService->handleWebhook($request, $gateway);

            if ($result['success']) {
                $payment = Payment::where('payment_id', $result['payment_id'])
                    ->orWhere('id', $result['payment_id'])
                    ->first();

                if ($payment) {
                    $this->completePaymentAndEnroll($payment, $result['transaction_data'] ?? []);
                    return response()->json(['status' => 'success']);
                }

                Log::warning("Payment record not found for webhook transaction ID: {$result['payment_id']}");
                return response()->json(['error' => 'Payment record not found'], 404);
            }

            return response()->json(['error' => $result['message'] ?? 'Webhook verification failed'], 400);
        } catch (\Exception $e) {
            Log::error("Webhook processing error for {$gateway}: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json(['error' => 'Webhook processing failed'], 500);
        }
    }

    /**
     * Safely complete payment status and enroll student (DB Transaction wrapped).
     */
    private function completePaymentAndEnroll(Payment $payment, array $transactionData)
    {
        if ($payment->status === 'completed') {
            return;
        }

        DB::transaction(function () use ($payment, $transactionData) {
            $payment->update([
                'status' => 'completed',
                'transaction_data' => array_merge($payment->transaction_data ?? [], $transactionData)
            ]);

            $user = $payment->user;
            $course = $payment->course;
            $payableType = $payment->transaction_data['payable_type'] ?? null;
            $payableId = $payment->transaction_data['payable_id'] ?? null;
            $sectionId = $payment->transaction_data['section_id'] ?? null;

            if ($payableType === \App\Models\LessonPayment::class || $payableType === 'App\Models\LessonPayment') {
                $lessonPayment = \App\Models\LessonPayment::find($payableId);
                if ($lessonPayment) {
                    $lessonPayment->update([
                        'status' => 1,
                        'attachment_path' => 'gateway:' . $payment->payment_method
                    ]);
                    Log::info('Granted lessons access to student via payment complete', [
                        'user_id' => $user->id,
                        'lesson_payment_id' => $lessonPayment->id,
                        'payment_id' => $payment->id
                    ]);
                }
            } else if ($sectionId) {
                $section = CourseSection::find($sectionId);
                if ($section) {
                    $this->sectionAccessService->grantAccess($user, $section, $payment->id, $payment->amount);
                    Log::info('Granted section access to student via payment complete', [
                        'user_id' => $user->id,
                        'section_id' => $sectionId,
                        'payment_id' => $payment->id
                    ]);
                }
            } else {
                $existingEnrollment = CourseEnrollment::where('user_id', $user->id)
                    ->where('course_id', $course->id)
                    ->first();

                if (!$existingEnrollment) {
                    CourseEnrollment::create([
                        'user_id' => $user->id,
                        'course_id' => $course->id,
                        'enrolled_at' => now(),
                        'progress' => 0
                    ]);
                    Log::info('Enrolled student in course via payment complete', [
                        'user_id' => $user->id,
                        'course_id' => $course->id,
                        'payment_id' => $payment->id
                    ]);
                }
            }
        });
    }

    /**
     * Show success page.
     */
    public function success(Payment $payment = null)
    {
        try {
            if ($payment && $payment->user_id !== Auth::id()) {
                abort(403, 'Unauthorized access to payment details.');
            }

            if (!$payment) {
                $payment = Payment::where('user_id', Auth::id())
                    ->where('status', 'completed')
                    ->latest()
                    ->first();
            }

            return view('payment.success', compact('payment'));
        } catch (\Exception $e) {
            Log::error('Error in payment success: ' , [
                'user_id' => Auth::id(),
                'payment_id' => $payment->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء عرض صفحة نجاح الدفع. يرجى المحاولة مرة أخرى.');
        }
    }

    /**
     * Show failed page.
     */
    public function failed(Payment $payment)
    {
        try {
            if ($payment->user_id !== Auth::id()) {
                abort(403, 'Unauthorized access to payment details.');
            }

            return view('payment.failed', compact('payment'));
        } catch (\Exception $e) {
            Log::error('Error in payment failed: ' , [
                'user_id' => Auth::id(),
                'payment_id' => $payment->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء عرض صفحة فشل الدفع. يرجى المحاولة مرة أخرى.');
        }
    }

    /**
     * Handle Stripe redirect / confirmation endpoint.
     */
    public function confirmStripePayment(Request $request)
    {
        try {
            $request->validate([
                'payment_intent_id' => 'required|string'
            ]);

            $result = $this->paymentGatewayService->confirmStripePayment($request->payment_intent_id);

            if ($result['success']) {
                $payment = Payment::where('payment_id', $request->payment_intent_id)->first();

                if ($payment) {
                    $this->completePaymentAndEnroll($payment, ['verified_via' => 'confirm_endpoint']);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Payment confirmed successfully'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message']
                ], 400);
            }
        } catch (\Exception $e) {
            Log::error('Error confirming Stripe payment: ' , [
                'payment_intent_id' => $request->payment_intent_id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error confirming payment'
            ], 500);
        }
    }

    /**
     * Handle cancel event redirect.
     */
    public function cancel()
    {
        return redirect()->route('student.courses.index')
            ->with('warning', 'تم إلغاء عملية الدفع.');
    }

    /**
     * Dedicated Payment Success Page.
     */
    public function paymentSuccess(Request $request, $orderParam = null)
    {
        $user = Auth::user();
        $orderQuery = Order::with(['user', 'transactions', 'payable']);

        if ($orderParam) {
            if (is_numeric($orderParam)) {
                $orderQuery->where('id', $orderParam);
            } else {
                $orderQuery->where('order_number', $orderParam);
            }
        } elseif ($request->filled('order_id')) {
            $orderIdInput = $request->input('order_id');
            $orderQuery->where('order_number', $orderIdInput)->orWhere('id', $orderIdInput);
        } elseif ($request->filled('merchantOrderId')) {
            $orderQuery->where('order_number', $request->input('merchantOrderId'));
        } else {
            $orderQuery->where('user_id', $user->id ?? 0)->latest();
        }

        $order = $orderQuery->first();

        return view('payment.success', compact('order'));
    }

    /**
     * Dedicated Payment Failed Page.
     */
    public function paymentFailed(Request $request)
    {
        $message = $request->input('error', 'تعذر استكمال عملية الدفع عبر البوابة. يرجى المحاولة مرة أخرى.');
        return view('payment.failed', compact('message'));
    }

    private function enrollFree(Course $course)
    {
        $user = Auth::user();
        CourseEnrollment::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'enrolled_at' => now(),
            'progress' => 0
        ]);

        return redirect()->route('student.courses.show', $course)
            ->with('success', 'تم التسجيل في الكورس المجاني بنجاح!');
    }

    private function grantFreeSectionAccess(Course $course, CourseSection $section)
    {
        $user = Auth::user();
        $this->sectionAccessService->grantAccess($user, $section, null, 0);

        return redirect()->route('student.courses.show', $course)
            ->with('success', 'تم تفعيل الوصول للقسم المجاني بنجاح!');
    }

    /**
     * Show checkout page for selected lessons.
     */
    public function checkoutLessons(Course $course, \App\Models\LessonPayment $lessonPayment)
    {
        try {
            $user = Auth::user();

            if ($lessonPayment->student_id !== $user->id) {
                abort(403);
            }

            if ($lessonPayment->status === 1) {
                return redirect()->route('student.courses.show', $course)
                    ->with('info', 'لقد قمت بتفعيل هذه الدروس بالفعل.');
            }

            $activeGateways = \App\Models\PaymentGateway::where('is_active', true)->orderBy('sort_order', 'asc')->get();

            // If only Kashier is active, bypass checkout and go directly to gateway
            if ($activeGateways->count() === 1 && $activeGateways->first()->code === 'kashier') {
                return $this->processKashierPayment(request(), $lessonPayment, $user);
            }

            $payable = $lessonPayment;

            return view('payment.checkout', compact('course', 'payable', 'activeGateways'));
        } catch (\Exception $e) {
            Log::error('Error in checkout lessons: ' , [
                'user_id' => Auth::id(),
                'course_id' => $course->id ?? null,
                'lesson_payment_id' => $lessonPayment->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل صفحة دفع الدروس. يرجى المحاولة مرة أخرى.');
        }
    }

    /**
     * Process checkout request for selected lessons.
     */
    public function processLessons(Request $request, Course $course, \App\Models\LessonPayment $lessonPayment)
    {
        try {
            $request->validate([
                'gateway' => 'required|in:stripe,paypal,paymob,kashier',
            ]);

            $user = Auth::user();

            if ($lessonPayment->student_id !== $user->id) {
                abort(403);
            }

            if ($request->gateway === 'kashier') {
                return $this->processKashierPayment($request, $lessonPayment, $user);
            }

            // Create pending payment record
            $gatewayModel = \App\Models\PaymentGateway::where('code', $request->gateway)->first();
            $currency = $gatewayModel ? ($gatewayModel->credentials['currency'] ?? \App\Models\Setting::getCached()->default_currency ?? 'USD') : (\App\Models\Setting::getCached()->default_currency ?? 'USD');

            $settings = \App\Models\Setting::getCached();
            $platformCurrency = $settings->default_currency ?? 'USD';
            $commissionRate = (float) ($settings->commission_rate ?? 0) / 100;
            $totalAmountPlatform = $lessonPayment->getEffectivePrice() * (1 + $commissionRate);
            $convertedAmount = \App\Models\Setting::convert($totalAmountPlatform, $platformCurrency, $currency);

            $payment = Payment::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'amount' => $convertedAmount,
                'currency' => $currency,
                'payment_method' => $request->gateway,
                'payment_id' => 'PAY-' . Str::random(10),
                'status' => 'pending',
                'transaction_data' => [
                    'course_title' => $course->title,
                    'payable_type' => get_class($lessonPayment),
                    'payable_id' => $lessonPayment->id,
                    'original_price' => $lessonPayment->total_cost,
                    'effective_price' => $lessonPayment->getEffectivePrice(),
                    'platform_currency' => $platformCurrency,
                    'original_amount' => $totalAmountPlatform,
                ]
            ]);

            // Process payment through resolved gateway strategy
            $result = $this->paymentGatewayService->processPayment($payment, $request, $request->gateway);

            if ($result['success']) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json($result);
                }

                if (isset($result['data']['redirect_url'])) {
                    return redirect($result['data']['redirect_url']);
                }

                $this->completePaymentAndEnroll($payment, $result['data'] ?? []);

                return redirect()->route('payment.success', $payment)
                    ->with('success', 'تم الدفع بنجاح! تم تفعيل الدروس.');
            } else {
                $payment->update(['status' => 'failed']);

                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json($result, 400);
                }

                return redirect()->route('payment.failed', $payment)
                    ->with('error', 'فشل في الدفع: ' . $result['message']);
            }
        } catch (\Exception $e) {
            Log::error('Error in process lessons payment: ' , [
                'user_id' => Auth::id(),
                'course_id' => $course->id ?? null,
                'lesson_payment_id' => $lessonPayment->id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء معالجة دفع الدروس. يرجى المحاولة مرة أخرى.');
        }
    }
}
