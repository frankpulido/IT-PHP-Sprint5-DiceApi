<?php
declare(strict_types=1);
namespace App\Http\Controllers;

use App\Models\Play;
use App\Models\User;
use Illuminate\Http\Request;
//use Laravel\Sanctum\PersonalAccessToken;

/**
 * @OA\Tag(
 *     name="Plays",
 *     description="Endpoints for managing player plays."
 * )
 */
class PlayController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/players/{id}/plays",
     *     tags={"Plays"},
     *     summary="Record a new play for a player",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the player",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Play recorded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Play recorded successfully."),
     *             @OA\Property(property="play", type="object", ref="#/components/schemas/Play")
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
    public function play(Request $request, $id)
    {
        // Roll the dice and store the new play
        $request->headers->set('Accept', 'application/json');
        $user = $request->user();

        // Check if the authenticated user's ID matches the ID in the route
        if ($user->id != $id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        // Roll both dice
        $dice1 = random_int(1, 6);
        $dice2 = random_int(1, 6);

        // Calculate success
        $success = ($dice1 + $dice2) === 7;

        // Create a new play
        $play = $request->user()->plays()->create([ // Rely entirely on auth:sanctum middleware to validate the user.
            'dice1' => $dice1,
            'dice2' => $dice2,
            'success' => $success,
        ]);

        // Return the play details
        return response()->json([
            'message' => 'Play recorded successfully.',
            'play' => $play,
        ], 201);
    }


    /**
     * @OA\Delete(
     *     path="/api/players/{id}/plays",
     *     tags={"Plays"},
     *     summary="Delete all plays for a specific player",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the player",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="All plays for the player have been deleted",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="All plays for user johnd have been deleted.")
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
    public function destroy(Request $request, $id)
    {
        // Delete all plays for a specific player
        $request->headers->set('Accept', 'application/json');
        $user = $request->user();
        if ($user->id != $id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        Play::where('user_id', $user->id)->delete();

        return response()->json([
            'message' => "All plays for user {$user->nickname} have been deleted."
        ], 200);
    }


    /**
     * @OA\Get(
     *     path="/api/players/{id}/plays",
     *     tags={"Plays"},
     *     summary="Get all plays for a specific player",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the player",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of all plays for the player",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="All plays for user johnd"),
     *             @OA\Property(
     *                 property="plays",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/Play")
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
    public function history(Request $request, $id)
    {
        // Get all plays for a specific player
        $request->headers->set('Accept', 'application/json');
        $user = $request->user();
        if ($user->id != $id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $plays = Play::where('user_id', $user->id)->get();

        return response()->json([
            'message' => "All plays for user {$user->nickname}",
            'plays' => $plays
        ], 200);
    }


    /**
     * @OA\Put(
     *     path="/api/players/{id}",
     *     tags={"Players"},
     *     summary="Update a player's name and nickname",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the player",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", example="John Doe"),
     *             @OA\Property(property="nickname", type="string", example="johnd")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User data updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="User data updated successfully."),
     *             @OA\Property(property="user", type="object", ref="#/components/schemas/User")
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
    public function update(Request $request, $id)
    {
        // Update a player's name and nickname
        $request->headers->set('Accept', 'application/json');
        $user = $request->user();
        if ($user->id != $id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nickname' => 'nullable|string|max:255',
        ]);

        $user->update([
            'name' => $validated['name'],
            'nickname' => $validated['nickname'] ?? $user->nickname, // Keep current nickname if not provided. When not unique the Model will reject change.
        ]);
    
        return response()->json([
            'message' => 'User data updated successfully.',
            'user' => $user,
        ], 200);
    }
    
}
?>