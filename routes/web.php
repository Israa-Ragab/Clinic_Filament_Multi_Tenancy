<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;









Route::get('/invoice/{visit}', [InvoiceController::class, 'print'])
    ->name('invoice.print');
    
Route::post('/custom-logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/admin/login'); // سيوجهك لصفحة اللوجن فوراً
})->name('manual.logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/plans', [SubscriptionController::class, 'index'])->name('plans.index');
    Route::post('/subscribe/{plan}', [SubscriptionController::class, 'subscribe'])->name('subscribe.post');

    Route::get('/payment/callback', [SubscriptionController::class, 'paymentCallback'])
    ->name('payment.callback');
    
    // Route::get('/payment/callback', [SubscriptionController::class, 'callback'])->name('payment.callback');

});    
Route::post('/paymob/callback', [SubscriptionController::class, 'webhook'])->name('paymob.webhook');
    
Route::get('/', function () {
    return view('dashboard.index');
});

Route::get('/dashboard', function () {
    return view('dashboard.index');
})->name('dashboard');

// Route::get('/dashboard', function () {
//     return view('dashboard.index');
// });
// ->middleware(['auth', 'verified'])->name('dashboard');


// Patients
Route::prefix('patients')->name('patients.')->group(function () {
    Route::get('/', [PatientController::class, 'index'])->name('index');
    Route::get('/create', [PatientController::class, 'create'])->name('create');
    Route::post('/', [PatientController::class, 'store'])->name('store');
    Route::get('/{patient}/edit', [PatientController::class, 'edit'])->name('edit');
    Route::put('/{patient}', [PatientController::class, 'update'])->name('update');
    Route::delete('/{patient}', [PatientController::class, 'destroy'])->name('destroy');
});

// Doctors
Route::prefix('doctors')->name('doctors.')->group(function () {
    Route::get('/', [DoctorController::class, 'index'])->name('index');
    Route::get('/create', [DoctorController::class, 'create'])->name('create');
    Route::post('/', [DoctorController::class, 'store'])->name('store');
    Route::get('/{doctor}/edit', [DoctorController::class, 'edit'])->name('edit');
    Route::put('/{doctor}', [DoctorController::class, 'update'])->name('update');
    Route::delete('/{doctor}', [DoctorController::class, 'destroy'])->name('destroy');
});

// Appointments
Route::prefix('appointments')->name('appointments.')->group(function () {
    Route::get('/', [AppointmentController::class, 'index'])->name('index');
    Route::get('/create', [AppointmentController::class, 'create'])->name('create');
    Route::post('/', [AppointmentController::class, 'store'])->name('store');
    Route::get('/{appointment}/edit', [AppointmentController::class, 'edit'])->name('edit');
    Route::put('/{appointment}', [AppointmentController::class, 'update'])->name('update');
    Route::delete('/{appointment}', [AppointmentController::class, 'destroy'])->name('destroy');
});

// Services
Route::prefix('services')->name('services.')->group(function () {
    Route::get('/', [ServiceController::class, 'index'])->name('index');
    Route::get('/create', [ServiceController::class, 'create'])->name('create');
    Route::post('/', [ServiceController::class, 'store'])->name('store');
    Route::get('/{service}/edit', [ServiceController::class, 'edit'])->name('edit');
    Route::put('/{service}', [ServiceController::class, 'update'])->name('update');
    Route::delete('/{service}', [ServiceController::class, 'destroy'])->name('destroy');
});

// Billing
Route::prefix('billing')->name('billing.')->group(function () {
    Route::get('/', [BillingController::class, 'index'])->name('index');
    Route::get('/create', [BillingController::class, 'create'])->name('create');
    Route::post('/', [BillingController::class, 'store'])->name('store');
    Route::get('/{invoice}/edit', [BillingController::class, 'edit'])->name('edit');
    Route::put('/{invoice}', [BillingController::class, 'update'])->name('update');
    Route::delete('/{invoice}', [BillingController::class, 'destroy'])->name('destroy');
});

// Reports
Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [ReportController::class, 'index'])->name('index');
    Route::get('/appointments', [ReportController::class, 'appointments'])->name('appointments');
    Route::get('/patients', [ReportController::class, 'patients'])->name('patients');
    Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
});

// // Dashboard
// Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
// Route::get('/dashboard', [DashboardController::class, 'index']);

// // Patients
// Route::resource('patients', PatientController::class);

// // Doctors
// Route::resource('doctors', DoctorController::class);

// // Appointments
// Route::resource('appointments', AppointmentController::class);

// // Services
// Route::resource('services', ServiceController::class)->only(['index', 'create', 'store', 'edit', 'update']);

// // Billing
// Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');

// // Reports
// Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Route::get('lang/{lang}', function ($lang) {
//     session(['locale' => $lang]);
//     return back();
// });

Route::get('lang/{lang}', function ($lang) {
    if (! in_array($lang, ['en', 'ar'])) {
        abort(400);
    }

    session(['locale' => $lang]);
    app()->setLocale($lang);

    return back();
});


require __DIR__.'/auth.php';
