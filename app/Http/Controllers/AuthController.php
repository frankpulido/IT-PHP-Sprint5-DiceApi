<?php
declare(strict_types=1);
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * @OA\Tag(
 *     name="Authentication",
 *     description="Endpoints for user registration, login, and logout."
 * )
 */
class AuthController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/register",
     *     tags={"Authentication"},
     *     summary="Register a new user",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","email","password","password_confirmation"},
     *             @OA\Property(property="name", type="string", example="John Doe"),
     *             @OA\Property(property="nickname", type="string", example="johnd"),
     *             @OA\Property(property="email", type="string", format="email", example="K6A9o@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123"),
     *             @OA\Property(property="password_confirmation", type="string", format="password", example="password123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Player created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Player created successfully."),
     *             @OA\Property(property="player", type="object", ref="#/components/schemas/User"),
     *             @OA\Property(property="your_token", type="string", example="1|qwertyuiopasdfghjklzxcvbnm1234567890")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The given data was invalid."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function register (Request $request) {

        $request->headers->set('Accept', 'application/json');
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nickname' => [
                'nullable',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    if ($value !== 'anonymous' && User::where('nickname', $value)->exists()) {
                        $fail('The nickname must be unique unless it is "anonymous".');
                    }
                },
            ],
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed' // "confirm" means that 'password' == 'password_confirmation' in $request
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'nickname' => $validated['nickname'] ?? 'anonymous',
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $token = $user->createToken($request->name);

        return response()->json([
            'message' => 'Player created successfully.',
            'player' => $user,
            'your_token' => $token->plainTextToken
        ], 201);
    }

    /**
     * @OA\Post(
     *     path="/api/login",
     *     tags={"Authentication"},
     *     summary="Login a user",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email", example="K6A9o@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User logged in successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="User successfully logged in."),
     *             @OA\Property(property="player", type="object", ref="#/components/schemas/User"),
     *             @OA\Property(property="your_token", type="string", example="1|qwertyuiopasdfghjklzxcvbnm1234567890")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Incorrect password. Try again.")
     *         )
     *     )
     * )
     */
    public function login (Request $request) {

        $request->headers->set('Accept', 'application/json');
        $request->validate([
            'email' => 'required|email|exists:users',
            'password' => 'required'
        ]);

        // Case 1 : invalid email). Validate method breaks execution before reaching this line.
        $user = User::where('email', $request->email)->first(); // Case 1 (invalid email) is detected here.
        
        // Case 2: Password is incorrect (401 Unauthorized)
        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Incorrect password. Try again.',
            ], 401);
        }

        $token = $user->createToken($user->name);

        return response()->json([
            'message' => 'User successfully logged in.',
            'player' => $user,
            'your_token' => $token->plainTextToken
        ], 200);
    }

    /**
     * @OA\Post(
     *     path="/api/logout",
     *     tags={"Authentication"},
     *     summary="Logout a user",
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="User logged out successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="User successfully logged out.")
     *         )
     *     )
     * )
     */
    public function logout (Request $request) {

        $request->headers->set('Accept', 'application/json');

        $request->user()->tokens()->delete();
        return response()->json([
            'message' => 'User successfully logged out.'
        ], 200);
    }
}
?>