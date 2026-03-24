<?php

namespace App\Exports;


use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Carbon\Carbon;

use Maatwebsite\Excel\Concerns\FromCollection;

class PatientsDemographicsReport implements FromCollection , WithHeadings, WithMapping, WithEvents
{
    /**
    * @return \Illuminate\Support\Collection
    */
  protected $records;
    protected $title;
    protected $clinicName;
    protected $reportColor;

    public function __construct($records, $title, $clinicName, $reportColor)
    {
        $this->records = $records;
        $this->title = $title;
        $this->clinicName = $clinicName;
        $this->reportColor = $reportColor;
    }

    public function collection()
    {
        return $this->records;
    }


    public function headings(): array
    {
        return [
            [$this->clinicName . ' Clinic'] ,                              
            [$this->title],                                     
            ['Date: ' . now()->format('d/m/Y H:i')],             
            [],                                                
            [                                                 
                'ID', 
                'Patient Name', 
                // 'Phone', 
                // 'National ID', 
                'Address', 
                'Gender', 
                'Date of Birth', 
                'Age'
            ]
        ];
    }

    public function map($record): array
    {
        return [
            $record->id,
            $record->full_name,
            // $record->phone,
            // $record->national_id ? (string) $record->national_id : 'N/A',
            $record->address ?: '-',
            ucfirst($record->gender),
            $record->birth_date,
            $record->birth_date ? Carbon::parse($record->birth_date)->age : '-',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
            
                $cleanColor = str_replace('#', '', $this->reportColor);

                
                // $sheet->setRightToLeft(true);

                $sheet->mergeCells('A1:H1');
                $sheet->mergeCells('A2:H2');
                $sheet->mergeCells('A3:H3');

                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                
                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(18)
                      ->getColor()->setARGB($cleanColor);

            
                $headerRange = 'A5:H5';
                $sheet->getStyle($headerRange)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB($cleanColor);
                
                $sheet->getStyle($headerRange)->getFont()->getColor()->setARGB('FFFFFF'); 
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
                $sheet->getStyle($headerRange)->getAlignment()->setHorizontal('center');

                foreach (range('A', 'H') as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }
            },
        ];
    }
}
