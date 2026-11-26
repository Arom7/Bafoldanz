<?php

use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

// Durante F2a el inicio operativo es el listado de alumnos.
Route::redirect('/', '/students');

Route::get('/students', [StudentController::class, 'index'])->name('students.index');
Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
Route::post('/students', [StudentController::class, 'store'])->name('students.store');
Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
Route::get('/students/{student}/reactivate', [StudentController::class, 'reactivate'])->name('students.reactivate');
Route::patch('/students/{student}/toggle', [StudentController::class, 'toggle'])->name('students.toggle');
