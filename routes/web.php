<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DokuPaymentController;
use App\Http\Controllers\EmailVerificationOtpController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TenantController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik (Tamu / Calon Penyewa)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/kamar', [RoomController::class, 'index'])->name('rooms.index');
Route::get('/kamar/{room}', [RoomController::class, 'show'])->name('rooms.show');

// Pelacakan status reservasi (UC-09) tanpa perlu login
Route::get('/lacak-reservasi/{code?}', [ReservationController::class, 'track'])->name('reservations.track');
Route::post('/lacak-reservasi', fn (Request $request) => redirect()->route(
    'reservations.track',
    strtoupper(trim((string) $request->input('code')))
))->name('reservations.track.lookup');

/*
|--------------------------------------------------------------------------
| Autentikasi (UC-01, UC-02, UC-10)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'sendResetOtp'])->name('password.email');
    Route::get('/reset-kata-sandi', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-kata-sandi', [PasswordResetController::class, 'resetPassword'])->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Verifikasi Email OTP (Calon Penyewa / Penghuni)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/verifikasi-email', [EmailVerificationOtpController::class, 'show'])->name('verification.otp.notice');
    Route::post('/verifikasi-email', [EmailVerificationOtpController::class, 'verify'])->name('verification.otp.verify');
    Route::post('/verifikasi-email/kirim-ulang', [EmailVerificationOtpController::class, 'resend'])->name('verification.otp.resend');
    Route::patch('/verifikasi-email/ubah-email', [EmailVerificationOtpController::class, 'updateEmail'])->name('verification.otp.email');
});

/*
|--------------------------------------------------------------------------
| Reservasi (UC-08) - perlu akun calon penyewa terverifikasi OTP
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified.otp'])->group(function () {
    Route::get('/reservasi/{room}', [ReservationController::class, 'create'])->name('reservations.create');
    Route::post('/reservasi', [ReservationController::class, 'store'])->name('reservations.store');
    Route::get('/reservasi-saya', [ReservationController::class, 'index'])->name('reservations.index');
});

/*
|--------------------------------------------------------------------------
| Area Penghuni (UC-11 .. UC-15)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified.otp', 'role:penghuni'])->prefix('penghuni')->name('tenant.')->group(function () {
    Route::get('/', [TenantController::class, 'dashboard'])->name('dashboard');
    Route::get('/pembayaran', [TenantController::class, 'payments'])->name('payments');
    Route::post('/pembayaran/{payment}/bukti', [TenantController::class, 'uploadProof'])->name('payments.proof');
    Route::get('/pembayaran/online/{payment}', [TenantController::class, 'onlinePayment'])->name('payments.online');
    Route::post('/pembayaran/online/{payment}/checkout', [DokuPaymentController::class, 'checkout'])->name('payments.doku.checkout');
    Route::get('/pembayaran/online/{payment}/selesai', [DokuPaymentController::class, 'finish'])->name('payments.doku.finish');
    Route::post('/pembayaran/online/{payment}/cek-status', [DokuPaymentController::class, 'checkStatus'])->name('payments.doku.status');
    Route::post('/pembatalan', [TenantController::class, 'requestCancellation'])->name('tenancy.cancel');
    Route::get('/laporan', [TenantController::class, 'tickets'])->name('tickets');
    Route::post('/laporan', [TenantController::class, 'storeTicket'])->name('tickets.store');
});

/*
|--------------------------------------------------------------------------
| Area Admin / Pemilik Kos (UC-16 .. UC-23)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::post('/pengingat-sewa/kirim', [Admin\DashboardController::class, 'sendReminders'])->name('reminders.send');

    Route::get('/kamar', [Admin\RoomController::class, 'index'])->name('rooms.index');
    Route::get('/kamar/tambah', [Admin\RoomController::class, 'create'])->name('rooms.create');
    Route::post('/kamar', [Admin\RoomController::class, 'store'])->name('rooms.store');
    Route::get('/kamar/{room}/ubah', [Admin\RoomController::class, 'edit'])->name('rooms.edit');
    Route::put('/kamar/{room}', [Admin\RoomController::class, 'update'])->name('rooms.update');
    Route::patch('/kamar/{room}/status', [Admin\RoomController::class, 'updateStatus'])->name('rooms.status');
    Route::delete('/kamar/{room}', [Admin\RoomController::class, 'destroy'])->name('rooms.destroy');

    Route::get('/reservasi', [Admin\ReservationController::class, 'index'])->name('reservations.index');
    Route::patch('/reservasi/{reservation}', [Admin\ReservationController::class, 'decide'])->name('reservations.decide');

    Route::get('/pembayaran', [Admin\PaymentController::class, 'index'])->name('payments.index');
    Route::patch('/pembayaran/{payment}', [Admin\PaymentController::class, 'verify'])->name('payments.verify');
    Route::post('/pembayaran/tagihan', [Admin\PaymentController::class, 'storeInvoice'])->name('payments.invoice');

    Route::get('/laporan', [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/cetak', [Admin\ReportController::class, 'printPdf'])->name('reports.print');
    Route::get('/laporan/excel', [Admin\ReportController::class, 'exportExcel'])->name('reports.excel');

    Route::get('/penghuni', [Admin\TenantController::class, 'index'])->name('tenants.index');
    Route::post('/penghuni', [Admin\TenantController::class, 'store'])->name('tenants.store');
    Route::post('/penghuni/kontrak', [Admin\TenantController::class, 'storeTenancy'])->name('tenants.tenancy.store');
    Route::patch('/penghuni/kontrak/{tenancy}', [Admin\TenantController::class, 'endTenancy'])->name('tenants.tenancy.end');
    Route::post('/penghuni/kontrak/{tenancy}/batal', [Admin\TenantController::class, 'cancelTenancy'])->name('tenants.tenancy.cancel');
    Route::post('/penghuni/kontrak/{tenancy}/batal-ajuan', [Admin\TenantController::class, 'decideCancellation'])->name('tenants.tenancy.cancel.decide');

    Route::get('/keluhan', [Admin\TicketController::class, 'index'])->name('tickets.index');
    Route::patch('/keluhan/{ticket}', [Admin\TicketController::class, 'update'])->name('tickets.update');

    Route::get('/pengguna', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/pengguna/tambah', [Admin\UserController::class, 'create'])->name('users.create');
    Route::post('/pengguna', [Admin\UserController::class, 'store'])->name('users.store');
    Route::get('/pengguna/{user}/ubah', [Admin\UserController::class, 'edit'])->name('users.edit');
    Route::put('/pengguna/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::patch('/pengguna/{user}/peran', [Admin\UserController::class, 'updateRole'])->name('users.role');
    Route::patch('/pengguna/{user}/status', [Admin\UserController::class, 'toggleStatus'])->name('users.status');
});
