<?php
declare(strict_types=1);
namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Dice Game App API Documentation",
 *     description="API documentation for the Dice Game Application - Sprint 5 IT Academy",
 *     @OA\Contact(
 *         email="hello@frankpulido.com"
 *     ),
 * 
 *     @OA\License(
 *     name="Apache 2.0",
 *     url="http://www.apache.org/licenses/LICENSE-2.0.html"
 *     )
 * )
 * 
 * @OA\Server(
 *     url="http://localhost:8000/api",
 *     description="Local Development Server"
 * )
 * 
 * @OA\Server(
 *     url="https://it-php-sprint5-diceapi-production.up.railway.app/api",
 *     description="Production Server"
 * )
 * 
 * @OA\Tag(
 *     name="DiceGameAPI",
 *     description="API Endpoints for Managing Dice Game Application"
 * )
 */
abstract class Controller
{
    //
}
?>