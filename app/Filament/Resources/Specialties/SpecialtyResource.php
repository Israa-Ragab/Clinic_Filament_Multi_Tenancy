<?php

namespace App\Filament\Resources\Specialties;

use App\Filament\Resources\Doctors\DoctorResource;
use App\Filament\Resources\Specialties\Pages\CreateSpecialty;
use App\Filament\Resources\Specialties\Pages\EditSpecialty;
use App\Filament\Resources\Specialties\Pages\ListSpecialties;
use App\Filament\Resources\Specialties\Schemas\SpecialtyForm;
use App\Filament\Resources\Specialties\Tables\SpecialtiesTable;
use App\Models\Specialty;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;

class SpecialtyResource extends Resource
{
    protected static ?string $model = Specialty::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?string $recordTitleAttribute = 'name_en';
    
    public static function getModelLabel(): string
    {
        return __('Specialty');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Specialties');
    }
    public static function getNavigationLabel(): string
    {
        return __('Specialties');
    }

    public static function form(Schema $schema): Schema
    {
        return SpecialtyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('name_ar')
                    ->label('Name Ar')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('name_en')
                    ->label('Name En'),

                TextColumn::make('doctors_count')
                    ->label('عدد الأطباء')
                    ->getStateUsing(function (Specialty $record) {
                        return \Illuminate\Support\Facades\DB::table('doctor_specialty_service')
                            ->where('specialty_id', $record->id)
                            ->distinct('doctor_id')
                            ->count('doctor_id');
                    })
                    ->badge()
                    ->color('info')        // blue
                    ->alignCenter()
                    ->sortable(),

            ])
            ->recordActions([
                Action::make('add_doctor')
                    ->label('إضافة طبيب')
                    ->icon('heroicon-o-user-plus')
                    ->color('success')
                    ->url(
                        fn(Specialty $record): string =>
                        DoctorResource::getUrl('create', ['specialty_id' => $record->id])
                    ),
                EditAction::make()
                    ->label('Edit')
                    ->color('info'),

                DeleteAction::make()
                    ->label('Delete')
                    ->requiresConfirmation()
                    ->successNotificationTitle('Specialty deleted successfully'),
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
            'index' => ListSpecialties::route('/'),
            'create' => CreateSpecialty::route('/create'),
            'edit' => EditSpecialty::route('/{record}/edit'),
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
