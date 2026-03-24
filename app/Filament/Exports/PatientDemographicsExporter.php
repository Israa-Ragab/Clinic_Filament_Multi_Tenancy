<?php

namespace App\Filament\Exports;

use App\Models\Patient;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

class PatientDemographicsExporter extends Exporter
{
    protected static ?string $model = Patient::class;

    public function getXlsxHeaderStyles(): array
    {
        return [
            'font' => ['name' => 'Arial', 'size' => 12],
        ];
    }
    public static function getCsvOptions(): array
    {
        return [
            'delimiter' => ',',
            'enclosure' => '"',
            'escape' => '\\',
            'bom' => true, 
        ];
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')->label('ID'),
            ExportColumn::make('full_name')->label('اسم المريض'),
            ExportColumn::make('phone')->label('الهاتف'),
            ExportColumn::make('national_id')->label('الرقم القومي'),
            ExportColumn::make('gender')->label('النوع'),
            ExportColumn::make('birth_date')->label('تاريخ الميلاد'),
            ExportColumn::make('address')->label('العنوان'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your patient demographics export has completed and ' . Number::format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . Number::format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
