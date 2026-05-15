<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/submit');
});

Route::get('/submit', [\App\Http\Controllers\MessageController::class, 'create'])->name('submit.create');
Route::post('/submit', [\App\Http\Controllers\MessageController::class, 'store'])->name('submit.store');

// Admin Auth
Route::get('/admin/login', [\App\Http\Controllers\AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [\App\Http\Controllers\AdminAuthController::class, 'login']);
Route::post('/admin/logout', [\App\Http\Controllers\AdminAuthController::class, 'logout'])->name('admin.logout');

// Protected Admin Panel
Route::middleware('admin.auth')->group(function () {
    Route::get('/admin', [\App\Http\Controllers\AdminController::class, 'index'])->name('admin.index');
    Route::post('/admin/messages/{message}/approve', [\App\Http\Controllers\MessageController::class, 'approve'])->name('admin.messages.approve');
    Route::post('/admin/message/{id}/reject', [\App\Http\Controllers\AdminController::class, 'reject'])->name('admin.message.reject');
    Route::post('/admin/message/{id}/delete', [\App\Http\Controllers\AdminController::class, 'markDeleted'])->name('admin.message.delete');
    Route::post('/admin/messages/clear', [\App\Http\Controllers\AdminController::class, 'clearMessages'])->name('admin.messages.clear');
    Route::post('/admin/settings', [\App\Http\Controllers\AdminController::class, 'updateSettings'])->name('admin.settings.update');
});

Route::get('/display', function () {
    $setting = \App\Models\Setting::first() ?? new \App\Models\Setting();
    $approvedMessages = \App\Models\Message::where('status', 'approved')->get();
    return view('display', compact('setting', 'approvedMessages'));
});
