<?php
namespace App\Filament\Widgets;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class ClinicStats extends BaseWidget
{
    protected function getPollingInterval(): ?string
    {
        return null;
    }
    protected function getStats(): array
    {
        return [
         
            Stat::make('المرضي', Patient::count())
                ->description('إجمالي عدد المرضي في النظام')
                ->descriptionIcon('heroicon-m-users')
                ->color('info'),

            Stat::make('حجوزات اليوم', Appointment::whereDate('appointment_date', Carbon::today())->count())
                ->description('إجمالي المواعيد المسجلة اليوم')
                ->descriptionIcon('heroicon-m-calendar-days')
                // ->chart([7, 2, 10, 3, 15, 4, 17]) // رسم بياني بسيط للتجميل
                ->color('success'),

            Stat::make('الأطباء', Doctor::count())
                ->description('إجمالي الأطباء في كافة التخصصات')
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('primary'),
        ];
    }
}