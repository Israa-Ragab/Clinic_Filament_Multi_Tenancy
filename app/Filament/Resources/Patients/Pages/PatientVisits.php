<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Resources\Patients\PatientResource;
use App\Models\Visit;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;


class PatientVisits extends ManageRelatedRecords
{
    protected static string $resource = PatientResource::class;

    protected static string $relationship = 'visits';

    protected static ?string $navigationLabel = 'الزيارات';
    
    public function getHeading(): string
    {
            return 'الملف الطبي للمريض: ' . ($this->record->full_name ?? '');

    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                $user = auth()->user();
                $query = Visit::query()
                    ->where('patient_id', $this->record->id)
                    ->with([
                        'doctor.user', 
                        'medicalHistory',
                        'prescription.items',
                        'protocol'
                    ]);

                if ($user->hasRole('doctor') && !$user->hasRole('admin')) {
        
                    $doctorId = $user->doctor?->id;
                    $query->where('doctor_id', $doctorId);
                }

                return $query;
            })
            ->columns([

                TextColumn::make('created_at')
                    ->label('تاريخ الزيارة')
                    ->date('Y-m-d')
                    ->description(
                        fn(Visit $record) =>
                        '👨‍⚕️ الطبيب: ' . ($record->doctor?->user?->name ?? '-')
                    )
                    ->sortable(),
                
                TextColumn::make('specialties')
                    ->label('التخصص')
                    ->getStateUsing(
                        fn($record) =>
                        $record->doctor?->specialties
                            ->pluck('name_ar')
                            ->unique()
                            ->toArray() ?? []
                    )
                    ->badge()
                    ->placeholder('-'),

                TextColumn::make('medicalHistory.complaint')
                    ->label('الشكوى')
                    ->wrap()
                    ->placeholder('-'),

                TextColumn::make('medicalHistory.diagnosis')
                    ->label('التشخيص')
                    ->wrap()
                    ->color('primary')
                    ->placeholder('-'),

                TextColumn::make('prescription_items')
                    ->label('الأدوية')
                    ->getStateUsing(function (Visit $record) {
                        $items = $record->prescription?->items;

                        if (!$items || $items->isEmpty()) {
                            return [];
                        }

                        return $items->map(
                            fn($item) =>
                            "{$item->medicine_name} – {$item->dosage} ({$item->duration})"
                        )->toArray();
                    })
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->color('success')
                    ->placeholder('لا توجد أدوية'),
            

                TextColumn::make('protocol.name')
                    ->label('البروتوكول')
                    ->badge()
                    ->placeholder('بدون بروتوكول')
                    ->color('info'),

            ])
            ->defaultSort('created_at', 'desc')
            ->striped();
    }

    
}
