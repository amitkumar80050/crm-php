<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\ImportExportController;
use App\Http\Controllers\Api\IntegrationsController;
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\ManagerController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\RemarkController;
use App\Http\Controllers\Api\ReminderController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\SiteVisitController;
use App\Http\Controllers\Api\StageController;
use App\Http\Controllers\Api\TeamChatController;
use App\Http\Controllers\Api\TeamController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [HealthController::class, 'index']);

// Public Auth Routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::put('/reset-password/{token}', [AuthController::class, 'resetPassword']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
    Route::post('/verify-user-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/resend-user-otp', [AuthController::class, 'resendOtp']);
});

// Public Webhooks & Developer Credit
Route::post('/vapi/webhook', [IntegrationsController::class, 'vapiWebhook']);
foreach (['developer-credit', 'v1/developer-credit'] as $prefix) {
    Route::prefix($prefix)->group(function () {
        Route::get('/status', [IntegrationsController::class, 'devCreditStatus']);
        Route::post('/login', [IntegrationsController::class, 'devCreditLogin']);
        Route::get('/me', [IntegrationsController::class, 'devCreditMe']);
        Route::post('/logout', [IntegrationsController::class, 'devCreditLogout']);
    });
}

// Protected CRM API Routes (Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    // Auth Profile & Scoped Users/Teams
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/update-profile', [AuthController::class, 'updateProfile']);
        Route::put('/change-password', [AuthController::class, 'changePassword']);

        Route::get('/users', [UserController::class, 'listScoped']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::delete('/users/{id}', [UserController::class, 'destroy']);

        Route::get('/teams', [TeamController::class, 'index']);
        Route::post('/teams', [TeamController::class, 'store']);
        Route::put('/teams/{id}', [TeamController::class, 'update']);
        Route::delete('/teams/{id}', [TeamController::class, 'destroy']);
    });

    // Users
    Route::put('/users/profile', [AuthController::class, 'updateProfile']);
    Route::put('/users/{id}/restore', [UserController::class, 'restore']);
    Route::delete('/users/{id}/permanent', [UserController::class, 'forceDestroy']);
    Route::put('/users/{id}/reset-password', [UserController::class, 'resetPassword']);
    Route::put('/users/{id}/role', [UserController::class, 'assignRole']);
    Route::put('/users/{id}/permissions', [UserController::class, 'assignPermissions']);
    Route::apiResource('users', UserController::class);

    // Leads (mounted on both /leads and /Leads for legacy frontend compatibility)
    foreach (['leads', 'Leads'] as $leadPrefix) {
        Route::prefix($leadPrefix)->group(function () {
            Route::get('/', [LeadController::class, 'index']);
            Route::post('/', [LeadController::class, 'store']);
            Route::get('/my', [LeadController::class, 'myLeads']);
            Route::get('/stats', [LeadController::class, 'stats']);
            Route::post('/distribute', [LeadController::class, 'distribute']);
            Route::get('/{id}', [LeadController::class, 'show']);
            Route::put('/{id}', [LeadController::class, 'update']);
            Route::delete('/{id}', [LeadController::class, 'destroy']);
            Route::put('/{id}/reassign', [LeadController::class, 'reassign']);
            Route::patch('/{id}/stage', [LeadController::class, 'changeStage']);
            Route::post('/{id}/notes', [LeadController::class, 'addNote']);
        });
    }

    // Stages
    Route::put('/stages/Lead/{leadId}', [StageController::class, 'updateLeadStage']);
    Route::get('/stages/history/{leadId}', [StageController::class, 'history']);
    Route::apiResource('stages', StageController::class);

    // Remarks
    Route::get('/remarks/Lead/{leadId}', [RemarkController::class, 'byLead']);
    Route::apiResource('remarks', RemarkController::class);

    // Reminders
    Route::get('/reminders/Lead/{leadId}', [ReminderController::class, 'byLead']);
    Route::get('/reminders/lead/{leadId}', [ReminderController::class, 'byLead']);
    Route::put('/reminders/{id}/complete', [ReminderController::class, 'complete']);
    Route::apiResource('reminders', ReminderController::class);

    // Attendance
    Route::prefix('attendance')->group(function () {
        Route::post('/checkin', [AttendanceController::class, 'checkIn']);
        Route::post('/checkout', [AttendanceController::class, 'checkOut']);
        Route::post('/mark', [AttendanceController::class, 'mark']);
        Route::get('/my', [AttendanceController::class, 'my']);
        Route::get('/pending', [AttendanceController::class, 'pending']);
        Route::get('/team', [AttendanceController::class, 'team']);
        Route::put('/{id}/approve', [AttendanceController::class, 'approve']);
        Route::put('/{id}/reject', [AttendanceController::class, 'reject']);
        Route::put('/{id}/review', [AttendanceController::class, 'review']);
    });

    // Manager
    Route::prefix('manager')->group(function () {
        Route::get('/dashboard', [ManagerController::class, 'dashboard']);
        Route::post('/distribute', [ManagerController::class, 'distribute']);
        Route::post('/assign-visit', [ManagerController::class, 'assignVisit']);
        Route::get('/attendance', [ManagerController::class, 'attendance']);
        Route::put('/attendance/{id}', [ManagerController::class, 'updateAttendance']);
        Route::get('/logs/employees', [ActivityLogController::class, 'managedEmployees']);
        Route::get('/logs/{userId}', [ActivityLogController::class, 'employeeLogs']);
    });

    // Site Visits
    Route::prefix('site-visits')->group(function () {
        Route::get('/', [SiteVisitController::class, 'index']);
        Route::get('/my', [SiteVisitController::class, 'my']);
        Route::get('/reverse-geocode', [SiteVisitController::class, 'reverseGeocode']);
        Route::get('/{id}', [SiteVisitController::class, 'show']);
        Route::post('/{id}/complete', [SiteVisitController::class, 'complete']);
        Route::post('/{id}/not-done', [SiteVisitController::class, 'notDone']);
    });

    // Teams & Team Chat
    Route::prefix('teams')->group(function () {
        Route::get('/', [TeamController::class, 'index']);
        Route::post('/', [TeamController::class, 'store']);
        Route::get('/{teamId}', [TeamController::class, 'show']);
        Route::patch('/{teamId}', [TeamController::class, 'update']);
        Route::delete('/{teamId}', [TeamController::class, 'destroy']);
        Route::post('/{teamId}/members', [TeamController::class, 'addMember']);
        Route::delete('/{teamId}/members/{userId}', [TeamController::class, 'removeMember']);
        Route::get('/{teamId}/channels', [TeamChatController::class, 'channels']);
        Route::post('/{teamId}/channels', [TeamChatController::class, 'createChannel']);
        Route::get('/channels/{channelId}/messages', [TeamChatController::class, 'messages']);
        Route::post('/channels/{channelId}/messages', [TeamChatController::class, 'sendMessage']);
    });

    // Activity Logs
    Route::get('/logs/my', [ActivityLogController::class, 'myLogs']);
    Route::get('/admin/logs', [ActivityLogController::class, 'allLogs']);

    // Analytics
    Route::prefix('analytics')->group(function () {
        Route::get('/dashboard', [AnalyticsController::class, 'dashboard']);
        Route::get('/performance', [AnalyticsController::class, 'performance']);
        Route::get('/reminders', [AnalyticsController::class, 'reminders']);
    });

    // Notifications
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::put('/read-all', [NotificationController::class, 'markAllRead']);
        Route::put('/{id}/read', [NotificationController::class, 'markRead']);
    });

    // Import & Export
    Route::prefix('import')->group(function () {
        Route::post('/csv', [ImportExportController::class, 'uploadCsv']);
        Route::post('/excel', [ImportExportController::class, 'uploadExcel']);
        Route::get('/fields', [ImportExportController::class, 'importFields']);
        Route::get('/template/leads', [ImportExportController::class, 'importTemplate']);
        Route::get('/history', [ImportExportController::class, 'importHistory']);
        Route::get('/{id}/errors', [ImportExportController::class, 'importErrors']);
        Route::post('/select-sheet', [ImportExportController::class, 'selectSheet']);
        Route::post('/preview', [ImportExportController::class, 'importPreview']);
        Route::post('/process', [ImportExportController::class, 'importProcess']);
    });

    Route::prefix('export')->group(function () {
        Route::get('/modules', [ImportExportController::class, 'exportModules']);
        Route::post('/preview', [ImportExportController::class, 'exportPreview']);
        Route::post('/csv', [ImportExportController::class, 'exportCsv']);
        Route::post('/excel', [ImportExportController::class, 'exportExcel']);
        Route::post('/pdf', [ImportExportController::class, 'exportPdf']);
        Route::get('/history', [ImportExportController::class, 'exportHistory']);
        Route::get('/templates', [ImportExportController::class, 'exportTemplates']);
        Route::post('/templates', [ImportExportController::class, 'createExportTemplate']);
        Route::put('/templates/{id}', [ImportExportController::class, 'updateExportTemplate']);
        Route::delete('/templates/{id}', [ImportExportController::class, 'deleteExportTemplate']);
    });

    // Settings
    Route::prefix('settings')->group(function () {
        Route::get('/', [SettingsController::class, 'index']);
        Route::post('/email/test', [SettingsController::class, 'testEmail']);
        Route::post('/company/logo', [SettingsController::class, 'uploadLogo']);
        Route::post('/company/favicon', [SettingsController::class, 'uploadFavicon']);
        Route::put('/{section}', [SettingsController::class, 'updateSection']);
    });

    // Integrations (WhatsApp & Vapi)
    Route::prefix('whatsapp')->group(function () {
        Route::post('/init', [IntegrationsController::class, 'whatsappInit']);
        Route::get('/status', [IntegrationsController::class, 'whatsappStatus']);
        Route::post('/logout', [IntegrationsController::class, 'whatsappLogout']);
        Route::post('/send', [IntegrationsController::class, 'whatsappSend']);
        Route::get('/messages/{leadId}', [IntegrationsController::class, 'whatsappMessages']);
    });
    Route::post('/vapi/call/{leadId}', [IntegrationsController::class, 'vapiCall']);
});
