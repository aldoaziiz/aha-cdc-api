<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: A4 portrait; margin: 32mm 20mm 27mm; }
        body { color: #333; font-family: "Times New Roman", Times, serif; font-size: 12pt; line-height: 1.42; }
        .top-art { position: absolute; left: -20mm; top: -32mm; width: 210mm; height: 30mm; z-index: 0; }
        .bottom-art { position: fixed; left: -20mm; bottom: -27mm; width: 210mm; height: 27mm; z-index: 0; }
        .report-header, .title, .section, .signature { position: relative; z-index: 1; }
        .report-header { width: 100%; border-collapse: collapse; margin: 0 0 28px; font-family: Arial, Helvetica, sans-serif; }
        .report-header td { border: 0; padding: 0; vertical-align: top; }
        .logo-cell { width: 155px; padding-right: 18px !important; }
        .logo-frame { width: 170px; height: 120px; overflow: hidden; }
        .logo { display: block; width: 190px; height: 190px; margin: -42px 0 0 -5px; }
        .header-copy { padding-left: 20px !important; }
        .header-copy-table { border-collapse: collapse; }
        .header-copy-table td { border: 0; padding: 0; vertical-align: top; }
        .header-divider { border-left: 3px solid #7b3f8c !important; width: 1px; padding-left: 20px !important; }
        .header-text { white-space: nowrap; }
        .brand { color: #343434; font-size: 20px; line-height: 1.2; font-weight: bold; margin-bottom: 8px; }
        .header-line { font-size: 11.5px; line-height: 1.55; }
        .title { color: #783c8a; font-size: 22px; font-weight: bold; text-align: center; margin: 0 0 38px; }
        .section { margin: 0 0 23px; page-break-inside: auto; }
        .section-title { color: #783c8a; border-bottom: 1px solid #dca9ea; font-size: 14pt; font-weight: bold; margin: 0 0 7px; padding-bottom: 5px; page-break-after: avoid; }
        .identity { width: 100%; border-collapse: collapse; margin: 0 0 12px 8px; }
        .identity td { border: 0; padding: 4px 8px; vertical-align: top; }
        .identity-label { width: 165px; background: #f2e8f5; font-weight: bold; }
        .rich-text p { margin: 0 0 7px; page-break-inside: avoid; }
        .rich-text ul, .rich-text ol { list-style: none; margin: 5px 0 8px; padding-left: 0; }
        .rich-text ul { counter-reset: report-bullet; }
        .rich-text ol { counter-reset: report-number; }
        .rich-text li { display: block; position: relative; margin: 0 0 5px; padding-left: 20px; }
        .rich-text ul li:before { content: "•"; position: absolute; left: 4px; top: 0; }
        .rich-text ol li { counter-increment: report-number; }
        .rich-text ol li:before { content: counter(report-number) "."; position: absolute; left: 0; top: 0; }
        .rich-text h2, .rich-text h3 { color: #60466a; font-size: 13pt; margin: 13px 0 3px; page-break-after: avoid; }
        .rich-text blockquote { border-left: 3px solid #d5a3df; color: #555; margin: 8px 0; padding-left: 10px; }
        .signature { width: 100%; margin-top: 28px; page-break-inside: avoid; }
        .signature-cell { width: 45%; margin-left: auto; text-align: center; }
        .signature-location { margin-bottom: 8px; }
        .signature-role { font-weight: bold; }
        .signature-line { margin-top: 90px; border-bottom: 1px dotted #333; height: 1px; }
    </style>
</head>
<body>
    <img class="top-art" src="{{ public_path('assets/images/assessment-report-top.svg') }}" alt="">
    <img class="bottom-art" src="{{ public_path('assets/images/assessment-report-bottom.svg') }}" alt="">

    <table class="report-header">
        <tr>
            <td class="logo-cell">
                <div class="logo-frame"><img class="logo" src="{{ public_path('assets/images/ahacdc-logo.jpeg') }}" alt="AHA! CDC"></div>
            </td>
            <td class="header-copy">
                <table class="header-copy-table">
                    <tr>
                        <td class="header-divider">
                            <div class="header-text">
                                <div class="brand">AHA! CHILD DEVELOPMENT CENTER</div>
                                <div class="header-line">Jalan Gelatik P7 BTN PKT Bontang</div>
                                <div class="header-line">Klinik Satelit 3, Jalan Letjen S. Parman No. 5 Kanaan, Bontang</div>
                                <div class="header-line">Klinik IA Medika, Jalan M. Effendi Blok Y3 BTN PKT, Bontang</div>
                                <div class="header-line">Telp / WhatsApp: 0896-9032-7150 | Email: ahacdc.therapy@gmail.com</div>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <h1 class="title">LAPORAN HASIL ASESMEN</h1>

    @php
        $snapshot = $report->child_snapshot ?? [];
        $birthDate = $snapshot['birth_date'] ?? null;
        $age = $birthDate ? \Carbon\Carbon::parse($birthDate)->diff($report->assessment_date)->y : null;
        $guardians = collect($snapshot['guardians'] ?? []);
        $guardianNames = $guardians->map(fn ($guardian) => trim(($guardian['name'] ?? '').(empty($guardian['role']) ? '' : ' ('.$guardian['role'].')')))->filter()->implode(', ');
        $guardianPhones = $guardians->map(fn ($guardian) => trim(($guardian['phone'] ?? '').(empty($guardian['role']) ? '' : ' ('.$guardian['role'].')')))->filter()->implode(', ');
        $gender = $snapshot['gender'] ?? '-';
        $genderKey = strtolower(trim((string) $gender));
        if (in_array($genderKey, ['male', 'm'], true)) $gender = 'L';
        elseif (in_array($genderKey, ['female', 'f'], true)) $gender = 'P';
    @endphp

    <section class="section">
        <h2 class="section-title">IDENTITAS ANAK</h2>
        <table class="identity">
            <tr><td class="identity-label">Nama</td><td>{{ $snapshot['name'] ?? '-' }}</td></tr>
            <tr><td class="identity-label">Tanggal Lahir</td><td>{{ !empty($birthDate) ? \Carbon\Carbon::parse($birthDate)->locale('id')->translatedFormat('j F Y') : '-' }}</td></tr>
            <tr><td class="identity-label">Usia</td><td>{{ $age !== null ? $age.' tahun' : '-' }}</td></tr>
            <tr><td class="identity-label">Jenis Kelamin</td><td>{{ $gender }}</td></tr>
            <tr><td class="identity-label">Sekolah / Kelas</td><td>{{ collect([$snapshot['school'] ?? null, $snapshot['school_class'] ?? null])->filter()->implode(' / ') ?: '-' }}</td></tr>
            <tr><td class="identity-label">Nama Orang Tua</td><td>{{ $guardianNames ?: '-' }}</td></tr>
            <tr><td class="identity-label">No Telepon</td><td>{{ $guardianPhones ?: '-' }}</td></tr>
            <tr><td class="identity-label">Tanggal Asesmen</td><td>{{ $report->assessment_date->locale('id')->translatedFormat('j F Y') }}</td></tr>
            <tr><td class="identity-label">Asesor</td><td>{{ $report->assessor_name_snapshot }}</td></tr>
            <tr><td class="identity-label">Jenis Asesmen</td><td>{{ $report->assessment_type }}</td></tr>
        </table>
    </section>

    <section class="section">
        <h2 class="section-title">TUJUAN ASESMEN</h2>
        <div class="rich-text">{!! $report->objective !!}</div>
    </section>

    <section class="section">
        <h2 class="section-title">HASIL ASESMEN</h2>
        <div class="rich-text">{!! $report->findings !!}</div>
    </section>

    <section class="section">
        <h2 class="section-title">KEKUATAN ANAK</h2>
        <div class="rich-text">{!! $report->strengths !!}</div>
    </section>

    <section class="section">
        <h2 class="section-title">AREA YANG MEMBUTUHKAN DUKUNGAN</h2>
        <div class="rich-text">{!! $report->support_areas !!}</div>
    </section>

    <section class="section">
        <h2 class="section-title">KESIMPULAN</h2>
        <div class="rich-text">{!! $report->conclusion !!}</div>
    </section>

    <section class="section">
        <h2 class="section-title">REKOMENDASI</h2>
        <div class="rich-text">{!! $report->recommendations !!}</div>
    </section>

    <table class="signature">
        <tr>
            <td></td>
            <td class="signature-cell">
                <div class="signature-location">Bontang, {{ $report->assessment_date->locale('id')->translatedFormat('j F Y') }}</div>
                <div class="signature-role">Pemeriksa</div>
                <div class="signature-line"></div>
            </td>
        </tr>
    </table>
</body>
</html>
