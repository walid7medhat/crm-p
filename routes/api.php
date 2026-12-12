<?php

use App\Helpers\ApiResponse;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LiveWatchClientController;
use App\Http\Controllers\Api\Admin\LiveWatchController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MyDayController;
use App\Http\Controllers\Api\SalesActionCenterController;
use App\Http\Controllers\Api\LeadMatchController;
use App\Http\Controllers\Api\SmartSearchController;
use App\Http\Controllers\Api\UserAnimationController;
use App\Http\Controllers\Api\StageController;
use App\Http\Controllers\Api\Marketing\BoardController as MarketingBoardController;
use App\Http\Controllers\Api\Marketing\TaskController as MarketingTaskController;
use App\Http\Controllers\Api\Marketing\TaskLinkController as MarketingTaskLinkController;
use App\Http\Controllers\Api\Marketing\TaskCommentController as MarketingTaskCommentController;
use App\Http\Controllers\Api\Marketing\CalendarController as MarketingCalendarController;
use App\Http\Controllers\Api\Marketing\StageController as MarketingStageController;
use App\Http\Controllers\Api\Marketing\AnalyticsController as MarketingAnalyticsController;
use App\Http\Controllers\Api\Marketing\ReportController as MarketingReportController;
use App\Http\Controllers\Api\Marketing\BookingController as MarketingBookingController;
use App\Http\Controllers\Api\Marketing\MyBookingController as MarketingMyBookingController;
use App\Http\Controllers\Api\Marketing\TrackingSheetController as MarketingTrackingSheetController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserRoleController;
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\OwnerPulseController;
use App\Http\Controllers\Api\Listing\AreaController;
use App\Http\Controllers\Api\Listing\PropertyTypeController;
use App\Http\Controllers\Api\Listing\OwnerController;
use App\Http\Controllers\Api\Listing\DeveloperController;
use App\Http\Controllers\Api\Listing\ListingController;
use App\Http\Controllers\Api\Listing\ListingAccessRequestController;
use App\Http\Controllers\Api\Listing\UnitViewController;
use App\Http\Controllers\Api\Listing\LayoutTypeController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\BackgroundController;
use App\Http\Controllers\Api\SystemCampaignController;
use App\Http\Controllers\Api\DailyMotivationController;
use App\Http\Controllers\Api\NextActionTourController;
use App\Http\Controllers\Api\TeamController;
use App\Http\Controllers\Api\Listing\FeatureController;
use App\Http\Controllers\Api\UserInvitationController;
use App\Http\Controllers\Api\Listing\ListingCommentController;
use App\Http\Controllers\Api\Listing\ProjectController;
use App\Http\Controllers\Api\Listing\HotDealApprovalController;
use Illuminate\Http\Request;
use App\Models\User;
use App\Notifications\ListingAccessRequestNotification;
use App\Http\Controllers\Api\SourceController;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\Api\LeadActivityController;
use App\Http\Controllers\Api\IntegrationController;
use App\Http\Controllers\Api\Deal\DealController;
use App\Http\Controllers\Api\Deal\LeadConversionController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AttendanceCheckinController;
use App\Http\Controllers\Api\DocumentExpirySettingsController;
use App\Http\Controllers\Api\SuggestionController;
use App\Http\Controllers\Api\TranslationController;
use App\Http\Controllers\Api\Deal\DealActivityController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\KanbanSettingsController;
use App\Http\Controllers\Api\LeadScoringSettingController;
use App\Http\Controllers\Api\LeadAssignmentController;
use App\Http\Controllers\Api\PushSubscriptionController;
use App\Http\Controllers\Api\InvestmentController;
use App\Http\Controllers\Api\CityInvestmentSettingsController;
use App\Http\Controllers\Api\AbuDhabiBenchmarkController;
use App\Http\Controllers\Api\AdminEmailController;
use App\Http\Controllers\Api\AgentPerformanceReportController;
use App\Http\Controllers\Api\OwnerFinancialReportController;
use App\Http\Controllers\Api\AltCRMLeadController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\LeadImportController;
use App\Http\Controllers\Api\Bitrix24SyncController;
use App\Http\Controllers\Api\Bitrix24WebhookController;
use App\Http\Controllers\Api\PropertyFinderWebhookController;
use App\Http\Controllers\Api\SalesIntelligence\SalesIntelligenceController;
use App\Http\Controllers\Api\AiSalesIntelligence\AiSalesIntelligenceController;
use App\Http\Controllers\Api\Mobile\MobileKanbanController;
use App\Http\Controllers\Api\Mobile\MobileLeadMoveController;
use App\Http\Controllers\Api\Employee\EmployeeController;
use App\Http\Controllers\Api\Employee\DesignationController;
use App\Http\Controllers\Api\Employee\DepartmentController;
use App\Http\Controllers\Api\Employee\CompanyBranchController;
use App\Http\Controllers\Api\Employee\EmployeeExcelImportController;
use App\Http\Controllers\Api\Employee\DocumentRequestController;
use App\Http\Controllers\Api\Employee\AssetController;
use App\Http\Controllers\Api\Employee\AssetRequestController;
use App\Http\Controllers\Api\Employee\LeaveController;
use App\Http\Controllers\Api\Employee\AnnouncementController;
use App\Http\Controllers\Api\Employee\RecruitmentController;
use App\Http\Controllers\Api\Employee\EvaluationSettingController;
use App\Http\Controllers\Api\Employee\EvaluationSectionController;
use App\Http\Controllers\Api\Employee\EvaluationQuestionController;
use App\Http\Controllers\Api\Employee\EvaluationController;
use App\Http\Controllers\Api\Listing\DealCostSettingController;
use App\Http\Controllers\Api\Listing\InternalUpdateController;
use App\Http\Controllers\Api\Employee\EmployeeAttendanceController;
use App\Http\Controllers\Api\LeadMergeController;
use App\Services\LeadPoolAssignmentService;

/* Test account-activated email – actually sends to walidmedhat.uae@gmail.com (requires SMTP in .env) */
Route::get('/test-account-activated-email', function () {
    $to = 'walidmedhat.uae@gmail.com';
    try {
        $mailable = new App\Mail\AccountActivatedMail($to, 'Walid');
        Mail::to($to)->send($mailable);
        return response()->json([
            'success' => true,
            'message' => 'Email sent to ' . $to . '. Check inbox and spam.',
            'mail_driver' => config('mail.default'),
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
            'mail_driver' => config('mail.default'),
            'hint' => config('mail.default') === 'log' ? 'Emails are only written to storage/logs. Set MAIL_MAILER=smtp in .env and configure SMTP to send to real inbox.' : 'Check .env MAIL_* settings and credentials.',
        ], 500);
    }
})->middleware('brand.block_luxvant_public');

/* Save account-activated email HTML to file so you can open it in browser.
   Blocked on Luxvant host only — OIA behavior unchanged. */
Route::get('/save-account-activated-email-html', function () {
    $html = view('emails.account-activated', ['userName' => 'Walid'])->render();
    $path = storage_path('app/account-activated-email-preview.html');
    file_put_contents($path, $html);
    return response()->json([
        'message' => 'Email HTML saved. Open this file in your browser:',
        'file_path' => $path,
        'open_url' => 'file://' . $path,
    ]);
})->middleware('brand.block_luxvant_public');

Route::get('brand', [BrandController::class, 'show']);

// Global maintenance — status is public (SPA poll / login page); manage is super_admin only.
Route::get('maintenance/status', [\App\Http\Controllers\Api\MaintenanceController::class, 'status']);
Route::middleware(['jwt.auth', 'role:super_admin'])->prefix('maintenance')->group(function () {
    Route::get('/users', [\App\Http\Controllers\Api\MaintenanceController::class, 'users']);
    Route::get('/', [\App\Http\Controllers\Api\MaintenanceController::class, 'show']);
    Route::put('/', [\App\Http\Controllers\Api\MaintenanceController::class, 'update']);
});

// Accountant page: won-deal commissions + debit/credit ledger (super_admin, or the view-accountant-page permission).
Route::middleware(['jwt.auth', 'role_or_permission:super_admin|view-accountant-page'])->prefix('accounting')->group(function () {
    Route::get('/options', [\App\Http\Controllers\Api\Accounting\AccountingController::class, 'options']);
    Route::get('/deals', [\App\Http\Controllers\Api\Accounting\AccountingController::class, 'deals']);
    Route::get('/deals/export', [\App\Http\Controllers\Api\Accounting\AccountingController::class, 'export']);
    Route::get('/deals/{deal}', [\App\Http\Controllers\Api\Accounting\AccountingController::class, 'deal'])->whereNumber('deal');
    Route::get('/entries', [\App\Http\Controllers\Api\Accounting\AccountingController::class, 'entries']);
    Route::get('/entries/export', [\App\Http\Controllers\Api\Accounting\AccountingController::class, 'exportEntries']);
    Route::get('/agents/{user}/export', [\App\Http\Controllers\Api\Accounting\AccountingController::class, 'exportAgent'])->whereNumber('user');
    Route::post('/entries', [\App\Http\Controllers\Api\Accounting\AccountingController::class, 'store']);
    Route::put('/entries/{entry}', [\App\Http\Controllers\Api\Accounting\AccountingController::class, 'update'])->whereNumber('entry');
    Route::delete('/entries/{entry}', [\App\Http\Controllers\Api\Accounting\AccountingController::class, 'destroy'])->whereNumber('entry');
    Route::post('/entries/{entry}/restore', [\App\Http\Controllers\Api\Accounting\AccountingController::class, 'restore'])->whereNumber('entry');
    Route::get('/agents/{user}', [\App\Http\Controllers\Api\Accounting\AccountingController::class, 'agent'])->whereNumber('user');
});

// Lead Pool "Broker" flag — words / email domains list (super_admin), manual mark (admins).
Route::middleware(['jwt.auth', 'role:super_admin'])->prefix('broker-keywords')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\BrokerLeadController::class, 'keywords']);
    Route::post('/', [\App\Http\Controllers\Api\BrokerLeadController::class, 'storeKeyword']);
    Route::delete('/{keyword}', [\App\Http\Controllers\Api\BrokerLeadController::class, 'destroyKeyword'])->whereNumber('keyword');
});
// super_admin / admin / view-broker-leads permission — checked in the controller.
Route::middleware(['jwt.auth'])
    ->patch('leads/{lead}/broker', [\App\Http\Controllers\Api\BrokerLeadController::class, 'setLeadFlag'])
    ->whereNumber('lead');

// UAE National Day — any signed-in user can read the render state.
// Start, stop, preview, and settings are super_admin on the server.
Route::middleware(['jwt.auth'])->get(
    'celebrations/uae-national-day/status',
    [\App\Http\Controllers\Api\UaeNationalDayController::class, 'status']
);
Route::middleware(['jwt.auth', 'owner.pulse'])->prefix('owner-pulse')->group(function () {
    Route::get('/pending', [OwnerPulseController::class, 'pending']);
    Route::get('/events', [OwnerPulseController::class, 'events']);
    Route::get('/leads/{lead}/comments', [OwnerPulseController::class, 'comments']);
    Route::get('/leads/{lead}', [OwnerPulseController::class, 'lead']);
    Route::post('/acknowledge', [OwnerPulseController::class, 'acknowledge']);
    Route::get('/', [OwnerPulseController::class, 'show']);
});

Route::middleware(['jwt.auth', 'role:super_admin'])->prefix('celebrations/uae-national-day')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\UaeNationalDayController::class, 'show']);
    Route::put('/settings', [\App\Http\Controllers\Api\UaeNationalDayController::class, 'update']);
    Route::post('/start', [\App\Http\Controllers\Api\UaeNationalDayController::class, 'start']);
    Route::post('/stop', [\App\Http\Controllers\Api\UaeNationalDayController::class, 'stop']);
    Route::post('/preview', [\App\Http\Controllers\Api\UaeNationalDayController::class, 'preview']);
    Route::delete('/preview', [\App\Http\Controllers\Api\UaeNationalDayController::class, 'endPreview']);
});

Route::post('auth/register', [AuthController::class, 'register'])
        ->middleware('throttle:auth-login');
    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:auth-login');
    // Real-time Bitrix24 events (outbound webhooks). Public + token-verified inside.
    Route::post('/bitrix24/webhook', [Bitrix24WebhookController::class, 'handle'])
        ->middleware('throttle:600,1');
    // Property Finder Enterprise lead events. Public + HMAC (X-Signature) verified inside.
    Route::post('/propertyfinder/webhook', [PropertyFinderWebhookController::class, 'handle'])
        ->middleware('throttle:600,1');
        // ,'block.bots'
Route::middleware(['throttle:300,1'])->group(function () {

// Private / sensitive company files:
// - signed: server issued URL (disk/path/resource/resource_id bound)
// - jwt.auth: current user; record ACL re-checked (signature ≠ permission)
Route::get('/company-files/serve', [\App\Http\Controllers\Api\CompanyFileController::class, 'serve'])
    ->middleware(['signed', 'jwt.auth', 'throttle:120,1'])
    ->name('company-files.serve');

Route::middleware(['jwt.auth'])->prefix('settings')->group(function () {
    Route::get('/deal-costs', [DealCostSettingController::class, 'index']);
    Route::get('/deal-costs/{key}', [DealCostSettingController::class, 'show']);
    Route::put('/deal-costs', [DealCostSettingController::class, 'updateMultiple']);
    Route::put('/deal-costs/{key}', [DealCostSettingController::class, 'update']);
});

Route::get('/webhook/facebook', [IntegrationController::class, 'verifyWebhook']);
Route::post('/webhook/facebook', [IntegrationController::class, 'handleWebhook']);
Route::post('/website-lead', [IntegrationController::class, 'store_website']);
Route::post('/website-lead/wordpress', [IntegrationController::class, 'store_wordpress']);
// Meta pull — OIA ops tool; blocked on Luxvant host only.
Route::get('/get-from-meta-in-day/{id}',[IntegrationController::class,'get_from_date'])
    ->middleware('brand.block_luxvant_public');
Route::prefix('auth')->group(function () {

    Route::post('forgot-password', [PasswordResetController::class, 'forgotPassword'])
        ->middleware('throttle:auth-forgot-password');
    Route::post('reset-password', [PasswordResetController::class, 'resetPassword'])
        ->middleware('throttle:auth-forgot-password');
    // Sign-up supervisor list — required by OIA public register; blocked on Luxvant only.
    Route::get('users/role/{role}', [UserController::class, 'getByRole'])
        ->middleware('brand.block_luxvant_public');

    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:auth-forgot-password');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:auth-forgot-password');
    Route::middleware(['jwt.auth'])->group(function () {
        Route::post('location', [AuthController::class, 'updateLocation'])->middleware('throttle:location-tracking');
        Route::get('location-settings', [AuthController::class, 'locationSettings']);
        Route::post('logout', [AuthController::class,'logout']);

        // Live Watch client heartbeat / navigation (auth required; server no-ops unless monitored).
        Route::get('live-watch/client-config', [LiveWatchClientController::class, 'clientConfig']);
        Route::post('live-watch/heartbeat', [LiveWatchClientController::class, 'heartbeat'])
            ->middleware(['throttle:live-watch-heartbeat', 'foreign.access.probe']);
        Route::post('live-watch/leave', [LiveWatchClientController::class, 'leave'])
            ->middleware('throttle:live-watch-heartbeat');
        Route::post('live-watch/navigation', [LiveWatchClientController::class, 'navigation'])
            ->middleware('throttle:live-watch-navigation');
        Route::get('notifications',[AuthController::class,'notifications']);
        Route::post('notifications/read-all', [AuthController::class, 'markAllNotificationsAsRead']);
        Route::any('notifications/{id}/read', [AuthController::class, 'markNotificationAsRead']);
        Route::delete('notifications/{id}', [AuthController::class, 'deleteNotification']);
        Route::get('birthdays/today', [AuthController::class, 'todaysBirthdays']);
     });
});
Route::prefix('recruitment')->group(function () {
    Route::get('/jobs', [RecruitmentController::class, 'getPublicJobs']);
    Route::get('/jobs/{id}', [RecruitmentController::class, 'getPublicJob']);
    Route::post('/jobs/{jobId}/apply', [RecruitmentController::class, 'apply']);
});

Route::prefix('settings')->middleware(['jwt.auth'])->group(function () {
  Route::get('/kanban', [KanbanSettingsController::class, 'getSettings']);
    Route::post('/kanban/card-fields', [KanbanSettingsController::class, 'updateCardFields']);
    Route::post('/kanban/revert-hours', [KanbanSettingsController::class, 'updateRevertHours']);
 
});

Route::middleware(['jwt.auth'])->group(function () {
    Route::get('/scoring-settings', [LeadScoringSettingController::class, 'show']);
    Route::post('/scoring-settings', [LeadScoringSettingController::class, 'store']);
    Route::post('/scoring/test', [LeadScoringSettingController::class, 'test']);

    Route::get('/lead-assignment/settings', [LeadAssignmentController::class, 'show']);
    Route::get('/lead-assignment/stats', [LeadAssignmentController::class, 'stats']);
    Route::get('/lead-assignment/insights', [LeadAssignmentController::class, 'insights']);
    Route::put('/lead-assignment/settings', [LeadAssignmentController::class, 'update']);
    Route::get('/lead-assignment/queue', [LeadAssignmentController::class, 'queue']);
    Route::get('/lead-assignment/eligible-sales', [LeadAssignmentController::class, 'eligibleSales']);
    Route::get('/lead-assignment/logs', [LeadAssignmentController::class, 'logs']);
    Route::post('/lead-assignment/run', [LeadAssignmentController::class, 'runNow']);
    Route::post('/lead-assignment/reassign', [LeadAssignmentController::class, 'reassign']);
    Route::post('/lead-assignment/simulate', [LeadAssignmentController::class, 'simulate']);
    Route::post('/lead-assignment/override', [LeadAssignmentController::class, 'override']);
    Route::post('/lead-assignment/revert-stage', [LeadAssignmentController::class, 'revertStageAssignments']);
    Route::get('/city-settings', [CityInvestmentSettingsController::class, 'index']);
    Route::get('/city-settings/{city}', [CityInvestmentSettingsController::class, 'show']);
    Route::post('/city-settings/update', [CityInvestmentSettingsController::class, 'update']);
    Route::get('/abu-dhabi/benchmarks', [AbuDhabiBenchmarkController::class, 'index']);

    Route::prefix('investments')->group(function () {
        Route::post('/calculate', [InvestmentController::class, 'calculate']);
        Route::get('/', [InvestmentController::class, 'index']);
        Route::post('/', [InvestmentController::class, 'store']);
        Route::post('/compare', [InvestmentController::class, 'compare']);
        Route::get('/{investment}', [InvestmentController::class, 'show']);
        Route::get('/{investment}/scenarios', [InvestmentController::class, 'scenarios']);
        Route::post('/{investment}/scenarios', [InvestmentController::class, 'storeScenarioVersion']);
        Route::get('/{investment}/pdf', [InvestmentController::class, 'pdf']);
    });
});
Route::prefix('stages')->middleware(['jwt.auth'])->group(function () {
    Route::get('/', [StageController::class, 'index']);
    Route::post('/', [StageController::class, 'store']);
    Route::get('/{stage}', [StageController::class, 'show']);
    Route::put('/{stage}', [StageController::class, 'update']);
    Route::delete('/{stage}', [StageController::class, 'destroy']);
    Route::post('/reorder', [StageController::class, 'reorder']);
    Route::get('/kanban/stages-with-leads', [StageController::class, 'getStagesWithLeads'])->middleware(['log.usage', 'throttle:kanban-board']);
    Route::get('/kanban/lead-analytics', [StageController::class, 'getLeadAnalytics']);
    Route::get('/kanban/stage-counts', [StageController::class, 'getStageCounts'])->middleware('log.usage');
    Route::get('/kanban/leads-by-stage/{stage}', [StageController::class, 'getLeadsByStage']);
    Route::get('/kanban/stage/{stage}/more-leads', [StageController::class, 'getMoreStageLeads']);
    Route::get('/visibility/settings', [StageController::class, 'getStageVisibilitySettings']);
    Route::post('/visibility/settings', [StageController::class, 'updateStageVisibility']);
});
Route::prefix('company-branches')->middleware(['jwt.auth'])->group(function () {
    Route::get('/', [CompanyBranchController::class, 'index']);
    Route::post('/', [CompanyBranchController::class, 'store']);
    Route::get('/{id}', [CompanyBranchController::class, 'show']);
    Route::put('/{id}', [CompanyBranchController::class, 'update']);
    Route::delete('/{id}', [CompanyBranchController::class, 'destroy']);
    
    // Extra routes
    Route::get('/{id}/employees', [CompanyBranchController::class, 'getEmployees']);
    Route::patch('/{id}/toggle-status', [CompanyBranchController::class, 'toggleStatus']);
    Route::post('/bulk-delete', [CompanyBranchController::class, 'bulkDelete']);
    Route::get('/cities/list', [CompanyBranchController::class, 'getCities']);
    Route::get('/statistics/summary', [CompanyBranchController::class, 'getStatistics']);
});
// Document Types CRUD
Route::middleware(['jwt.auth'])->prefix('document-types')->group(function () {
    Route::get('/', [DocumentRequestController::class, 'getDocumentTypes']);
    Route::post('/', [DocumentRequestController::class, 'storeDocumentType']);
    Route::put('/{id}', [DocumentRequestController::class, 'updateDocumentType']);
    Route::delete('/{id}', [DocumentRequestController::class, 'destroyDocumentType']);
});
// Asset Types CRUD
Route::prefix('asset-types')->middleware(['jwt.auth'])->group(function () {
    Route::get('/', [AssetController::class, 'getAssetTypes']);
    Route::post('/', [AssetController::class, 'storeAssetType']);
    Route::put('/{id}', [AssetController::class, 'updateAssetType']);
    Route::delete('/{id}', [AssetController::class, 'destroyAssetType']);
});

// Assets Management
Route::prefix('assets')->middleware(['jwt.auth'])->group(function () {
    Route::get('/get/statistics', [AssetController::class, 'statistics']);
    Route::get('/assignable-users', [AssetController::class, 'assignableUsers']);
    Route::get('/', [AssetController::class, 'index']);
    Route::post('/store/new', [AssetController::class, 'store']);
    Route::get('/{id}', [AssetController::class, 'show']);
    Route::put('/{id}', [AssetController::class, 'update']);
    Route::delete('/{id}', [AssetController::class, 'destroy']);
    
    // Assignment
    Route::post('/{id}/assign', [AssetController::class, 'assignAsset']);
    Route::post('/{id}/return', [AssetController::class, 'returnAsset']);
    Route::post('/{id}/transfer', [AssetController::class, 'transferAsset']);
    Route::post('/{id}/maintenance', [AssetController::class, 'markMaintenance']);
    Route::get('/{id}/history', [AssetController::class, 'getAssetHistory']);
    Route::put('/{id}/assignment', [AssetController::class, 'updateAssignment']);
    
    // Employee Assets
    Route::get('/employee/{userId}/assets', [AssetController::class, 'getEmployeeAssets']);
});

Route::prefix('asset-requests')->middleware(['jwt.auth'])->group(function () {
    Route::get('/', [AssetRequestController::class, 'index']);
    Route::post('/', [AssetRequestController::class, 'store']);
    Route::get('/{id}', [AssetRequestController::class, 'show']);
    Route::put('/{id}', [AssetRequestController::class, 'update']);
    Route::delete('/{id}', [AssetRequestController::class, 'destroy']);
    Route::post('/{id}/approve', [AssetRequestController::class, 'approve']);
    Route::post('/{id}/reject', [AssetRequestController::class, 'reject']);
});

// ==================== Leave Management Routes ====================
Route::middleware(['jwt.auth'])->prefix('leaves')->group(function () {

    // Leave Types CRUD (Admin/HR only)
    Route::prefix('types')->group(function () {
        Route::get('/', [LeaveController::class, 'getLeaveTypes']);
        Route::post('/', [LeaveController::class, 'storeLeaveType']);
        Route::put('/{id}', [LeaveController::class, 'updateLeaveType']);
        Route::delete('/{id}', [LeaveController::class, 'destroyLeaveType']);
    });

    // Leave Balance
    Route::get('/my-balance', [LeaveController::class, 'getMyBalance']);
    Route::get('/balance/{userId}', [LeaveController::class, 'getEmployeeBalance'])
        ->middleware('permission:view-employee-balance');
    Route::put('/balance/{userId}/{leaveTypeId}', [LeaveController::class, 'updateEmployeeBalance']);

    // Leave Requests
    Route::get('/statistics', [LeaveController::class, 'statistics']);
    Route::get('/', [LeaveController::class, 'index']);
    Route::post('/', [LeaveController::class, 'store']);
    Route::get('/{id}', [LeaveController::class, 'show']);
    Route::put('/{id}', [LeaveController::class, 'update']);
    Route::delete('/{id}', [LeaveController::class, 'cancel']);

    // Approve/Reject by Parent (Team Lead)
    Route::post('/{id}/approve-parent', [LeaveController::class, 'approveByParent']);
    Route::post('/{id}/reject-parent', [LeaveController::class, 'rejectByParent']);

    // Approve/Reject by HR
    Route::post('/{id}/approve-hr', [LeaveController::class, 'approveByHr']);
    Route::post('/{id}/reject-hr', [LeaveController::class, 'rejectByHr']);
});
Route::middleware(['jwt.auth'])->prefix('announcements')->group(function () {
    
    // Statistics & Reports (HR/Admin only)
    Route::get('/statistics', [AnnouncementController::class, 'statistics'])
        ->middleware('permission:announcements-list');
    
    // User-specific routes (employees)
    Route::get('/active', [AnnouncementController::class, 'getActiveAnnouncements']);
    Route::get('/unread', [AnnouncementController::class, 'getUnreadAnnouncements']);
    Route::post('/mark-all-read', [AnnouncementController::class, 'markAllAsRead']);
    
    // Standard CRUD routes
    Route::get('/', [AnnouncementController::class, 'index']);
    Route::post('/', [AnnouncementController::class, 'store'])
        ->middleware('permission:announcements-create');
    Route::get('/{id}', [AnnouncementController::class, 'show']);
    Route::put('/{id}', [AnnouncementController::class, 'update'])
        ->middleware('permission:announcements-edit');
    Route::delete('/{id}', [AnnouncementController::class, 'destroy'])
        ->middleware('permission:announcements-delete');
});
Route::middleware(['jwt.auth'])->prefix('evaluations')->group(function () {
    Route::get('/', [EvaluationController::class, 'index']);
    Route::get('/settings', [EvaluationSettingController::class, 'show']);
    Route::put('/settings', [EvaluationSettingController::class, 'update']);

    Route::apiResource('sections', EvaluationSectionController::class);
    Route::get('/sections/{sectionId}/questions', [EvaluationQuestionController::class, 'index']);
    Route::post('/sections/{sectionId}/questions', [EvaluationQuestionController::class, 'store']);
    Route::put('/questions/{id}', [EvaluationQuestionController::class, 'update']);
    Route::delete('/questions/{id}', [EvaluationQuestionController::class, 'destroy']);

    Route::get('/pending-for-me', [EvaluationController::class, 'pendingForMe']);
    Route::get('/for-user/{userId}', [EvaluationController::class, 'forUser']);
    Route::get('/{id}', [EvaluationController::class, 'show']);
    Route::post('/{id}/submit', [EvaluationController::class, 'submit']);
});
// Document Requests
Route::middleware(['jwt.auth'])->prefix('document-requests')->group(function () {
    Route::get('/statistics', [DocumentRequestController::class, 'statistics']);
    Route::get('/', [DocumentRequestController::class, 'index']);
    Route::get('/{id}', [DocumentRequestController::class, 'show']);
    Route::post('/store/new', [DocumentRequestController::class, 'store']);
    Route::put('/{id}', [DocumentRequestController::class, 'update']);  
    Route::delete('/{id}', [DocumentRequestController::class, 'destroy']);
    Route::post('/{id}/approve', [DocumentRequestController::class, 'approve']);
    Route::post('/{id}/reject', [DocumentRequestController::class, 'reject']);
});
  Route::prefix('designations')->middleware(['jwt.auth'])->group(function () {
        Route::get('/', [DesignationController::class, 'index']);           
        Route::post('/', [DesignationController::class, 'store']);          
        Route::get('/{id}', [DesignationController::class, 'show']);        
        Route::put('/{id}', [DesignationController::class, 'update']);      
        Route::delete('/{id}', [DesignationController::class, 'destroy']);  
        
        // Extra routes
        Route::get('/{id}/employees', [DesignationController::class, 'getEmployees']);  
        Route::patch('/{id}/toggle-status', [DesignationController::class, 'toggleStatus']); 
        Route::post('/bulk-delete', [DesignationController::class, 'bulkDelete']);  
    });

      Route::prefix('departments')->middleware(['jwt.auth'])->group(function () {
        Route::get('/', [DepartmentController::class, 'index']);           
        Route::post('/', [DepartmentController::class, 'store']);          
        Route::get('/{id}', [DepartmentController::class, 'show']);        
        Route::put('/{id}', [DepartmentController::class, 'update']);      
        Route::delete('/{id}', [DepartmentController::class, 'destroy']);  
        
        // Extra routes
        Route::get('/{id}/employees', [DepartmentController::class, 'getEmployees']);  
        Route::patch('/{id}/toggle-status', [DepartmentController::class, 'toggleStatus']); 
        Route::post('/bulk-delete', [DepartmentController::class, 'bulkDelete']);  
    });
    // ==================== Recruitment Routes ====================


Route::middleware(['jwt.auth'])->prefix('recruitment/admin')->group(function () {
    // Jobs
    Route::get('/jobs', [RecruitmentController::class, 'getJobs']);
    Route::get('/jobs/{id}', [RecruitmentController::class, 'getJob']);
    Route::post('/jobs', [RecruitmentController::class, 'storeJob']);
    Route::put('/jobs/{id}', [RecruitmentController::class, 'updateJob']);
    Route::delete('/jobs/{id}', [RecruitmentController::class, 'deleteJob']);
    
    // Applicants
    Route::get('/applicants', [RecruitmentController::class, 'getApplicants']);
    Route::get('/applicants/{id}', [RecruitmentController::class, 'getApplicant']);
    Route::put('/applicants/{id}/status', [RecruitmentController::class, 'updateApplicantStatus']);
    
    // Interviews
    Route::get('/interviews', [RecruitmentController::class, 'getInterviews']);
    Route::post('/interviews', [RecruitmentController::class, 'scheduleInterview']);
    Route::put('/interviews/{id}', [RecruitmentController::class, 'updateInterview']);
    Route::delete('/interviews/{id}', [RecruitmentController::class, 'deleteInterview']);
    
    // Statistics
    Route::get('/statistics', [RecruitmentController::class, 'statistics']);
});
    // ========== EMPLOYEE ROUTES ==========
    Route::prefix('employees')->group(function () {
        Route::get('/', [EmployeeController::class, 'index']);                    
        Route::post('/', [EmployeeController::class, 'store']);                   
        Route::get('/statistics', [EmployeeController::class, 'getStatistics']);  
        Route::get('/{id}', [EmployeeController::class, 'show']);                 
        Route::put('/{id}', [EmployeeController::class, 'update']);               
        Route::delete('/{id}', [EmployeeController::class, 'destroy']);           
        
        // Document routes
        Route::get('/{id}/documents', [EmployeeController::class, 'getDocuments']);           
        Route::delete('/documents/{documentId}', [EmployeeController::class, 'deleteDocument']); 
    });
    Route::post('/admin/employees/import-excel', [EmployeeExcelImportController::class, 'import'])
        ->middleware(['jwt.auth']);

Route::get('/teams-with-leads', [StageController::class, 'getTeamsWithLeads'])->middleware('jwt.auth');

Route::middleware(['jwt.auth', 'role:super_admin|admin'])->group(function () {
    Route::get('/system-overview/access', function () {
        return response()->json([
            'success' => true,
            'message' => 'System overview access granted',
            'data' => [
                'access' => true,
                'timestamp' => now()->toIso8601String(),
            ],
        ]);
    });
});
// WhatsApp qualification webhook — required by OIA AltCRM; blocked on Luxvant host only.
Route::post('/altcrm/update-more-info', [AltCRMLeadController::class, 'updateWhatsappQualification'])
    ->middleware('brand.block_luxvant_public')
    ->name('altcrm.update.more.info');
Route::middleware('jwt.auth')->group(function () {
    Route::prefix('sales-intelligence')->group(function () {
        Route::get('/overview', [SalesIntelligenceController::class, 'overview']);
        Route::get('/settings', [SalesIntelligenceController::class, 'settings']);
        Route::put('/settings', [SalesIntelligenceController::class, 'updateSettings']);
        Route::get('/scoring-rules', [SalesIntelligenceController::class, 'scoringRules']);
        Route::put('/scoring-rules', [SalesIntelligenceController::class, 'updateScoringRules']);
        Route::get('/agents', [SalesIntelligenceController::class, 'agents']);
        Route::post('/recalculate', [SalesIntelligenceController::class, 'recalculate']);
        Route::post('/preview-score', [SalesIntelligenceController::class, 'previewScore']);
        Route::post('/distribute', [SalesIntelligenceController::class, 'distribute']);
        Route::get('/distribution-logs', [SalesIntelligenceController::class, 'distributionLogs']);
        Route::post('/ai/suggest', [SalesIntelligenceController::class, 'aiSuggest']);
    });

    Route::prefix('ai-sales-intelligence')->group(function () {
        Route::get('/dashboard', [AiSalesIntelligenceController::class, 'dashboard']);
        Route::get('/status', [AiSalesIntelligenceController::class, 'status']);
        Route::get('/agents', [AiSalesIntelligenceController::class, 'agents']);
        Route::get('/agents/options', [AiSalesIntelligenceController::class, 'agentOptions']);
        Route::get('/agents/{user}', [AiSalesIntelligenceController::class, 'show']);
        Route::get('/agents/{user}/neglect', [AiSalesIntelligenceController::class, 'neglect']);
        Route::get('/agents/{user}/drilldown', [AiSalesIntelligenceController::class, 'drilldown']);
        Route::get('/alerts', [AiSalesIntelligenceController::class, 'alerts']);
        Route::get('/settings', [AiSalesIntelligenceController::class, 'settings']);
        Route::get('/scoring-rules', [AiSalesIntelligenceController::class, 'scoringRules']);
        Route::put('/scoring-rules', [AiSalesIntelligenceController::class, 'updateScoringRules']);
        Route::post('/scoring-rules/reset', [AiSalesIntelligenceController::class, 'resetScoringRules']);
        Route::post('/recalculate', [AiSalesIntelligenceController::class, 'recalculate']);
    });

    Route::get('/attendance/today', [AttendanceController::class, 'today']);
    Route::get('/attendance', [AttendanceController::class, 'index']);
    Route::prefix('attendance')->group(function () {
            Route::get('/status', [AttendanceCheckinController::class, 'status']);
            Route::get('/departments', [AttendanceCheckinController::class, 'departments']);
            Route::get('/settings', [AttendanceCheckinController::class, 'settings']);
            Route::put('/settings', [AttendanceCheckinController::class, 'updateSettings']);
            Route::post('/check-in', [AttendanceCheckinController::class, 'checkIn']);

            // 🔹 sync الشهر اللي فات
            Route::get('/sync-last-month', [AttendanceController::class, 'syncLastMonth']);

            // 🔹 monthly report
            Route::get('/monthly-report', [AttendanceController::class, 'generateMonthlyReport']);
            Route::get('/period-report', [AttendanceController::class, 'generatePeriodReport']);

              Route::get('/summary', [EmployeeAttendanceController::class, 'summary']);
            Route::get('/daily-stats', [EmployeeAttendanceController::class, 'dailyStats']);
            Route::get('/', [EmployeeAttendanceController::class, 'index']);
            Route::post('/', [EmployeeAttendanceController::class, 'store']);
            Route::get('/{id}', [EmployeeAttendanceController::class, 'show']);
            Route::put('/{id}', [EmployeeAttendanceController::class, 'update']);
            Route::delete('/{id}', [EmployeeAttendanceController::class, 'destroy']);


        });

    Route::prefix('document-expiry-settings')->group(function () {
        Route::get('/', [DocumentExpirySettingsController::class, 'show']);
        Route::put('/', [DocumentExpirySettingsController::class, 'update']);
    });

    // === Lead Conversion API ===
    Route::post('/leads/convert/to-deal', [LeadConversionController::class, 'convert']);
    Route::get('/leads/{lead}/can-convert', [LeadConversionController::class, 'canConvert']);
    Route::post('/leads/import', [LeadImportController::class, 'import']);
        Route::get('/lead-pool/assignment-status', function () {
            $user = auth()->user();

            return ApiResponse::success(
                app(LeadPoolAssignmentService::class)
                    ->getStatus($user->id),
                'Assignment status'
            );
        });
        Route::get('/lead-pool/assignable-agents', [LeadController::class, 'leadPoolAssignableAgents']);
        // Lead Pool Settings: who sees the pool + per-day / per-hour limits per agent.
        Route::get('/lead-pool/settings', [\App\Http\Controllers\Api\LeadPoolSettingsController::class, 'index']);
        Route::put('/lead-pool/settings/bulk', [\App\Http\Controllers\Api\LeadPoolSettingsController::class, 'bulkUpdate']);
        Route::put('/lead-pool/settings/{user}', [\App\Http\Controllers\Api\LeadPoolSettingsController::class, 'update'])->whereNumber('user');
    // === Bitrix24 sync (admin-only, batched) ===
    Route::post('/leads/bitrix24/sync', [Bitrix24SyncController::class, 'syncBatch']);
    Route::post('/leads/bitrix24/fetch/{bitrixId}', [Bitrix24SyncController::class, 'fetchOne']);
    Route::post('/leads/bitrix24/start-queue', [Bitrix24SyncController::class, 'start']);
    Route::post('/leads/bitrix24/cancel-queue', [Bitrix24SyncController::class, 'cancel']);
    Route::post('/leads/bitrix24/reset-queue', [Bitrix24SyncController::class, 'reset']);
    Route::get('/bitrix24/queue-status', [Bitrix24SyncController::class, 'status']);
    // === Bitrix24 lead sync (bitrix24:sync-leads command) — live progress ===
    Route::post('/leads/bitrix24/sync-leads/start', [Bitrix24SyncController::class, 'startLeadsSync']);
    Route::post('/leads/bitrix24/sync-leads/cancel', [Bitrix24SyncController::class, 'cancelLeadsSync']);
    Route::get('/bitrix24/sync-leads/progress', [Bitrix24SyncController::class, 'leadsSyncProgress']);
    // === Bitrix24 responsible-person sync (bitrix24:sync-responsible) ===
    Route::post('/leads/bitrix24/sync-responsible/start', [Bitrix24SyncController::class, 'startResponsibleSync']);
    Route::post('/leads/bitrix24/sync-responsible/cancel', [Bitrix24SyncController::class, 'cancelResponsibleSync']);
    Route::get('/bitrix24/sync-responsible/progress', [Bitrix24SyncController::class, 'responsibleProgress']);
    // === Deals API ===
    Route::prefix('deals')->group(function () {
        Route::put('/{deal}/deal-type', [DealController::class, 'changeDealType']);
        Route::get('/', [DealController::class, 'index']);
        Route::get('/export/commission-sheet', \App\Http\Controllers\Api\Deal\DealCommissionSheetController::class);
        Route::get('/grouped-by-stage', [DealController::class, 'getDealsGroupedByStage'])->middleware('log.usage');
        Route::get('/get-more/by-stage', [DealController::class, 'getDealsByStage'])->middleware('log.usage');
        Route::post('/{deal}/assign-responsible-person', [DealController::class, 'assignResponsiblePerson']);
        Route::delete('/documents/{id}', [DealController::class, 'deleteDocument']);
        Route::get('/{id}/history', [DealController::class, 'history']);
        Route::get('/{id}/history/view', [DealController::class, 'view_history']);
        Route::get('/{dealId}/activities', [DealActivityController::class, 'getDealActivities']);
        Route::post('/activities', [DealActivityController::class, 'storeActivity']);
        Route::put('/activities/{id}', [DealActivityController::class, 'updateActivity']);
        Route::patch('/activities/{id}/toggle-completion', [DealActivityController::class, 'toggleActivityCompletion']);
        Route::delete('/activities/{id}', [DealActivityController::class, 'destroyActivity']);
        Route::get('/{dealId}/comments', [DealActivityController::class, 'getDealComments']);
        Route::post('/comments', [DealActivityController::class, 'storeComment']);
        Route::put('/comments/{id}', [DealActivityController::class, 'updateComment']);
        Route::delete('/comments/{id}', [DealActivityController::class, 'destroyComment']);
        Route::post('/comments/{commentId}/attachments', [DealActivityController::class, 'addCommentAttachments']);
        Route::delete('/comments/{commentId}/attachments/{attachmentId}', [DealActivityController::class, 'destroyCommentAttachment']);
        Route::get('/{deal}', [DealController::class, 'show'])->middleware('log.usage');
        Route::put('/{deal}', [DealController::class, 'update']);
        Route::post('/store/new', [LeadConversionController::class, 'store']);
        Route::post('/{id}/update-stage', [DealController::class, 'updateStage']);
        Route::post('/check-stage-requirements', [DealController::class, 'checkStageRequirements']);
        Route::get('/{id}/completeness', [DealController::class, 'completeness']);
        Route::post('/{id}/update-partial', [DealController::class, 'updatePartial']);
         Route::post('/{id}/change-stage', [DealController::class, 'changeStage']);
        Route::post('/get-stage-required-fields', [DealController::class, 'getStageRequiredFields']);
        Route::post('/{id}/update-and-change-stage', [DealController::class, 'updateAndChangeStage']);
        Route::put('/{deal}/properties/{property}', [DealController::class, 'updateProperty']);
        Route::delete('/property-document', [DealController::class, 'deletePropertyDocument']);
        Route::post('/{deal}/properties', [DealController::class, 'addProperty']);
        // Last so it can't swallow DELETE /deals/property-document above.
        Route::delete('/{deal}', [DealController::class, 'destroy']);
    });
    
});
Route::get('leads/integration', [LeadController::class,'storeIntegration']);

Route::middleware(['jwt.auth'])->group(function () {
    // Owner Financial Intelligence: super_admin + user #30 (checked in the controller).
    Route::prefix('reports/owner-financial')->group(function () {
        Route::get('/options', [OwnerFinancialReportController::class, 'options']);
        Route::get('/', [OwnerFinancialReportController::class, 'index']);
        Route::get('/insights', [OwnerFinancialReportController::class, 'insights']);
        Route::get('/export', [OwnerFinancialReportController::class, 'export']);
        Route::get('/pdf', [OwnerFinancialReportController::class, 'pdf']);
        Route::get('/deals/{deal}', [OwnerFinancialReportController::class, 'show'])->whereNumber('deal');
    });

    // Autocomplete: debounce ~250ms; allow burst typing without 429. Still below the outer 300/min group.
    Route::get('/smart-search', [SmartSearchController::class, 'index'])->middleware('throttle:120,1');
      Route::get('/my-clients', [LeadController::class, 'getMyClients']);
    Route::get('/logs', [DashboardController::class, 'index'])->name('logs');
    Route::get('/logs/filters', [DashboardController::class, 'logFilters']);
    // User History page (super_admin only, checked in the controller).
    Route::get('/user-history', [\App\Http\Controllers\Api\UserHistoryController::class, 'index']);
    Route::get('/user-history/filters', [\App\Http\Controllers\Api\UserHistoryController::class, 'filters']);
    // أو يمكنك استخدام هذا الاسم
    Route::get('/leads/clients', [LeadController::class, 'getClientsList']);
    
    Route::get('/properties/map', [ListingController::class, 'map']);
    Route::get('/suggestions', [SuggestionController::class, 'index']);
    Route::post('/suggestions', [SuggestionController::class, 'store']);
    Route::post('/suggestions/{suggestion}/replies', [SuggestionController::class, 'reply']);
    Route::post('/translate', [TranslationController::class, 'translate'])->middleware('throttle:60,1');
    Route::get('dashboard/stats',[DashboardController::class,'getStats']);
    Route::get('/dashboard/listings-statistics', [DashboardController::class, 'getListingsStatistics']);
    Route::get('/dashboard/active-agents', [DashboardController::class, 'getActiveAgents']);
    Route::get('/dashboard/leads-overview', [DashboardController::class, 'getLeadsOverview']);
    Route::get('/dashboard/analytics-overview', [DashboardController::class, 'getAnalyticsOverview']);
    Route::get('/dashboard/analytics-overview/crm', [DashboardController::class, 'getAnalyticsCrm']);
    Route::get('/dashboard/analytics-overview/deals', [DashboardController::class, 'getAnalyticsDeals']);
    Route::get('/dashboard/analytics-overview/listing', [DashboardController::class, 'getAnalyticsListing']);
    Route::get('/dashboard/analytics-overview/hr', [DashboardController::class, 'getAnalyticsHr']);
    Route::get('/dashboard/my-latest-orders', [DashboardController::class, 'getMyLatestOrders']);
    Route::get('/dashboard/my-latest-requests', [DashboardController::class, 'getMyLatestRequests']);
    Route::get('/dashboard/top-agent-performance', [DashboardController::class, 'getTopAgentPerformance']);
    Route::get(
    '/dashboard/admin/latest-requests',
    [DashboardController::class, 'getAdminLatestRequests']
);
  Route::get('/dashboard/property-types-with-listings', [DashboardController::class, 'getPropertyTypesWithListings']);
    Route::get('/dashboard/listings-status-summary', [DashboardController::class, 'getListingsStatusSummary']);
    Route::get('/dashboard/kanban-task-summary', [DashboardController::class, 'getKanbanTaskSummary']);
    Route::get('/dashboard/schedule', [DashboardController::class, 'getDashboardSchedule']);
    Route::get('/dashboard/studio', [DashboardController::class, 'getStudio'])->middleware('log.usage');
    Route::get('/dashboard/my-day', [MyDayController::class, 'show']);
    Route::get('/sales-action-center', [SalesActionCenterController::class, 'index']);
    Route::get('/sales-action-center/agents', [SalesActionCenterController::class, 'agents']);

    // Match Studio: lead ↔ listing matches.
    Route::get('/lead-matches', [LeadMatchController::class, 'queue']);
    Route::post('/lead-matches/{match}/decision', [LeadMatchController::class, 'decide'])->whereNumber('match');
    Route::post('/lead-matches/{match}/offer', [LeadMatchController::class, 'offer'])->whereNumber('match');    Route::get('/leads/{lead}/matches', [LeadMatchController::class, 'forLead'])->whereNumber('lead');
    Route::post('/leads/{lead}/matches/send', [LeadMatchController::class, 'send'])->whereNumber('lead');

   Route::get('/sidebar/counts', [DashboardController::class, 'getSidebarCounts']);


    // Chat (blocked while user #30 is switched into a sales account — BlockChatForSalesSwitcher)
    Route::prefix('chat')->middleware('chat.no-switcher')->group(function () {
        Route::get('/users-search', [ChatController::class, 'usersSearch']);
        Route::post('/start', [ChatController::class, 'start']);
        Route::get('/unread-count', [ChatController::class, 'unreadCount']);
        Route::get('/conversations', [ChatController::class, 'conversations']);
        Route::get('/messages/{conversation}', [ChatController::class, 'messages']);
        Route::post('/send', [ChatController::class, 'send']);
        Route::post('/read', [ChatController::class, 'read']);
        Route::get('/admin/conversations', [ChatController::class, 'adminConversations']);
        Route::delete('/admin/conversations/{conversation}', [ChatController::class, 'adminDeleteConversation']);
    });

    // Admin email blast (SUPER_ADMIN only)
    Route::get('/agents-emails', [AdminEmailController::class, 'agentsEmails']);
    Route::post('/send-email', [AdminEmailController::class, 'sendEmail']);
    
    
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::get('/profile/attendance-history', [AttendanceController::class, 'myAttendanceHistory']);
    Route::get('/dashboard/attendance-summary', [AttendanceController::class, 'dashboardAttendanceSummary']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar']);
    Route::post('/profile/change-password', [ProfileController::class, 'changePassword']);
    Route::get('/profile/emergency-contact', [ProfileController::class, 'getEmergencyContact']);
    Route::put('/profile/emergency-contact', [ProfileController::class, 'updateEmergencyContact']);
    Route::get('/profile/documents', [ProfileController::class, 'myDocuments']);
    Route::post('/profile/documents', [ProfileController::class, 'uploadDocument']);
    Route::get('/profile/health-disclosure', [ProfileController::class, 'getHealthDisclosure']);
    Route::put('/profile/health-disclosure', [ProfileController::class, 'updateHealthDisclosure']);

    // Background images: any authenticated user can list & pick one for themselves.
    Route::get('/backgrounds', [BackgroundController::class, 'index']);
    Route::post('/profile/background', [ProfileController::class, 'updateBackground']);

    // Admins manage the pool of backgrounds users can choose from.
    Route::middleware('role:super_admin|admin')->group(function () {
        Route::post('/backgrounds', [BackgroundController::class, 'store']);
        Route::put('/backgrounds/{background}', [BackgroundController::class, 'update']);
        Route::post('/backgrounds/{background}/default', [BackgroundController::class, 'setDefault']);
        Route::delete('/backgrounds/{background}', [BackgroundController::class, 'destroy']);
    });

    // System campaign popups. Due/shown/dismiss are for eligible signed-in users.
    // Create, edit, and delete stay Super Admin only.
    Route::prefix('system-campaigns')->group(function () {
        Route::get('/due', [SystemCampaignController::class, 'due']);
        Route::get('/gallery', [SystemCampaignController::class, 'gallery']);
        Route::post('/{campaign}/shown', [SystemCampaignController::class, 'shown'])->whereNumber('campaign');
        Route::post('/{campaign}/dismiss', [SystemCampaignController::class, 'dismiss'])->whereNumber('campaign');

        // Manage endpoints check super_admin (or user 33) inside the controller
        // instead of route middleware, since Spatie's role: middleware can't
        // express a user-id exception.
        Route::get('/', [SystemCampaignController::class, 'index']);
        Route::post('/', [SystemCampaignController::class, 'store']);
        Route::post('/{campaign}', [SystemCampaignController::class, 'update'])->whereNumber('campaign');
        Route::patch('/{campaign}/active', [SystemCampaignController::class, 'updateActive'])->whereNumber('campaign');
        Route::delete('/{campaign}', [SystemCampaignController::class, 'destroy'])->whereNumber('campaign');
    });

    // Daily motivation. Ordinary users only receive their own message.
    // Settings, the message library, and private tests are Super Admin only.
    Route::prefix('daily-motivation')->group(function () {
        Route::get('/today', [DailyMotivationController::class, 'today']);
        Route::post('/today/dismiss', [DailyMotivationController::class, 'dismiss']);

        Route::middleware('role:super_admin')->prefix('admin')->group(function () {
            Route::get('/overview', [DailyMotivationController::class, 'overview']);
            Route::post('/delivery', [DailyMotivationController::class, 'delivery']);
            Route::post('/send-today', [DailyMotivationController::class, 'sendToday']);
            Route::get('/messages', [DailyMotivationController::class, 'messages']);
            Route::put('/messages/{message}', [DailyMotivationController::class, 'updateMessage'])->whereNumber('message');
            Route::patch('/messages/{message}/enabled', [DailyMotivationController::class, 'updateMessageEnabled'])->whereNumber('message');
            Route::post('/preview', [DailyMotivationController::class, 'preview']);
            Route::post('/send-test', [DailyMotivationController::class, 'sendTest']);
            Route::post('/import', [DailyMotivationController::class, 'import']);
            Route::get('/users', [DailyMotivationController::class, 'lookup']);
            Route::post('/users/{user}/reset', [DailyMotivationController::class, 'resetUser'])->whereNumber('user');
        });
    });

    // Next Actions onboarding tour campaign (live kickoff + per-user progress).
    Route::prefix('next-action-tour')->group(function () {
        Route::get('/me', [NextActionTourController::class, 'me']);
        Route::post('/shown', [NextActionTourController::class, 'shown']);
        Route::post('/dismissed', [NextActionTourController::class, 'dismissed']);
        Route::post('/completed', [NextActionTourController::class, 'completed']);

        Route::middleware('role:super_admin')->prefix('admin')->group(function () {
            Route::get('/status', [NextActionTourController::class, 'status']);
            Route::post('/start', [NextActionTourController::class, 'start']);
            Route::post('/stop', [NextActionTourController::class, 'stop']);
        });
    });

    // Targeted animation. /me is the signed-in user's own state.
    // Start, stop, and lookup require super_admin or user-animation-control.
    Route::prefix('user-animations')->middleware(['jwt.auth'])->group(function () {
        Route::get('/me', [UserAnimationController::class, 'me']);

        Route::middleware('role_or_permission:super_admin|user-animation-control')->group(function () {
            Route::get('/catalog', [UserAnimationController::class, 'catalog']);
            Route::get('/users', [UserAnimationController::class, 'search']);
            Route::get('/users/{user}', [UserAnimationController::class, 'show'])->whereNumber('user');
            Route::post('/users/{user}/start', [UserAnimationController::class, 'start'])->whereNumber('user');
            Route::post('/users/{user}/stop', [UserAnimationController::class, 'stop'])->whereNumber('user');
        });
    });


     Route::get('/team/hierarchy', [TeamController::class, 'getTeamHierarchy']);
    Route::post('/team/reassign', [TeamController::class, 'reassign']);
    Route::get('/team/my-team', [TeamController::class, 'getMyTeam']);
    Route::get('/users/with-children', [UserController::class, 'getUsersWithChildren']);

    // Data-hygiene report: non-@oiaproperties.com users + duplicate-name detection.
    Route::middleware('role:super_admin|admin')->group(function () {
        Route::get('/users/reports/non-oia-duplicates', [UserController::class, 'nonOiaDuplicateReport']);
    });

    // Contacted / Qualified / Assigned lead duplicates — super_admin only.
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/reports/stage-duplicates', \App\Http\Controllers\Api\StageDuplicateReportController::class);
        // Settings → Account Emails: "your account + set/reset password" email per branch.
        Route::get('/admin/account-emails/branches', [\App\Http\Controllers\Api\AccountAccessEmailController::class, 'branches']);
        Route::get('/admin/account-emails/branches/{branch}/users', [\App\Http\Controllers\Api\AccountAccessEmailController::class, 'users'])->whereNumber('branch');
        Route::post('/admin/account-emails/send', [\App\Http\Controllers\Api\AccountAccessEmailController::class, 'send'])->middleware('throttle:account-emails');
        Route::get('/admin/location/online', [\App\Http\Controllers\Api\Admin\LocationTrackingController::class, 'online']);
        Route::get('/admin/location/users/{user}', [\App\Http\Controllers\Api\Admin\LocationTrackingController::class, 'history']);

        // Super Admin Live Watch (config, presence, timeline).
        Route::get('/admin/live-watch/settings', [LiveWatchController::class, 'settings']);
        Route::put('/admin/live-watch/settings', [LiveWatchController::class, 'updateSettings']);
        Route::get('/admin/live-watch/presence', [LiveWatchController::class, 'presence']);
        Route::get('/admin/live-watch/users', [LiveWatchController::class, 'users']);
        Route::get('/admin/live-watch/timeline', [LiveWatchController::class, 'timeline']);

        // Foreign Access Monitor (super_admin only — backend role gate).
        Route::get('/admin/foreign-access', [\App\Http\Controllers\Api\Admin\ForeignAccessController::class, 'index']);
        Route::get('/admin/foreign-access/{foreignAccess}', [\App\Http\Controllers\Api\Admin\ForeignAccessController::class, 'show']);
        Route::post('/admin/foreign-access/{foreignAccess}/review', [\App\Http\Controllers\Api\Admin\ForeignAccessController::class, 'markReviewed']);

        // Request Monitor: live traffic from the access log + board timings (read-only).
        Route::get('/admin/request-monitor', [\App\Http\Controllers\Api\Admin\RequestMonitorController::class, 'index']);

        // OSINT Search (Sherlock). Public profile URLs only. super_admin on this group and again in the controller.
        Route::get('/admin/osint-searches/availability', [\App\Http\Controllers\Api\Admin\OsintSearchController::class, 'availability'])
            ->middleware('throttle:osint-poll');
        Route::get('/admin/osint-searches', [\App\Http\Controllers\Api\Admin\OsintSearchController::class, 'index'])
            ->middleware('throttle:osint-poll');
        Route::post('/admin/osint-searches', [\App\Http\Controllers\Api\Admin\OsintSearchController::class, 'store'])
            ->middleware('throttle:osint-search');
        Route::get('/admin/osint-searches/{osintSearch}', [\App\Http\Controllers\Api\Admin\OsintSearchController::class, 'show'])
            ->whereNumber('osintSearch')
            ->middleware('throttle:osint-poll');

        // AI Intelligence. super_admin on this group and again in the controller.
        // Status stays available so the screen can explain a disabled module.
        // Every other route is 404 while OPENAI_ENABLED is false.
        Route::get('/admin/ai-intelligence/status', [\App\Http\Controllers\Api\Admin\AiIntelligenceController::class, 'status']);
        Route::middleware(\App\Http\Middleware\EnsureAiIntelligenceEnabled::class)->group(function () {
            Route::get('/admin/ai-intelligence/options', [\App\Http\Controllers\Api\Admin\AiIntelligenceController::class, 'options']);
            Route::get('/admin/ai-intelligence/runs', [\App\Http\Controllers\Api\Admin\AiIntelligenceController::class, 'index'])
                ->middleware('throttle:ai-intelligence-poll');
            Route::post('/admin/ai-intelligence/runs', [\App\Http\Controllers\Api\Admin\AiIntelligenceController::class, 'store'])
                ->middleware('throttle:ai-intelligence-start');
            Route::get('/admin/ai-intelligence/runs/{run}', [\App\Http\Controllers\Api\Admin\AiIntelligenceController::class, 'show'])
                ->whereNumber('run')
                ->middleware('throttle:ai-intelligence-poll');
            Route::get('/admin/ai-intelligence/runs/{run}/export', [\App\Http\Controllers\Api\Admin\AiIntelligenceController::class, 'export'])
                ->whereNumber('run');
            Route::post('/admin/ai-intelligence/runs/{run}/cancel', [\App\Http\Controllers\Api\Admin\AiIntelligenceController::class, 'cancel'])
                ->whereNumber('run');
            Route::post('/admin/ai-intelligence/runs/{run}/retry', [\App\Http\Controllers\Api\Admin\AiIntelligenceController::class, 'retry'])
                ->whereNumber('run');

            Route::get('/admin/ai-ask/messages', [\App\Http\Controllers\Api\Admin\AskAltController::class, 'index']);
            Route::post('/admin/ai-ask/messages', [\App\Http\Controllers\Api\Admin\AskAltController::class, 'store'])
                ->middleware('throttle:ai-ask');
            Route::delete('/admin/ai-ask/messages', [\App\Http\Controllers\Api\Admin\AskAltController::class, 'destroy']);
        });
    });

     // User routes
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::post('/users/bulk-action', [UserController::class, 'bulkAction']);
    Route::put('users/{id}/biometric-code',[UserController::class,'updateBiometricCode']);
    Route::get('/users/{user}/permissions', [UserController::class, 'permissions']);
    Route::post('/users/{user}/permissions', [UserController::class, 'assignPermissions']);
    Route::delete('/users/{user}/permissions/{permission}', [UserController::class, 'revokePermission']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::put('/users/{user}/status', [UserController::class, 'updateStatus']);
    Route::post('/users/{user}/impersonate', [AuthController::class, 'impersonate']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
    Route::get('/users/managers/available', [UserController::class, 'getAvailableManagers']);
    Route::get('/users/statistics', [UserController::class, 'getStatistics']);
    Route::get('/users/{user}/team-members', [UserController::class, 'getTeamMembers']);
    Route::get('/users/{user}/team-members/recursive', [UserController::class, 'getTeamMembersRecursive']);
    Route::get('/users/{user}/attendance-history', [AttendanceController::class, 'userAttendanceHistory']);
        Route::get('/users/online/current', [UserController::class, 'getOnlineUsers']);
    Route::get('/users/login-activity', [UserController::class, 'getLoginActivity']);
    Route::put('/users/{id}/absent-email', [UserController::class, 'updateAbsentEmail'])
    ->middleware('permission:users-absent-email');
// Role Routes
Route::apiResource('roles', RoleController::class);
Route::get('/permissions', [RoleController::class, 'permissions']);
// User Role Routes
Route::prefix('users/{user}')->group(function () {
    Route::post('/assign-role', [UserRoleController::class, 'assignRole']);
    Route::delete('/remove-role/{roleName}', [UserRoleController::class, 'removeRole']);
    Route::post('/sync-roles', [UserRoleController::class, 'syncRoles']);
    Route::get('/roles', [UserRoleController::class, 'getUserRoles']);
});


// leadssssss

// Archived (soft-deleted) leads bin — admin/super_admin only. Registered before the
// apiResource below so "archived" isn't swallowed by the GET /leads/{lead} show route.
Route::middleware('role:super_admin|admin')->group(function () {
    Route::get('/leads/archived', [LeadController::class, 'archived']);
    Route::get('/leads/archived/{id}', [LeadController::class, 'showArchived']);
    Route::delete('/leads/archived/{id}/force', [LeadController::class, 'forceDeleteArchived']);
});

// Before apiResource so "phone-duplicates" / "total-count" aren't taken as a {lead} id.
Route::get('/leads/phone-duplicates', [LeadController::class, 'phoneDuplicates']);
Route::get('/leads/referral-clients', [LeadController::class, 'searchReferralClients']);
Route::get('/leads/inactive-sales', [LeadController::class, 'inactiveSales']);
Route::get('/leads/total-count', [LeadController::class, 'totalCount']);
Route::get('/leads/{lead}/comment-portal-links', [LeadController::class, 'commentPortalLinks']);
// log.usage: response times for list/open/save show up in Request Monitor.
Route::apiResource('leads', LeadController::class)->middleware('log.usage');
Route::get('leads/get/duplicate/{lead_id}',[LeadController::class,'getDuplicate']);
Route::post('/leads/{lead}/change-stage', [LeadController::class, 'changeStage']);
Route::patch('/leads/{lead}/name', [LeadController::class, 'updateName']);
Route::patch('/leads/{lead}/source', [LeadController::class, 'updateSource']);
Route::post('/leads/{lead}/assign-responsible-person', [LeadController::class, 'assignResponsiblePerson']);
Route::post('/leads/bulk-change-source', [LeadController::class, 'bulkChangeSource']);
Route::get('/push-subscriptions/config', [PushSubscriptionController::class, 'config']);
Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store']);
Route::put('/leads/{lead}/extra-client-requirements', [LeadController::class, 'updateExtraClientRequirements']);
Route::get('/available-responsible-persons', [LeadController::class, 'getAvailableResponsiblePersons']);


Route::post('leads/merge/preview', [LeadMergeController::class, 'preview']);
Route::post('leads/merge/confirm', [LeadMergeController::class, 'confirm']);
Route::get('leads/{lead}/merge/candidates', [LeadMergeController::class, 'candidates']);
Route::get('leads/{lead}/merged-leads', [LeadMergeController::class, 'mergedLeads']);
Route::get('leads/{lead}/merged-leads/{mergedId}', [LeadMergeController::class, 'restricted'])->whereNumber('mergedId');
// Auto-revert disabled for now.
// Route::post('/check-revert', [LeadController::class, 'checkRevert']);
Route::get('get/lead/branch_source',[StageController::class,'getLeadBranchSource']);
Route::get('/get-offices', [StageController::class, 'getOffices']);
Route::prefix('leads')->group(function(){
    Route::get('/{lead}/integration-project', [LeadController::class, 'leadIntegrationProject']);
    Route::get('/{leadId}/history',[LeadController::class, 'history']);
    Route::get('/{leadId}/history/view',[LeadController::class, 'view_history']);
  // Lead-specific activities
    Route::get('/{leadId}/activities', [LeadActivityController::class, 'getLeadActivities']);
    Route::post('/activities', [LeadActivityController::class, 'storeActivity']);
    Route::put('/activities/{id}', [LeadActivityController::class, 'updateActivity']);
    Route::delete('/activities/{id}', [LeadActivityController::class, 'destroyActivity']);
    
    // Activity status
    Route::patch('/activities/{id}/toggle-completion', [LeadActivityController::class, 'toggleActivityCompletion']);
    
    // User's activities
    Route::get('/my-activities/upcoming', [LeadActivityController::class, 'getUpcomingActivities']);
    Route::get('/my-activities/overdue', [LeadActivityController::class, 'getOverdueActivities']);
    Route::get('/my-activities/completed', [LeadActivityController::class, 'getCompletedActivities']);
    
    // Comments routes
    Route::get('/{leadId}/comments', [LeadActivityController::class, 'getLeadComments']);
    Route::post('/add/new/comments', [LeadActivityController::class, 'storeComment']);
    Route::put('/update/comments/{id}', [LeadActivityController::class, 'updateComment']);
    Route::delete('/comments/{id}', [LeadActivityController::class, 'destroyComment']);
    
    // Comment attachments
    Route::post('/comments/{commentId}/attachments', [LeadActivityController::class, 'addCommentAttachments']);
    Route::delete('/comments/{commentId}/attachments/{attachmentId}', [LeadActivityController::class, 'destroyCommentAttachment']);
    Route::get('mentions/agents',[LeadActivityController::class,'get_mentions']);
    
    Route::delete('comments/{comment}/admin-delete', [LeadActivityController::class, 'destroyCommentByAdmin']);
    Route::delete('activities/{activity}/admin-delete', [LeadActivityController::class, 'destroyActivityByAdmin']);
    
      Route::delete('{leadId}/comments/all', [LeadActivityController::class, 'destroyAllComments']);
        Route::delete('{leadId}/activities/all', [LeadActivityController::class, 'destroyAllActivities']);
        Route::delete('{leadId}/activities_comments/all', [LeadActivityController::class, 'destroyAllActivitieComments']);
        
        Route::post('{leadId}/comments/restore-all', [LeadActivityController::class, 'restoreAllComments']);
        Route::post('{leadId}/activities/restore-all', [LeadActivityController::class, 'restoreAllActivities']);
        
        
          Route::prefix('reports')->group(function () {
            Route::get('/users', [ReportController::class, 'userReport']);
            Route::get('/users/{userId}', [ReportController::class, 'singleUserReport']);
            Route::get('/months', [ReportController::class, 'getMonthOptions']);
            Route::get('/years', [ReportController::class, 'getYearOptions']);
            Route::get('/agent-performance',[AgentPerformanceReportController::class,'agentPerformance']);
            Route::get('/team-performance',[AgentPerformanceReportController::class,'teamPerformance'])
                ->middleware('permission:view-team-performance');
            Route::get('/leads-by-source', [ReportController::class, 'leadsBySourceReport']);
            Route::get('/leads-by-source/export', [ReportController::class, 'leadsBySourceReportExport']);
            Route::get('/lead-pool-assignments', [ReportController::class, 'leadPoolAssignmentsReport']);
            // "Export Leads" page (super_admin + users #30, #33): lead search → preview / Excel.
            Route::get('/lead-search', [ReportController::class, 'leadSearchPreview']);
            Route::get('/lead-search/export', [ReportController::class, 'leadSearchExport']);
            // Daily Leads Report (super_admin / branch_admin): preview for a date range, then Excel of the edited preview.
            Route::get('/daily-leads', [ReportController::class, 'dailyLeadsReport']);
            Route::post('/daily-leads/export', [ReportController::class, 'dailyLeadsReportExport']);
        });
});
  // =================sources=============
        Route::apiResource('sources', SourceController::class);

    // Integrations (Meta forms connect)
    Route::apiResource('integrations', IntegrationController::class);
    Route::get('integrations/meta/pages', [IntegrationController::class, 'fetchMetaPages']);
    Route::get('integrations/meta/forms', [IntegrationController::class, 'fetchMetaForms']);
    Route::post('integrations/meta', [IntegrationController::class, 'fetchMetaForms']); // alias for same action
    // Route::post('integrations', [IntegrationController::class, 'store']);
    Route::patch('integrations/{integration}/toggle-active', [IntegrationController::class, 'toggleActive']);
    // Route::delete('integrations/{integration}', [IntegrationController::class, 'destroy']);
    Route::get('integrations/meta/form-fields/{form_id}',[IntegrationController::class,'getFormFields']);
    
Route::get('/search-alerts',[ListingController::class, 'index_search_alerts']);
Route::post('/search-alerts',[ListingController::class, 'store_search_alert']);
Route::delete('/search-alerts/{searchAlert}',[ListingController::class, 'destroy_search_alert']);

    /** Mobile Kanban API — versioned, additive; does not replace existing routes. */
    Route::prefix('v1/mobile')->group(function () {
        Route::get('/kanban', [MobileKanbanController::class, 'show']);
        Route::post('/leads/{lead}/move', [MobileLeadMoveController::class, 'store']);
    });

Route::prefix('listings')->group(function(){
    Route::get('/saved', [\App\Http\Controllers\Api\Listing\SavedListingController::class, 'index']);
    Route::get('/saved/ids', [\App\Http\Controllers\Api\Listing\SavedListingController::class, 'ids']);
    Route::post('/saved/{listing}', [\App\Http\Controllers\Api\Listing\SavedListingController::class, 'toggle']);
    // Voice search — Admin / Super Admin only (Phase 1 foundation)
    Route::post('/voice-search', [ListingController::class, 'voiceSearch'])
        ->middleware('role:super_admin|admin');

Route::post('{id}/duplicate', [ListingController::class, 'duplicate']);
    Route::get('/properties/{listing}/internal-updates', [InternalUpdateController::class, 'index']);
    Route::post('/properties/{listing}/internal-updates', [InternalUpdateController::class, 'store']);
    Route::delete('/properties/{listing}/internal-updates/{update}', [InternalUpdateController::class, 'destroy']);
    Route::get('/properties/{listing}/approved-viewings', [ListingAccessRequestController::class, 'listingApprovedViewings']);
    Route::get('/properties/{listing}/activities', [ListingController::class, 'getActivityLog']);

      Route::patch('/properties/{listing}/approve', [ListingController::class, 'approve']);
    Route::patch('/properties/{listing}/reject', [ListingController::class, 'reject']);
    Route::get('/pending-approvals', [ListingController::class, 'getPendingApprovals']);
    Route::post('/batch-approve', [ListingController::class, 'batchApprove']);
    
    
        Route::post('/areas/coordinates/bulk', [AreaController::class, 'bulkUpdateCoordinates']);
     Route::get('/properties/map', [ListingController::class, 'map']);
     Route::get('matching',[ListingController::class,'getMatchingListings']);
        // Hot deal approval routes
    Route::get('hot-deal-requests/pending', [HotDealApprovalController::class, 'pendingRequests']);
    Route::post('hot-deal-requests/{requestId}/process', [HotDealApprovalController::class, 'processRequest']);
    
    Route::post('/properties/{id}/generate-offer', [ListingController::class, 'generateOffer']);
    Route::get('/properties/{id}/offer-base', [ListingController::class, 'offerBase']);
    Route::post('/properties/{id}/offer-base', [ListingController::class, 'storeOfferBase']);
Route::get('/properties/{id}/offers', [ListingController::class, 'getOffers']);
    Route::get('/{id}/comments', [ListingCommentController::class, 'index']);
    Route::get('/{id}/comments/stats', [ListingCommentController::class, 'getStats']);
    Route::post('/{id}/comments', [ListingCommentController::class, 'store']);
    Route::put('/comments/{commentId}', [ListingCommentController::class, 'update']);
    Route::delete('/comments/{commentId}', [ListingCommentController::class, 'destroy']);
        // ===============areas======================
        Route::apiResource('areas', AreaController::class);
        Route::get('areas/type/{type}', [AreaController::class, 'byType']);
        Route::get('areas/{area}/children', [AreaController::class, 'children']);
        
        // =================property types=============
        Route::apiResource('property-types', PropertyTypeController::class);
        Route::get('property-types/{propertyType}/children', [PropertyTypeController::class, 'children']);


        // Owner CRUD Routes
        Route::apiResource('owners', OwnerController::class);
        Route::get('/owners/{owner}/properties', [OwnerController::class, 'getOwnerProperties']);

        Route::prefix('owners')->group(function () {
       
                
            Route::get('/locations/available', [OwnerController::class, 'getLocationsByResidency'])
                ->name('owners.available-locations');
                
            Route::get('/statistics/summary', [OwnerController::class, 'getStatistics'])
                ->name('owners.statistics');
        });

        // developer CRUD Routes
        Route::apiResource('developers', DeveloperController::class);

        Route::prefix('developers')->group(function () {
            Route::get('/statistics/summary', [DeveloperController::class, 'getStatistics'])
                ->name('developers.statistics');
        });

        // listings CRUD Routes
        Route::apiResource('properties', ListingController::class);
         Route::prefix('properties')->group(function () {
                Route::patch('/{id}/toggle-archive', [ListingController::class, 'toggleArchive']);
                Route::patch('/{id}/toggle-status', [ListingController::class, 'toggleStatus']);
                Route::patch('/{id}/payment-breakdown', [ListingController::class, 'updatePaymentBreakdown']);
                Route::patch('/{id}/assign-agent', [ListingController::class, 'assignAgent']);
                Route::patch('/{id}/mark-converted', [ListingController::class, 'markAsConverted']);
                Route::patch('/{id}/revert-converted', [ListingController::class, 'revertFromConverted']);
                Route::post('/{owner}/soldBy', [ListingController::class, 'changeOwner']);
                Route::get('/{id}/seller-party', [ListingController::class, 'sellerParty']);
                // routes/api.php
                Route::patch('/{id}/mark-rented', [ListingController::class, 'markAsRented']);
                Route::patch('/{id}/revert-rented', [ListingController::class, 'revertFromRented']);
                Route::post('/{property}/set-hero-image', [ListingController::class, 'setHeroImage']);
                Route::get('/statistics/summary', [ListingController::class, 'getStatistics'])->name('listings.statistics');
                Route::delete('/{listing}/floor-plans/{floorPlan}', [ListingController::class, 'deleteFloorPlan'])->name('floor-plans.destroy');
                Route::delete('/{listing}/gallery/{gallery}', [ListingController::class, 'deleteGalleryImage'])->name('gallery.destroy');
                Route::delete('/{listing}/additional-documents/{document}', [ListingController::class, 'deleteAdditionalDocument'])->name('listings.additional-documents.destroy');
                Route::post('/validate-unit-number',  [ListingController::class, 'validateUnitNumber']);
         });
         Route::get('/agents', [ListingController::class, 'getAgents']);
         Route::post('/agent/vacation',[ListingAccessRequestController::class,'setVacationMode']);
         Route::get('/agent/vacation-mode',[ListingAccessRequestController::class,'getVacationMode']);
         // Manager (listing_team=1) can manage vacation for a team member
         Route::get('/agent/{user}/vacation-mode',[ListingAccessRequestController::class,'getUserVacationMode']);
         Route::post('/agent/{user}/vacation',[ListingAccessRequestController::class,'setUserVacationMode']);
        Route::prefix('access-requests')->group(function () {
            Route::post('/{listing}/request', [ListingAccessRequestController::class, 'store']);
            Route::get('/my-requests', [ListingAccessRequestController::class, 'myRequests']);
            Route::get('/my-orders', [ListingAccessRequestController::class, 'myOrders']);
            Route::get('/{listing}/check-access', [ListingAccessRequestController::class, 'checkAccess']);
            Route::put('/{accessRequest}/respond', [ListingAccessRequestController::class, 'respond']);
                Route::get('status/{listing}', [ListingAccessRequestController::class, 'getStatus']);
                Route::post('{id}/cancel', [ListingAccessRequestController::class, 'cancelRequest']);
            Route::put('{accessRequest}/convert', [ListingAccessRequestController::class, 'markAsConverted']);
            Route::put('{accessRequest}/update-time', [ListingAccessRequestController::class, 'updateViewingTime']);
            // Manually log an already-approved viewing (used by /my-viewings "Add Viewing" button)
            Route::post('approved-viewing', [ListingAccessRequestController::class, 'storeApprovedViewing']);
            // Add this route
            Route::post('{accessRequest}/review', [ListingAccessRequestController::class, 'submitReview']);
        });


          // =================unit views=============
        Route::apiResource('unit_views', UnitViewController::class);

        // =================Layout Types=============
        Route::apiResource('layout_types', LayoutTypeController::class);
        
        
         // =================features=============
        Route::apiResource('features', FeatureController::class);
        
           // =================projects=============
        Route::apiResource('projects', ProjectController::class);
        Route::get('/projects/{project_id}/areas', [AreaController::class, 'getProjectAreas']);

       Route::get('/projects/{project}/floor-plans', [ProjectController::class, 'getFloorPlans']);
       Route::put('/projects/floor-plan-images/{id}/name', [ProjectController::class, 'updateFloorPlanName']);


            Route::get('projects/{projectId}/floor-plans/{areaId}', [ProjectController::class, 'getFloorPlansByArea'])
                 ->whereNumber(['projectId', 'areaId']); 
            
            Route::post('projects/{id}/update/floor-plans', [ProjectController::class, 'updateFloorPlans']);
            Route::put('projects/floor-plan-images/{id}/name', [ProjectController::class, 'updateFloorPlanName']);
            Route::put('projects/floor-plan-images/{id}/scene', [ProjectController::class, 'saveFloorPlanScene']);
});    
});
Route::middleware('jwt.auth')->group(function () {
    Route::post('/user-invitations', [UserInvitationController::class, 'store']);
    Route::post('/user-invitations/{id}/resend', [UserInvitationController::class, 'resend']);
    Route::get('/user-invitations', [UserInvitationController::class, 'index']);
});

// Public routes for invitation registration
Route::get('/invitation/{token}', [UserInvitationController::class, 'validateInvitation']);
Route::post('/register', [UserInvitationController::class, 'registerWithInvitation']);

// ================= Photo Shoots (request a photoshoot) =================
// Logged-in users with the `photo-booking` permission (or super_admin) request shoots and
// follow their own requests; the marketing team handles them in Marketing → Bookings.
Route::middleware(['jwt.auth', 'role_or_permission:super_admin|photo-booking'])->prefix('photo-bookings')->group(function () {
    Route::get('/', [MarketingMyBookingController::class, 'index']);
    Route::post('/', [MarketingMyBookingController::class, 'store']);
    Route::post('/{booking}/cancel', [MarketingMyBookingController::class, 'cancel']);
});

// ================= Marketing workspace =================
// `marketing` permission (or super_admin) => boards, cards, links, comments, calendar, analytics.
// Admins are NOT let in by role alone — an admin needs the `marketing` permission like anyone else.
// Stage management, Archive visibility and the daily report => admin / super_admin (inside the gate above).
// Any marketing member can archive a card they created (DELETE /tasks/{task} moves it to Archive).
Route::middleware(['jwt.auth', 'role_or_permission:super_admin|marketing'])->prefix('marketing')->group(function () {
    Route::get('/board', [MarketingBoardController::class, 'board']);
    Route::get('/members', [MarketingBoardController::class, 'members']);
    Route::get('/analytics', [MarketingAnalyticsController::class, 'index']);

    Route::post('/tasks', [MarketingTaskController::class, 'store']);
    Route::get('/tasks/{task}', [MarketingTaskController::class, 'show']);
    Route::put('/tasks/{task}', [MarketingTaskController::class, 'update']);
    Route::post('/tasks/{task}/move', [MarketingTaskController::class, 'move']);
    Route::post('/tasks/{task}/approve', [MarketingTaskController::class, 'approve']);
    Route::delete('/tasks/{task}', [MarketingTaskController::class, 'destroy']);
    Route::post('/tasks/{task}/links', [MarketingTaskLinkController::class, 'store']);
    Route::delete('/tasks/{task}/links/{link}', [MarketingTaskLinkController::class, 'destroy']);
    Route::post('/tasks/{task}/comments', [MarketingTaskCommentController::class, 'store']);
    Route::put('/tasks/{task}/comments/{comment}', [MarketingTaskCommentController::class, 'update']);
    Route::post('/tasks/{task}/reassign', [MarketingTaskController::class, 'reassign']);

    Route::get('/bookings', [MarketingBookingController::class, 'index']);
    Route::put('/bookings/{booking}', [MarketingBookingController::class, 'update']);
    Route::post('/bookings/{booking}/convert', [MarketingBookingController::class, 'convert']);

    Route::get('/calendar', [MarketingCalendarController::class, 'index']);
    Route::post('/calendar', [MarketingCalendarController::class, 'store']);
    Route::put('/calendar/{post}', [MarketingCalendarController::class, 'update']);
    Route::post('/calendar/{post}/posted', [MarketingCalendarController::class, 'togglePosted']);
    Route::delete('/calendar/{post}', [MarketingCalendarController::class, 'destroy']);

    // Tracking Sheets — super_admin / admin / user 58 (enforced in controller)
    Route::get('/tracking-sheets', [MarketingTrackingSheetController::class, 'index']);
    Route::post('/tracking-sheets', [MarketingTrackingSheetController::class, 'store']);
    Route::put('/tracking-sheets/{entry}', [MarketingTrackingSheetController::class, 'update']);
    Route::delete('/tracking-sheets/{entry}', [MarketingTrackingSheetController::class, 'destroy']);

    Route::middleware('role:super_admin|admin')->group(function () {
        Route::post('/stages', [MarketingStageController::class, 'store']);
        Route::post('/stages/reorder', [MarketingStageController::class, 'reorder']);
        Route::put('/stages/{stage}', [MarketingStageController::class, 'update']);
        Route::delete('/stages/{stage}', [MarketingStageController::class, 'destroy']);
        Route::get('/reports/daily', [MarketingReportController::class, 'daily']);
        Route::get('/reports/daily/pdf', [MarketingReportController::class, 'pdf']);
        Route::delete('/bookings/{booking}', [MarketingBookingController::class, 'destroy']);
    });
});
});
// Agent QR business card: own card for everyone signed in; company settings for admins.
Route::middleware(['jwt.auth'])->group(function () {
    Route::get('/qr-card/status', [\App\Http\Controllers\QrCardController::class, 'status']);
    Route::get('/qr-card/me', [\App\Http\Controllers\QrCardController::class, 'me']);
});
Route::middleware(['jwt.auth', 'role:super_admin'])->group(function () {
    Route::get('/qr-card/settings', [\App\Http\Controllers\QrCardController::class, 'settings']);
    Route::put('/qr-card/settings', [\App\Http\Controllers\QrCardController::class, 'updateSettings']);
});
