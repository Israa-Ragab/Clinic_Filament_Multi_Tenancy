<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToPricing
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
    
        if (!auth()->check()) {
            return $next($request);
        }

        $user = auth()->user();

        
        if (
            $request->is('custom-logout') ||
            $request->is('admin/logout') ||
            $request->is('admin/login') ||
            $request->routeIs('plans.index')
        ) {
            return $next($request);
        }

    
        $subscriber = $user;

        if ($user->hasRole('doctor')) {
            $subscriber = User::role('admin')
                ->where('clinic_id', $user->clinic_id)
                ->first();
        }

        
        $hasActiveSub = $subscriber ? $subscriber->subscriptions()
            ->where('status', 'active')
            ->where('end_date', '>', now())
            ->exists() : false;

        if (!$hasActiveSub && $request->is('admin*')) {

            if ($user->hasRole('doctor')) {

                auth()->logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();
                Notification::make()
                    ->title('عفواً، اشتراك العيادة منتهي. يرجى مراجعة إدارة العيادة.')
                    ->success()
                    ->send();

                return redirect()->route('filament.admin.auth.login');
            }

            
            return redirect()->route('plans.index')->with('error', 'يرجى تجديد الاشتراك للوصول للوحة التحكم.');
        }

        return $next($request);
    }
}
