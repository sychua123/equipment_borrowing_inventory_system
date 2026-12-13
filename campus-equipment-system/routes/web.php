<?php

use App\Http\Controllers\EquipmentMaintenanceHistoryController;
use App\Http\Controllers\MaintenanceScheduleController;
use App\Http\Controllers\MaintenanceRecordController;
use App\Http\Controllers\DamageReportController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketReplyController;
use App\Http\Controllers\TicketStatusController;
use App\Http\Controllers\BorrowingRequestController;
use App\Http\Controllers\AdminBorrowingRequestController;
use App\Http\Controllers\FineController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\FinePaymentController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Home: Admin goes to the dashboard, everyone else to their tickets.
Route::get('/', fn() => redirect()->route(Auth::user()?->isAdmin() ? 'dashboard' : 'tickets.index'))->name('home');

// Profile pages
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('users.toggle-status');
});

// ----- Module 4: Support Ticket, Reporting, Dashboard -----
Route::middleware('auth')->group(function () {

    // Equipment image
    Route::get('/equipment/{equipment}/image', [EquipmentController::class, 'image'])->name('equipment.image');

    // Support Ticket
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/edit', [TicketController::class, 'edit'])->name('tickets.edit');
    Route::put('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
    Route::post('/tickets/bulk-status', [TicketStatusController::class, 'bulk'])->name('tickets.bulk-status');
    Route::post('/tickets/{ticket}/status', [TicketStatusController::class, 'update'])->name('tickets.status');
    Route::post('/tickets/{ticket}/replies', [TicketReplyController::class, 'store'])->name('tickets.replies.store');
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');

    // In-app notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{notification}', [NotificationController::class, 'open'])->name('notifications.open');

    // Borrowing Request Management
    Route::middleware(['auth'])->group(function () {
        Route::get('/borrowings', [BorrowingRequestController::class, 'index'])
            ->name('borrowings.index');

        Route::get('/borrowings/create', [BorrowingRequestController::class, 'create'])
            ->name('borrowings.create');

        Route::post('/borrowings', [BorrowingRequestController::class, 'store'])
            ->name('borrowings.store');

        Route::post('/borrowings/{borrowing}/cancel', [BorrowingRequestController::class, 'cancel'])
            ->name('borrowings.cancel');

        Route::post('/borrowings/{borrowing}/items/{item}/cancel',[BorrowingRequestController::class, 'cancelItem'])
            ->name('borrowings.items.cancel');

        // Module 2: Borrower Fine Management
        Route::get('/my-fines', [FineController::class, 'index'])
            ->name('fines.index');

        // Module 2: Stripe Fine Payment
        Route::post('/my-fines/{fine}/checkout', [FinePaymentController::class, 'checkout'])
            ->name('fines.checkout');
    });

    // Dashboard and reports: Admin only
    Route::middleware('admin')->group(function () {

        // Module 2: Admin Borrowing Management
        Route::get('/admin/borrowings', [AdminBorrowingRequestController::class, 'index'])
            ->name('admin.borrowings.index');

        Route::get('/admin/borrowings/{borrowing}', [AdminBorrowingRequestController::class, 'show'])
            ->name('admin.borrowings.show');

        Route::post('/admin/borrowings/{borrowing}/review', [AdminBorrowingRequestController::class, 'review'])
            ->name('admin.borrowings.review');

        Route::post('/admin/borrowings/{borrowing}/items/{item}/issue', [AdminBorrowingRequestController::class, 'issue'])
            ->name('admin.borrowings.issue');

        Route::post('/admin/borrowings/{borrowing}/items/{item}/return', [AdminBorrowingRequestController::class, 'returnItem'])
            ->name('admin.borrowings.return');
        
        Route::post('/admin/borrowings/{borrowing}/items/{item}/lost',[AdminBorrowingRequestController::class, 'markAsLost'])
            ->name('admin.borrowings.items.lost');

        // Module 1: Equipment Management
        Route::resource('equipment', EquipmentController::class)->except(['destroy']);
        Route::resource('categories', CategoryController::class)->except(['create', 'show']);
        Route::resource('locations', LocationController::class)->except(['create', 'show']);

        // Module 4: Dashboard and Reports
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/reports', fn() => redirect()->route('reports.show', 'tickets'))->name('reports.index');

        Route::get('/reports/{type}', [ReportController::class, 'show'])
            ->whereIn('type', array_keys(ReportController::REPORTS))
            ->name('reports.show');

        Route::get('/reports/{type}/export/{format}', [ReportController::class, 'export'])
            ->whereIn('type', array_keys(ReportController::REPORTS))
            ->whereIn('format', ['csv', 'pdf'])
            ->name('reports.export');

        // Module 3: Damage Report Management
        Route::resource('damage-reports', DamageReportController::class)
            ->only(['index', 'create', 'store', 'show']);

            Route::post(
            '/damage-reports/{damageReport}/evidence',
            [DamageReportController::class, 'uploadEvidence']
        )->name('damage-reports.upload-evidence');

        // Module 3: Maintenance Record Management
        Route::resource('maintenance-records', MaintenanceRecordController::class)
            ->only(['index', 'create', 'store', 'show']);

        Route::post(
            '/maintenance-records/{maintenanceRecord}/start',
            [MaintenanceRecordController::class, 'start']
        )->name('maintenance-records.start');

        Route::post(
            '/maintenance-records/{maintenanceRecord}/complete',
            [MaintenanceRecordController::class, 'complete']
        )->name('maintenance-records.complete');

        // Retry Module 1 equipment status synchronization
        Route::post(
            '/maintenance-records/{maintenanceRecord}/retry-sync',
            [MaintenanceRecordController::class, 'retrySync']
        )->name('maintenance-records.retry-sync');

        // Retry Module 2 damage fine synchronization
        Route::post(
            '/maintenance-records/{maintenanceRecord}/retry-damage-fine-sync',
            [MaintenanceRecordController::class, 'retryDamageFineSync']
        )->name('maintenance-records.retry-damage-fine-sync');

        // Module 3: Maintenance Schedule Management
        Route::get(
            '/maintenance-schedules/upcoming',
            [MaintenanceScheduleController::class, 'upcoming']
        )->name('maintenance-schedules.upcoming');

        Route::resource('maintenance-schedules', MaintenanceScheduleController::class)
            ->except(['destroy']);

        Route::patch(
            '/maintenance-schedules/{maintenanceSchedule}/status',
            [MaintenanceScheduleController::class, 'updateStatus']
        )->name('maintenance-schedules.status');

        // Module 3: Equipment Maintenance History
        Route::get(
            '/equipment/{equipment}/maintenance-history',
            [EquipmentMaintenanceHistoryController::class, 'show']
        )->name('equipment.maintenance-history');
    });
});

// Login, register, password reset and logout
require __DIR__ . '/auth.php';
