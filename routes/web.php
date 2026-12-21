<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

// Portada pública de BAFOLDANZ. El panel operativo sigue en /students.
Route::view('/', 'welcome', ['landing' => config('landing')]);

// Rutas para estudiantes
Route::get('/students', [StudentController::class, 'index'])->name('students.index');
Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
Route::post('/students', [StudentController::class, 'store'])->name('students.store');
Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
Route::get('/students/{student}/reactivate', [StudentController::class, 'reactivate'])->name('students.reactivate');
Route::patch('/students/{student}/toggle', [StudentController::class, 'toggle'])->name('students.toggle');

// Rutas para asistencia
Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
Route::patch('/attendance/{attendance}/correct', [AttendanceController::class, 'correct'])->name('attendance.correct');

// Detalle de ticket: se abre desde el pase de lista (no hay listado propio)
Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');

// Rutas para pagos
Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
Route::patch('/payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void');
