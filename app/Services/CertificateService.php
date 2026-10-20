<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Certificate;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CertificateService
{
    /** Private disk (storage/app/private) — never web-reachable. */
    private const DISK = 'local';

    private const DIR = 'certificates';

    /**
     * Issue (or return existing) certificate row for a passed attempt.
     * The PDF is rendered separately via pdfPath() so a slow/failed render
     * never holds the attempt lock or rolls back the score.
     */
    public function issue(Attempt $attempt, User $user, int $totalQuestions): Certificate
    {
        $existing = Certificate::where('attempt_id', $attempt->id)->first();
        if ($existing) {
            return $existing;
        }

        $prefix = $attempt->track === 'advanced' ? 'ADV' : 'BSC';
        do {
            $certCode = sprintf('RQU-%s-%s', $prefix, strtoupper(Str::random(8)));
        } while (Certificate::where('cert_code', $certCode)->exists());

        $scorePct = $totalQuestions > 0 ? round($attempt->correct_count / $totalQuestions * 100, 2) : 0;

        return Certificate::create([
            'attempt_id' => $attempt->id,
            'user_id' => $user->id,
            'candidate_name' => $user->name,
            'candidate_company' => $user->company,
            'track' => $attempt->track,
            'cert_code' => $certCode,
            'score_pct' => $scorePct,
            'correct_count' => $attempt->correct_count,
            // Calendar date where the candidate is, not the UTC date.
            'issued_date' => Carbon::now(config('app.display_timezone'))->toDateString(),
        ]);
    }

    /**
     * Absolute path of the certificate PDF on the private disk. A missing file,
     * or one whose bytes no longer match the recorded fingerprint, is re-rendered.
     */
    public function pdfPath(Certificate $certificate): string
    {
        $disk = Storage::disk(self::DISK);
        $path = $certificate->pdf_path;
        $usable = $path && str_starts_with($path, self::DIR.'/') && $disk->exists($path);

        if ($usable && $certificate->pdf_sha256 && hash('sha256', $disk->get($path)) !== $certificate->pdf_sha256) {
            Log::warning('Certificate PDF does not match its recorded SHA-256; re-rendering.', ['cert_code' => $certificate->cert_code]);
            $usable = false;
        }

        if (! $usable) {
            $this->render($certificate);
        } elseif (! $certificate->pdf_sha256) {
            $certificate->forceFill(['pdf_sha256' => hash('sha256', $disk->get($path))])->save();
        }

        return $disk->path($certificate->pdf_path);
    }

    /** (Re)render the PDF, store it privately and record its fingerprint. Returns the replaced path, if any. */
    public function render(Certificate $certificate): ?string
    {
        $disk = Storage::disk(self::DISK);
        $previous = $certificate->pdf_path;
        $target = self::DIR.'/'.$this->fileName($certificate);
        $bytes = $this->renderPdf($certificate);

        $disk->put($target, $bytes);
        $certificate->forceFill(['pdf_path' => $target, 'pdf_sha256' => hash('sha256', $bytes)])->save();

        return $previous !== $target ? $previous : null;
    }

    public function fileName(Certificate $certificate): string
    {
        return 'Northwind_Certificate_'.$certificate->cert_code.'.pdf';
    }

    public function validationNumber(Certificate $certificate): string
    {
        $initials = (new User(['name' => $certificate->holderName()]))->initials();
        $year = optional($certificate->issued_date)->format('Y') ?? Carbon::now()->format('Y');

        return sprintf('VN-%s-%03d-%s-%s', $year, $certificate->id, strtoupper($certificate->track[0]), $initials);
    }

    private function renderPdf(Certificate $certificate): string
    {
        return Pdf::loadView('certificate', [
            'certificate' => $certificate,
            'validation_number' => $this->validationNumber($certificate),
        ])->setPaper('a4', 'landscape')->output();
    }
}
