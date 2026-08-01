<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Cetak rincian satu permohonan ke berkas PDF.
 *
 * Berbeda dengan ekspor daftar yang dikerjakan di latar belakang, berkas ini
 * hanya memuat satu permohonan sehingga ringan dan langsung dikirimkan
 * sebagai balasan permintaan.
 */
class ApplicationPdfController extends Controller
{
    public function __invoke(Request $request, Application $application): Response
    {
        $this->authorize('view', $application);

        $application->load([
            'documentType',
            'applicant:id,name,institution',
            'reviewer:id,name',
            'documents' => fn ($query) => $query->orderBy('revision_no')->orderBy('id'),
            'reviews' => fn ($query) => $query->with('reviewer:id,name')->orderBy('id'),
        ]);

        $pdf = Pdf::loadView('exports.application', [
            'application' => $application,
            'printedAt' => now(),
            'printedBy' => $request->user(),
        ])->setPaper('a4');

        return $pdf->download(sprintf('permohonan-%s.pdf', $application->code));
    }
}
