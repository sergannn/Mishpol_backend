<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PuzzleSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'puzzle_id',
        'user_id',
        'author_name',
        'answer_data',
        'notes',
        'is_correct',
    ];

    protected $casts = [
        'answer_data' => 'array',
        'is_correct' => 'boolean',
    ];

    public function puzzle(): BelongsTo
    {
        return $this->belongsTo(Puzzle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
