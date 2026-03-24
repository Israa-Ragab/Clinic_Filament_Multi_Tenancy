<!DOCTYPE html>
<html dir="rtl">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body {
            font-family: 'dejavusans', sans-serif;
            direction: rtl;
            text-align: right;
            color: #2c3e50;
            font-size: 12px; 
            margin: 0;
            padding: 0;
        }

    
        .header {
            position: fixed;
            top: -25px;
            left: 0;
            right: 0;
            border-bottom: 2px solid #1a5276;
            padding-bottom: 5px;
            height: 70px;
        }

        .hospital-info {
            float: right;
            width: 60%;
        }

        .hospital-name {
            font-size: 18px;
            font-weight: bold;
            color: #1a5276;
            margin: 0;
        }

        .doctor-info {
            float: left;
            width: 35%;
            text-align: left;
            font-size: 11px;
            line-height: 1.3;
        }

        /* بيانات المريض - مدمجة لتوفير المساحة */
        .patient-info-bar {
            background: #f4f7f6;
            padding: 8px;
            margin-top: 10px;
            border-radius: 5px;
            border: 0.5px solid #d1d1d1;
        }

        .patient-table {
            width: 100%;
            border: none;
        }

        .patient-table td {
            padding: 2px 0;
        }

        /* منطقة الروشتة Rx */
        .rx-symbol {
            font-size: 28px;
            font-weight: bold;
            color: #1a5276;
            margin: 10px 0 5px 0;
        }

        /* جدول الأدوية (إنجليزي LTR) */
        .meds-table {
            width: 100%;
            border-collapse: collapse;
            direction: ltr;
            text-align: left;
        }

        .meds-table th {
            background-color: #1a5276;
            color: white;
            padding: 6px;
            font-size: 11px;
        }

        .meds-table td {
            padding: 10px 6px;
            border-bottom: 1px solid #eeeeee;
            font-size: 12px;
        }

        .med-name {
            font-weight: bold;
            color: #000;
        }

        /* التوقيع والختم */
        .footer-area {
            margin-top: 20px;
        }

        .signature {
            float: left;
            text-align: center;
            width: 120px;
            font-size: 11px;
        }

        /* الفوتر السفلي */
        .footer {
            position: fixed;
            bottom: -15px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 9px;
            color: #7f8c8d;
            border-top: 1px solid #eee;
            padding-top: 5px;
        }
    </style>
</head>
<body>

<div class="header">
    <div class="hospital-info">
        <table style="width: 100%; border: none;">
            <tr>
                <td style="width: 50px; border: none; padding: 0; vertical-align: middle;">
                    @php
                        // $logoPath = public_path('images/logo.png');
                        $logoPath =  storage_path('images/logo.jpg');
                    @endphp

                    @if(file_exists($logoPath))
                        <img src="{{ $logoPath }}" style="width: 45px; height: 45px;">
                    @else
                        <div style="width: 40px; height: 40px; background-color: #1a5276; border-radius: 8px; text-align: center; line-height: 40px;">
                            <span style="color: white; font-size: 20px; font-weight: bold;">+</span>
                        </div>
                    @endif
                </td>
                <td style="border: none; padding-right: 10px; vertical-align: middle;">
                    <p class="hospital-name">مستشفى الرحمة</p>
                    <span style="font-size: 10px; color: #7f8c8d;">الرعاية الصحية المتكاملة</span>
                </td>
            </tr>
        </table>
    </div>
    {{-- <div class="doctor-info">
        <strong>د. {{ $visit->doctor->user->name }}</strong><br>
        <span style="color: #1a5276;">{{ $visit->doctor->specialties->pluck('name')->first() }}</span><br>
        <span style="font-size: 10px;">Date: {{ $visit->created_at->format('d/m/Y') }}</span>
    </div> --}}
</div>

    <div class="doctor-info">
        <strong>د. {{ $visit->doctor->user->name }}</strong><br>
        {{ $visit->doctor->specialties->pluck('name')->first() }}<br>
        Date: {{ $visit->created_at->format('d/m/Y') }}
    </div>
</div>

<div class="patient-info-bar">
    <table class="patient-table">
        <tr>
            <td><strong>المريض:</strong> {{ $visit->patient->full_name }}</td>
            <td style="text-align: left;"><strong>العمر:</strong> {{ $visit->patient->age ?? '--' }} سنة</td>
        </tr>
    </table>
</div>

<div class="rx-symbol">℞</div>

<table class="meds-table">
    <thead>
        <tr>
            <th width="45%">Medicine</th>
            <th width="30%">Dosage</th>
            <th width="25%">Duration</th>
        </tr>
    </thead>
    <tbody>
        @foreach($medicines as $med)
        <tr>
            <td><span class="med-name">{{ $med->medicine_name }}</span></td>
            <td>{{ $med->dosage }}</td>
            <td>{{ $med->duration }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<div class="footer-area">
    <div class="signature">
        <p>Doctor's Signature</p>
        <br>
        <p>________________</p>
    </div>
</div>

<div class="footer">
    العنوان: القاهرة - شارع القصر العيني | هاتف: 0123456789 <br>
    تنبيه: لا يتم صرف الدواء إلا بالروشتة الأصلية مع ختم الطبيب.
</div>

</body>
</html>