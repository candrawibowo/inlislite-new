<?php

use App\Http\Controllers\ApiDocsController;
use App\Http\Controllers\Api\V2\AcquisitionController;
use App\Http\Controllers\Api\V2\BindingController;
use App\Http\Controllers\Api\V2\BranchContextController;
use App\Http\Controllers\Api\V2\AdminRbacController;
use App\Http\Controllers\Api\V2\AuthController;
use App\Http\Controllers\Api\V2\CatalogController;
use App\Http\Controllers\Api\V2\ExternalCatalogController;
use App\Http\Controllers\Api\V2\CirculationController;
use App\Http\Controllers\Api\V2\CirculationExtendedController;
use App\Http\Controllers\Api\V2\DashboardController;
use App\Http\Controllers\Api\V2\LoanReminderController;
use App\Http\Controllers\Api\V2\MediaPrintController;
use App\Http\Controllers\Api\V2\MemberController;
use App\Http\Controllers\Api\V2\OaiPmhController;
use App\Http\Controllers\Api\V2\Parity100Controller;
use App\Http\Controllers\Api\V2\PublicArticleController;
use App\Http\Controllers\Api\V2\PublicDigitalCollectionController;
use App\Http\Controllers\Api\V2\PublicGuestbookController;
use App\Http\Controllers\Api\V2\PublicMemberPortalController;
use App\Http\Controllers\Api\V2\PublicOpacController;
use App\Http\Controllers\Api\V2\PublicReadOnLocationController;
use App\Http\Controllers\Api\V2\PublicRegistrationController;
use App\Http\Controllers\Api\V2\PublicStatisticsController;
use App\Http\Controllers\Api\V2\RegionController;
use App\Http\Controllers\Api\V2\ReportController;
use App\Http\Controllers\Api\V2\ReportSettingController;
use App\Http\Controllers\Api\V2\SupportServiceController;
use App\Http\Controllers\Api\V2\Task2ExtendedController;
use Illuminate\Support\Facades\Route;

Route::get('/openapi.json', [ApiDocsController::class, 'schema']);
Route::get('/docs', [ApiDocsController::class, 'ui']);

Route::prefix('v2')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');

    // Public Portal Endpoints (OPAC & OAI-PMH)
    Route::prefix('public/opac')->middleware('throttle:60,1')->group(function () {
        Route::get('/catalogs', [PublicOpacController::class, 'index']);
        Route::get('/browse', [PublicOpacController::class, 'browse']);
        Route::get('/catalogs/{id}', [PublicOpacController::class, 'show']);
    });
    Route::match(['get', 'post'], '/public/oai', [OaiPmhController::class, 'handle'])->middleware('throttle:60,1');
    Route::prefix('public/regions')->middleware('throttle:60,1')->group(function () {
        Route::get('/provinces', [RegionController::class, 'provinces']);
        Route::get('/regencies/{provinceCode}', [RegionController::class, 'regencies']);
    });
    Route::prefix('public/read-on-location')->middleware('throttle:60,1')->group(function () {
        Route::get('/locations', [PublicReadOnLocationController::class, 'locations']);
        Route::get('/stats', [PublicReadOnLocationController::class, 'stats']);
        Route::post('/check-member', [PublicReadOnLocationController::class, 'checkMember']);
        Route::post('/scan', [PublicReadOnLocationController::class, 'scan']);
    });
    Route::prefix('public/guestbook')->middleware('throttle:60,1')->group(function () {
        Route::get('/options', [PublicGuestbookController::class, 'options']);
        Route::get('/stats', [PublicGuestbookController::class, 'stats']);
        Route::post('/check-member', [PublicGuestbookController::class, 'checkMember']);
        Route::post('/submit', [PublicGuestbookController::class, 'submit']);
    });
    Route::prefix('public/member-portal')->group(function () {
        Route::middleware('throttle:5,1')->group(function () {
            Route::post('/login', [PublicMemberPortalController::class, 'login']);
            Route::post('/activate-password', [PublicMemberPortalController::class, 'activatePassword']);
            Route::post('/forgot-lookup', [PublicMemberPortalController::class, 'forgotLookup']);
        });
        Route::middleware('throttle:60,1')->group(function () {
            Route::post('/change-password', [PublicMemberPortalController::class, 'changePassword']);
            Route::get('/dashboard', [PublicMemberPortalController::class, 'dashboard']);
            Route::get('/loans', [PublicMemberPortalController::class, 'loans']);
            Route::post('/loans/{itemId}/renew', [PublicMemberPortalController::class, 'renewLoan']);
            Route::get('/violations', [PublicMemberPortalController::class, 'violations']);
            Route::get('/bookings', [PublicMemberPortalController::class, 'bookings']);
            Route::get('/read-on-location', [PublicMemberPortalController::class, 'readOnLocation']);
            Route::get('/visits', [PublicMemberPortalController::class, 'visits']);
            Route::get('/donations', [PublicMemberPortalController::class, 'donations']);
            Route::get('/lockers', [PublicMemberPortalController::class, 'lockers']);
            Route::get('/profile', [PublicMemberPortalController::class, 'profile']);
            Route::get('/renewals', [PublicMemberPortalController::class, 'renewals']);
            Route::get('/favorites', [PublicMemberPortalController::class, 'favorites']);
            Route::post('/favorites', [PublicMemberPortalController::class, 'storeFavorite']);
            Route::delete('/favorites/{id}', [PublicMemberPortalController::class, 'destroyFavorite']);
            Route::get('/proposals', [PublicMemberPortalController::class, 'proposals']);
            Route::post('/proposals', [PublicMemberPortalController::class, 'storeProposal']);
            Route::delete('/proposals/{id}', [PublicMemberPortalController::class, 'destroyProposal']);
        });
    });
    Route::prefix('public/member-registration')->middleware('throttle:30,1')->group(function () {
        Route::get('/options', [PublicRegistrationController::class, 'options']);
        Route::post('/register', [PublicRegistrationController::class, 'register']);
    });
    Route::prefix('public/digital-collection')->middleware('throttle:60,1')->group(function () {
        Route::get('/home', [PublicDigitalCollectionController::class, 'home']);
        Route::get('/search', [PublicDigitalCollectionController::class, 'search']);
        Route::get('/browse', [PublicDigitalCollectionController::class, 'browse']);
    });
    Route::prefix('public/articles')->middleware('throttle:60,1')->group(function () {
        Route::get('/search', [PublicArticleController::class, 'search']);
        Route::get('/browse', [PublicArticleController::class, 'browse']);
        Route::get('/{id}', [PublicArticleController::class, 'show'])->whereNumber('id');
    });
    Route::get('/public/statistics', [PublicStatisticsController::class, 'index'])->middleware('throttle:60,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
        Route::get('/auth/my-logs', [AuthController::class, 'myLogs']);

        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
        Route::get('/branches', [BranchContextController::class, 'index']);

        // Phase 1: Members & Core Circulation + Deepening (Renewals, Bookings, Stock Opname)
        Route::prefix('members')->middleware('permission:members.*')->group(function () {
            Route::get('/guests', [Task2ExtendedController::class, 'listGuests']);
            Route::get('/guests/export', [Task2ExtendedController::class, 'exportGuests']);
            Route::post('/guests', [Task2ExtendedController::class, 'storeGuest']);
            Route::delete('/guests/{id}', [Task2ExtendedController::class, 'destroyGuest']);
            Route::get('/donations', [Task2ExtendedController::class, 'listDonations']);
            Route::post('/donations', [Task2ExtendedController::class, 'storeDonation']);
            Route::get('/import-template', [Task2ExtendedController::class, 'downloadMemberImportTemplate']);
            Route::post('/import-excel', [Task2ExtendedController::class, 'importMembersExcel']);
            Route::post('/import-csv', [Task2ExtendedController::class, 'importMembersCsv']);
            Route::get('/export', [Task2ExtendedController::class, 'exportMembers']);

            Route::get('/', [MemberController::class, 'index']);
            Route::get('/renewals', [MemberController::class, 'renewals']);
            Route::post('/batch-action', [MemberController::class, 'batchAction']);
            Route::post('/', [MemberController::class, 'store']);
            Route::get('/{id}', [MemberController::class, 'show']);
            Route::patch('/{id}', [MemberController::class, 'update']);
            Route::delete('/{id}', [MemberController::class, 'destroy']);
        });

        Route::prefix('circulation')->middleware('permission:circulation.*')->group(function () {
            Route::get('/loans', [CirculationController::class, 'recentLoans']);
            Route::post('/loans', [CirculationController::class, 'storeLoan']);
            Route::post('/loans/continues', [CirculationExtendedController::class, 'storeLoanContinues']);
            Route::delete('/loans/{id}', [CirculationController::class, 'destroyLoanItem']);
            Route::get('/violations', [CirculationExtendedController::class, 'listViolations']);
            Route::post('/violations', [CirculationExtendedController::class, 'createViolation']);
            Route::post('/violations/{id}/pay', [CirculationExtendedController::class, 'payViolation']);
            Route::delete('/violations/{id}', [CirculationExtendedController::class, 'deleteViolation']);
            Route::delete('/bookings/{id}', [CirculationExtendedController::class, 'deleteBooking']);
            Route::get('/stock-opname/sessions/{id}/detail', [CirculationExtendedController::class, 'stockOpnameDetail']);
            Route::delete('/stock-opname/sessions/{id}', [CirculationExtendedController::class, 'deleteStockOpname']);
            Route::post('/shipments/verify-barcode', [CirculationExtendedController::class, 'verifyShipmentByBarcode']);
            Route::get('/members/{memberNo}/eligibility', [CirculationController::class, 'memberEligibility']);
            Route::get('/collections/{barcode}/check', [CirculationController::class, 'checkCollection']);
            Route::post('/returns/preview', [CirculationController::class, 'previewReturn']);
            Route::post('/returns/commit', [CirculationController::class, 'commitReturn']);

            Route::post('/renewals', [CirculationExtendedController::class, 'renewLoan']);
            Route::get('/bookings', [CirculationExtendedController::class, 'listBookings']);
            Route::post('/bookings', [CirculationExtendedController::class, 'createBooking']);
            Route::post('/bookings/{id}/fulfill', [CirculationExtendedController::class, 'fulfillBooking']);
            Route::get('/stock-opname/sessions', [CirculationExtendedController::class, 'listStockOpnames']);
            Route::post('/stock-opname/sessions', [CirculationExtendedController::class, 'createStockOpname']);
            Route::post('/stock-opname/sessions/{id}/scan', [CirculationExtendedController::class, 'scanStockOpname']);
            Route::post('/stock-opname/sessions/{id}/close', [CirculationExtendedController::class, 'closeStockOpname']);
            Route::get('/reminders/due-summary', [LoanReminderController::class, 'dueSummary']);
            Route::post('/reminders/send', [LoanReminderController::class, 'sendReminders']);
        });

        // Phase 2: Acquisitions & Cataloging (MARC)
        Route::prefix('acquisitions')->middleware('permission:acquisitions.*')->group(function () {
            Route::get('/proposals', [AcquisitionController::class, 'listProposals']);
            Route::post('/proposals', [AcquisitionController::class, 'storeProposal']);
            Route::patch('/proposals/{id}', [AcquisitionController::class, 'updateProposal']);
            Route::get('/collections', [AcquisitionController::class, 'listCollections']);
            Route::post('/collections', [AcquisitionController::class, 'storeCollection']);
            Route::get('/collections/export', [Task2ExtendedController::class, 'exportCollections']);
            Route::get('/collections/import-template', [Task2ExtendedController::class, 'downloadCollectionImportTemplate']);
            Route::post('/collections/import-csv', [Task2ExtendedController::class, 'importCollectionsCsv']);
            Route::post('/collections/import-excel', [Task2ExtendedController::class, 'importCollectionsExcel']);
            Route::post('/collections/batch-action', [AcquisitionController::class, 'batchActionCollections']);
            Route::get('/collections/{id}', [AcquisitionController::class, 'showCollection']);
            Route::put('/collections/{id}', [AcquisitionController::class, 'updateCollection']);
            Route::post('/collections/{id}/quarantine', [AcquisitionController::class, 'quarantineCollection']);
            Route::post('/collections/{id}/restore', [AcquisitionController::class, 'restoreCollection']);
            Route::post('/collections/{id}/change-title', [AcquisitionController::class, 'changeCollectionTitle']);
            Route::get('/cardex-tree', [Task2ExtendedController::class, 'cardexTree']);
            Route::get('/cardex', [Task2ExtendedController::class, 'listCardex']);
            Route::post('/cardex', [Task2ExtendedController::class, 'storeCardex']);
            Route::patch('/cardex/{id}/bind', [Task2ExtendedController::class, 'bindCardex']);
            Route::patch('/cardex/{id}/unbind', [Task2ExtendedController::class, 'unbindCardex']);
            Route::delete('/cardex/{id}', [Task2ExtendedController::class, 'destroyCardex']);

            Route::get('/bindings', [BindingController::class, 'index']);
            Route::get('/bindings/candidates', [BindingController::class, 'candidates']);
            Route::post('/bindings', [BindingController::class, 'store']);
            Route::get('/bindings/{idJilid}', [BindingController::class, 'show']);
            Route::put('/bindings/{idJilid}', [BindingController::class, 'update']);
            Route::post('/bindings/{idJilid}/items', [BindingController::class, 'addItems']);
            Route::delete('/bindings/{idJilid}/items/{collectionId}', [BindingController::class, 'removeItem']);
            Route::delete('/bindings/{idJilid}', [BindingController::class, 'destroy']);
        });

        Route::prefix('catalogs')->middleware('permission:catalogs.*')->group(function () {
            Route::get('/articles', [Task2ExtendedController::class, 'listArticles']);
            Route::post('/articles', [Task2ExtendedController::class, 'storeArticle']);
            Route::put('/articles/{id}', [Task2ExtendedController::class, 'updateArticle']);
            Route::delete('/articles/{id}', [Task2ExtendedController::class, 'destroyArticle']);
            Route::get('/digital-files', [CatalogController::class, 'listDigitalFiles']);
            Route::delete('/digital-files/{id}', [CatalogController::class, 'destroyDigitalFile']);
            Route::get('/export-marc', [Task2ExtendedController::class, 'exportMarc']);
            Route::get('/export-tags-excel', [Task2ExtendedController::class, 'exportCatalogTagsExcel']);
            Route::post('/import-marc', [Task2ExtendedController::class, 'importMarc']);
            Route::get('/external-search', [ExternalCatalogController::class, 'search']);
            Route::post('/external-copy', [ExternalCatalogController::class, 'store']);
            Route::get('/', [CatalogController::class, 'index']);
            Route::post('/', [CatalogController::class, 'store']);
            Route::post('/batch-action', [CatalogController::class, 'batchAction']);
            Route::get('/{id}', [CatalogController::class, 'show']);
            Route::put('/{id}', [CatalogController::class, 'update']);
            Route::post('/{id}/copy', [Task2ExtendedController::class, 'copyCatalog']);
            Route::post('/{id}/publish', [CatalogController::class, 'publish']);
            Route::post('/{id}/digital-assets', [CatalogController::class, 'storeDigitalAsset']);
        });

        Route::get('/authority/suggest', [CatalogController::class, 'suggestAuthority']);

        // Phase 3: Supporting Services, Reports & Settings
        Route::get('/read-on-location', [SupportServiceController::class, 'listReadOnLocation']);
        Route::post('/read-on-location/scan', [SupportServiceController::class, 'scanReadOnLocation']);
        Route::delete('/read-on-location/{id}', [SupportServiceController::class, 'destroyReadOnLocation']);

        Route::get('/lockers', [SupportServiceController::class, 'listLockers']);
        Route::post('/lockers', [Task2ExtendedController::class, 'storeLocker']);
        Route::patch('/lockers/{id}', [Task2ExtendedController::class, 'updateLockerStatus']);
        Route::post('/lockers/transactions', [SupportServiceController::class, 'lockerTransaction']);

        Route::get('/deposits', [SupportServiceController::class, 'listDeposits']);
        Route::post('/deposits', [SupportServiceController::class, 'storeDeposit']);

        Route::get('/surveys', [SupportServiceController::class, 'listSurveys']);
        Route::get('/surveys/{id}/questions', [Task2ExtendedController::class, 'listSurveyQuestions']);
        Route::post('/surveys/{id}/questions', [Task2ExtendedController::class, 'storeSurveyQuestion']);
        Route::post('/surveys/{id}/responses', [SupportServiceController::class, 'storeSurveyResponse']);

        Route::get('/reports', [ReportSettingController::class, 'reportOverview']);
        Route::get('/reports/filter-options', [ReportController::class, 'filterOptions']);
        Route::get('/reports/run', [ReportController::class, 'run']);
        Route::get('/settings/legacy-db-status', [ReportSettingController::class, 'legacyDbStatus']);
        Route::get('/settings', [ReportSettingController::class, 'listSettings']);
        Route::put('/settings/{group}', [ReportSettingController::class, 'updateSettings'])
            ->middleware('permission:settings.*');

        // Task 1: RBAC, Audit Log, Physical Media Uploads & Print Data
        Route::prefix('admin')->middleware('permission:admin.*')->group(function () {
            Route::get('/users', [AdminRbacController::class, 'listUsers']);
            Route::post('/users', [AdminRbacController::class, 'storeUser']);
            Route::patch('/users/{id}', [AdminRbacController::class, 'updateUser']);
            Route::get('/roles', [AdminRbacController::class, 'listRoles']);
            Route::post('/roles', [AdminRbacController::class, 'storeRole']);
            Route::put('/roles/{id}', [AdminRbacController::class, 'updateRole']);
            Route::get('/audit-logs', [AdminRbacController::class, 'listAuditLogs']);
            Route::get('/utilities/backups', [Parity100Controller::class, 'listBackups']);
            Route::post('/utilities/backup', [Parity100Controller::class, 'createBackup']);
            Route::post('/utilities/reindex', [Parity100Controller::class, 'triggerReindex']);
        });

        // 100% Back Office Parity: Master Data, Transfers, Search Histories & SMS
        Route::get('/masters/{category}', [Parity100Controller::class, 'listMasters']);
        Route::post('/masters/{category}', [Parity100Controller::class, 'storeMaster'])->middleware('permission:settings.*');
        Route::put('/masters/{category}/{id}', [Parity100Controller::class, 'updateMaster'])->middleware('permission:settings.*');
        Route::delete('/masters/{category}/{id}', [Parity100Controller::class, 'deleteMaster'])->middleware('permission:settings.*');

        Route::prefix('transfers')->middleware('permission:acquisitions.*')->group(function () {
            Route::get('/', [Parity100Controller::class, 'listTransfers']);
            Route::post('/', [Parity100Controller::class, 'createTransfer']);
            Route::post('/{id}/receive', [Parity100Controller::class, 'receiveTransfer']);
        });

        Route::get('/analytics/search-histories', [Parity100Controller::class, 'listSearchHistories']);

        Route::get('/sms/logs', [Parity100Controller::class, 'listSmsLogs']);
        Route::post('/sms/send', [Parity100Controller::class, 'sendSms']);
        Route::post('/sms/queue-overdue', [Parity100Controller::class, 'queueOverdueReminders']);

        Route::post('/members/{id}/photo', [MediaPrintController::class, 'uploadMemberPhoto'])->middleware('permission:members.*');
        Route::post('/catalogs/{id}/cover', [MediaPrintController::class, 'uploadCatalogCover'])->middleware('permission:catalogs.*');
        Route::post('/catalogs/{id}/upload-file', [MediaPrintController::class, 'uploadCatalogDigitalFile'])->middleware('permission:catalogs.*');

        Route::prefix('print')->group(function () {
            Route::get('/member-card/{id}', [MediaPrintController::class, 'printMemberCard'])->middleware('permission:members.*');
            Route::get('/catalog-card/{id}', [MediaPrintController::class, 'printCatalogCard'])->middleware('permission:catalogs.*');
            Route::get('/collection-labels', [MediaPrintController::class, 'printCollectionLabels'])->middleware('permission:acquisitions.*');
            Route::get('/loan-receipt/{loanId}', [MediaPrintController::class, 'printLoanReceipt'])->middleware('permission:circulation.*');
            Route::get('/deposit-letter/{id}', [MediaPrintController::class, 'printDepositLetter']);
        });
    });
});
