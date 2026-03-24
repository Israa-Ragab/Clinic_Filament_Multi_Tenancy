<?php

namespace App\Filament\Resources\Protocols;

use App\Filament\Resources\Protocols\Pages\CreateProtocol;
use App\Filament\Resources\Protocols\Pages\EditProtocol;
use App\Filament\Resources\Protocols\Pages\ListProtocols;
use App\Filament\Resources\Protocols\Pages\ProtocolItems;
use App\Filament\Resources\Protocols\ProtocolResource;
use App\Filament\Resources\Protocols\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\Protocols\Schemas\ProtocolForm;
use App\Filament\Resources\Protocols\Tables\ProtocolsTable;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Protocol;
use App\Models\Visit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProtocolResource extends Resource
{
    protected static ?string $model = Protocol::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $isScopedToTenant = true;

    public static function form(Schema $schema): Schema
    {

        return $schema->schema([

            Section::make('بيانات البروتوكول')
                ->icon('heroicon-o-document-text')
                ->description('البيانات الأساسية الخاصة بالبروتوكول')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('name')
                            ->label('اسم البروتوكول')
                            ->placeholder('مثال: بروتوكول نزلات البرد')
                            ->required()
                            ->maxLength(255),
                    ]),

                    Textarea::make('description')
                        ->label('وصف البروتوكول')
                        ->placeholder('وصف مختصر يساعد الطبيب على فهم البروتوكول')
                        ->rows(3)
                        ->columnSpanFull(),

                    Select::make('doctor_id')
                        ->label('نوع البروتوكول')
                        ->options(
                            [null => 'عام (لكل الأطباء)']
                                + Doctor::with('user')->get()->pluck('user.name', 'id')->toArray()
                        )
                        ->nullable()
                        ->visible(fn() => auth()->user()->doctor === null)
                        ->helperText('اختاري دكتور أو اتركيه عام'),
                ]),


            Section::make('الأدوية')
                ->icon('heroicon-o-beaker')
                ->description('الأدوية الموجودة داخل البروتوكول')
                ->collapsible()
                ->schema([
                    Repeater::make('items')
                        ->relationship()
                        ->label('')
                        ->columns(2)
                        ->schema([
                            TextInput::make('medicine_name')
                                ->label('اسم الدواء')
                                ->required(),

                            TextInput::make('dosage')
                                ->label('الجرعة')
                                ->placeholder('500mg'),

                            TextInput::make('frequency')
                                ->label('عدد المرات')
                                ->placeholder('مرتين يوميًا'),

                            TextInput::make('duration')
                                ->label('المدة')
                                ->placeholder('7 أيام'),

                            Textarea::make('notes')
                                ->label('ملاحظات')
                                ->rows(2)
                                ->columnSpanFull(),
                        ])
                        ->defaultItems(1)
                        ->collapsible()
                        ->itemLabel(
                            fn(array $state): ?string =>
                            $state['medicine_name'] ?? 'دواء جديد'
                        )
                        ->addActionLabel('➕ إضافة دواء'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('اسم البروتوكول')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('items_count')
                    ->label('عدد الأدوية')
                    ->counts('items')
                    ->badge()
                    ->color('success')
                    ->sortable(),

                TextColumn::make('clinic_id')
                    ->label('نوع البروتوكول')
                    ->formatStateUsing(function ($state, $record) {
                        // dump($record->id);
                        if ($record->doctor) {
                            return 'خاص بالطبيب ' . ($record->doctor->user->name ?? '---');
                        }

                        return 'عام (لكل الأطباء)';
                    })
                    ->badge()
                    ->color(fn($record) => $record->doctor_id ? 'info' : 'danger'),


            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('apply_protocol')
                        ->label('تطبيق على مريض')
                        ->icon('heroicon-o-user-plus')
                        ->color('success')
                        ->form([
                            Select::make('patient_id')
                                ->label('المريض')
                                ->options(
                                    Patient::query()
                                        ->pluck('full_name', 'id')
                                        ->toArray()
                                )
                                ->searchable()
                                ->required(),

                            Select::make('doctor_id')
                                ->label('الطبيب')
                                ->options(
                                    \App\Models\Doctor::with('user')
                                        ->get()
                                        ->pluck('user.name', 'id')
                                )
                                ->searchable()
                                ->required(),

                        ])
                        ->action(function (Protocol $record, array $data) {

                            // إنشاء Visit
                            $visit = \App\Models\Visit::create([
                                'patient_id' => $data['patient_id'],
                                'doctor_id'  => $data['doctor_id'],
                                'status'     => 'completed',
                            ]);

                            // إنشاء Prescription
                            $prescription = $visit->prescription()->create([]);

                            // نسخ الأدوية من البروتوكول
                            foreach ($record->items as $item) {
                                $prescription->items()->create([
                                    'medicine_name' => $item->medicine_name,
                                    'dosage'        => $item->dosage,
                                    'frequency'     => $item->frequency,
                                    'duration'      => $item->duration,
                                    'notes'         => $item->notes,
                                ]);
                            }
                        })
                        ->successNotificationTitle('تم تطبيق البروتوكول بنجاح'),

                    Action::make('view_items')
                        ->label('عرض الأدوية')
                        ->icon('heroicon-o-eye')
                        ->color('warning')
                        ->url(
                            fn(Protocol $record) =>
                            ProtocolResource::getUrl('items', ['record' => $record])
                        ),

                    EditAction::make()
                        ->label('تعديل')
                        ->icon('heroicon-o-pencil-square')
                        ->color('info')
                        ->slideOver()
                         ->visible(fn ($record) => auth()->user()->hasRole('admin') || 
                             (auth()->user()->hasRole('doctor') && $record->doctor_id === auth()->user()->doctor->id)),

                    DeleteAction::make()
                        ->label('حذف')
                        ->icon('heroicon-o-trash')
                        ->requiresConfirmation()
                        ->successNotificationTitle('تم حذف البروتوكول بنجاح')
                        ->visible(fn ($record) => auth()->user()->hasRole('admin') || 
                            (auth()->user()->hasRole('doctor') && $record->doctor_id === auth()->user()->doctor->id)),
                ])
                    ->button()
                    ->label('إجراءات')
                    ->icon('heroicon-o-ellipsis-vertical'),
            ])
            ->defaultSort('created_at', 'desc');
    }


    public static function getRelations(): array
    {
        return [
            // ItemsRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('doctor.user'); // preload العلاقة

        $user = auth()->user();

        if ($user->doctor) {
            // Doctor → يشوف البروتوكولات العامة + الخاص به
            $query->where(function ($q) use ($user) {
                $q->whereNull('doctor_id')
                    ->orWhere('doctor_id', $user->doctor->id);
            });
        }

        // Admin يشوف الكل
        return $query;
    }

    public static function shouldRegisterNavigation(): bool
{
    $user = auth()->user();

    // Admin + Doctor يشوفوا البروتوكولات في القائمة
    return $user->hasAnyRole(['admin', 'doctor']);
}

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        // Doctor + Admin + Nurse يشوفوا القائمة
        return $user->hasAnyRole(['doctor', 'admin']);
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        // بس Admin والدكتور يقدروا يعملوا بروتوكول جديد
        return $user->hasAnyRole(['doctor', 'admin']);
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();

        // Admin يقدر يعدل أي حاجة
        if ($user->hasRole('admin')) return true;

        // Doctor يقدر يعدل بروتوكول خاص به فقط
        if ($user->hasRole('doctor') && $record->doctor_id === $user->doctor->id) {
            return true;
        }

        // Nurse لا يقدر يعدل
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        $user = auth()->user();

        return $user->hasRole('admin'); // بس Admin يقدر يحذف
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProtocols::route('/'),
            'create' => CreateProtocol::route('/create'),
            'edit' => EditProtocol::route('/{record}/edit'),
            'items' => ProtocolItems::route('/{record}/items'),
        ];
    }
}
