<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Services\CertificateService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CertificateViewController extends Controller
{
    public function __invoke(Request $request, string $code, CertificateService $certificates): BinaryFileResponse
    {
        $certificate = Certificate::where('cert_code', $code)->firstOrFail();

        abort_unless($certificate->isAccessibleBy($request->user()), 403);

        return response()->file($certificates->pdfPath($certificate), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$certificates->fileName($certificate).'"',
        ]);
    }
}
