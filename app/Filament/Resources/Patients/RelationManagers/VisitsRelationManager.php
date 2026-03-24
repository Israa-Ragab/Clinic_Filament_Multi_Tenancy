<?php

namespace App\Filament\Resources\Patients\RelationManagers;

use App\Filament\Resources\Patients\PatientResource;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VisitsRelationManager extends RelationManager
{
    protected static string $relationship = 'visits';

    protected static ?string $title = 'التاريخ المرضي';


    // protected static ?string $relatedResource = PatientResource::class;

    public function table(Table $table): Table
    {
        return $table
             ->columns([
                TextColumn::make('created_at')
                    ->label('تاريخ الزيارة')
                    ->date()
                    ->sortable(),

                TextColumn::make('doctor.name')
                    ->label('الطبيب'),

                TextColumn::make('medicalHistory.complaint')
                    ->label('الشكوى')
                    ->limit(30),

                TextColumn::make('medicalHistory.diagnosis')
                    ->label('التشخيص')
                    ->limit(30),

                TextColumn::make('prescription.items')
                    ->label('الأدوية')
                    ->formatStateUsing(function ($record) {
                        if (! $record->prescription) {
                            return '-';
                        }

                        return $record->prescription->items
                            ->map(fn ($item) =>
                                $item->medicine_name . " ({$item->dosage})"
                            )
                            ->implode(', ');
                    })
                    ->wrap(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
