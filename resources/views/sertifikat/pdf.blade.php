@php
    $logoFallbackSvg = 'data:image/svg+xml;base64,'.base64_encode(<<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 64 64" fill="none">
  <rect width="64" height="64" rx="14" fill="#3C25B1"/>
  <circle cx="32" cy="32" r="19" stroke="#DFC178" stroke-width="2.5"/>
  <path d="M23 33L29.5 39.5L42 25" stroke="#FFFFFF" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
SVG);

    $sealSvg = 'data:image/svg+xml;base64,'.base64_encode(<<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="86" height="86" viewBox="0 0 84 84" fill="none">
  <circle cx="42" cy="42" r="38" stroke="#DFC178" stroke-width="2" fill="#FFFDF8"/>
  <circle cx="42" cy="42" r="32" stroke="#6C5CE8" stroke-width="1" stroke-dasharray="3 2.5"/>
  <circle cx="42" cy="42" r="24" fill="#3C25B1"/>
  <path d="M42 25L45.2 32.1L53 33L47.2 38.2L48.8 45.8L42 41.8L35.2 45.8L36.8 38.2L31 33L38.8 32.1L42 25Z" fill="#DFC178"/>
  <text x="42" y="56" text-anchor="middle" fill="#FFFFFF" font-family="Helvetica, sans-serif" font-size="6.8" font-weight="bold" letter-spacing="1.2">SINAU</text>
</svg>
SVG);

    $fontStack = ! empty($javaneseFontPath)
        ? "'NotoSansJavanese', 'Helvetica', sans-serif"
        : "'Helvetica', sans-serif";
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sertifikat {{ $sertifikat->nomor_sertifikat }} - SINAU APP</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        @if(!empty($javaneseFontPath))
        @font-face {
            font-family: 'NotoSansJavanese';
            src: url('file://{{ str_replace('\\', '/', $javaneseFontPath) }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        @endif
        html, body {
            margin: 0;
            padding: 0;
            background-color: #F8F7FC;
            color: #1E1E2A;
            font-family: {!! $fontStack !!};
        }
        .page-canvas {
            width: 297mm;
            height: 208mm;
            border-collapse: collapse;
            background-color: #F8F7FC;
        }
        .page-pad {
            padding: 8mm 10mm;
            vertical-align: middle;
        }
        .outer-frame {
            width: 100%;
            height: 191mm;
            border-collapse: collapse;
            background-color: #FFFFFF;
            border: 1.5px solid #3C25B1;
        }
        .outer-pad {
            padding: 3.5mm;
            vertical-align: middle;
        }
        .inner-frame {
            width: 100%;
            height: 182mm;
            border-collapse: collapse;
            border: 1px solid #DFC178;
        }
        .row-header {
            height: 25mm;
            vertical-align: middle;
            padding: 4mm 12mm 0 12mm;
        }
        .header-line {
            border-bottom: 1px solid #EDE9FE;
            padding-bottom: 3.5mm;
        }
        .row-body {
            height: 115mm;
            vertical-align: middle;
            text-align: center;
            padding: 0 12mm;
        }
        .row-footer {
            height: 35mm;
            vertical-align: bottom;
            padding: 0 12mm 5.5mm 12mm;
        }
        .tbl {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-logo-box {
            width: 50px;
            height: 50px;
            border-radius: 11px;
            overflow: hidden;
            background-color: #3C25B1;
        }
        .brand-title {
            font-size: 20px;
            font-weight: bold;
            color: #3C25B1;
            letter-spacing: 1.4px;
            text-transform: uppercase;
        }
        .brand-sub {
            font-size: 11px;
            color: #646273;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-top: 2px;
        }
        .no-label {
            font-size: 10.5px;
            color: #8A8A9A;
            letter-spacing: 1.6px;
            text-transform: uppercase;
        }
        .cert-number {
            font-size: 15px;
            font-weight: bold;
            color: #1E1E2A;
            margin-top: 3px;
        }
        .kicker {
            font-size: 16px;
            font-weight: bold;
            color: #6C5CE8;
            letter-spacing: 5px;
            text-transform: uppercase;
        }
        .gold-rule {
            width: 72px;
            height: 2.5px;
            background-color: #D9B35F;
            margin: 10px auto 16px auto;
        }
        .presented-to {
            font-size: 16px;
            color: #646273;
            margin: 0 0 8px 0;
        }
        .recipient-name {
            font-size: 42px;
            font-weight: bold;
            color: #1E1E2A;
            margin: 0 auto;
            padding: 2px 30px 9px 30px;
            display: inline-block;
            border-bottom: 1.5px solid #DDD6FE;
            line-height: 1.18;
        }
        .recipient-meta {
            font-size: 15.5px;
            color: #646273;
            margin: 10px 0 18px 0;
        }
        .achievement-copy {
            font-size: 16px;
            color: #474554;
            margin: 0 0 8px 0;
        }
        .topic-label {
            font-size: 12.5px;
            font-weight: bold;
            color: #6C5CE8;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            margin-top: 4px;
        }
        .topic-name {
            font-size: 28px;
            font-weight: bold;
            color: #3C25B1;
            margin: 5px 0 18px 0;
            line-height: 1.25;
        }
        .metrics-table {
            width: 78%;
            margin: 0 auto;
            border-collapse: collapse;
            border-top: 1px solid #EDE9FE;
            border-bottom: 1px solid #EDE9FE;
        }
        .metric-cell {
            width: 33.33%;
            padding: 10px 12px;
            text-align: center;
        }
        .metric-sep {
            border-left: 1px solid #EDE9FE;
            border-right: 1px solid #EDE9FE;
        }
        .metric-val {
            font-size: 20px;
            font-weight: bold;
            color: #1E1E2A;
        }
        .metric-lbl {
            font-size: 11px;
            color: #8A8A9A;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 3px;
        }
        .footer-meta-label {
            font-size: 11px;
            color: #8A8A9A;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .footer-meta-val {
            font-size: 16px;
            font-weight: bold;
            color: #1E1E2A;
            margin-top: 3px;
        }
        .verify-code {
            font-size: 11px;
            color: #646273;
            margin-top: 5px;
        }
        .issuer-line {
            width: 165px;
            border-top: 1px solid #C4B5FD;
            margin: 6px 0 5px auto;
        }
        .issuer-name {
            font-size: 18px;
            font-weight: bold;
            color: #3C25B1;
            text-transform: uppercase;
            letter-spacing: 1.2px;
        }
        .issuer-role {
            font-size: 11.5px;
            color: #646273;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    <table class="page-canvas">
        <tr>
            <td class="page-pad">
                <table class="outer-frame">
                    <tr>
                        <td class="outer-pad">
                            <table class="inner-frame">
                                <tr>
                                    <td class="row-header">
                                        <div class="header-line">
                                            <table class="tbl">
                                                <tr>
                                                    <td style="width: 60%; vertical-align: middle;">
                                                        <table style="border-collapse: collapse;">
                                                            <tr>
                                                                <td style="vertical-align: middle; padding-right: 12px;">
                                                                    <div class="brand-logo-box">
                                                                        <img src="{{ $logoDataUri ?? $logoFallbackSvg }}" width="50" height="50" alt="SINAU APP">
                                                                    </div>
                                                                </td>
                                                                <td style="vertical-align: middle;">
                                                                    <div class="brand-title">SINAU APP</div>
                                                                    <div class="brand-sub">Platform Pembelajaran Bahasa Jawa</div>
                                                                </td>
                                                            </tr>
                                                        </table>
                                                    </td>
                                                    <td style="width: 40%; text-align: right; vertical-align: middle;">
                                                        <div class="no-label">Nomor Sertifikat</div>
                                                        <div class="cert-number">{{ $sertifikat->nomor_sertifikat }}</div>
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="row-body">
                                        <div class="kicker">Sertifikat Penyelesaian</div>
                                        <div class="gold-rule"></div>

                                        <p class="presented-to">Dengan bangga diberikan kepada</p>
                                        <div class="recipient-name">{{ $sertifikat->nama_siswa_snapshot }}</div>
                                        <div class="recipient-meta">
                                            NIS {{ $sertifikat->nis_snapshot ?: '-' }} &nbsp;&bull;&nbsp; Kelas {{ $sertifikat->kelas_snapshot ?: '-' }}
                                        </div>

                                        <p class="achievement-copy">
                                            Atas keberhasilan menyelesaikan seluruh materi pembelajaran dan evaluasi kuis pada topik
                                        </p>
                                        <div class="topic-label">Bagian {{ $sertifikat->urutan_topik_snapshot }}</div>
                                        <div class="topic-name">{{ $sertifikat->nama_topik_snapshot }}</div>

                                        <table class="metrics-table">
                                            <tr>
                                                <td class="metric-cell">
                                                    <div class="metric-val">{{ $sertifikat->total_unit_snapshot }} Unit</div>
                                                    <div class="metric-lbl">Materi Selesai</div>
                                                </td>
                                                <td class="metric-cell metric-sep">
                                                    <div class="metric-val">{{ $sertifikat->total_soal_snapshot }} Soal</div>
                                                    <div class="metric-lbl">Kuis Lulus</div>
                                                </td>
                                                <td class="metric-cell">
                                                    <div class="metric-val">{{ $sertifikat->rata_skor_snapshot }} / 100</div>
                                                    <div class="metric-lbl">Rata-rata Skor</div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="row-footer">
                                        <table class="tbl">
                                            <tr>
                                                <td style="width: 40%; vertical-align: bottom;">
                                                    <div class="footer-meta-label">Diterbitkan Pada</div>
                                                    <div class="footer-meta-val">{{ $tanggalTerbit }}</div>
                                                    <div class="verify-code">Kode: {{ $sertifikat->kode_verifikasi }}</div>
                                                </td>
                                                <td style="width: 20%; text-align: center; vertical-align: bottom;">
                                                    <img src="{{ $sealSvg }}" width="86" height="86" alt="Segel SINAU APP">
                                                </td>
                                                <td style="width: 40%; text-align: right; vertical-align: bottom;">
                                                    <div class="footer-meta-label">Diterbitkan Oleh</div>
                                                    <div class="issuer-line"></div>
                                                    <div class="issuer-name">SINAU APP</div>
                                                    <div class="issuer-role">Platform Pembelajaran Bahasa Jawa</div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
