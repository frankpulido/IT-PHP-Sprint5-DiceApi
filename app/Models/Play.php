<?php
declare(strict_types=1);
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory; // This was added by me
use Illuminate\Database\Eloquent\Casts\Attribute;  // This was added by me

/**
 * @OA\Schema(
 *     schema="Play",
 *     type="object",
 *     title="Play",
 *     required={"user_id", "dice1", "dice2", "success"},
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="user_id", type="integer", example=1),
 *     @OA\Property(property="dice1", type="integer", example=3),
 *     @OA\Property(property="dice2", type="integer", example=4),
 *     @OA\Property(property="success", type="boolean", example=true),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2024-01-01T12:00:00Z"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", example="2024-01-01T12:00:00Z")
 * )
 */
class Play extends Model
{
    use HasFactory;
    protected $table = 'plays'; // This was added by me (not really necessary because I used class plural)
    protected $fillable = [ // These are the only attributes that can be mass-assigned by faker
        'user_id',
        'dice1',
        'dice2',
        'success',
    ];

    protected $casts = [ // Attribute casting
        'user_id' => 'integer',
        'dice1' => 'integer',
        'dice2' => 'integer',
        'success' => 'boolean',
    ];
    
    protected static function boot()
    {
        parent::boot();
        static::saving(function ($play) {
            $play->success = ($play->dice1 + $play->dice2) === 7;
        });
    }

    // Relationship to User class
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
?>