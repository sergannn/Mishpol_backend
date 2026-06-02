<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Puzzle extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'status',
        'difficulty',
        'board_size',
        'cells_count',
        'board_data',
        'solution_data',
        'description',
        'is_featured',
        'created_by',
    ];

    protected $casts = [
        'board_data' => 'array',
        'solution_data' => 'array',
        'is_featured' => 'boolean',
    ];

    public function submissions(): HasMany
    {
        return $this->hasMany(PuzzleSubmission::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
