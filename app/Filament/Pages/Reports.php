<?php
namespace App\Filament\Pages;

use App\Models\Patient;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use BackedEnum;
use Illuminate\Support\Collection;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;
    protected static ?string $navigationLabel = 'التقارير';
    protected static ?string $title = 'مركز التقارير والتحليلات';
    protected string $view = 'filament.pages.reports';

   public function getReports(): array
{
    $tenant = filament()->getTenant()->slug;
    return [
        [
            'id' => 'special_case',
            'title' => 'الحالات الخاصة (Special Cases)',
            'description' => 'حصر ومتابعة الحالات الطبية النادرة أو التي تتطلب عناية واستثناءات خاصة.',
            'icon' => 'heroicon-o-star',
            'color' => 'warning', 
            'url' => "/admin/{$tenant}/patients?filters[is_special][isActive]=true",
        ],
        [
            'id' => 'patient_360',
            'title' => 'ملف المريض الشامل (Patient 360)',
            'description' => 'عرض السجل الطبي الكامل، الكشوفات السابقة، التشخيصات، والأدوية لكل مريض.',
            'icon' => 'heroicon-o-user-circle',
            'color' => 'primary',
            'requires_patient' => true,
        ],
        [
            'id' => 'protocol_efficiency',
            'title' => 'كفاءة البروتوكول (Protocol Efficiency)',
            'description' => 'تتبع وتحليل نتائج المرضى الذين خضعوا لبروتوكول علاجي محدد لتقييم النتائج.',
            'icon' => 'heroicon-o-beaker',
            'color' => 'info',
            'url' => '#',
        ],
        [
            'id' => 'analytics',
            'title' => 'تحليل المواعيد (Appointment Analytics)',
            'description' => 'تقرير تفصيلي بالكشوفات، المبالغ المدفوعة، مدة الكشف، وبيانات المريض كاملة.',
            'icon' => 'heroicon-o-presentation-chart-line',
            'color' => 'success',
            'url' => '#',
        ],
        [
            'id' => 'demographics',
            'title' => 'بيانات المرضى (Demographics)',
            'description' => 'عرض قاعدة بيانات المرضى المسجلين عند الطبيب بكافة تفاصيلهم الشخصية والديموغرافية.',
            'icon' => 'heroicon-o-users',
            'color' => 'info',
            'url' => '#',
        ],
        [
            'id' => 'revenue',
            'title' => 'تقرير الإيرادات (Revenue)',
            'description' => 'حساب إجمالي المبالغ الداخلة للعيادة خلال فترة زمنية محددة (من - إلى).',
            'icon' => 'heroicon-o-banknotes',
            'color' => 'success',
            'url' => '#',
        ],
        [
            'id' => 'expenses',
            'title' => 'المصروفات (Expenses)',
            'description' => 'تسجيل وتتبع كافة التكاليف والمصاريف التشغيلية الخاصة بالعيادة.',
            'icon' => 'heroicon-o-credit-card',
            'color' => 'danger',
            'url' => '#',
        ],
        [
            'id' => 'income',
            'title' => 'صافي الدخل (Income)',
            'description' => 'ملخص مالي يوضح صافي الربح بعد خصم المصروفات من الإيرادات.',
            'icon' => 'heroicon-o-calculator',
            'color' => 'primary',
            'url' => '#',
        ],
    ];
}

    public function openPatientReportAction(): Action
    {
        return Action::make('openPatientReport')
            // ->headerActions([
            //     // يمكن إضافة أزرار إضافية هنا في المستقبل
            // ])
            ->form([
                Select::make('patient_id')
                    ->label('اختيار المريض')
                    ->placeholder('ابحث بالاسم، رقم الهاتف، أو الهوية...')
                    ->searchable()
                    ->getSearchResultsUsing(function (string $search) {
                        return Patient::query()
                            ->where('clinic_id', filament()->getTenant()->id)
                            ->where(function ($query) use ($search) {
                                $query->where('full_name', 'like', "%{$search}%")
                                      ->orWhere('id', 'like', "%{$search}%");
                            })
                            ->limit(20)
                            ->pluck('full_name', 'id');
                    })
                    ->required(),
            ])
            ->modalWidth('md')
            ->modalHeading('تقرير مريض محدد')
            ->modalDescription('اختر المريض للانتقال إلى ملفه الطبي الشامل')
            ->modalSubmitActionLabel('عرض التقرير الآن')
            ->action(function (array $data) {
                $tenant = filament()->getTenant()->slug;
                return redirect()->to("/admin/{$tenant}/patients/{$data['patient_id']}/visits");
            });
    }
    public function openRevenueReportAction(): Action
{
    return Action::make('openRevenueReport')
        ->form([
            \Filament\Forms\Components\DatePicker::make('from_date')
                ->label('من تاريخ')
                ->required()
                ->default(now()->startOfMonth()),
            \Filament\Forms\Components\DatePicker::make('to_date')
                ->label('إلى تاريخ')
                ->required()
                ->default(now()),
        ])
        ->modalHeading('تحديد الفترة الزمنية للإيرادات')
        ->modalSubmitActionLabel('عرض التقرير')
        ->action(function (array $data) {
            // هنا يتم توجيه المستخدم لصفحة الإيرادات مع إرسال التواريخ كـ Query Params
            $tenant = filament()->getTenant()->slug;
            return redirect()->to("/admin/{$tenant}/revenue?from={$data['from_date']}&to={$data['to_date']}");
        });
}

// ولا تنسي تسجيله في getActions
protected function getActions(): array
{
    return [
        $this->openPatientReportAction(),
        $this->openRevenueReportAction(), // الأكشن الجديد
    ];
}

    // protected function getActions(): array
    // {
    //     return [$this->openPatientReportAction()];
    // }
}