<?php
namespace App\Swagger;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Branch Management API',
    description: 'Multi-branch sales management API: owner, region manager, branch manager and employee roles, regions and branches, targets and challenges, sales with commissions, clients, advance requests, notes, notifications and CSV/PDF exports.',
    contact: new OA\Contact(name: 'Ahmed Fekry', url: 'https://github.com/Fekryelsherif')
)]
#[OA\Server(url: '/', description: 'Configured API server')]
#[OA\SecurityScheme(securityScheme: 'sanctumAuth', type: 'http', scheme: 'bearer', bearerFormat: 'Sanctum')]
class SwaggerInfo {}
