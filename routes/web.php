<?php

use App\Http\Controllers\AiAgentController;
use App\Http\Controllers\LeaveDocumentController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/dashboard', function () {
    if (auth()->user()->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('staff.dashboard');
})->middleware(['auth'])->name('dashboard');

// Authenticated Common Routes
Route::middleware(['auth'])->group(function () {
    Volt::route('company-profile', 'company-profile')->name('company.profile');
    Volt::route('staff/dashboard', 'staff.dashboard')->name('staff.dashboard');
    Volt::route('staff/complaints', 'staff.complaints')->name('staff.complaints');
    Volt::route('staff/office-requests', 'staff.office-requests')->name('staff.office-requests');
    Volt::route('staff/leaves', 'staff.leaves')->name('staff.leaves');
    Route::get('staff/leaves/{leaveRequest}/document', [LeaveDocumentController::class, 'show'])->name('staff.leaves.document');
    Volt::route('staff/mcs', 'staff.mcs')->name('staff.mcs');
    Volt::route('staff/facilities', 'staff.facilities')->name('staff.facilities');
    Volt::route('staff/announcements', 'staff.announcements')->name('staff.announcements');
    Volt::route('notifications', 'notifications.index')->name('notifications.index');
    Volt::route('ai-assistant', 'ai-assistant')->name('ai.assistant');

    // AI Agent API routes
    Route::prefix('api/ai')->name('ai.')->group(function () {
        Route::get('conversations/search', [AiAgentController::class, 'search'])->name('conversations.search');
        Route::get('conversations', [AiAgentController::class, 'index'])->name('conversations.index');
        Route::post('conversations', [AiAgentController::class, 'store'])->name('conversations.store');
        Route::get('conversations/{conversation}', [AiAgentController::class, 'show'])->name('conversations.show');
        Route::put('conversations/{conversation}', [AiAgentController::class, 'update'])->name('conversations.update');
        Route::delete('conversations/{conversation}', [AiAgentController::class, 'destroy'])->name('conversations.destroy');
        Route::post('conversations/{conversation}/message', [AiAgentController::class, 'sendMessage'])->name('conversations.message');
        Route::post('conversations/{conversation}/generate-title', [AiAgentController::class, 'generateTitle'])->name('conversations.generate-title');
    });

    Route::redirect('settings', 'settings/profile');
    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/account/profile', 'settings.edit-profile')->name('settings.account.profile');
    Volt::route('settings/account/password', 'settings.change-password')->name('settings.account.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

// Admin Routes
Route::middleware(['auth', 'role:admin'])->group(function () {
    Volt::route('admin/dashboard', 'admin.dashboard')->name('admin.dashboard');
    Volt::route('admin/units', 'admin.units')->name('admin.units');
    Volt::route('admin/staff', 'admin.staff')->name('admin.staff');
    Volt::route('admin/complaints', 'admin.complaints')->name('admin.complaints');
    Volt::route('admin/office-requests', 'admin.office-requests')->name('admin.office-requests');
    Volt::route('admin/leaves-mcs', 'admin.leaves-mcs')->name('admin.leaves-mcs');
    Volt::route('admin/leave-balances', 'admin.leave-balances')->name('admin.leave-balances');
    Volt::route('admin/leave-types', 'admin.leave-types')->name('admin.leave-types');
    Volt::route('admin/facilities', 'admin.facilities')->name('admin.facilities');
    Volt::route('admin/announcements', 'admin.announcements')->name('admin.announcements');
    Volt::route('admin/reports', 'admin.reports')->name('admin.reports');
});

require __DIR__.'/auth.php';
