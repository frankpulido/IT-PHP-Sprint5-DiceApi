<?php
declare(strict_types=1);
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Play;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * @OA\Tag(
 *     name="Admin",
 *     description="API Endpoints for Admin Operations"
 * )
 */
class AdminController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/admin/players",
     *     tags={"Admin"},
     *     summary="Create a new player (admin only)",
     *     description="Creates a new player with the provided details. Accessible only by admin users.",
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
     *             @OA\Property(property="player", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="nickname", type="string", example="johnd"),
     *                 @OA\Property(property="email", type="string", format="email", example="K6A9o@example.com"),
     *                 @OA\Property(property="created_at", type="string", format="date-time", example="2023-09-01T10:00:00Z"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time", example="2023-09-01T10:00:00Z")
     *             ),
     *             @OA\Property(property="token", type="string", example="token123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The nickname must be unique unless it is anonymous")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Forbidden.")
     *         )
     *     )
     * )
     */
    public function store(Request $request)
    {
        // Create a new player (must be registered first and having email address confirmed)
        $request->headers->set('Accept', 'application/json');
        
        // Restrict to admin
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            //'nickname' => 'nullable|string|max:255',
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

        $player = User::create([
            'name' => $validated['name'],
            'nickname' => $validated['nickname'] ?? 'anonymous',
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $token = $player->createToken($request->name);

        return response()->json([
            'message' => 'Player created successfully.',
            'player' => $player,
            'your_token' => $token->plainTextToken
        ], 201);
    }


    /**
     * @OA\Get(
     *     path="/api/admin/players",
     *     tags={"Admin"},
     *     summary="List all players with their average success rates (admin only)",
     *     description="Retrieves a list of all players along with their average success rates. Accessible only by admin users.",
     *     @OA\Response(
     *         response=200,
     *         description="List of all players and their average success rates.",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="List of all players and their average success rates."),
     *             @OA\Property(property="total_players", type="integer", example=10),
     *             @OA\Property(property="players", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="John Doe"),
     *                     @OA\Property(property="nickname", type="string", example="johnd"),
     *                     @OA\Property(property="total_throws", type="integer", example=5),
     *                     @OA\Property(property="average_success_rate", type="string", example="0.6000")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Forbidden.")
     *         )
     *     )
     * )
     */
    public function index(Request $request)
    {
        // List all players with their success rates
        $request->headers->set('Accept', 'application/json');
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $users = User::all();
        $total_players = User::count();
        $players = [];
        // Calculate average success rate for each player and dinamically adds attribute 'average_success_rate'
        foreach ($users as $user) {
            $players[] = [
                'id' => $user->id,
                'name' => $user->name,
                'nickname' => $user->nickname,
                'total_throws' => $user->total_throws = $user->plays()->count() ?? 0,
                'average_success_rate' => number_format($user->plays()->avg('success') ?? 0, 4) // String but at least rounds decimals
            ];
        }

        return response()->json([
            'message' => 'List of all players and their average success rates.',
            'total_players' => $total_players,
            'players' => $players
        ], 200);
    }


    /**
     * @OA\Get(
     *     path="/api/admin/ranking",
     *     tags={"Admin"},
     *     summary="Average success across all plays (all players) (admin only)",
     *     description="Retrieves the average success across all plays (all players). Accessible only by admin users.",
     *     @OA\Response(
     *         response=200,
     *         description="Average success across all plays (all players).",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Average success across all plays (all players)."),
     *             @OA\Property(property="total_throws", type="integer", example=10),
     *             @OA\Property(property="total_successes", type="integer", example=5),
     *             @OA\Property(property="average_success_rate", type="string", example="0.6000")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Forbidden.")
     *         )
     *     )
     * )
     */
    public function ranking(Request $request)
    {
        // Average success across all plays (all players)
        $request->headers->set('Accept', 'application/json');
        // Restrict to admin
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $total_throws = Play::count();
        $total_successes = Play::where('success', 1)->count();
        $average_success_rate = Play::avg('success') ?? 0;

        return response()->json([
            'message' => 'Average success across all plays (all players).',
            'total_throws' => $total_throws,
            'total_successes' => $total_successes,
            'average_success_rate' => $average_success_rate
        ], 200);
    }

    
    /**
     * @OA\Get(
     *     path="/api/admin/ranking/loser",
     *     tags={"Admin"},
     *     summary="Player with the lowest success rate (admin only)",
     *     description="Retrieves the player with the lowest success rate. Accessible only by admin users.",
     *     @OA\Response(
     *         response=200,
     *         description="Player with the lowest success rate.",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Player with the LOWEST success rate."),
     *             @OA\Property(property="loser", type="object",
     *                 @OA\Property(property="id", type="integer", example=2),
     *                 @OA\Property(property="name", type="string", example="Jane Smith"),
     *                 @OA\Property(property="nickname", type="string", example="janes"),
     *                 @OA\Property(property="total_throws", type="integer", example=5),
     *                 @OA\Property(property="average_success_rate", type="string", example="0.2000")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Forbidden.")
     *         )
     *     )
     * )
     */
    public function loser(Request $request)
    {
        // Player with the lowest success rate
        $request->headers->set('Accept', 'application/json');
        // Restrict to admin
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $players = collect($this->index($request)->original['players']);
        $players = $players->where('total_throws', '>', 0); // Filter players with total_throws > 0 using where
        $loser = $players->sortBy('average_success_rate')->first();

        return response()->json([
            'message' => 'Player with the LOWEST success rate.',
            'loser' => $loser,
        ], 200);
    }


    /**
     * @OA\Get(
     *     path="/api/admin/ranking/winner",
     *     tags={"Admin"},
     *     summary="Player with the highest success rate (admin only)",
     *     description="Retrieves the player with the highest success rate. Accessible only by admin users.",
     *     @OA\Response(
     *         response=200,
     *         description="Player with the highest success rate.",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Player with the HIGHEST success rate."),
     *             @OA\Property(property="winner", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="nickname", type="string", example="johnd"),
     *                 @OA\Property(property="total_throws", type="integer", example=5),
     *                 @OA\Property(property="average_success_rate", type="string", example="0.8000")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Forbidden.")
     *         )
     *     )
     * )
     */
    public function winner(Request $request)
    {
        // Player with the highest success rate
        $request->headers->set('Accept', 'application/json');
        // Restrict to admin
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }
        
        $players = collect($this->index($request)->original['players']);
        $winner = $players->sortByDesc('average_success_rate')->first();

        return response()->json([
            'message' => 'Player with the HIGHEST success rate.',
            'winner' => $winner,
        ], 200);
    }
}
?>