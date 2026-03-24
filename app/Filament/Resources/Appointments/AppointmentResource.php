<?php

namespace App\Filament\Resources\Appointments;


use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\Resources\Appointments\Pages\EditAppointment;
use App\Filament\Resources\Appointments\Pages\ExamineAppointment;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\Appointments\RelationManagers\MedicalHistoryRelationManager;
use App\Filament\Resources\Appointments\Schemas\AppointmentForm;
use App\Filament\Resources\Appointments\Tables\AppointmentsTable;
use App\Filament\Resources\Patients\Pages\PatientVisits;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Protocol;
use App\Models\Service;
use App\Models\Specialty;
use App\Models\Visit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
// use Filament\Forms\Get;
// use Filament\Forms\Set;

class AppointmentResource extends Resource
{
    protected static ?string $model = Appointment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $recordTitleAttribute = 'patient.full_name';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'pending')->count() ?: null;
    }

    public static function getModelLabel(): string
    {
        return __('Appointment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Appointments');
    }
    public static function getNavigationLabel(): string
    {
        return __('Appointments');
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
    public static function form(Schema $schema): Schema
    {
        return $schema->schema([

            Section::make('Basic Information')
                ->description('Choose the doctor and patient details.')
                ->schema([
                    Select::make('specialty_id')
                        ->label('Specialty')
                        ->options(Specialty::pluck('name_ar', 'id'))
                        ->searchable()
                        ->live()
                        ->required(),

                    Select::make('doctor_id')
                        ->label('Doctor')
                        ->options(function (Get $get) {
                            // $user = auth()->user();
                            // // إذا كان طبيب، لا يظهر له إلا نفسه
                            // if ($user->hasRole('doctor')) {
                            //     return [$user->doctor->id => $user->name];
                            // }
                            $specialtyId = $get('specialty_id');
                            if (!$specialtyId) return [];

                            return \App\Models\Doctor::query()
                                ->whereHas('specialties', fn($q) => $q->where('specialties.id', $specialtyId))
                                ->with('user:id,name')
                                ->get()
                                ->pluck('user.name', 'id');
                        })
                        ->searchable()
                        ->live()
                        ->required(),

                    Select::make('patient_id')
                        ->label('Patient')
                        ->relationship('patient', 'full_name')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->columnSpanFull()
                        ->default(function () {
                            return request()->query('patient_id') ?? session()->pull('selected_patient_id');
                        }),
                ])->columns(2),


            Section::make('Medical Services')
                ->description('Add one or more services for this appointment.')
                ->schema([
                    Repeater::make('services')
                        ->relationship('services')
                        ->schema([
                            Select::make('service_id')
                                ->label('Service')
                                ->options(function (Get $get) {

                                    $doctorId = $get('../../doctor_id');
                                    $specialtyId = $get('../../specialty_id');

                                    if (!$doctorId || !$specialtyId) return [];

                                    return \App\Models\Service::query()
                                        ->whereIn('id', function ($query) use ($doctorId, $specialtyId) {
                                            $query->select('service_id')
                                                ->from('doctor_specialty_service')
                                                ->where('doctor_id', $doctorId)
                                                ->where('specialty_id', $specialtyId)
                                                ->where('is_active', true);
                                        })
                                        ->pluck('name_ar', 'id');
                                })
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                    $doctorId = $get('../../doctor_id');
                                    $specialtyId = $get('../../specialty_id');

                                    if ($state && $doctorId && $specialtyId) {
                                        $price = DB::table('doctor_specialty_service')
                                            ->where('doctor_id', $doctorId)
                                            ->where('specialty_id', $specialtyId)
                                            ->where('service_id', $state)
                                            ->value('price');

                                        $set('price', $price ?? 0);
                                    }
                                })
                                ->columnSpan(2),

                            TextInput::make('price')
                                ->label('Fee')
                                ->numeric()
                                ->prefix('$')
                                ->readOnly()
                                ->required()
                                // ->disabled()
                                ->dehydrated()
                                ->columnSpan(2),
                        ])
                        ->columns(4)
                        ->defaultItems(1)
                        ->addActionLabel('Add Service')
                        ->reorderable(false)
                        ->collapsible()
                        ->columnSpanFull(),
                ]),


            Section::make('Scheduling & Status')
                ->schema([
                    DatePicker::make('appointment_date')
                        ->label('Date')
                        ->native(false)
                        ->minDate(now())
                        ->displayFormat('d/m/Y')
                        // ->closeOnDateSelect()
                        ->required()
                        ->live(),

                    Select::make('appointment_time')
                        ->label('Available Time Slots')
                        ->options(function (Get $get) {
                            $date = $get('appointment_date');
                            if (!$date) return [];

                            $startTime = new \DateTime('10:00');
                            $endTime = new \DateTime('14:00');
                            $slots = [];

                            $bookedSlots = DB::table('appointments')
                                ->where('appointment_date', $date)
                                ->pluck('appointment_time')
                                ->toArray();

                            while ($startTime < $endTime) {
                                $timeValue = $startTime->format('H:i:s');

                                if (!in_array($timeValue, $bookedSlots)) {
                                    $slots[$timeValue] = $startTime->format('h:i A');
                                }
                                $startTime->modify('+20 minutes');
                            }
                            return $slots;
                        })
                        ->required(),


                    Select::make('status')
                        ->options([
                            'pending' => 'Pending',
                            'confirmed' => 'Confirmed',
                            'in_consultation' => 'In Consultation',
                            'cancelled' => 'Cancelled',
                            'completed' => 'Completed',
                        ])
                        ->default('pending')
                        ->required(),

                    Select::make('created_by')
                        ->relationship('creator', 'name')
                        ->default(auth()->id())
                        ->disabled()
                        ->dehydrated(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('60s')
            ->defaultSort('id', 'desc')
            ->contentGrid([
                'sm' => 1,
                'md' => 2,
                'lg' => 3,
                'xl' => 3,
            ])
            ->columns([
                \Filament\Tables\Columns\Layout\Stack::make([
                    \Filament\Tables\Columns\Layout\Split::make([
                        TextColumn::make('id')
                            ->formatStateUsing(fn($state) => "#" . str_pad($state, 5, '0', STR_PAD_LEFT))
                            ->weight('bold')
                            ->color('gray')
                            ->grow(false),
                        TextColumn::make('status')
                            ->badge()
                            ->color(fn(string $state): string => match ($state) {
                                'pending' => 'gray',
                                'confirmed' => 'warning',
                                'waiting' => 'info',
                                'in_consultation' => 'primary',
                                'completed' => 'success',
                                'cancelled' => 'danger',
                                default => 'gray',
                            })
                            ->grow(false),
                    ]),
                    TextColumn::make('waiting_time')
                        ->label('مدة الانتظار')
                        ->getStateUsing(function ($record) {
                            if (!$record || $record->status !== 'waiting') {
                                return null;
                            }

                            $startTime = $record->updated_at;
                            $now = now();

                            $hours = (int) $startTime->diffInHours($now);
                            $minutes = (int) $startTime->diffInMinutes($now) % 60;

                            if ($hours > 0) {
                                return "منتظر منذ {$hours} ساعة و {$minutes} دقيقة";
                            }

                            if ($minutes > 0) {
                                return "منتظر منذ {$minutes} دقيقة";
                            }

                            return "وصل الآن";
                        })
                        ->badge()
                        ->color(fn($record) => $record->updated_at->diffInMinutes(now()) > 30 ? 'danger' : 'warning')
                        ->icon('heroicon-m-clock')
                        ->visible(fn($record) => $record?->status === 'waiting'),
                    TextColumn::make('patient.full_name')
                        ->size('lg')
                        ->weight('black')
                        ->searchable()
                        ->icon('heroicon-m-user')
                        ->extraAttributes(['class' => 'my-2']),

                    TextColumn::make('doctor_name')
                        ->state(fn($record) => $record->doctor->user->name ?? 'N/A')
                        ->description(fn($record) => $record->specialty->name_ar)
                        ->icon('heroicon-m-heart')
                        ->color('primary'),

                    TextColumn::make('services_list')
                        ->state(fn($record) => $record->services->map(fn($as) => $as->service?->name_ar)->implode(' + '))
                        ->badge()
                        ->color('gray')
                        ->limitList(2)
                        ->icon('heroicon-m-wrench-screwdriver'),

                    \Filament\Tables\Columns\Layout\Split::make([
                        TextColumn::make('payment_status')
                            ->badge()
                            ->state(function ($record) {
                                $totalPaid = $record->payments->sum('amount');
                                $totalRequired = $record->services->sum('price');
                                if ($totalRequired <= 0) return 'بدون رسوم';
                                if ($totalPaid >= $totalRequired) return 'مدفوع';
                                if ($totalPaid > 0) return 'جزئي';
                                return 'غير مدفوع';
                            })
                            ->color(fn($state) => match ($state) {
                                'مدفوع' => 'success',
                                'جزئي' => 'warning',
                                'غير مدفوع' => 'danger',
                                default => 'gray',
                            }),

                        TextColumn::make('total_price')
                            ->state(fn($record) => $record->services->sum('price') . ' EGP')
                            ->weight('bold')
                            ->alignEnd(),
                    ])->extraAttributes(['class' => 'bg-gray-50 p-2 rounded-lg my-2']),

                    \Filament\Tables\Columns\Layout\Split::make([
                        TextColumn::make('appointment_date')
                            ->date('D, d M Y')
                            ->icon('heroicon-m-calendar')
                            ->size('xs'),
                        TextColumn::make('appointment_time')
                            ->time('h:i A')
                            ->icon('heroicon-m-clock')
                            ->size('xs')
                            ->grow(false),
                    ])->extraAttributes(['class' => 'mt-2 pt-2 border-t border-gray-100']),
                ])->space(2)
            ])
            ->filters([
                \Filament\Tables\Filters\Filter::make('appointment_date')
                    ->label('تاريخ الحجز')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('date')
                            ->label('اختر تاريخاً محدداً')
                            ->default(null),
                        \Filament\Forms\Components\Toggle::make('is_today')
                            ->label('حجوزات اليوم فقط')
                            ->default(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['is_today'],
                                fn(Builder $query): Builder => $query->whereDate('appointment_date', now()->today()),
                            )
                            ->when(
                                $data['date'],
                                fn(Builder $query, $date): Builder => $query->whereDate('appointment_date', $date),
                            );
                    }),

                \Filament\Tables\Filters\SelectFilter::make('payment_status')
                    ->label('حالة الدفع')
                    ->options([
                        'paid' => 'مدفوعة بالكامل',
                        'partial' => 'سداد جزئي',
                        'unpaid' => 'غير مدفوعة نهائياً',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (empty($data['value'])) return $query;

                        return match ($data['value']) {

                            'paid' => $query->whereHas('payments', function ($q) {
                                $q->where('status', 'paid');
                            }),

                            'partial' => $query->whereHas('payments')
                                ->whereDoesntHave('payments', fn($q) => $q->where('status', 'paid')),

                            'unpaid' => $query->whereDoesntHave('payments'),

                            default => $query,
                        };
                    }),
                \Filament\Tables\Filters\Filter::make('waiting_only')
                    ->label('قائمة الانتظار حالياً')
                    ->query(fn(Builder $query) => $query->where('status', 'waiting'))
                    ->toggle(),
            ])
            ->actions([

                ActionGroup::make([
            
                    Action::make('check_in')
                        ->label('وصول المريض')
                        ->icon('heroicon-m-check-badge')
                        ->color('info')
                        ->visible(fn($record) => 
                            auth()->user()?->hasRole(['nurse','admin']) &&   
                            in_array($record->status, ['pending', 'confirmed'])
                        )
                        ->action(function ($record) {
                            DB::transaction(function () use ($record) {
                                // 1. تحديث حالة الموعد
                                $record->update(['status' => 'waiting']);

                                // 2. إنشاء سجل الزيارة وتسجيل وقت الدخول
                                \App\Models\Visit::updateOrCreate(
                                    ['appointment_id' => $record->id],
                                    [
                                        'patient_id' => $record->patient_id,
                                        'doctor_id' => $record->doctor_id,
                                        'nurse_id' => auth()->id(), // تسجيل الممرضة التي استقبلته
                                        'status' => 'waiting',
                                    ]
                                );
                            });

                            \Filament\Notifications\Notification::make()
                                ->title('تم تسجيل وصول المريض بنجاح')
                                ->success()
                                ->send();
                        }),
                    //  Action::make('check_in')
                    //     ->label('وصول المريض')
                    //     ->icon('heroicon-m-check-badge')
                    //     ->color('info')
                    //     ->visible(fn($record) => 
                    //         auth()->user()?->hasRole(['nurse','admin']) &&   
                    //         in_array($record->status, ['pending', 'confirmed'])
                    //     )
                    //     ->action(fn($record) => $record->update(['status' => 'waiting'])),

                    // Action::make('start_consultation')
                    //     ->label('دخول لغرفة الكشف')
                    //     ->icon('heroicon-m-play-circle')
                    //     ->color('info')

                    //     // ->visible(fn($record) => $record->status === 'waiting' && auth()->user()?->hasRole('doctor'))
                    //     ->requiresConfirmation()
                    //     ->modalHeading('بدء الكشف')
                    //     ->modalDescription('هل دخل المريض إلى غرفة الطبيب الآن؟')
                    //     ->action(function ($record) {
                    //         $record->update([
                    //             'status' => 'in_consultation',
                    //         ]);

                    //         \Filament\Notifications\Notification::make()
                    //             ->title('المريض داخل العيادة الآن')
                    //             ->success()
                    //             ->send();
                    //     }),    
                    Action::make('start_consultation')
                        ->label('دخول لغرفة الكشف')
                        ->icon('heroicon-m-play-circle')
                        ->color('info')
                        ->requiresConfirmation()
                        ->visible(fn($record) => $record->status === 'waiting') // يظهر فقط للمنتظرين
                        ->action(function ($record) {
                            DB::transaction(function () use ($record) {
                                // تحديث حالة الموعد
                                $record->update(['status' => 'in_consultation']);

                                // تحديث حالة الزيارة
                                \App\Models\Visit::where('appointment_id', $record->id)
                                    ->update([
                                        'status' => 'in_consultation',
                                        'check_in_time' => now()
                                        ]);
                            });

                            \Filament\Notifications\Notification::make()
                                ->title('المريض داخل العيادة الآن')
                                ->success()
                                ->send();
                        }),    
                    // Action::make('complete_appointment')
                    //     ->label('إنهاء الكشف')
                    //     ->icon('heroicon-m-check-circle')
                    //     ->color('gray')
                    //     ->visible(fn($record) => $record->status === 'in_consultation' &&  auth()->user()?->hasRole('doctor'))
                    //     ->action(fn($record) => $record->update(['status' => 'completed'])),
                    
                    Action::make('go_to_examine')
                        ->label('كتابة الروشتة')
                        ->icon('heroicon-m-sparkles')
                        ->color('danger')
                        ->url(fn($record) => AppointmentResource::getUrl('examine', ['appointment' => $record]))
                        // ->url(fn ($record) => AppointmentResource::getUrl('examine', ['record' => $record]))
                        ->visible(fn($record) => 
                            $record->status === 'in_consultation' 
                            // && auth()->user()?->hasRole('doctor') 
                            && !$record->visit?->prescription
                        ),
                    Action::make('complete_appointment')
                        ->label('إنهاء الكشف')
                        ->icon('heroicon-m-check-circle')
                        ->color('success')
                        ->visible(fn($record) => $record->status === 'in_consultation')
                        ->action(function ($record) {
                            DB::transaction(function () use ($record) {
                                
                                $record->update(['status' => 'completed']);

                                \App\Models\Visit::where('appointment_id', $record->id)
                                    ->update([
                                        'status' => 'completed',
                                        'check_out_time' => now(),
                                    ]);
                            });

                            \Filament\Notifications\Notification::make()
                                ->title('تم إنهاء الزيارة وتسجيل وقت الخروج')
                                ->success()
                                ->send();
                        }),

                        // Action::make('update_complete_appointment')
                        // ->label('تحديث موعد إنهاء الكشف')
                        // ->icon('heroicon-m-check-circle')
                        // ->color('success')
                        // ->visible(fn($record) => $record->status === 'completed')
                        // ->action(function ($record) {
                        //     DB::transaction(function () use ($record) {
                                
                        //         // $record->update(['status' => 'completed']);

                        //         \App\Models\Visit::where('appointment_id', $record->id)
                        //             ->update([
                        //                 'check_out_time' => now(),
                        //             ]);
                        //     });

                        //     \Filament\Notifications\Notification::make()
                        //         ->title('تم تحديث موعد انهاء الزيارة    ')
                        //         ->success()
                        //         ->send();
                        // }),

                    Action::make('apply_protocol')
                        ->label('إضافة بروتوكول للزيارة')
                        ->icon('heroicon-m-clipboard-document')
                        ->form([
                            Select::make('protocol_id')
                                ->label('اختار بروتوكول')
                                ->options(
                                    \App\Models\Protocol::query()
                                        ->whereNull('doctor_id') // العام
                                        ->orWhere('doctor_id', auth()->user()->doctor?->id) // الخاص
                                        ->pluck('name', 'id')
                                )
                                ->searchable()
                                ->required(),
                        ])
                        ->visible(fn ($record) =>
                             auth()->user()?->hasRole('doctor') 
                        )
                        ->action(function ($data, $record) {

                            DB::transaction(function () use ($data, $record) {

                                $protocol = Protocol::with('items')->findOrFail($data['protocol_id']);

                                // إنشاء أو تحديث الزيارة
                                $visit = Visit::updateOrCreate(
                                    ['appointment_id' => $record->id],
                                    [
                                        'patient_id' => $record->patient_id,
                                        'doctor_id' => $record->doctor_id,
                                        'protocol_id' => $protocol->id,
                                        'status' => 'completed',
                                    ]
                                );

                                // إنشاء prescription تلقائي
                                // $prescription = $visit->prescription()->create(
                                //     ['visit_id' => $visit->id],
                                //     [
                                //         'doctor_id' => $record->doctor_id,
                                //         'notes' => 'تم إنشاؤها من بروتوكول علاجي',
                                //     ]
                                // );

                                // نسخ الأدوية من البروتوكول
                                // $prescription->items()->delete();  

                                // $prescription->items()->createMany(
                                //     $protocol->items->map(fn ($item) => [
                                //         'medicine_name' => $item->medicine_name,
                                //         'dosage' => $item->dosage,
                                //         'frequency' => $item->frequency,
                                //         'duration' => $item->duration,
                                //         'notes' => $item->notes,
                                //     ])->toArray()
                                // );

                                $record->update(['status' => 'completed']);
                            });

                            \Filament\Notifications\Notification::make()
                                ->title('تم تطبيق البروتوكول وإنشاء الروشتة تلقائياً')
                                ->success()
                                ->send();
                        }),

                    Action::make('manage_prescription')
                        ->label('تعديل الروشتة')
                        ->icon('heroicon-m-pencil-square')
                        ->color('success')
                        ->modalHeading('التشخيص والروشتة الطبية')
                        ->modalWidth('5xl')
                        ->visible(fn () => 
                            auth()->user()?->hasAnyRole(['admin', 'doctor'])
                        )
                        ->fillForm(function ($record) {
                            // البحث عن الزيارة المرتبطة بالموعد
                            $visit = \App\Models\Visit::where('appointment_id', $record->id)->first();
                            $history = $visit?->medicalHistory;
                            $prescription = $visit?->prescription;

                            return [
                                'complaint' => $history?->complaint,
                                'diagnosis' => $history?->diagnosis,
                                'notes' => $prescription?->notes,

                                'items' => $prescription?->items?->map(fn($item) => [
                                    'medicine_name' => $item->medicine_name,
                                    'dosage' => $item->dosage,
                                    'duration' => $item->duration,
                                ])->toArray() ?? [],
                            ];
                        })
                        ->form([
                            Section::make('التشخيص الطبي')
                                ->schema([
                                    Grid::make(2)->schema([
                                        TextInput::make('complaint')
                                            ->label('الشكوى الرئيسية')
                                            ->required(),
                                        Textarea::make('diagnosis')
                                            ->label('التشخيص النهائي')
                                            ->required()
                                            ->columnSpanFull(),
                                    ]),
                                ]),
                            Section::make('الأدوية والجرعات (الروشتة)')
                                ->schema([
                                    Repeater::make('items')
                                        ->label(false)
                                        ->schema([
                                            TextInput::make('medicine_name')->label('اسم الدواء')->required(),
                                            TextInput::make('dosage')->label('الجرعة')->required(),
                                            TextInput::make('duration')->label('المدة')->required(),
                                        ])
                                        ->columns(3)
                                        ->addActionLabel('إضافة دواء إضافي'),

                                    Textarea::make('notes')
                                        ->label('ملاحظات الروشتة'),
                                ]),
                        ])
                        ->action(function (array $data, $record) {
                            if (!$record) return;

                            \Illuminate\Support\Facades\DB::transaction(function () use ($data, $record) {
                                // 1. تحديث أو إنشاء الزيارة
                                $visit = \App\Models\Visit::updateOrCreate(
                                    ['appointment_id' => $record->id],
                                    [
                                        'patient_id' => $record->patient_id,
                                        'doctor_id' => $record->doctor_id,
                                        'status' => 'completed',
                                    ]
                                );

                                $visit->medicalHistory()->updateOrCreate(
                                    ['visit_id' => $visit->id],
                                    [
                                        'patient_id' => $record->patient_id,
                                        'doctor_id' => $record->doctor_id,
                                        'complaint' => $data['complaint'],
                                        'diagnosis' => $data['diagnosis'],
                                    ]
                                );

                                $prescription = $visit->prescription()->updateOrCreate(
                                    ['visit_id' => $visit->id],
                                    [
                                        'doctor_id' => $record->doctor_id,
                                        'notes' => $data['notes'] ?? null,
                                    ]
                                );

                                $prescription->items()->delete();
                                if (!empty($data['items'])) {
                                    $prescription->items()->createMany($data['items']);
                                }
                                $record->update(['status' => 'completed']);
                            });

                            \Filament\Notifications\Notification::make()
                                ->title('تم التحديث بنجاح')
                                ->success()
                                ->send();
                        }),

                   Action::make('medical_history')
                        ->label('التاريخ المرضي للمريض')
                        ->icon('heroicon-o-clock')
                        ->color('warning')
                        ->url(fn (Appointment $record) =>
                            PatientVisits::getUrl([
                                'record' => $record->patient_id,
                            ])
                        ),  

                    Action::make('print_invoice')
                        ->label('طباعة الروشتة')
                        ->icon('heroicon-m-printer')
                        ->color('info')
                        ->visible(fn($record) => $record->visit)
                        ->url(fn($record) =>
                            route('invoice.print', $record->visit->id)
                        )
                        ->openUrlInNewTab(),

                    Action::make('quick_pay')
                        ->label('تحصيل سريع')
                        ->icon('heroicon-m-banknotes')
                        ->color('success')
                        ->visible(fn($record) => 
                            $record->payments->where('status', 'paid')->count() === 0 
                            && auth()->user()?->hasRole(['nurse' ,'admin'])
                        )
                        ->form([
                            TextInput::make('amount')->required()->numeric()->prefix('EGP'),
                        ])
                        ->action(function ($data, $record) {
                            $totalRequired = $record->services->sum('price');
                            $totalPaidBefore = $record->payments->sum('amount');
                            $newAmount = (float) $data['amount'];

                            $record->payments()->create([
                                'patient_id' => $record->patient_id,
                                'amount' => $newAmount,
                                'status' => ($newAmount + $totalPaidBefore >= $totalRequired && $totalRequired > 0) ? 'paid' : 'partial',
                                // 'status' => ($totalPaidBefore + $newAmount >= $totalRequired) ? 'paid' : 'partial',
                                'created_by' => auth()->id(),
                                'payment_date' => now(),
                            ]);

                            \Filament\Notifications\Notification::make()
                                ->title('تم تسجيل الدفعة بنجاح')
                                ->success()
                                ->send();
                        }),

                    Action::make('pay')
                        ->label('تفاصيل الدفع ')
                        ->icon('heroicon-m-credit-card')
                        ->color('danger')
                        ->visible(fn($record) => 
                        $record->payments->where('status', 'paid')->count() === 0
                        && auth()->user()?->hasRole(['nurse' ,'admin'])
                        )
                        ->url(fn($record) => PaymentResource::getUrl('create', ['appointment_id' => $record->id])),

                ])->button()->label('إجراءات الموعد')
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
            RelationManagers\MedicalHistoryRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppointments::route('/'),
            'create' => CreateAppointment::route('/create'),
            'examine' => Pages\ExamineAppointment::route('/{appointment}/examine'),
            // 'examine' => ExamineAppointment::route('/{record}/examine'),
            'edit' => EditAppointment::route('/{record}/edit'),

        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['visit.prescription', 'payments', 'services.service']);


        $user = Auth::user();


        if ($user->hasRole('admin')) {
            return $query;
        }

        if ($user->hasRole('doctor')) {

            return $query->where('doctor_id', $user->doctor?->id);
        }

        return $query->whereRaw('1 = 0');
    }



    // public static function getNavigationItems(): array
    // {
    //     return [
    //         ...parent::getNavigationItems(), 

    //         \Filament\Navigation\NavigationItem::make('Book New Appointment')
    //             ->group('Clinic Management')
    //             ->icon('heroicon-o-plus-circle')
    //             ->url(static::getUrl('create'))
    //             ->sort(2),
    //     ];
    // }
}
