<?php

use App\Http\Controllers\Api\AreaManager\BranchManagerController;
use App\Http\Controllers\Api\AreaManager\RegionStatsController;
use App\Http\Controllers\Api\AreaManager\RegionTargetController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\BranchManager\BranchDashboardController;
use App\Http\Controllers\Api\BranchManager\ChallengeController;
use App\Http\Controllers\Api\BranchManager\EmployeeController;
use App\Http\Controllers\Api\BranchManager\TargetController;
use App\Http\Controllers\Api\ChallengeProgressController;
use App\Http\Controllers\Api\Employee\ChallengeRespondController;
use App\Http\Controllers\Api\Employee\ClientController;
use App\Http\Controllers\Api\Employee\EmployeeDashboardController;
use App\Http\Controllers\Api\Employee\LoanController;
use App\Http\Controllers\Api\Employee\NoteController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\Owner\OwnerDashboardController;
use App\Http\Controllers\Api\Owner\RegionController;
use App\Http\Controllers\Api\Owner\RegionManagerController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\SalesController;
use App\Http\Controllers\Api\ServiceCommissionController;
use App\Http\Controllers\Api\TargetRecreateController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Role hierarchy: owner -> region-manager -> branch-manager -> employee.
| Public registration creates employees only; privileged roles are created
| by their superior through the dedicated endpoints below.
*/

Route::post('/register', [AuthController::class, 'registerEmployee'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::delete('/profile', [ProfileController::class, 'destroy']);
    Route::get('/cities', [BranchController::class, 'getCities']);

    Route::get('notifications', [NotificationController::class, 'index']);
    Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
    Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('notifications/{id}/unread', [NotificationController::class, 'markUnread']);

    // Notes & advance requests: employee creates, branch manager reviews.
    Route::post('notes', [NoteController::class, 'store']);
    Route::get('notes', [NoteController::class, 'index']);
    Route::put('notes/{id}/review', [NoteController::class, 'markReviewed']);
    Route::get('my-notes', [NoteController::class, 'myNotes']);
    Route::get('my-notes/{id}', [NoteController::class, 'show']);
    Route::put('my-notes/{id}', [NoteController::class, 'update']);
    Route::delete('my-notes/{id}', [NoteController::class, 'destroy']);

    Route::post('loans', [LoanController::class, 'store']);
    Route::get('loans', [LoanController::class, 'index']);
    Route::put('loans/{id}/approve', [LoanController::class, 'approve']);
    Route::put('loans/{id}/reject', [LoanController::class, 'reject']);
    Route::get('my-loans', [LoanController::class, 'myLoans']);
    Route::get('my-loans/{id}', [LoanController::class, 'show']);
    Route::put('my-loans/{id}', [LoanController::class, 'update']);
    Route::delete('my-loans/{id}', [LoanController::class, 'destroy']);

    // Sales: employee writes, employee/branch-manager read own scope.
    Route::get('sales', [SalesController::class, 'index']);
    Route::get('sales/export/csv', [SalesController::class, 'exportCsv']);
    Route::get('sales/export/pdf', [SalesController::class, 'exportPdf']);
    Route::get('sales/{id}', [SalesController::class, 'show']);
    Route::middleware('employee')->group(function () {
        Route::post('sales', [SalesController::class, 'store']);
        Route::put('sales/{id}', [SalesController::class, 'update']);
        Route::delete('sales/{id}', [SalesController::class, 'destroy']);
    });

    // Branches: owner or region-manager (scoped in controller).
    Route::get('/branches', [BranchController::class, 'index']);
    Route::post('/branches', [BranchController::class, 'store']);
    Route::get('/branches/{id}', [BranchController::class, 'show']);
    Route::put('branches/{id}', [BranchController::class, 'update']);
    Route::delete('branches/{id}', [BranchController::class, 'destroy']);
});

// Employee
Route::middleware(['auth:sanctum', 'employee'])->prefix('employee')->group(function () {
    Route::get('clients', [ClientController::class, 'indexClients']);
    Route::post('clients', [ClientController::class, 'store']);
    Route::get('clients/{id}', [ClientController::class, 'show']);
    Route::put('clients/{id}', [ClientController::class, 'update']);
    Route::delete('clients/{id}', [ClientController::class, 'destroy']);
    Route::post('storeClientsServices', [ClientController::class, 'storeClientService']);
    Route::get('ClientsServices', [ClientController::class, 'indexOfClientService']);
    Route::get('services', [ClientController::class, 'indexServices']);
    Route::put('client/{clientId}', [ClientController::class, 'updateClientServices']);
    Route::put('service/{serviceId}', [ClientController::class, 'updateServiceClients']);
    Route::delete('{clientId}/{serviceId}', [ClientController::class, 'detachServiceFromClient']);

    Route::get('profile', [ClientController::class, 'profile']);
    Route::put('profile', [ClientController::class, 'updateProfile']);
    Route::delete('profile', [ClientController::class, 'deleteProfile']);

    Route::get('my-targets', [TargetController::class, 'myTargets']);
    Route::get('my-targets/{id}', [TargetController::class, 'showMyTarget']);
    Route::get('my_challenges', [ChallengeController::class, 'myChallenges']);
    Route::get('my_challenges/{id}', [ChallengeController::class, 'showMyChallenge']);
    Route::get('challenges', [ChallengeRespondController::class, 'myChallenges']);
    Route::post('challenges/{challengeId}/respond', [ChallengeRespondController::class, 'respond']);
    Route::get('challenges/active', [ChallengeProgressController::class, 'employeeActiveChallenges']);
    Route::get('challenges/{id}/progress', [ChallengeProgressController::class, 'employeeProgress']);

    Route::post('sales', [SalesController::class, 'store']);
    Route::get('sales/export/csv', [SalesController::class, 'exportCsv']);
    Route::get('sales/export/pdf', [SalesController::class, 'exportPdf']);

    Route::get('dashboard/overview', [EmployeeDashboardController::class, 'employeeOverview']);
    Route::get('dashboard/performance', [EmployeeDashboardController::class, 'employeePerformanceDetails']);
    Route::get('dashboard/services', [EmployeeDashboardController::class, 'employeeServiceDetails']);
    Route::get('dashboard/sales', [EmployeeDashboardController::class, 'employeeSalesDetails']);
    Route::get('dashboard/export/csv', [EmployeeDashboardController::class, 'exportEmployeeDashboardCsv']);
    Route::get('dashboard/export/pdf', [EmployeeDashboardController::class, 'exportEmployeeDashboardpdf']);

    Route::get('targets/recreate', [TargetRecreateController::class, 'index']);
    Route::get('targets/recreate/{id}', [TargetRecreateController::class, 'show']);
    Route::post('targets/recreate', [TargetRecreateController::class, 'store']);
    Route::put('targets/recreate/{id}', [TargetRecreateController::class, 'update']);
    Route::delete('targets/recreate/{id}', [TargetRecreateController::class, 'destroy']);
});

// Branch manager
Route::middleware(['auth:sanctum', 'branch-manager'])->prefix('branch-manager')->group(function () {
    Route::get('targets', [TargetController::class, 'index']);
    Route::post('targets', [TargetController::class, 'store']);
    Route::get('targets/employee/{employeeId}', [TargetController::class, 'getEmployeeTargets']);
    Route::get('targets/{id}', [TargetController::class, 'show']);
    Route::put('targets/{id}', [TargetController::class, 'update']);
    Route::delete('targets/{id}', [TargetController::class, 'destroy']);

    Route::get('challenges/overview', [ChallengeProgressController::class, 'managerOverview']);
    Route::get('challenges', [ChallengeController::class, 'index']);
    Route::post('challenges', [ChallengeController::class, 'store']);
    Route::get('challenges/{id}', [ChallengeController::class, 'show']);
    Route::put('challenges/{id}', [ChallengeController::class, 'update']);
    Route::delete('challenges/{id}', [ChallengeController::class, 'destroy']);
    Route::get('challenges/{id}/progress', [ChallengeProgressController::class, 'managerProgress']);
    Route::post('challenges/{id}/participants', [ChallengeController::class, 'addParticipants']);
    Route::delete('challenges/{id}/participants/{employeeId}', [ChallengeController::class, 'removeParticipant']);
    Route::get('employee_challenges/{employeeId}', [ChallengeController::class, 'employeeChallenges']);

    Route::get('service-commissions', [ServiceCommissionController::class, 'index']);
    Route::post('service-commissions', [ServiceCommissionController::class, 'store']);
    Route::get('service-commissions/{id}', [ServiceCommissionController::class, 'show']);
    Route::put('service-commissions/{id}', [ServiceCommissionController::class, 'update']);
    Route::delete('service-commissions/{id}', [ServiceCommissionController::class, 'destroy']);

    Route::get('employees', [EmployeeController::class, 'index']);
    Route::post('employees', [EmployeeController::class, 'store']);
    Route::get('employees/{id}', [EmployeeController::class, 'show']);
    Route::put('employees/{id}', [EmployeeController::class, 'update']);
    Route::delete('employees/{id}', [EmployeeController::class, 'destroy']);

    Route::get('dashboard/summary', [BranchDashboardController::class, 'branchSummary']);
    Route::get('dashboard/employees', [BranchDashboardController::class, 'branchEmployeesDetails']);
    Route::get('dashboard/sales', [BranchDashboardController::class, 'branchEmployeesSales']);
    Route::get('dashboard/export/csv', [BranchDashboardController::class, 'exportBranchDashboardCsv']);
    Route::get('dashboard/export/pdf', [BranchDashboardController::class, 'exportBranchDashboardpdf']);
});

// Region manager
Route::middleware(['auth:sanctum', 'region-manager'])->group(function () {
    Route::get('branch-managers', [BranchManagerController::class, 'index']);
    Route::post('branch-managers', [BranchManagerController::class, 'store']);
    Route::get('branch-managers/{id}', [BranchManagerController::class, 'show']);
    Route::put('branch-managers/{id}', [BranchManagerController::class, 'update']);
    Route::delete('branch-managers/{id}', [BranchManagerController::class, 'destroy']);

    Route::prefix('area-manager')->group(function () {
        Route::get('region-targets', [RegionTargetController::class, 'index']);
        Route::post('region-targets', [RegionTargetController::class, 'store']);
        Route::get('region-targets/{id}', [RegionTargetController::class, 'show']);
        Route::put('region-targets/{id}', [RegionTargetController::class, 'update']);
        Route::delete('region-targets/{id}', [RegionTargetController::class, 'destroy']);
    });

    Route::get('region/stats/branches', [RegionStatsController::class, 'branchesSummary']);
    Route::get('region/stats/branch/{branchId}/employees', [RegionStatsController::class, 'branchEmployees']);
    Route::get('region/stats/branch/{branchId}/sales', [RegionStatsController::class, 'branchSales']);
    Route::get('region/stats/export/csv', [RegionStatsController::class, 'exportRegionDashboardCsv']);
    Route::get('region/stats/export/pdf', [RegionStatsController::class, 'exportRegionDashboardPdf']);
});

// Owner
Route::middleware(['auth:sanctum', 'owner'])->prefix('owner')->group(function () {
    Route::get('region-managers', [RegionManagerController::class, 'index']);
    Route::post('region-managers', [RegionManagerController::class, 'store']);
    Route::get('region-managers/{id}', [RegionManagerController::class, 'show']);
    Route::put('region-managers/{id}', [RegionManagerController::class, 'update']);
    Route::delete('region-managers/{id}', [RegionManagerController::class, 'destroy']);

    Route::get('regions', [RegionController::class, 'index']);
    Route::post('regions', [RegionController::class, 'store']);
    Route::get('regions/{id}', [RegionController::class, 'show']);
    Route::put('regions/{id}', [RegionController::class, 'update']);
    Route::delete('regions/{id}', [RegionController::class, 'destroy']);

    Route::get('branches-summary', [OwnerDashboardController::class, 'allBranchesSummaryForOwner']);
    Route::get('branch-employees', [OwnerDashboardController::class, 'allBranchEmployeesForOwner']);
    Route::get('branch-sales', [OwnerDashboardController::class, 'allBranchSalesForOwner']);
    Route::get('branches-summary/csv', [OwnerDashboardController::class, 'exportOwnerDashboardCsv']);
    Route::get('branches-summary/pdf', [OwnerDashboardController::class, 'exportOwnerDashboardPdf']);
});
