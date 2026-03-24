<?php

namespace App\Filament\Resources\Patients;

use App\Exports\PatientsDemographicsReport;
use App\Filament\Exports\PatientDemographicsExporter;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Patients\Pages\CreatePatient;
use App\Filament\Resources\Patients\Pages\EditPatient;
use App\Filament\Resources\Patients\Pages\ListPatients;
use App\Filament\Resources\Patients\Pages\PatientVisits;
use App\Filament\Resources\Patients\RelationManagers\VisitsRelationManager;
use App\Models\Patient;
// use Barryvdh\DomPDF\Facade\Pdf;
use ArPHP\I18N\Arabic as ArabicConverter; // الاسم المستعار لتجنب التضارب
use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportBulkAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
// use Filament\Tables\Table;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Calculation\MathTrig\Arabic;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class PatientResource extends Resource
{
    protected static ?string $model = Patient::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'full_name';

    protected static bool $isScopedToTenant = true;

    // protected static string $navigationIcon = 'heroicon-o-user-group';
    public static function getModelLabel(): string
    {
        return __('Patient');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Patients');
    }

    public static function getNavigationLabel(): string
    {
        return __('Patients');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                TextInput::make('full_name')
                    ->required()
                    ->label(__('Full Name'))
                    ->maxLength(255),

                TextInput::make('national_id')
                    ->label(__('National ID'))
                    ->maxLength(20),

                TextInput::make('phone')
                    ->required()
                    ->label(__('Phone')),
                // ->maxLength(15),

                // Toggle::make('is_special')
                //     ->label(__('Special Case'))
                //     ->color('danger')
                //     ->default(false),

                TextInput::make('address')
                    // ->label('العنوان')
                    ->label('Address')
                    // ->placeholder('أدخل عنوان المريض بالتفصيل')
                    ->maxLength(255),

                Select::make('gender')
                    ->required()
                    ->options([
                        'male' => __('Male'),
                        'female' =>  __('Female'),
                    ])
                    ->label(__('Gender')),

                DatePicker::make('birth_date')
                    ->required()
                    ->label(__('Birth Date')),
                Hidden::make('created_by')
                    ->default(fn() => auth()->id()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                TextColumn::make('full_name')
                    ->label(__('Full Name'))
                    ->searchable()
                    ->sortable()

                    ->icon(fn(Patient $record): string => $record->is_special ? 'heroicon-m-star' : '')
                    ->iconColor('warning'),

                // TextColumn::make('full_name')
                //     ->label(__('Full Name'))
                //     ->searchable()
                //     ->sortable(),
                // IconColumn::make('is_special')
                //     ->label(__('Special'))
                //     ->boolean()
                //     ->trueIcon('heroicon-o-shield-check')
                //     ->falseIcon('')
                //     ->color('danger'),  

                TextColumn::make('national_id')
                    ->label(__('National ID'))
                    ->formatStateUsing(fn($state) => $state . " "),

                TextColumn::make('phone')
                    ->label(__('Phone'))
                    ->searchable(),

                TextColumn::make('address')
                    ->label(__('Address')),

                TextColumn::make('gender')
                    ->label(__('Gender')),

                TextColumn::make('birth_date')
                    ->label(__('Birth Date'))
                    ->date(),

                TextColumn::make('creator.name')
                    ->label(__('Created By'))
                    ->description(fn(Patient $record): string => $record->creator?->email ?? ''),

            ])
            ->defaultSort('patients.created_at', 'desc')
            ->filters([

                Filter::make('is_special')
                    ->label(__('Special Cases Only'))
                    ->query(fn(Builder $query) => $query->where('is_special', true)),
                // SelectFilter::make('status')
                //     ->options([
                //         'draft' => 'Draft',
                //         'reviewing' => 'Reviewing',
                //         'published' => 'Published',
                //     ]),
            ])
            ->headerActions([
                // ExportAction::make()
                //     ->label('Export Excel')
                //     ->icon('heroicon-o-document-arrow-down')
                //     ->color('success')
                //     ->exports([
                //         ExcelExport::make()
                //             ->fromTable()
                //             ->withFilename('المرضى-' . date('Y-m-d'))
                //             ->withWriterType(Excel::XLSX)
                //     ]),

                   Action::make('export_excel_professional')
    ->label(__('Export Excel'))
    ->icon('heroicon-o-table-cells')
    ->color('success')
    ->action(function (Table $table) {
        $records = $table->getRecords();
        
        $filtersState = $table->getFiltersForm()->getState();
        $isSpecialFilterActive = ($filtersState['is_special']['isActive'] ?? false) == true;
        
        // نفس منطق الـ PDF تماماً
        if ($isSpecialFilterActive) {
            $reportTitle = 'Special Cases Medical Report';
            $reportColor = '#e11d48'; // أحمر
        } else {
            $reportTitle = 'Patient Demographics Report';
            $reportColor = '#1a5ea1'; // أزرق
        }

        $clinic = Filament::getTenant();
        $clinicName = $clinic?->name ?? 'Medical Clinic';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\PatientsDemographicsReport($records, $reportTitle, $clinicName, $reportColor), 
            ($isSpecialFilterActive ? "Special-Cases-" : "Patient-Report-") . now()->format('Y-m-d') . ".xlsx"
        );
    }),

            Action::make('download_pdf')
                ->label(__('Export PDF '))
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->button()
                ->action(function (Table $table) {
                    $records = $table->getRecords();
                    $arabic = new ArabicConverter();
                    $prepare = fn($text) => $arabic->utf8Glyphs($text);
                
                    $filtersState = $table->getFiltersForm()->getState();
                    $isSpecialFilterActive = ($filtersState['is_special']['isActive'] ?? false) == true;
                    
                    if ($isSpecialFilterActive) {
                        $reportTitle = 'Special Cases Medical Report';
                        $reportColor = '#e11d48'; 
                    } else {
                        $reportTitle = 'Patient Demographics Report';
                        $reportColor = '#1a5ea1'; 
                    }

                    $clinic = Filament::getTenant();
                    $clinicName = $clinic?->name ?? 'Medical Clinic';
                    
                    $html = "
                    <html>
                    <head>
                        <meta http-equiv='Content-Type' content='text/html; charset=utf-8'/>
                        <style>
                            @page { margin: 100px 25px; }
                            body { 
                                font-family: 'DejaVu Sans', sans-serif; 
                                direction: rtl; 
                                text-align: right; 
                                color: #333;
                            }
                            header {
                                position: fixed; top: -80px; left: 0px; right: 0px; height: 100px;
                                border-bottom: 2px solid {$reportColor}; 
                                padding-bottom: 10px;
                            }
                            .clinic-info { float: right; width: 45%; }
                            .report-header-info { float: left; width: 45%; text-align: left; }
                            .report-title-text { color: {$reportColor}; margin: 0; font-size: 18px; font-weight: bold; }
                            
                            table { width: 100%; border-collapse: collapse; margin-top: 20px; table-layout: fixed; }
                            th { 
                                background-color: {$reportColor}; color: white; 
                                padding: 8px 4px; font-size: 9px; text-transform: uppercase;
                            }
                            td { 
                                border: 1px solid #eee; padding: 6px 4px; 
                                text-align: center; font-size: 9px; 
                                word-wrap: break-word;
                            }
                            tr:nth-child(even) { background-color: #fcfcfc; }
                            .badge-special {
                                background-color: #ffe4e6; color: #e11d48;
                                padding: 2px 5px; border-radius: 4px; font-size: 8px;
                            }
                            .footer-meta { margin-top: 30px; font-size: 9px; color: #999; border-top: 1px solid #eee; padding-top: 10px; }
                        </style>
                    </head>
                    <body>
                        <header>
                            <div class='clinic-info'>
                                <h2 style='margin:0; font-size: 16px;'>" . $prepare($clinicName) . "</h2>
                                <p style='font-size:10px; color: #666;'>" . $prepare('Medical Records System') . "</p>
                            </div>
                            <div class='report-header-info'>
                                <div class='report-title-text'>{$reportTitle}</div>
                                <p style='font-size:9px; margin-top: 5px;'>" . $prepare('Date: ') . now()->format('d/m/Y H:i') . "</p>
                            </div>
                        </header>

                        <main>
                            <table>
                                <thead>
                                    <tr>
                                        <th width='5%'>ID</th>
                                        <th width='20%'>" . $prepare('Patient Name') . "</th>
                                        <th width='13%'>" . $prepare('Phone') . "</th>
                                        //  <th width='14%'>" . $prepare('National ID') . "</th>
                                        <th width='13%'>" . $prepare('Address') . "</th>
                                        <th width='10%'>" . $prepare('Gender') . "</th>
                                        <th width='15%'>" . $prepare('Date of Birth') . "</th>
                                        <th width='10%'>" . $prepare('Age') . "</th>
                                    </tr>
                                </thead>
                                <tbody>";

                        foreach ($records as $record) {
                            $diagnosesArray = $record->visits
        ->map(fn($v) => $v->medicalHistory?->diagnosis)
        ->filter()
        ->unique()
        ->toArray();

    $diagnosesHtml = "";
    if (count($diagnosesArray) > 0) {
        $diagnosesHtml = "<ul style='margin:0; padding-right:15px; list-style-type: disc;'>";
        foreach ($diagnosesArray as $diag) {
            $diagnosesHtml .= "<li style='text-align: right;'>" . $prepare($diag) . "</li>";
        }
        $diagnosesHtml .= "</ul>";
    } else {
        $diagnosesHtml = "-";
    }

                            $gender = $record->gender == 'male' ? 'Male' : 'Female';
                            
                            $age = $record->birth_date ? \Carbon\Carbon::parse($record->birth_date)->age : '-';

                            $specialMark = (!$isSpecialFilterActive && $record->is_special) 
                                ? " <div class='badge-special'>" . $prepare('SPECIAL') . "</div>" 
                                : "";

                            $html .= "
                                <tr>
                                    <td>{$record->id}</td>
                                    <td style='text-align: right;'>
                                        <span style='font-weight: bold;'>" . $prepare($record->full_name) . "</span>
                                        {$specialMark}
                                    </td>
                                    <td style='text-align: right; vertical-align: top;'>{$diagnosesHtml}</td>
                                    // <td>{$record->phone}</td>
                                    // <td>" . ($record->national_id ?: 'N/A') . "</td>
                                    <td style='text-align: right;'>" . $prepare($record->address ?: '-') . "</td>
                                    <td>" . $prepare($gender) . "</td>
                                    <td>{$record->birth_date}</td>
                                    <td style=' color: #111;'>{$age}</td>
                                </tr>";
                        }

                        $html .= "
                                </tbody>
                            </table>
                            
                            <div class='footer-meta'>
                                <table style='width: 100%; border: none;'>
                                    <tr style='background: none;'>
                                        <td style='border: none; text-align: left;'>" . $prepare('Total Records: ') . count($records) . "</td>
                                        <td style='border: none; text-align: right;'>" . $prepare('Certified Medical Document') . "</td>
                                    </tr>
                                </table>
                            </div>
                        </main>
                    </body>
                    </html>";

                    $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');
                    $pdf->getDomPDF()->set_option('defaultFont', 'DejaVu Sans');

                    $prefix = $isSpecialFilterActive ? "Special-Cases-" : "Patient-Report-";

                    return response()->streamDownload(
                        fn() => print($pdf->output()),
                        $prefix . now()->format('Y-m-d') . ".pdf"
                    );
                }),

            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),

                    ExportBulkAction::make()
                        ->exporter(PatientDemographicsExporter::class)
                        ->label('تصدير المحدد')
                        ->icon('heroicon-o-document-check'),
                ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('book_appointment')
                        ->label('حجز موعد')
                        ->icon('heroicon-m-calendar-days')
                        ->color('success')
                        ->action(function (Patient $record) {

                            session()->put('selected_patient_id', $record->id);
                            return redirect(AppointmentResource::getUrl('create'));
                        }),

                    Action::make('medical_history')
                        ->label('التاريخ المرضي')
                        ->icon('heroicon-o-clock')
                        ->color('warning')
                        ->url(fn(Patient $record) => PatientVisits::getUrl([
                            'record' => $record,
                        ])),

                    // return view('filament.resources.patients.history-view', ['visits' => $visits]);
                    Action::make('toggleSpecialCase')
                        ->label(fn(Patient $record): string => $record->is_special ? 'إلغاء الحالة الخاصة' : 'تعيين كحالة خاصة')
                        ->icon(fn(Patient $record): string => $record->is_special ? 'heroicon-o-star' : 'heroicon-m-star')
                        ->color(fn(Patient $record): string => $record->is_special ? 'gray' : 'danger')
                        ->requiresConfirmation()
                        ->visible(
                            fn($record) =>
                            auth()->user()?->hasRole('doctor')
                        )
                        ->action(function (Patient $record) {
                            $record->update(['is_special' => ! $record->is_special]);

                            \Filament\Notifications\Notification::make()
                                ->title($record->is_special ? 'تم التعيين كحالة خاصة' : 'تم إلغاء الحالة الخاصة')
                                ->success()
                                ->send();
                        }),

                    EditAction::make()
                        // ->label('Edit')
                        ->label(__('Edit'))
                        ->color('info')
                        ->slideOver(),

                    DeleteAction::make()
                        ->label(__('Delete'))
                        ->requiresConfirmation()
                        ->successNotificationTitle('Patient deleted successfully'),
                ])
                    ->button()->label('إجراءات المريض')
            ])

            ->toolbarActions([
                \Filament\Actions\BulkAction::make('delete')
                    ->requiresConfirmation()
                    ->action(fn(\Illuminate\Database\Eloquent\Collection $records) => $records->each->delete())
                    ->successNotificationTitle('Selected patients deleted'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
            VisitsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPatients::route('/'),
            'patient-visits' => PatientVisits::route('/{record}/visits'),
            'create' => CreatePatient::route('/create'),
            'edit' => EditPatient::route('/{record}/edit'),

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
        $query = parent::getEloquentQuery()->with(['creator']);
        $user = auth()->user();

        // if he a doctor
        if ($user->hasRole('doctor') && !$user->hasRole('admin')) {

            $doctorId = $user->doctor?->id;

            return $query->whereHas('appointments', function (Builder $subQuery) use ($doctorId) {

                $subQuery->where('doctor_id', $doctorId);
            });
        }

        return $query;
    }
}
