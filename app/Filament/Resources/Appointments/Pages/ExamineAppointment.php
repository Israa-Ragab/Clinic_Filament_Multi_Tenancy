<?php

namespace App\Filament\Resources\Appointments\Pages;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use App\Models\MedicalHistory;
use App\Models\Prescription;
use App\Models\Visit;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class ExamineAppointment extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = AppointmentResource::class;

    protected string $view = 'filament.resources.appointments.pages.examine-appointment';

    public Appointment $record;

    public ?array $data = [];

    public function mount($appointment): void
    {
        $this->record = Appointment::withoutGlobalScopes()->findOrFail($appointment);

        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([

          Section::make('معلومات المريض')
    ->icon('heroicon-o-user-circle')
    ->description('البيانات الأساسية للمريض وتفاصيل الحجز الحالي')
    ->schema([
    
        Grid::make(4)
            ->schema([
                
                Placeholder::make('patient_name')
                    ->label('اسم المريض')
                    ->content(fn () => $this->record->patient?->full_name)
                    ->extraAttributes(['class' => 'bg-gray-50 p-2 rounded-lg border-s-2 border-primary-500']),

                Placeholder::make('patient_phone')
                    ->label('رقم الهاتف')
                    ->content(fn () => $this->record->patient?->phone ?? 'غير مسجل')
                    ->extraAttributes(['class' => 'bg-gray-50 p-2 rounded-lg border-s-2 border-primary-500']),

                Placeholder::make('birth_date')
                    ->label(' تاريخ الميلاد')
                    ->content(fn () => $this->record->patient->birth_date)
                    ->extraAttributes(['class' => 'bg-gray-50 p-2 rounded-lg border-s-2 border-primary-500']),
                
               Placeholder::make('is_special')
                    ->label('نوع الحالة')
                    ->content(fn () => $this->record->patient?->is_special 
                        ? new HtmlString('<span class="text-danger-600 font-bold italic">حالة خاصة </span>') 
                        : 'حالة عادية')
                    ->extraAttributes(['class' => 'bg-gray-50 p-2 rounded-lg border-s-2 border-primary-500 shadow-sm']),    
            ]),
    ])
    ->collapsible()
    ->columnSpanFull(),
          
                // Placeholder::make('special_case_alert')
                //     ->label('')
                //     ->content('⚠️ تنبيه: هذا المريض مصنف كحالة خاصة')
                //     ->hidden(fn () => !$this->record->patient->is_special)
                //     ->columnSpanFull()
                //     ->extraAttributes([
                //         'class' => 'p-4 bg-danger-500/10 border border-danger-500 rounded-lg text-danger-600 font-bold'
                //     ]),

                Section::make('التشخيص الطبي الجديد')
                    ->description('قم بإدخال تفاصيل الحالة الصحية للمريض الآن')
                    ->icon('heroicon-o-document-plus')
                    ->schema([

                        TextInput::make('complaint')
                            ->label('الشكوى الحالية')
                            ->placeholder('ما الذي يعاني منه المريض؟')
                            ->required(),

                        Textarea::make('diagnosis')
                            ->label('التشخيص الطبي')
                            ->rows(3)
                            ->placeholder('اكتب تشخيصك للحالة هنا...'),

                    ]),

                Section::make('إنشاء روشتة علاجية')
                    ->icon('heroicon-o-beaker')
                    ->schema([

                        Repeater::make('items')
                            ->label('قائمة الأدوية')
                            ->schema([

                                TextInput::make('medicine_name')
                                    ->label('اسم الدواء')
                                    ->required()
                                    ->placeholder('مثال: Panadol'),

                                TextInput::make('dosage')
                                    ->label('الجرعة')
                                    ->placeholder('مثال: قرص كل 8 ساعات'),

                                TextInput::make('duration')
                                    ->label('المدة')
                                    ->placeholder('مثال: 5 أيام'),

                            ])
                            ->columns(3)
                            ->defaultItems(1)
                            ->addActionLabel('إضافة دواء آخر'),

                    ]),
            ])
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [

            Action::make('toggleSpecialCase')
                ->label(fn () => $this->record->patient->is_special
                    ? 'إلغاء الحالة الخاصة'
                    : 'تعيين كحالة خاصة'
                )
                ->icon(fn () => $this->record->patient->is_special
                    ? 'heroicon-o-star'
                    : 'heroicon-m-star'
                )
                ->color(fn () => $this->record->patient->is_special
                    ? 'gray'
                    : 'danger'
                )
                ->requiresConfirmation()
                ->action(function () {

                    $patient = $this->record->patient;

                    $patient->update([
                        'is_special' => ! $patient->is_special,
                    ]);

                    Notification::make()
                        ->title(
                            $patient->is_special
                                ? 'تم تمييز المريض كحالة خاصة'
                                : 'تم إلغاء الحالة الخاصة'
                        )
                        ->success()
                        ->send();
                }),

            Action::make('save')
                ->label('حفظ الكشف')
                ->color('success')
                ->requiresConfirmation()
                ->action(fn () => $this->save()),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        try {

            DB::transaction(function () use ($state) {

                $visit = Visit::where('appointment_id', $this->record->id)->firstOrFail();

                MedicalHistory::create([
                    'patient_id' => $this->record->patient_id,
                    'doctor_id'  => $this->record->doctor_id,
                    'visit_id'   => $visit->id,
                    'complaint'  => $state['complaint'],
                    'diagnosis'  => $state['diagnosis'] ?? null,
                ]);

                $prescription = Prescription::create([
                    'patient_id'     => $this->record->patient_id,
                    'doctor_id'      => $this->record->doctor_id,
                    'visit_id'       => $visit->id,
                    'appointment_id' => $this->record->id,
                    'clinic_id'      => $this->record->clinic_id,
                    'notes'          => $state['notes'] ?? null,
                ]);

                if (isset($state['items']) && count($state['items'])) {
                    $prescription->items()->createMany($state['items']);
                }
            });

            Notification::make()
                ->title('تم حفظ الزيارة والروشتة بنجاح')
                ->success()
                ->send();

            $this->redirect(static::getResource()::getUrl('index'));

        } catch (\Throwable $e) {

            Notification::make()
                ->title('فشل الحفظ')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }

    public static function canAccess(array $parameters = []): bool
    {
        return true;
    }
}