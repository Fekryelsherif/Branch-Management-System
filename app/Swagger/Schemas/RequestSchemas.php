<?php
namespace App\Swagger\Schemas;
/**
 * @OA\Schema(schema="ApiResponse", type="object",
 *     @OA\Property(property="message", type="string", example="Successful response")
 * )
 * @OA\Schema(schema="ErrorResponse", type="object",
 *     @OA\Property(property="message", type="string", example="Error message")
 * )
 * @OA\Schema(schema="LoginRequest", type="object", required={"email","password"},
 *     @OA\Property(property="email", type="string", format="email", example="employee@example.com"),
 *     @OA\Property(property="password", type="string", format="password", example="your-password")
 * )
 * @OA\Schema(schema="RegisterRequest", type="object", required={"fname","lname","email","password","password_confirmation"},
 *     @OA\Property(property="fname", type="string", example="Ahmed"),
 *     @OA\Property(property="lname", type="string", example="Fekry"),
 *     @OA\Property(property="email", type="string", format="email", example="employee@example.com"),
 *     @OA\Property(property="password", type="string", format="password", example="your-password"),
 *     @OA\Property(property="password_confirmation", type="string", format="password", example="your-password"),
 *     @OA\Property(property="phone", type="string", example="01000000000"),
 *     @OA\Property(property="branch_id", type="integer", example=1)
 * )
 * @OA\Schema(schema="SaleRequest", type="object", required={"client_id","source_type","source_id","items"},
 *     @OA\Property(property="client_id", type="integer", example=1),
 *     @OA\Property(property="source_type", type="string", enum={"target","challenge"}, example="target"),
 *     @OA\Property(property="source_id", type="integer", example=1),
 *     @OA\Property(property="items", type="array", @OA\Items(type="object",
 *         @OA\Property(property="service_id", type="integer", example=1),
 *         @OA\Property(property="quantity", type="integer", example=2)
 *     ))
 * )
 * @OA\Schema(schema="ObjectRequest", type="object", description="Request fields depend on the endpoint; see validation rules in the controller.")
 */
class RequestSchemas {}
