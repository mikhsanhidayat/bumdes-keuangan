@if(isset($isExcel))
    @yield('main_content')
@else
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333333;
            font-size: 11px;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }
        /* Kop Surat */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 3px double #1e293b;
            margin-bottom: 20px;
            padding-bottom: 10px;
        }
        .kop-logo {
            width: 80px;
            text-align: left;
            vertical-align: middle;
        }
        .kop-logo img {
            max-height: 65px;
            max-width: 80px;
        }
        .kop-text {
            text-align: center;
            vertical-align: middle;
        }
        .kop-text h2 {
            margin: 0 0 4px 0;
            font-size: 16px;
            color: #047857; /* emerald-700 */
            text-transform: uppercase;
            font-weight: bold;
        }
        .kop-text h3 {
            margin: 0 0 4px 0;
            font-size: 12px;
            color: #475569;
            font-weight: 500;
        }
        .kop-text p {
            margin: 0;
            font-size: 9px;
            color: #64748b;
        }
        /* Title & Meta */
        .report-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 5px;
            color: #1e293b;
        }
        .report-meta {
            text-align: center;
            font-size: 10px;
            color: #64748b;
            margin-bottom: 20px;
        }
        /* Data Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .data-table th {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            font-size: 10px;
            font-weight: bold;
            text-align: left;
            color: #475569;
            text-transform: uppercase;
        }
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 10px;
            vertical-align: middle;
        }
        .data-table tr:nth-child(even) {
            background-color: #f8fafc/30;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: bold;
        }
        .text-emerald {
            color: #059669;
        }
        .text-red {
            color: #dc2626;
        }
        /* Signature Section */
        .signature-container {
            width: 100%;
            margin-top: 30px;
            page-break-inside: avoid;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding-top: 10px;
            border: none !important;
        }
        .sig-space {
            height: 60px;
            position: relative;
        }
        .sig-image {
            max-height: 55px;
            display: block;
            margin: 0 auto;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
            color: #1e293b;
        }
        .sig-nip {
            font-size: 9px;
            color: #64748b;
            margin-top: 2px;
        }
    </style>
</head>
<body>

    <!-- Letterhead (Kop Surat) -->
    <table class="kop-table">
        <tr>
            @if($logoBase64)
                <td class="kop-logo">
                    <img src="{{ $logoBase64 }}" alt="Logo BUMDes">
                </td>
            @endif
            <td class="kop-text" style="{{ !$logoBase64 ? 'padding-left: 80px;' : '' }}">
                <h2>{{ $profile->name ?? 'BUMDes Karya Mandiri Sejahtera' }}</h2>
                <h3>Badan Hukum No: {{ $profile->legal_number ?? 'AHU-0012345.AH.01.33.2026' }}</h3>
                <p>Alamat: {{ $profile->address ?? 'Alamat BUMDes Belum Diatur' }}</p>
                <p>Telp/Email: {{ $profile->phone ?? '-' }} | {{ $profile->email ?? '-' }}</p>
            </td>
            <!-- Balance helper empty column to keep center alignment perfect -->
            @if($logoBase64)
                <td style="width: 80px;"></td>
            @endif
        </tr>
    </table>

    <!-- Title of Report -->
    <div class="report-title">@yield('report_name')</div>
    
    <!-- Metadata/Filters -->
    <div class="report-meta">
        @yield('report_meta')
    </div>

    <!-- Main Content -->
    @yield('main_content')

    <!-- Sign-off / Signatures -->
    <div class="signature-container">
        <table class="signature-table">
            <tr>
                <td></td>
                <td>
                    <p>{{ $profile->report_location ?? 'Desa' }}, {{ \Carbon\Carbon::now()->format('d M Y') }}</p>
                </td>
            </tr>
            <tr>
                <td>
                    <p class="font-bold" style="margin-bottom: 2px;">Mengetahui,</p>
                    <p class="font-bold">Direktur BUMDes</p>
                    <div class="sig-space"></div>
                    <p class="sig-name">{{ $profile->director_name ?? 'Direktur BUMDes' }}</p>
                    <p class="sig-nip">NIP: {{ $profile->director_nip ?? '-' }}</p>
                </td>
                <td>
                    <p class="font-bold" style="margin-bottom: 2px;">Disusun Oleh,</p>
                    <p class="font-bold">Bendahara Keuangan</p>
                    <div class="sig-space">
                        @if($sigBase64)
                            <img src="{{ $sigBase64 }}" class="sig-image" alt="Tanda Tangan Bendahara">
                        @endif
                    </div>
                    <p class="sig-name">{{ $profile->treasurer_name ?? 'Bendahara BUMDes' }}</p>
                    <p class="sig-nip">NIP: {{ $profile->treasurer_nip ?? '-' }}</p>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
@endif
