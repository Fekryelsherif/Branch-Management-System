<?php
namespace App\Swagger\Endpoints;
/**
 * @OA\Tag(name="Authentication", description="Authentication endpoints")
 */
class AuthEndpoints
{
    /**
     * @OA\Post(
     *     path="/api/login", operationId="post_api_login", summary="AuthController login", tags={"Authentication"},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/LoginRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function post_api_login() {}
    /**
     * @OA\Post(
     *     path="/api/logout", operationId="post_api_logout", summary="AuthController logout", tags={"Authentication"},
     *     security={{"sanctumAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/ObjectRequest"))),
     *     @OA\Response(response=200, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=403, description="Forbidden", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function post_api_logout() {}
    /**
     * @OA\Post(
     *     path="/api/register", operationId="post_api_register", summary="AuthController registerEmployee", tags={"Authentication"},
     *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="application/json", @OA\Schema(ref="#/components/schemas/RegisterRequest"))),
     *     @OA\Response(response=201, description="Successful response", @OA\JsonContent(ref="#/components/schemas/ApiResponse")),
     *     @OA\Response(response=404, description="Not found", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function post_api_register() {}
}
