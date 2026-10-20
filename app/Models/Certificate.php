<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'attempt_id', 'user_id', 'candidate_name', 'candidate_company', 'track', 'cert_code',
    'score_pct', 'correct_count', 'pdf_path', 'pdf_sha256', 'issued_date',
])]
class Certificate extends Model
{
    protected function casts(): array
    {
        return [
            'score_pct' => 'float',
            'issued_date' => 'date',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Holder name as printed on the certificate (snapshot, falling back to the live user). */
    public function holderName(): string
    {
        return (string) ($this->candidate_name ?? $this->user?->name);
    }

    public function holderCompany(): ?string
    {
        return $this->candidate_name !== null ? $this->candidate_company : $this->user?->company;
    }

    /** Only the certificate holder or an admin may open the PDF. */
    public function isAccessibleBy(?User $user): bool
    {
        return $user !== null && ($user->isAdmin() || $user->id === $this->user_id);
    }
}
