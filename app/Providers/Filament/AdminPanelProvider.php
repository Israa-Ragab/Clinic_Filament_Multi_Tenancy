<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\CustomRegister;
use App\Filament\Pages\Tenancy\RegisterClinic;
use App\Http\Middleware\RedirectToPricing;
use App\Models\Clinic;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Http\Middleware\CheckSubscription;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // ->tenant(Clinic::class)
            ->tenant(Clinic::class, slugAttribute: 'slug')
            ->tenantRegistration(RegisterClinic::class)
            ->tenantMiddleware([
                \Filament\Http\Middleware\Authenticate::class,
                \App\Http\Middleware\RedirectToPricing::class,
            ], isPersistent: true)
            // ->colors([
            //     'primary' => '#696cff', // Sneat primary
            // ])
            // ->colors([
            //     'primary' => 'rgb(82, 85, 237)',
            // ])
            // ->colors([
            //     'primary' => Color::Teal,    // اللون الأساسي للأزرار والروابط (أخضر مزرق طبي)
            //     'danger'  => Color::Rose,    // لأزرار الحذف والتحذير
            //     'gray'    => Color::Slate,   // ألوان القوائم والنصوص الجانبية
            //     'info'    => Color::Sky,     // للتنبيهات والمعلومات
            //     'success' => Color::Emerald,  // للإجراءات المكتملة بنجاح
            //     'warning' => Color::Orange,  // للتنبيهات المتوسطة
            // ])
            // ->font('Public Sans') // أو 'Cairo' إذا كنتِ تفضلين العربي
            ->colors([
                'primary' => '#696cff',
                'secondary' => '#8592a3',
                'success' => '#71dd37',
                'info' => '#03c3ec',
                'warning' => '#ffab00',
                'danger' => '#ff3e1d',
                'gray' => Color::Gray,
            ])

            ->font('Poppins')
            // ->font('Tajawal')
            ->login()
            ->registration(CustomRegister::class)
            ->darkMode(true)
            ->brandName('Clinic Management')
            ->databaseNotifications(false)
            ->databaseNotificationsPolling(null)
            ->sidebarWidth('15rem')
            ->collapsedSidebarWidth('6rem')
            ->sidebarCollapsibleOnDesktop()
            ->breadcrumbs(false)
            // ->spa()
            //     ->renderHook(
            //     'panels::user-menu.before',
            //     fn (): string => new HtmlString(
            //         '<div class="px-4 py-2 text-sm text-gray-500">' . 
            //         auth()->user()->getRoleNames()->implode(', ') . 
            //         '</div>'
            //     ),
            // )
            // ->navigationGroups([
            //     'Doctors' => NavigationGroup::make()
            //         ->label('Doctors')
            //         ->collapsible(false), // to enable close change true 
            // ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            // ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                // AccountWidget::class,

                // FilamentInfoWidget::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                RedirectToPricing::class,
                // CheckSubscription::class,
            
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
