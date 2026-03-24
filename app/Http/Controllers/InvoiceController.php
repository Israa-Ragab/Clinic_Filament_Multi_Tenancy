<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Visit;
use Illuminate\Http\Request;
use PDF; // تأكد من استخدام الـ Facade الصحيح بعد التثبيت

class InvoiceController extends Controller
{
    public function print($visitId)
    {
        $visit = Visit::with(['patient', 'doctor.user', 'prescription.items', 'protocol.items'])->findOrFail($visitId);

        $medicines = collect()
            ->merge($visit->prescription?->items ?? [])
            ->merge($visit->protocol?->items ?? []);

        $data = [
            'visit' => $visit,
            'medicines' => $medicines
        ];

        $pdf = PDF::loadView('invoice', $data, [], [
            'mode'                 => 'utf-8',
            'format'               => 'A5',
            'orientation'          => 'P',
        //    'format' => 'A5', // تحديد المقاس A5
            'margin_top' => 35, // ترك مساحة للهيدر
            'margin_bottom' => 20,
            'margin_left' => 10,
            'margin_right' => 10,
        ]);

        return $pdf->stream('invoice.pdf');
    }
}