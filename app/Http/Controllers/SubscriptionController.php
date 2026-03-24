<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\PaymobService;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;

class SubscriptionController extends Controller
{
    //
     protected $paymobService;

    public function __construct(PaymobService $paymobService)
    {
        $this->paymobService = $paymobService;
    }

    public function subscribe(Request $request, $planId)
    {
        // dd($planId);
        $plan = Plan::findOrFail($planId);
        $user = auth()->user();
        $amountCents = $plan->price * 100;
        
        $paymentMethod = $request->input('payment_method', 'card');
        $integrationId = ($paymentMethod === 'wallet') ? '5420274' : '5402210';

        
        $token = $this->paymobService->getAuthToken();
        if (!$token) return back()->with('error', 'Authentication failed');

        $orderId = $this->paymobService->createOrder($token, $amountCents);
        if (!$orderId) return back()->with('error', 'Order registration failed');

        
        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $planId,
            'status' => 'pending',
            'start_date' => now(),
            'end_date' => now()->addDays(30),
        ]);

        SubscriptionPayment::create([
            'user_id' => $user->id,
            'subscription_id' => $subscription->id,
            'paymob_order_id' => $orderId,
            'amount' => $plan->price,
            'payment_status' => 'pending'
        ]);

        $paymentToken = $this->paymobService->getPaymentKey($token, $orderId, $amountCents, $user, $integrationId);
        if (!$paymentToken) return back()->with('error', 'Payment key generation failed');

      
        if ($paymentMethod === 'wallet') {
            $redirectUrl = $this->paymobService->prepareWalletPayment($paymentToken, $request->wallet_number);
            return redirect()->to(trim($redirectUrl));
        }

        return redirect("https://accept.paymob.com/api/acceptance/iframes/980364?payment_token=$paymentToken");
    }

   public function paymentCallback(Request $request)
{
    $success = $request->query('success');
    $paymobOrderId = $request->query('order'); 
 
    if ($success === 'true') {
        $user = auth()->user();
        
        // 1. ابحثي عن سجل الدفع باستخدام رقم أوردر باي موب
        $payment = SubscriptionPayment::where('paymob_order_id', $paymobOrderId)->first();

        if (!$payment) {
            return redirect()->route('plans.index')->with('error', 'سجل الدفع غير موجود.');
        }

        $payment->update([
            'paymob_response' => json_encode($request->all()) 
        ]);
        
        // 2. تحديث حالة الدفع في جدول المدفوعات
        // $payment->update(['payment_status' => 'success']);
        // dd($payment);
       $subscription = Subscription::find($payment->subscription_id);
            if ($subscription) {
                $subscription->update([
                    'status' => 'active',
                    'transaction_id' => $paymobOrderId,
        
                ]);
            }

        $previousSubscriptionsCount = Subscription::where('user_id', $user->id)
            ->where('id', '!=', $payment->subscription_id) // استثناء الاشتراك الذي فعلناه للتو
            ->count();

        if (!$user->hasRole('admin')) {
            $user->assignRole('admin');
        }

        if ($previousSubscriptionsCount > 0) {
            Notification::make()
                ->title('تم تجديد الاشتراك بنجاح')
                ->success()
                ->send();
            
                return redirect('/admin');

            // return redirect('/admin')->with('success', 'تم تجديد الاشتراك بنجاح.');
        } else {
            Notification::make()
                ->title('أهلاً بك! تم تفعيل اشتراكك ')
                ->body('يرجى استكمال بيانات العيادة الآن.')
                ->success()
                ->send();
            return redirect('/admin/new');
            
            // return redirect('/admin/new')->with('success', 'تم تفعيل الاشتراك بنجاح.');
        }
    }

    return redirect()->route('plans.index')->with('error', 'فشلت عملية الدفع.');
}
    
    public function index()
    {
        $plans = Plan::all();
        return view('plans.index', compact('plans'));
    }

    // public function subscribe(Request $request, $planId)
    // {
    //     $plan = Plan::findOrFail($planId);
    //     $user = auth()->user();
    //     $amount = $plan->price * 100;

    //     $paymentMethod = $request->input('payment_method', 'card');
    //     $integrationId = ($paymentMethod === 'wallet') ? '5420274' : '5402210';

  
    //     //   Authentication
    //     $authResponse = Http::post('https://accept.paymob.com/api/auth/tokens', [
    //         'api_key' => 'ZXlKaGJHY2lPaUpJVXpVeE1pSXNJblI1Y0NJNklrcFhWQ0o5LmV5SmpiR0Z6Y3lJNklrMWxjbU5vWVc1MElpd2ljSEp2Wm1sc1pWOXdheUk2TVRFd05qZzNPQ3dpYm1GdFpTSTZJbWx1YVhScFlXd2lmUS41VW0wYm15N1NsUFBWQWxxS0c4TjhrMUJ0YWpOOGtlRUhPUHpZZ09TcmlfZ0hpdTFjSzRjT1ZHOXZzQTRUQXBfMmF6aXVJQlZndGxjdVBxZHhLWVZCQQ==',
    //     ]);
      
    //     $token = $authResponse->json()['token'];
    
    //     //   Order Registration
    //     $orderResponse = Http::post('https://accept.paymob.com/api/ecommerce/orders', [
    //         'auth_token' => $token,
    //         'delivery_needed' => 'false',
    //         'amount_cents' => $amount, 
    //         'currency' => 'EGP',
    //         'items' => [],
    //     ]);
    //     $orderId = $orderResponse->json()['id'];
      
    
    //     //  Payment Key Generation
    //     $paymentKeyResponse = Http::post('https://accept.paymob.com/api/acceptance/payment_keys', [
    //         'auth_token' => $token,
    //         'amount_cents' => $amount,
    //         'expiration' => 3600,
    //         'order_id' => $orderId,
    //         'billing_data' => [
    //             'first_name' => $user->name,
    //             'last_name'  => 'Clinic Owner',
    //             'email'      => $user->email,
    //             'phone_number' => $user->phone ?? '01000000000',
    //             'apartment'  => 'NA',
    //             'floor' => 'NA',
    //             'street' => 'NA',
    //             'building' => 'NA',
    //             'shipping_method' => 'NA',
    //             'postal_code' => 'NA',
    //             'city' => 'Cairo',
    //             'country' => 'EG',
    //             'state' => 'Cairo'
    //         ],
    //         'currency' => 'EGP',
    //         'integration_id' => $integrationId,
    //     ]);

    //     $paymentToken = $paymentKeyResponse->json()['token'];
    //     if ($paymentMethod === 'wallet') {
    //         $walletResponse = Http::post('https://accept.paymob.com/api/acceptance/payments/pay', [
    //             'source' => [
    //                 'identifier' => $request->input('wallet_number'),
    //                 'subtype' => 'WALLET',
    //             ],
    //             'payment_token' => $paymentToken,
    //         ]);

    //         $redirectUrl = $walletResponse->json()['redirect_url'] ?? $walletResponse->json()['iframe_redirection_url'];
    //         return redirect($redirectUrl);
    //     }
        
    //     return redirect("https://accept.paymob.com/api/acceptance/iframes/980364?payment_token=$paymentToken");
        
    // }

    // public function paymentCallback(Request $request)
    // {
    
    //     $success = $request->query('success');
    //     dd($request);
    //     if ($success === 'true') {
    //         $user = auth()->user();
    //         $paymob_order_id = $request->query('order'); // هذا هو الـ id الخاص بالطلب في باي موب
    //         $transaction_id = $request->query('id');
    //         $payment = SubscriptionPayment::where('paymob_order_id', $paymob_order_id)->first();

    //     // 1. تفعيل الاشتراك فوراً في قاعدة البيانات للمستخدم الحالي
    //         $user->subscriptions()->updateOrCreate(
    //             ['status' => 'pending'], // البحث عن الاشتراك المعلق
    //             [
    //                 'status' => 'active',
    //                 'start_date' => now(),
    //                 'end_date' => now()->addDays(30),
    //                 'plan_id' => $request->query('order'), // أو استرجاع الخطة من الداتا
    //             ]
    //         );

    //         //  add role ->admin   
    //         if (!$user->hasRole('admin')) {
    //             $user->assignRole('admin');
    //         }
    //         return redirect('/admin/new')->with('success', 'تم الدفع بنجاح، يرجى تسجيل بيانات عيادتك.');
    //     }

    //     return redirect()->route('plans.index')->with('error', 'فشلت عملية الدفع');
    // }





    public function webhook(Request $request)
{
    $data = $request->all();
    $hmac = $request->query('hmac');
    
    // 1. (اختياري ولكن هام) التحقق من الـ HMAC للأمان
    

    if ($data['obj']['success'] === true) {
        $orderId = $data['obj']['order']['id'];
        $amount = $data['obj']['amount_cents'] / 100;
        
        // ابحثي عن المستخدم (يفضل ربطه بالـ order_id عند إنشاء الطلب)
        // لنفترض أننا سنحدث آخر اشتراك معلق للمستخدم
        $payment = SubscriptionPayment::where('paymob_order_id', $orderId)->first();
        
        if ($payment) {
            $payment->update(['payment_status' => 'success']);
            
       
            Subscription::create([
                'user_id' => $payment->user_id,
                'plan_id' => $payment->plan_id,
                'start_date' => now(),
                'end_date' => now()->addDays(30), 
                'status' => 'active',
            ]);
        }
    }
    
    return response()->json(['status' => 'success'], 200);
}
}
