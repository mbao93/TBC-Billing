<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    title: "Nyumbani App API",
    description: "API documentation for Nyumbani App Backend with role-based permission system",
    contact: new OA\Contact(
        email: "admin@billing.co.tz"
    )
)]
#[OA\Server(
    url: "/api/v1",
    description: "API v1 (current host)"
)]
#[OA\Server(
    url: "http://localhost:8000/api/v1",
    description: "Local development"
)]
#[OA\Server(
    url: "http://10.25.12.73/api/v1",
    description: "Server 10.25.12.73"
)]
#[OA\SecurityScheme(
    securityScheme: "bearerAuth",
    type: "http",
    name: "Authorization",
    in: "header",
    scheme: "bearer",
    bearerFormat: "JWT",
    description: "Enter your JWT token"
)]
class Controller
{
    //
}
