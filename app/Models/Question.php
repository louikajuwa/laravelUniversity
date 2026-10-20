<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'track', 'category', 'question_text',
    'option_a', 'option_b', 'option_c', 'option_d',
    'correct_option', 'image_path', 'is_active', 'created_by',
])]
class Question extends Model
{
    protected function casts(): array
    {
        return [
            'correct_option' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Public-safe payload (no correct answer leaked). */
    public function toCandidatePayload(): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'question_text' => $this->question_text,
            'image_path' => $this->image_path,
            'options' => [
                $this->option_a,
                $this->option_b,
                $this->option_c,
                $this->option_d,
            ],
        ];
    }
}
