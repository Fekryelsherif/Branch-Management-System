<?php
namespace App\Swagger;
/**
 * @OA\OpenApi(
 *     @OA\Info(
 *         title="Branch Management API",
 *         version="1.0.0",
 *         description="Multi-branch sales management API: owner, region manager, branch manager and employee roles, regions and branches, targets and challenges, sales with commissions, clients, advance requests, notes, notifications and CSV/PDF exports.",
 *         @OA\Contact(name="Ahmed Fekry", url="https://github.com/Fekryelsherif")
 *     ),
 *     @OA\Server(url=L5_SWAGGER_CONST_HOST, description="Configured API server")
 * )
 * @OA\SecurityScheme(securityScheme="sanctumAuth", type="http", scheme="bearer", bearerFormat="Sanctum")
 */
class SwaggerInfo {}
