<?php
namespace App\Swagger\Endpoints;
/**
 * @OA\Tag(name="Employee", description="Employee endpoints")
 */
class EmployeeEndpoints
{
    /**
     * @OA\Get(
     *     path="/api/employee/ClientsServices", operationId="get_api_employee_clientsservices", summary="ClientController indexOfClientService", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_clientsservices() {}
    /**
     * @OA\Get(
     *     path="/api/employee/challenges", operationId="get_api_employee_challenges", summary="ChallengeRespondController myChallenges", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_challenges() {}
    /**
     * @OA\Get(
     *     path="/api/employee/challenges/active", operationId="get_api_employee_challenges_active", summary="ChallengeProgressController employeeActiveChallenges", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_challenges_active() {}
    /**
     * @OA\Post(
     *     path="/api/employee/challenges/{challengeId}/respond", operationId="post_api_employee_challenges_challengeid_respond", summary="ChallengeRespondController respond", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="challengeId", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ObjectRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function post_api_employee_challenges_challengeid_respond() {}
    /**
     * @OA\Get(
     *     path="/api/employee/challenges/{id}/progress", operationId="get_api_employee_challenges_id_progress", summary="ChallengeProgressController employeeProgress", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_challenges_id_progress() {}
    /**
     * @OA\Put(
     *     path="/api/employee/client/{clientId}", operationId="put_api_employee_client_clientid", summary="ClientController updateClientServices", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="clientId", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ObjectRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function put_api_employee_client_clientid() {}
    /**
     * @OA\Get(
     *     path="/api/employee/clients", operationId="get_api_employee_clients", summary="ClientController indexClients", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_clients() {}
    /**
     * @OA\Post(
     *     path="/api/employee/clients", operationId="post_api_employee_clients", summary="ClientController store", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ObjectRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function post_api_employee_clients() {}
    /**
     * @OA\Get(
     *     path="/api/employee/clients/{id}", operationId="get_api_employee_clients_id", summary="ClientController show", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_clients_id() {}
    /**
     * @OA\Put(
     *     path="/api/employee/clients/{id}", operationId="put_api_employee_clients_id", summary="ClientController update", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ObjectRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function put_api_employee_clients_id() {}
    /**
     * @OA\Delete(
     *     path="/api/employee/clients/{id}", operationId="delete_api_employee_clients_id", summary="ClientController destroy", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function delete_api_employee_clients_id() {}
    /**
     * @OA\Get(
     *     path="/api/employee/dashboard/export/csv", operationId="get_api_employee_dashboard_export_csv", summary="EmployeeDashboardController exportEmployeeDashboardCsv", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_dashboard_export_csv() {}
    /**
     * @OA\Get(
     *     path="/api/employee/dashboard/export/pdf", operationId="get_api_employee_dashboard_export_pdf", summary="EmployeeDashboardController exportEmployeeDashboardpdf", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_dashboard_export_pdf() {}
    /**
     * @OA\Get(
     *     path="/api/employee/dashboard/overview", operationId="get_api_employee_dashboard_overview", summary="EmployeeDashboardController employeeOverview", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_dashboard_overview() {}
    /**
     * @OA\Get(
     *     path="/api/employee/dashboard/performance", operationId="get_api_employee_dashboard_performance", summary="EmployeeDashboardController employeePerformanceDetails", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_dashboard_performance() {}
    /**
     * @OA\Get(
     *     path="/api/employee/dashboard/sales", operationId="get_api_employee_dashboard_sales", summary="EmployeeDashboardController employeeSalesDetails", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_dashboard_sales() {}
    /**
     * @OA\Get(
     *     path="/api/employee/dashboard/services", operationId="get_api_employee_dashboard_services", summary="EmployeeDashboardController employeeServiceDetails", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_dashboard_services() {}
    /**
     * @OA\Get(
     *     path="/api/employee/my-targets", operationId="get_api_employee_my_targets", summary="TargetController myTargets", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_my_targets() {}
    /**
     * @OA\Get(
     *     path="/api/employee/my-targets/{id}", operationId="get_api_employee_my_targets_id", summary="TargetController showMyTarget", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_my_targets_id() {}
    /**
     * @OA\Get(
     *     path="/api/employee/my_challenges", operationId="get_api_employee_my_challenges", summary="ChallengeController myChallenges", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_my_challenges() {}
    /**
     * @OA\Get(
     *     path="/api/employee/my_challenges/{id}", operationId="get_api_employee_my_challenges_id", summary="ChallengeController showMyChallenge", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_my_challenges_id() {}
    /**
     * @OA\Get(
     *     path="/api/employee/profile", operationId="get_api_employee_profile", summary="ClientController profile", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_profile() {}
    /**
     * @OA\Put(
     *     path="/api/employee/profile", operationId="put_api_employee_profile", summary="ClientController updateProfile", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ObjectRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function put_api_employee_profile() {}
    /**
     * @OA\Delete(
     *     path="/api/employee/profile", operationId="delete_api_employee_profile", summary="ClientController deleteProfile", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function delete_api_employee_profile() {}
    /**
     * @OA\Post(
     *     path="/api/employee/sales", operationId="post_api_employee_sales", summary="SalesController store", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/SaleRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function post_api_employee_sales() {}
    /**
     * @OA\Get(
     *     path="/api/employee/sales/export/csv", operationId="get_api_employee_sales_export_csv", summary="SalesController exportCsv", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_sales_export_csv() {}
    /**
     * @OA\Get(
     *     path="/api/employee/sales/export/pdf", operationId="get_api_employee_sales_export_pdf", summary="SalesController exportPdf", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_sales_export_pdf() {}
    /**
     * @OA\Put(
     *     path="/api/employee/service/{serviceId}", operationId="put_api_employee_service_serviceid", summary="ClientController updateServiceClients", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="serviceId", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ObjectRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function put_api_employee_service_serviceid() {}
    /**
     * @OA\Get(
     *     path="/api/employee/services", operationId="get_api_employee_services", summary="ClientController indexServices", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_services() {}
    /**
     * @OA\Post(
     *     path="/api/employee/storeClientsServices", operationId="post_api_employee_storeclientsservices", summary="ClientController storeClientService", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ObjectRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function post_api_employee_storeclientsservices() {}
    /**
     * @OA\Get(
     *     path="/api/employee/targets/recreate", operationId="get_api_employee_targets_recreate", summary="TargetRecreateController index", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_targets_recreate() {}
    /**
     * @OA\Post(
     *     path="/api/employee/targets/recreate", operationId="post_api_employee_targets_recreate", summary="TargetRecreateController store", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ObjectRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function post_api_employee_targets_recreate() {}
    /**
     * @OA\Get(
     *     path="/api/employee/targets/recreate/{id}", operationId="get_api_employee_targets_recreate_id", summary="TargetRecreateController show", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function get_api_employee_targets_recreate_id() {}
    /**
     * @OA\Put(
     *     path="/api/employee/targets/recreate/{id}", operationId="put_api_employee_targets_recreate_id", summary="TargetRecreateController update", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ObjectRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function put_api_employee_targets_recreate_id() {}
    /**
     * @OA\Delete(
     *     path="/api/employee/targets/recreate/{id}", operationId="delete_api_employee_targets_recreate_id", summary="TargetRecreateController destroy", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function delete_api_employee_targets_recreate_id() {}
    /**
     * @OA\Delete(
     *     path="/api/employee/{clientId}/{serviceId}", operationId="delete_api_employee_clientid_serviceid", summary="ClientController detachServiceFromClient", tags={"Employee"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\Parameter(name="clientId", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="serviceId", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function delete_api_employee_clientid_serviceid() {}
}
