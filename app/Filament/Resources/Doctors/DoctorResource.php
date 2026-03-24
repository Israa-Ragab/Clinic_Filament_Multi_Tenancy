<?php

namespace App\Filament\Resources\Doctors;

use App\Filament\Resources\Doctors\Pages\CreateDoctor;
use App\Filament\Resources\Doctors\Pages\EditDoctor;
use App\Filament\Resources\Doctors\Pages\ListDoctors;
use App\Filament\Resources\Doctors\Schemas\DoctorForm;
use App\Filament\Resources\Doctors\Tables\DoctorsTable;
use App\Models\Doctor;
use App\Models\Service;
use App\Models\Specialty;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;


class DoctorResource extends Resource
{
    protected static ?string $model = Doctor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?string $recordTitleAttribute = 'user_id';

    protected static bool $isScopedToTenant = true;

    public static function getModelLabel(): string
    {
        return __('Doctor');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Doctors');
    }

    public static function getNavigationLabel(): string
    {
        return __('Doctors');
    }

    //  public static function form(Schema $schema): Schema
    // {
    //     $locale = app()->getLocale();

    //     return $schema
    //         ->schema([
    //             Section::make(__('Account Information'))
    //                 ->icon('heroicon-o-user-circle')
    //                 ->schema([
    //                     Grid::make(2)
    //                         ->relationship('user') 
    //                         ->schema([
    //                             TextInput::make('name')
    //                                 ->label(__('Full Name'))
    //                                 ->required()
    //                                 ->placeholder('e.g. Dr. Ahmed Ali')
    //                                 ->maxLength(30),

    //                             TextInput::make('email')
    //                                 ->label(__('Email'))
    //                                 ->email()
    //                                 ->required()
    //                                 ->unique(ignoreRecord: true),

    //                             TextInput::make('phone')
    //                                 ->label(__('Phone'))
    //                                 ->tel()
    //                                 ->required(),

    //                             TextInput::make('password')
    //                                 ->label(__('Password'))
    //                                 ->password()
    //                                 ->revealable()
    //                                 ->dehydrated(fn ($state) => filled($state))
    //                                 ->required(fn (string $context): bool => $context === 'create'),
    //                         ]),
    //                 ]),

    //             Section::make(__('Professional Details'))
    //                 ->icon('heroicon-o-identification')
    //                 ->columns(2)
    //                 ->schema([
    //                      Select::make('specialty_id')
    //                                 ->label(__('Doctor Specialty'))
    //                                 ->options(\App\Models\Specialty::pluck('name_' . $locale, 'id'))
    //                                 ->searchable()
    //                                 ->preload()
    //                                 ->live() 
    //                                 ->required(),

    //                     TextInput::make('license_number')
    //                         ->label(__('License Number'))
    //                         ->unique(ignoreRecord: true),

    //                     Toggle::make('is_active')
    //                         ->label(__('Account Active'))
    //                         ->helperText(__('Toggle to enable/disable doctor visibility.'))
    //                         ->default(true)
    //                         ->onColor('success'),
    //                 ]),

    //             Section::make(__('Services & Pricing'))
    //                 ->schema([
    //                     Repeater::make('doctorSpecialtyServices')
    //                         ->relationship()
    //                         ->schema([
    //                             Select::make('service_id')
    //                                 ->label(__('Service'))
    //                                 ->options(\App\Models\Service::pluck('name_' . $locale, 'id'))
    //                                 ->searchable()
    //                                 ->required()
    //                                 ->disableOptionsWhenSelectedInSiblingRepeaterItems(),

    //                             TextInput::make('price')
    //                                 ->numeric()
    //                                 ->prefix('EGP')
    //                                 ->required(),

    //                             TextInput::make('duration_minutes')
    //                                 ->numeric()
    //                                 ->default(20)
    //                                 ->required(),
    //                         ])
    //                         ->columns(3)
    //                         ->mutateRelationshipDataBeforeCreateUsing(function (array $data, Get $get): array {
    //                             // جلب التخصص من حقل الـ User الذي يقع داخل الـ statePath
    //                             $data['specialty_id'] = $get('user.specialty_id');
    //                             return $data;
    //                         })
    //                         ->mutateRelationshipDataBeforeSaveUsing(function (array $data, Get $get): array {
    //                             $data['specialty_id'] = $get('user.specialty_id');
    //                             return $data;
    //                         }),
    //                 ]),
    //         ]);
    // }


    public static function form(Schema $schema): Schema
    {
        $locale = app()->getLocale();

        return $schema
            ->schema([

                // ========================
                // Account Information
                // ========================
                Section::make(__('Account Information'))
                    ->description(__('doctors.description'))
                    ->schema([

                        Section::make(__('User Details'))
                            ->statePath('user')
                            ->schema([

                                TextInput::make('name')
                                    ->label(__('Full Name'))
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('email')
                                    ->label(__('Email'))
                                    ->email()
                                    ->required()
                                    ->unique(
                                        table: 'users',
                                        column: 'email',
                                        ignorable: fn($record) => $record?->user
                                    ),

                                TextInput::make('phone')
                                    ->label(__('Phone'))
                                    ->required(),

                                // Select::make('specialty_id')
                                //     ->label(__('Doctor Specialty'))
                                //     ->options(
                                //         \App\Models\Specialty::pluck(
                                //             $locale === 'ar' ? 'name_ar' : 'name_en',
                                //             'id'
                                //         )
                                //     )
                                //     ->required()
                                //     ->live()
                                //     ->columnSpan(1),

                                Select::make('specialty_id')
                                    ->label(__('Doctor Specialty'))
                                    ->options(\App\Models\Specialty::pluck('name_' . $locale, 'id'))
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->required(),

                                TextInput::make('password')
                                    ->label(__('Password'))
                                    ->password()
                                    ->revealable()
                                    ->dehydrated(fn($state) => filled($state))
                                    ->required(fn(string $context): bool => $context === 'create'),
                            ])
                            ->columns(2),
                    ]),

                // ========================
                // Professional Information
                // ========================
                Section::make(__('Professional Information'))
                    ->schema([

                        TextInput::make('license_number')
                            ->label(__('License Number'))
                            ->unique(ignoreRecord: true),

                        Toggle::make('is_active')
                            ->label(__('Account Active'))
                            ->helperText(__('Toggle to enable/disable doctor visibility.'))
                            ->default(true)
                            ->onColor('success'),

                    ])
                    ->columns(2),

                // ========================
                // Specialties & Services
                // ========================

                Section::make(__('Specialties & Services'))
                    ->description(__('Manage doctor services and prices for the selected specialty.'))
                    ->schema([

                        Repeater::make('doctorSpecialtyServices')
                            ->relationship()
                            ->schema([

                                Select::make('service_id')
                                    ->label(__('Service'))
                                    ->options(function () use ($locale) {
        // جلب معرف العيادة الحالية
        $tenantId = filament()->getTenant()?->id;

        return \App\Models\Service::query()
            ->where(function ($query) use ($tenantId) {
                $query->where('clinic_id', $tenantId) // خدمات العيادة الخاصة بي
                      ->orWhereNull('clinic_id');     // الخدمات العامة (NULL)
            })
            ->pluck($locale === 'ar' ? 'name_ar' : 'name_en', 'id');
    })
    // ->searchable()
                                    ->preload()
                                    ->required()
                                    ->columnSpan(1)
                                    ->createOptionForm([
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('name_ar')
                                                    ->label(__('Service Name (Ar)'))
                                                    ->required()
                                                    ->maxLength(255),

                                                TextInput::make('name_en')
                                                    ->label(__('Service Name (En)'))
                                                    ->required()
                                                    ->maxLength(255),


                                                \Filament\Forms\Components\Hidden::make('clinic_id')
                                                    ->default(filament()->getTenant()->id),

                                                Toggle::make('is_active')
                                                    ->label(__('Active'))
                                                    ->default(true),
                                            ]),
                                    ])
                                    ->createOptionUsing(function (array $data) {

                                        return \App\Models\Service::create($data)->id;
                                    }),

                                TextInput::make('price')
                                    ->label(__('Service Price'))
                                    ->numeric()
                                    ->prefix(__('EGP'))
                                    ->required()
                                    ->columnSpan(1),

                                TextInput::make('duration_minutes')
                                    ->label(__('Service Time'))
                                    ->numeric()
                                    ->default(20)
                                    ->required()
                                    ->columnSpan(1),

                            ])
                            ->columns(3)
                            ->defaultItems(1)
                            ->addActionLabel(__('Add New Service'))
                            ->columnSpanFull()
                            ->mutateRelationshipDataBeforeCreateUsing(
                                fn(array $data, Get $get) => array_merge(
                                    $data,
                                    ['specialty_id' => $get('user.specialty_id')]
                                )
                            )
                            ->mutateRelationshipDataBeforeSaveUsing(
                                fn(array $data, Get $get) => array_merge(
                                    $data,
                                    ['specialty_id' => $get('user.specialty_id')]
                                )
                            ),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label(fn() => app()->getLocale() === 'ar' ? 'الاسم' : 'Name')
                    // ->label('Name')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('user.email')
                    ->label(fn() => app()->getLocale() === 'ar' ? 'البريد الالكترونى' : 'Email'),
                // ->label('Email'),

                TextColumn::make('user.phone')
                    // ->label('Phone')
                    ->label(fn() => app()->getLocale() === 'ar' ? ' الموبيل' : 'Phone')
                    ->searchable(),

                TextColumn::make('specialties.name_ar')
                    ->label(fn() => app()->getLocale() === 'ar' ? 'التخصصات' : 'Specialties')
                    ->badge()
                    ->getStateUsing(function ($record) {
                        return $record->specialties->pluck('name_ar')->unique();
                    }),

                TextColumn::make('services.name_en')
                    // ->label('Services')
                    ->label(fn() => app()->getLocale() === 'ar' ? 'الخدمات' : 'Services')
                    ->badge()
                    ->color('success')
                    ->listWithLineBreaks()
                    ->getStateUsing(function ($record) {
                        return \Illuminate\Support\Facades\DB::table('doctor_specialty_service')
                            ->where('doctor_id', $record->id)
                            ->join('services', 'services.id', '=', 'doctor_specialty_service.service_id')
                            ->selectRaw("CONCAT(services.name_en, ' (', price, ' EGP - ', duration_minutes, ' min)') as service_info")
                            ->pluck('service_info');
                    }),

                // IconColumn::make('is_active')
                //     ->boolean()
                //     ->label('Status'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Filter::make('user.name')
                    ->query(fn(Builder $query) => $query->where('user.name', true)),

            ])
            ->recordActions([
                EditAction::make()
                    ->label(__('Edit'))
                    ->color('info'),

                DeleteAction::make()
                    ->label(__('Delete'))
                    ->requiresConfirmation()
                    ->successNotificationTitle('Doctor deleted successfully'),
            ]);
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
            'index' => ListDoctors::route('/'),
            'create' => CreateDoctor::route('/create'),
            'edit' => EditDoctor::route('/{record}/edit'),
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
        return parent::getEloquentQuery()
            ->with(['user', 'specialties.services']);
    }

    // public static function getNavigationGroup(): ?string
    // {
    //     return 'Doctors'; // اسم المجموعة التي ستظهر في الجانب
    // }

    // public static function getNavigationLabel(): string
    // {
    //     return 'Show All Doctors'; // اسم الرابط الذي يوجه لجدول العرض
    // }
    // public static function getNavigationItems(): array
    // {
    //     return [
    //         // الرابط الأول: عرض الكل
    //         ...parent::getNavigationItems(), 

    //         // الرابط الثاني: إضافة طبيب جديد
    //         \Filament\Navigation\NavigationItem::make('Add New Doctor')
    //             ->group('Doctors')
    //             ->icon('heroicon-o-plus-circle')
    //             ->url(static::getUrl('create')),
    //     ];
    // }

}
