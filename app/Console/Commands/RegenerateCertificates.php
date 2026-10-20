<?php

namespace App\Console\Commands;

use App\Models\Certificate;
use App\Services\CertificateService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RegenerateCertificates extends Command
{
    protected $signature = 'certificates:regenerate {--purge-legacy : Delete PDFs left in public/legacy_certificates}';

    protected $description = 'Re-render every certificate PDF into private storage and record its SHA-256 fingerprint';

    public function handle(CertificateService $certificates): int
    {
        $done = 0;
        $failed = 0;

        Certificate::with('user')->orderBy('id')->each(function (Certificate $certificate) use ($certificates, &$done, &$failed) {
            try {
                $previous = $certificates->render($certificate);

                // Remove the superseded private copy; legacy public files are handled below.
                if ($previous && str_starts_with($previous, 'certificates/')) {
                    Storage::disk('local')->delete($previous);
                }
                $done++;
            } catch (Throwable $e) {
                report($e);
                $this->error("{$certificate->cert_code}: {$e->getMessage()}");
                $failed++;
            }
        });

        $this->info("Regenerated {$done} certificate(s), {$failed} failed.");

        if ($this->option('purge-legacy')) {
            if ($failed > 0) {
                $this->warn('Skipping legacy purge because some certificates failed to regenerate.');

                return self::FAILURE;
            }

            $dir = public_path('legacy_certificates');
            $files = File::isDirectory($dir) ? File::glob($dir.'/*.pdf') : [];
            File::delete($files);
            if (File::isDirectory($dir) && count(File::allFiles($dir, true)) === 0) {
                File::deleteDirectory($dir);
            }
            $this->info('Deleted '.count($files).' legacy public PDF(s).');
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
