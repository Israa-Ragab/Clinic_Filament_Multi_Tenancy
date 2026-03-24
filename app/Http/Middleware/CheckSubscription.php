<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user) {

            $subscription = $user->subscriptions()->latest()->first();
            // dd($subscription);

            if (!$subscription || Carbon::now()->gt($subscription->end_date)) {

                if ($subscription) {
                    $subscription->update(['status' => 'expired']);
                }

                return redirect()->route('plans.index')->with('warning', 'عفواً، اشتراكك الحالي منتهي. يرجى تجديد الاشتراك لتتمكن من استخدام لوحة التحكم.');
            }
        }

        return $next($request);
    }
}
