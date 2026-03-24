<?php

namespace App\Filament\Resources\Payments;

use App\Filament\Resources\Payments\Pages\CreatePayment;
use App\Filament\Resources\Payments\Pages\EditPayment;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Pages\ViewPayment;
use App\Filament\Resources\Payments\Schemas\PaymentForm;
use App\Filament\Resources\Payments\Tables\PaymentsTable;
use App\Models\Appointment;
use App\Models\Payment;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $recordTitleAttribute = 'appointment_id';

    public static function getModelLabel(): string
    {
        return __('Payment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Payments');
    }

    public static function getNavigationLabel(): string
    {
        return __('Payments');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('تفاصيل الفاتورة')
                ->icon('heroicon-m-banknotes')
                ->schema([
                    // حقول المعالجة (مخفية)
                    TextInput::make('id')->hidden(),
                    TextInput::make('status')->hidden()->dehydrated()->default('partial'),
                    TextInput::make('previous_payments')->hidden()->dehydrated(false),
                    TextInput::make('created_by')->hidden()->dehydrated()->default(auth()->id()),

                    Select::make('appointment_id')
                        ->label('رقم الموعد')
                        ->relationship('appointment', 'id')
                        ->default(request()->query('appointment_id'))
                        ->live()
                        ->required()
                        ->afterStateUpdated(function ($state, Set $set, Get $get) {
                            self::updatePaymentData($state, $set, $get);
                        }),
                    Select::make('patient_id')
                        ->label('اسم المريض')
                        ->relationship('patient', 'full_name')
                        ->disabled()
                        ->dehydrated()
                        ->required(),

                    TextInput::make('total_amount')
                        ->label('إجمالي المطلوب للموعد')
                        ->prefix('EGP')
                        ->disabled()
                        ->dehydrated()
                        ->extraInputAttributes(['style' => 'font-weight: bold; color: #dc2626; background-color: #fef2f2;']),

                    TextInput::make('amount')
                        ->label('المبلغ المدفوع الآن')
                        ->numeric()
                        ->prefix('EGP')
                        ->required()
                        ->live(onBlur: true)
                        // السطر السحري: يظهر الحقل فقط في صفحة الإنشاء (Create)
                        ->visible(fn($livewire) => $livewire instanceof CreatePayment)

                        ->maxValue(fn(Get $get): float => (float)$get('total_amount') - (float)$get('previous_payments'))
                        ->rules([
                            fn(Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get) {
                                $maxAllowed = (float)$get('total_amount') - (float)$get('previous_payments');
                                if ($value > $maxAllowed) {
                                    $fail("لا يمكن دفع مبلغ أكبر من المتبقي ({$maxAllowed}).");
                                }
                            },
                        ])
                        ->afterStateUpdated(function ($state, Set $set, Get $get) {
                            $total = (float) $get('total_amount');
                            $prev = (float) $get('previous_payments');
                            $current = (float) $state;
                            $set('status', ($prev + $current >= $total) ? 'paid' : 'partial');
                        }),
                    Placeholder::make('summary')
                        ->label('تفاصيل الدفوعات')
                        ->columnSpanFull()
                        ->content(function (Get $get, $record) {
                            $total = (float) $get('total_amount');
                            $prev = (float) $get('previous_payments');

                            $isViewMode = filled($record);
                            $current = $isViewMode ? 0 : (float) $get('amount');

                            $remaining = $total - ($prev + $current);

                            if ($total <= 0) return "يرجى اختيار موعد أولاً...";

                            $bgColor = $remaining <= 0 ? '#f0fdf4' : '#fffbeb';
                            $borderColor = $remaining <= 0 ? '#bbf7d0' : '#fef3c7';
                            $textColor = $remaining <= 0 ? '#15803d' : '#b45309';

                            return new \Illuminate\Support\HtmlString("
            <div style='background-color: {$bgColor}; border: 2px solid {$borderColor}; padding: 1.25rem; border-radius: 1rem;'>
                <div style='display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; text-align: center; margin-bottom: 1rem;'>
                    <div>
                        <p style='font-size: 0.85rem; color: #6b7280;'>قيمة الكشف/الخدمات</p>
                        <p style='font-size: 1.1rem; font-weight: 800;'>EGP " . number_format($total, 2) . "</p>
                    </div>
                    <div>
                        <p style='font-size: 0.85rem; color: #3b82f6;'>إجمالي ما سدده المريض</p>
                        <p style='font-size: 1.1rem; font-weight: 800; color: #2563eb;'>EGP " . number_format($prev, 2) . "</p>
                    </div>
                    <div>
                        <p style='font-size: 0.85rem; color: #ef4444;'>المتبقي عليه</p>
                        <p style='font-size: 1.1rem; font-weight: 800; color: #dc2626;'>EGP " . number_format(max(0, $remaining), 2) . "</p>
                    </div>
                </div>
                <div style='text-align: center; font-weight: 900; color: {$textColor}; border-top: 2px dashed {$borderColor}; padding-top: 0.75rem;'>
                    " . ($remaining <= 0 ? '✓ حـالة الموعد: مـدفوع بالكامل' : '⚠️ حـالة الموعد: متبقي جزء لم يسدد') . "
                </div>
            </div>
        ");
                        }),


                    Placeholder::make('payment_history')
                        ->label('📋 سجل الدفعات السابقة لهذا الموعد')
                        ->columnSpanFull()
                        ->visible(fn(Get $get) => filled($get('appointment_id')))
                        ->content(function (Get $get, $record) {
                            $appointmentId = $get('appointment_id');


                            $payments = \App\Models\Payment::where('appointment_id', $appointmentId)
                                ->with('user')
                                ->orderBy('created_at', 'asc')
                                ->get();

                            if ($payments->isEmpty()) {
                                return "لا توجد دفعات مسجلة بعد.";
                            }


                            $rows = "";
                            foreach ($payments as $index => $pay) {
                                $isCurrent = $record && $record->id === $pay->id ? "background-color: #f0f9ff; font-weight: bold;" : "";
                                $rows .= "
                <tr style='border-bottom: 1px solid #e5e7eb; {$isCurrent}'>
                    <td style='padding: 0.75rem; text-align: center;'>" . ($index + 1) . "</td>
                    <td style='padding: 0.75rem;'>EGP " . number_format($pay->amount, 2) . "</td>
                    <td style='padding: 0.75rem; text-align: center;'>" . $pay->created_at->format('d/m/Y - h:i A') . "</td>
                    <td style='padding: 0.75rem; text-align: center;'>" . ($pay->user?->name ?? 'غير معروف') . "</td>
                   
                </tr>";
                            }

                            return new \Illuminate\Support\HtmlString("
            <div style='margin-top: 1rem; border: 1px solid #e5e7eb; border-radius: 0.75rem; overflow: hidden;'>
                <table style='width: 100%; border-collapse: collapse; font-size: 0.9rem;'>
                    <thead style='background-color: #f9fafb; border-bottom: 1px solid #e5e7eb;'>
                        <tr>
                            <th style='padding: 0.75rem; text-align: center;'>#</th>
                            <th style='padding: 0.75rem; text-align: right;'>المبلغ</th>
                            <th style='padding: 0.75rem; text-align: center;'>التاريخ والوقت</th>
                            <th style='padding: 0.75rem; text-align: center;'>الموظف</th>
                           
                        </tr>
                    </thead>
                    <tbody>
                        {$rows}
                    </tbody>
                </table>
            </div>
        ");
                        }),
                ])->columns(2
                )
        ]);
    }

    public static function table(Table $table): Table
    {

        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('رقم الفاتورة')
                    ->sortable()
                    ->formatStateUsing(fn($state) => "#" . str_pad($state, 5, '0', STR_PAD_LEFT)),

                TextColumn::make('appointment_id')
                    ->label('رقم الحجز ')
                    ->formatStateUsing(fn($state) => "#" . str_pad($state, 5, '0', STR_PAD_LEFT)),

                TextColumn::make('patient.full_name')
                    ->label('المريض')
                    ->searchable(),

                TextColumn::make('total_amount')
                    ->label('المبلغ الكلي')
                    ->money('EGP')
                    ->color('danger')
                    ->weight('bold')
                    ->getStateUsing(function ($record) {
                        // نصل للموعد المرتبط بهذه الفاتورة، ثم نجمع الأسعار من الخدمات
                        // تأكدي أن علاقة services في موديل Appointment تحتوي على withPivot('price')
                        return $record->appointment?->services->sum('price') ?? 0;
                    }),

                TextColumn::make('amount')
                    ->label('المبلغ المدفوع')
                    ->money('EGP')
                    ->color('success')
                    ->weight('bold'),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'paid' => 'success',
                        'pending' => 'warning',
                        'partial' => 'primary',
                        default => 'gray',
                    }),
                TextColumn::make('user.name') // الوصول لاسم المستخدم من خلال العلاقة
                    ->label('الموظف المسؤول')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('payment_date')
                    ->label('التاريخ')
                    ->date('d/m/Y'),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'paid' => 'مدفوعة',
                    'pending' => 'انتظار',
                ]),
            ]);
    }

    public static function updatePaymentData($state, $set, $get)
    {
        if (!$state) return;

        $appointment = \App\Models\Appointment::with(['services', 'patient'])->find($state);

        if ($appointment) {
            $set('patient_id', $appointment->patient_id);
            $total = $appointment->services->sum('price');
            $set('total_amount', $total);

            $currentId = $get('id');

            // المبالغ المسجلة مسبقاً لهذا الموعد
            $query = \App\Models\Payment::where('appointment_id', $state);

            // في العرض: نحسب كل شيء بما في ذلك السجل الحالي ليظهر في "إجمالي المسدد"
            // في الإنشاء: سيحسب السجلات القديمة فقط لأن currentId فارغ
            $alreadyPaid = $query->sum('amount');

            $set('previous_payments', $alreadyPaid);

            $currentAmount = (float) ($get('amount') ?? 0);
            $set('status', ($alreadyPaid >= $total) ? 'paid' : 'partial');
        }
    }
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
            'create' => CreatePayment::route('/create'),
            'view' => ViewPayment::route('/{record}'),
            'edit' => EditPayment::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
