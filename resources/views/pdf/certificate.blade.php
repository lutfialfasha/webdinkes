<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sertifikat Magang</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        body {
            font-family: "DejaVu Sans", Arial, Helvetica, sans-serif;
            color: #111827;
            margin: 0;
            padding: 0;
            font-size: 11.5pt;
            line-height: 1.5;
        }

        .frame-outer {
            border: 5px solid #c59b27;
            padding: 4px;
            background-color: #fffdf4;
        }

        .frame-middle {
            border: 2px solid #e0bd4c;
            padding: 4px;
        }

        .frame-inner {
            border: 1.5px solid #9c7208;
            background-color: #ffffff;
            padding: 22px 30px 26px 30px;
            min-height: 242mm;
            box-sizing: border-box;
        }

        .kop-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }

        .kop-logo-cell {
            width: 82px;
            vertical-align: middle;
            text-align: center;
        }

        .kop-logo {
            width: 68px;
            height: auto;
        }

        .kop-text-cell {
            text-align: center;
            vertical-align: middle;
            padding-right: 10px;
        }

        .kop-gov {
            font-size: 11.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 0;
            line-height: 1.25;
        }

        .kop-org {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 1px 0 3px 0;
            line-height: 1.25;
        }

        .kop-detail {
            font-size: 8.6pt;
            color: #1f2937;
            margin: 0;
            line-height: 1.38;
        }

        .kop-rule {
            border-top: 2.5px solid #111827;
            border-bottom: 1px solid #111827;
            height: 2px;
            margin: 8px 0 24px 0;
        }

        .title-block {
            text-align: center;
            margin-bottom: 26px;
        }

        .title-main {
            font-size: 21pt;
            font-weight: normal;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin: 0 0 4px 0;
            color: #111827;
        }

        .title-number {
            font-size: 10.5pt;
            margin: 0;
            color: #1f2937;
        }

        .body-section {
            padding: 0 12px;
        }

        .intro-line {
            margin: 0 0 20px 0;
            font-size: 11pt;
        }

        .identity-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 22px 0;
            font-size: 11pt;
        }

        .identity-table td {
            padding: 4px 0;
            vertical-align: top;
        }

        .id-label {
            width: 38%;
            padding-left: 16px !important;
            white-space: nowrap;
        }

        .id-colon {
            width: 4%;
            text-align: center;
        }

        .id-value {
            width: 58%;
            font-weight: bold;
        }

        .statement-line {
            margin: 0 0 46px 0;
            text-align: justify;
            font-size: 11pt;
            line-height: 1.75;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 32px;
        }

        .meta-cell {
            width: 48%;
            vertical-align: bottom;
            font-size: 8pt;
            color: #6b7280;
            padding-bottom: 4px;
        }

        .signature-cell {
            width: 52%;
            vertical-align: top;
            text-align: left;
            padding-left: 28px;
            font-size: 10.8pt;
            line-height: 1.45;
        }

        .signature-space {
            height: 68px;
            margin: 4px 0;
        }

        .signature-img {
            max-height: 64px;
            max-width: 170px;
        }

        .signer-name {
            font-weight: bold;
            margin: 0;
        }

        .signer-nip {
            margin: 1px 0 0 0;
        }
    </style>
</head>
<body>
    @php
        $issuedDate = $certificate->issued_at
            ->timezone(config('app.timezone', 'Asia/Makassar'))
            ->locale('id')
            ->translatedFormat('d F Y');
        $startDate = $certificate->start_date->locale('id')->translatedFormat('d F Y');
        $endDate = $certificate->end_date->locale('id')->translatedFormat('d F Y');

        $headerNameUpper = mb_strtoupper((string) $certificate->header_institution_name, 'UTF-8');
        $kopUnitTitle = str_contains($headerNameUpper, 'DINAS KESEHATAN KOTA BANJARMASIN')
            ? 'DINAS KESEHATAN'
            : $headerNameUpper;
    @endphp

    <div class="frame-outer">
        <div class="frame-middle">
            <div class="frame-inner">
                <table class="kop-table">
                    <tr>
                        <td class="kop-logo-cell">
                            @if ($logoDataUri)
                                <img src="{{ $logoDataUri }}" alt="Logo Pemerintah Kota Banjarmasin" class="kop-logo">
                            @endif
                        </td>
                        <td class="kop-text-cell">
                            <p class="kop-gov">PEMERINTAH KOTA BANJARMASIN</p>
                            <p class="kop-org">{{ $kopUnitTitle }}</p>
                            @if ($certificate->header_institution_address)
                                <p class="kop-detail">{{ $certificate->header_institution_address }}</p>
                            @else
                                <p class="kop-detail">Jalan Pramuka Kompl. Tirta Dharma (PDAM) km.6 Banjarmasin</p>
                                <p class="kop-detail">Kode Pos 70238 Telepon (0511)4281348 Faks. (0511)4281348</p>
                                <p class="kop-detail">E-mail : dinkes@banjarmasinkota.go.id</p>
                                <p class="kop-detail">Website : www.dinkes.banjarmasinkota.go.id</p>
                            @endif
                        </td>
                    </tr>
                </table>

                <div class="kop-rule"></div>

                <div class="title-block">
                    <p class="title-main">SERTIFIKAT</p>
                    <p class="title-number">Nomor : {{ $certificate->certificate_number }}</p>
                </div>

                <div class="body-section">
                    <p class="intro-line">
                        Kepala Dinas Kesehatan Kota Banjarmasin, menerangkan bahwa :
                    </p>

                    <table class="identity-table">
                        <tr>
                            <td class="id-label">Nama</td>
                            <td class="id-colon">:</td>
                            <td class="id-value">{{ $certificate->student_name }}</td>
                        </tr>
                        <tr>
                            <td class="id-label">Institusi Pendidikan</td>
                            <td class="id-colon">:</td>
                            <td class="id-value">{{ $certificate->institution_name }}</td>
                        </tr>
                        <tr>
                            <td class="id-label">Unit Penempatan</td>
                            <td class="id-colon">:</td>
                            <td class="id-value">{{ $certificate->unit_name }}</td>
                        </tr>
                        @if ($certificate->show_final_score && $certificate->final_score !== null)
                            <tr>
                                <td class="id-label">Nilai Akhir Magang</td>
                                <td class="id-colon">:</td>
                                <td class="id-value">{{ number_format((float) $certificate->final_score, 2, ',', '.') }}</td>
                            </tr>
                        @endif
                    </table>

                    <p class="statement-line">
                        Telah melaksanakan kegiatan Praktik Kerja / Magang di
                        {{ $certificate->header_institution_name }}
                        pada Tanggal {{ $startDate }} sampai dengan {{ $endDate }}.
                    </p>

                    <table class="footer-table">
                        <tr>
                            <td class="meta-cell"></td>
                            <td class="signature-cell">
                                <div>Banjarmasin, {{ $issuedDate }}</div>
                                <div>{{ $certificate->signer_title }}</div>

                                <div class="signature-space">
                                    @if ($signatureDataUri)
                                        <img src="{{ $signatureDataUri }}" alt="Tanda Tangan" class="signature-img">
                                    @endif
                                </div>

                                <p class="signer-name">{{ $certificate->signer_name }}</p>
                                @if ($certificate->signer_nip)
                                    <p class="signer-nip">NIP. {{ $certificate->signer_nip }}</p>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
