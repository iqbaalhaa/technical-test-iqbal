<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Permohonan {{ $application->code }}</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 11px; color: #1e293b; margin: 0; }
        h1 { font-size: 15px; margin: 0 0 2px; }
        h2 { font-size: 12px; margin: 18px 0 6px; padding-bottom: 4px; border-bottom: 1px solid #cbd5e1; }
        .muted { color: #64748b; font-size: 10px; }
        .header { border-bottom: 2px solid #1e293b; padding-bottom: 10px; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; vertical-align: top; padding: 5px 6px; }
        .facts th { width: 150px; color: #64748b; font-weight: normal; }
        .grid th, .grid td { border-bottom: 1px solid #e2e8f0; font-size: 10px; }
        .grid th { background: #f1f5f9; }
        .badge { display: inline-block; padding: 2px 7px; border: 1px solid #94a3b8; border-radius: 9px; font-size: 10px; }
        .footer { position: fixed; bottom: -18px; left: 0; right: 0; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ config('app.name') }}</h1>
        <p class="muted">Rincian Permohonan Dokumen Kelayakan</p>
    </div>

    <h2>Identitas Permohonan</h2>
    <table class="facts">
        <tr><th>Nomor Permohonan</th><td><strong>{{ $application->code }}</strong></td></tr>
        <tr><th>Judul</th><td>{{ $application->title }}</td></tr>
        <tr><th>Jenis Dokumen</th><td>{{ $application->documentType?->name }}</td></tr>
        <tr><th>Status</th><td><span class="badge">{{ $application->status->label() }}</span></td></tr>
        <tr><th>Tahap Revisi</th><td>{{ $application->current_revision === 0 ? 'Pengajuan awal' : 'Revisi ke-'.$application->current_revision }}</td></tr>
        <tr><th>Pemohon</th><td>{{ $application->applicant?->name }}{{ $application->applicant?->institution ? ' - '.$application->applicant->institution : '' }}</td></tr>
        <tr><th>Penilai</th><td>{{ $application->reviewer?->name ?? 'Belum ditugaskan' }}</td></tr>
        <tr><th>Dikirim</th><td>{{ $application->submitted_at?->format('d/m/Y H:i') ?? '-' }}</td></tr>
        <tr><th>Keputusan</th><td>{{ $application->decided_at?->format('d/m/Y H:i') ?? '-' }}</td></tr>
    </table>

    @if ($application->description)
        <h2>Uraian</h2>
        <p>{{ $application->description }}</p>
    @endif

    <h2>Dokumen Terlampir</h2>
    @if ($application->documents->isEmpty())
        <p class="muted">Tidak ada dokumen terlampir.</p>
    @else
        <table class="grid">
            <thead>
                <tr><th>Nama Berkas</th><th>Revisi</th><th>Diunggah</th></tr>
            </thead>
            <tbody>
                @foreach ($application->documents as $document)
                    <tr>
                        <td>{{ $document->original_name }}</td>
                        <td>{{ $document->revision_no === 0 ? 'Pengajuan awal' : 'Revisi ke-'.$document->revision_no }}</td>
                        <td>{{ $document->created_at?->format('d/m/Y H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Riwayat Penilaian</h2>
    @if ($application->reviews->isEmpty())
        <p class="muted">Belum ada catatan penilaian.</p>
    @else
        <table class="grid">
            <thead>
                <tr><th>Tanggal</th><th>Penilai</th><th>Keputusan</th><th>Catatan</th></tr>
            </thead>
            <tbody>
                @foreach ($application->reviews as $review)
                    <tr>
                        <td>{{ $review->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $review->reviewer?->name }}</td>
                        <td>{{ $review->decision?->label() ?? 'Catatan' }}</td>
                        <td>{{ $review->note }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer muted">
        Dicetak {{ $printedAt->format('d/m/Y H:i') }} oleh {{ $printedBy->name }}
    </div>
</body>
</html>
