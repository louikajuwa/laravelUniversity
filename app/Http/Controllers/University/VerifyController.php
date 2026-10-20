<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Services\CertificateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class VerifyController extends Controller
{
    public function __construct(private CertificateService $certificates) {}

    /** Public, no-auth certificate verification by code. */
    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cert_code' => ['required', 'string', 'max:64'],
        ]);

        $certificate = Certificate::with('user:id,name,company')
            // Codes are issued upper-case; a plain match keeps the unique index usable.
            ->where('cert_code', strtoupper(trim($data['cert_code'])))
            ->first();

        if (! $certificate) {
            return $this->ok(['valid' => false], 'No certificate matches that code.');
        }

        if (! $certificate->pdf_sha256) {
            try {
                $this->certificates->pdfPath($certificate); // records the fingerprint
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $this->ok([
            'valid' => true,
            'cert_code' => $certificate->cert_code,
            'track' => $certificate->track,
            'candidate_name' => $certificate->holderName(),
            'candidate_company' => $certificate->holderCompany(),
            'company' => $certificate->holderCompany(),
            'score_pct' => $certificate->score_pct,
            'correct_count' => $certificate->correct_count,
            'issued_date' => $certificate->issued_date?->toDateString(),
            'validation_number' => $this->certificates->validationNumber($certificate),
            'pdf_sha256' => $certificate->pdf_sha256,
        ], 'Certificate is valid.');
    }
}
