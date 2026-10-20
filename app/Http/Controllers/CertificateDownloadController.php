<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Services\CertificateService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CertificateDownloadController extends Controller
{
    public function __invoke(Request $request, string $code, CertificateService $certificates): BinaryFileResponse
    {
        $certificate = Certificate::where('cert_code', $code)->firstOrFail();

        abort_unless($certificate->isAccessibleBy($request->user()), 403);

        return response()->download(
            $certificates->pdfPath($certificate),
            $certificates->fileName($certificate),
            ['Content-Type' => 'application/pdf'],
        );
    }
}
