<?php

use App\Http\Controllers\Admin\AttendanceRecordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\SermonController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\FollowUpController;

// For now redirect / to admin/members
Route::get('/', function () {
    return redirect()->route('admin.members.index');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::post('followups/run', FollowUpController::class)
        ->name('followups.run');
    Route::get('members/search', [MemberController::class, 'search'])
        ->name('members.search');
    Route::resource('members', MemberController::class);
    Route::resource('sermons', SermonController::class);

    Route::get('attendance', [AttendanceRecordController::class, 'index'])->name('attendance.index');
    Route::post('attendance', [AttendanceRecordController::class, 'store'])->name('attendance.store');
    Route::delete('attendance/{attendanceRecord}', [AttendanceRecordController::class, 'destroy'])->name('attendance.destroy');
});

require __DIR__ . '/auth.php';
