<?php
/**
 * Laporan keuangan (PDF) — dirender DomPDF via Spatie/LaravelPdf.
 *
 * PENTING: DomPDF tidak mendukung flexbox/grid/gap. Semua tata letak
 * memakai <table> dengan lebar eksplisit (pola sama dengan mails/invoice).
 * Font memakai DejaVu Sans (font bawaan DomPDF) agar karakter "·" dan "–"
 * pada label periode tidak hilang.
 */
$trendMax = 0;
foreach ($trend as $t) {
    $trendMax = max($trendMax, (int) $t['cnt']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan - {{ now()->format('d M Y') }}</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', Arial, sans-serif;
            color: #1a2a3a;
            font-size: 10px;
            line-height: 1.45;
            background: #ffffff;
        }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; }

        .muted     { color: #6b7280; }
        .label-cap {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #8b95a5;
            margin: 0 0 8px 0;
        }
        .num-strong { font-weight: bold; color: #0f2430; }
        .right { text-align: right; }
        .center { text-align: center; }

        /* Blok kartu */
        .card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            padding: 11px 13px;
        }

        /* Header */
        .brand-cell { background: #0f2430; padding: 15px 20px; }
        .brand-name { font-size: 19px; font-weight: bold; color: #f59e0b; letter-spacing: -0.3px; }
        .brand-sub  { font-size: 9px; color: #b9c5cf; text-transform: uppercase; letter-spacing: 1.2px; margin-top: 3px; }
        .report-title { font-size: 14px; font-weight: bold; color: #0f2430; }
        .report-range { font-size: 10px; color: #5b6472; margin-top: 4px; }
        .report-gen   { font-size: 9px; color: #8b95a5; margin-top: 3px; }

        /* KPI */
        .kpi-card {
            border: 1px solid #e5e7eb;
            border-left: 3px solid #10b981;
            padding: 10px 12px;
            background: #ffffff;
        }
        .kpi-label { font-size: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.7px; color: #8b95a5; }
        .kpi-value { font-size: 15px; font-weight: bold; color: #0f2430; margin-top: 3px; letter-spacing: -0.3px; }
        .kpi-sub   { font-size: 8px; color: #6b7280; margin-top: 2px; }

        /* Tabel data */
        th {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #8b95a5;
            text-align: left;
            padding: 6px 5px;
            border-bottom: 1.5px solid #0f2430;
            background: #fbfcfd;
        }
        th.right { text-align: right; }
        td.data { padding: 4px 5px; font-size: 9px; border-bottom: 1px solid #f1f3f6; }
        tbody tr.alt td.data { background: #fafbfc; }
        tfoot td { padding: 7px 5px; font-size: 9px; border-top: 1.5px solid #0f2430; font-weight: bold; color: #0f2430; }

        /* Pagination: kartu ringkasan jangan terpotong di tengah halaman,
           sedangkan tabel rincian boleh mengalir (header diulang via thead). */
        .keep-together { page-break-inside: avoid; }
        .no-break-after { page-break-after: avoid; }

        /* Status pill */
        .pill {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 8px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #374151;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
        }
        .pill-lunas       { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .pill-konfirmasi  { background: #ffedd5; color: #9a3412; border: 1px solid #fdba74; }
        .pill-menunggu_konfirmasi { background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; }
        .pill-dibatalkan  { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

        /* Distribusi status */
        .dist-cell {
            background: #f7f9fb;
            border: 1px solid #eef1f5;
            padding: 7px 4px;
            text-align: center;
        }
        .dist-num { font-size: 16px; font-weight: bold; }
        .dist-lbl { font-size: 8px; color: #6b7280; }

        /* Pemisah & footer */
        .spacer { height: 10px; line-height: 10px; font-size: 1px; }
        .footer-note {
            margin-top: 14px;
            padding-top: 8px;
            border-top: 1px solid #e5e7eb;
            font-size: 8px;
            color: #8b95a5;
            text-align: center;
        }
    </style>
</head>
<body>

{{-- ==================== HEADER ==================== --}}
<table cellpadding="0" cellspacing="0" class="keep-together no-break-after">
    <tr>
        <td width="58%" valign="top">
            <table cellpadding="0" cellspacing="0">
                <tr>
                    <td class="brand-cell">
                        <div class="brand-name">{{ site_setting('general_company_name', 'Wardani') }}</div>
                        <div class="brand-sub">{{ site_setting('general_tagline', 'Tour Travel') }}</div>
                    </td>
                </tr>
            </table>
        </td>
        <td width="2%"></td>
        <td width="40%" valign="top" align="right">
            <div class="report-title">Laporan Keuangan</div>
            <div class="report-range">{{ $rangeLabel }}</div>
            <div class="report-gen">Dicetak: {{ now()->format('d M Y H:i') }} WIB</div>
        </td>
    </tr>
</table>

<div class="spacer">&nbsp;</div>

{{-- ==================== KPI STRIP ==================== --}}
<table cellpadding="0" cellspacing="0" class="keep-together" style="table-layout: fixed;">
    <tr>
        <td width="24.1%">
            <div class="kpi-card" style="border-left-color: #10b981;">
                <div class="kpi-label">Revenue Lunas</div>
                <div class="kpi-value">{{ format_rupiah($summary['paidRevenue']) }}</div>
                <div class="kpi-sub">Dari pemesanan berstatus lunas</div>
            </div>
        </td>
        <td width="1.2%"></td>
        <td width="24.1%">
            <div class="kpi-card" style="border-left-color: #3b82f6;">
                <div class="kpi-label">Total Pemesanan</div>
                <div class="kpi-value">{{ number_format($summary['totalBookings'], 0, ',', '.') }}</div>
                <div class="kpi-sub">{{ number_format($summary['paidPax'], 0, ',', '.') }} pax terjual</div>
            </div>
        </td>
        <td width="1.2%"></td>
        <td width="24.1%">
            <div class="kpi-card" style="border-left-color: #8b5cf6;">
                <div class="kpi-label">Rerata / Pemesanan</div>
                <div class="kpi-value">{{ format_rupiah($summary['avgTicket']) }}</div>
                <div class="kpi-sub">Per pemesanan lunas</div>
            </div>
        </td>
        <td width="1.2%"></td>
        <td width="24.1%">
            <div class="kpi-card" style="border-left-color: {{ $summary['cancelRate'] >= 20 ? '#ef4444' : '#f59e0b' }};">
                <div class="kpi-label">Rasio Batal</div>
                <div class="kpi-value" style="color: {{ $summary['cancelRate'] >= 20 ? '#dc2626' : '#166534' }};">{{ $summary['cancelRate'] }}%</div>
                <div class="kpi-sub">Dari seluruh pemesanan</div>
            </div>
        </td>
    </tr>
</table>

<div class="spacer">&nbsp;</div>

{{-- ==================== DISTRIBUSI + TREN ==================== --}}
<table cellpadding="0" cellspacing="0" class="keep-together" style="table-layout: fixed;">
    <tr>
        <td width="33%" valign="top">
            <div class="card">
                <div class="label-cap">Distribusi Status</div>
                <table cellpadding="0" cellspacing="0" style="table-layout: fixed;">
                    <tr>
                        <td width="49%" class="dist-cell">
                            <div class="dist-num" style="color: #3b82f6;">{{ $summary['dist']['menunggu_konfirmasi'] }}</div>
                            <div class="dist-lbl">Menunggu</div>
                        </td>
                        <td width="2%"></td>
                        <td width="49%" class="dist-cell">
                            <div class="dist-num" style="color: #f97316;">{{ $summary['dist']['konfirmasi'] }}</div>
                            <div class="dist-lbl">Konfirmasi</div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="3" style="padding: 4px 0 0 0; font-size: 1px; line-height: 1px;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td width="49%" class="dist-cell">
                            <div class="dist-num" style="color: #10b981;">{{ $summary['dist']['lunas'] }}</div>
                            <div class="dist-lbl">Lunas</div>
                        </td>
                        <td width="2%"></td>
                        <td width="49%" class="dist-cell">
                            <div class="dist-num" style="color: #ef4444;">{{ $summary['dist']['dibatalkan'] }}</div>
                            <div class="dist-lbl">Dibatalkan</div>
                        </td>
                    </tr>
                </table>
            </div>
        </td>
        <td width="1.5%"></td>
        <td width="65.5%" valign="top">
            <div class="card">
                <div class="label-cap">Tren {{ count($trend) }} Bulan Terakhir</div>
                <table cellpadding="0" cellspacing="0" style="table-layout: fixed;">
                    <tr>
                        <th width="13%">Bulan</th>
                        <th width="45%">Pemesanan</th>
                        <th width="12%" class="right">Jml</th>
                        <th width="30%" class="right">Revenue</th>
                    </tr>
                    @foreach($trend as $m)
                        @php
                            $barPct = $trendMax > 0 ? (int) round(((int) $m['cnt'] / $trendMax) * 100) : 0;
                            $barPct = max($m['cnt'] > 0 ? 3 : 0, min(96, $barPct));
                            // Lebar track kolom "Pemesanan" ~282px pada kertas A4 landscape.
                            $barW = (int) round(282 * $barPct / 100);
                        @endphp
                        <tr>
                            <td style="padding: 4px 4px 4px 0; font-size: 9px; color: #5b6472;">{{ $m['label'] }}</td>
                            <td style="padding: 4px 6px 4px 0;">
                                <table cellpadding="0" cellspacing="0">
                                    <tr>
                                        @if($barW > 0)
                                            <td width="{{ $barW }}px" style="background: #0f2430; height: 8px; font-size: 1px; line-height: 1px;">&nbsp;</td>
                                        @endif
                                        <td style="background: #eef1f5; height: 8px; font-size: 1px; line-height: 1px;">&nbsp;</td>
                                    </tr>
                                </table>
                            </td>
                            <td class="right" style="padding: 4px 0; font-size: 9px; font-weight: bold; color: #0f2430;">{{ $m['cnt'] }}</td>
                            <td class="right" style="padding: 4px 0; font-size: 9px; color: #5b6472;">{{ format_rupiah($m['revenue']) }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        </td>
    </tr>
</table>

<div class="spacer">&nbsp;</div>

{{-- ==================== PAKET TERLARIS ==================== --}}
<div class="card keep-together">
    <div class="label-cap">Paket Terlaris</div>
    @if(empty($topPacks))
        <div style="color: #6b7280; font-size: 9px;">Belum ada data.</div>
    @else
        <table cellpadding="0" cellspacing="0" style="table-layout: fixed;">
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="47%">Paket</th>
                    <th width="14%" class="right">Pemesanan</th>
                    <th width="10%" class="right">Pax</th>
                    <th width="24%" class="right">Revenue</th>
                </tr>
            </thead>
            <tbody>
                @foreach($topPacks as $i => $p)
                    <tr @class(['alt' => $i % 2 === 1])>
                        <td class="data num-strong">{{ $i + 1 }}</td>
                        <td class="data" style="word-wrap: break-word;"><strong>{{ $p['name'] }}</strong></td>
                        <td class="data right">{{ $p['cnt'] }}</td>
                        <td class="data right">{{ $p['pax'] }}</td>
                        <td class="data right num-strong">{{ format_rupiah($p['rev']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

<div class="spacer">&nbsp;</div>

{{-- ==================== RINCIAN PEMESANAN ==================== --}}
<div class="card">
    <div class="label-cap">Rincian Pemesanan ({{ $bookings->count() }})</div>
    @if($bookings->isEmpty())
        <div style="color: #6b7280; font-size: 9px;">Tidak ada pemesanan pada filter ini.</div>
    @else
        <table cellpadding="0" cellspacing="0" style="table-layout: fixed;">
            <thead style="display: table-header-group;">
                <tr>
                    <th width="12%">Kode</th>
                    <th width="25%">Paket</th>
                    <th width="17%">Pemesan</th>
                    <th width="10%">Tanggal</th>
                    <th width="16%">Status</th>
                    <th width="5%" class="right">Pax</th>
                    <th width="15%" class="right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($bookings as $i => $row)
                    <tr @class(['alt' => $i % 2 === 1])>
                        <td class="data num-strong" style="font-family: 'DejaVu Sans Mono', monospace; font-size: 8px; word-wrap: break-word;">{{ $row->code }}</td>
                        <td class="data" style="word-wrap: break-word;">{{ $row->package_name }}</td>
                        <td class="data" style="word-wrap: break-word;">{{ $row->nama }}</td>
                        <td class="data">{{ $row->date->format('d M Y') }}</td>
                        <td class="data">
                            <span class="pill pill-{{ $row->effectiveStatus() }}">{{ $row->statusLabel() }}</span>
                        </td>
                        <td class="data right">{{ $row->pax }}</td>
                        <td class="data right num-strong">{{ format_rupiah($row->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5">TOTAL ({{ $bookings->count() }} pemesanan)</td>
                    <td class="right">{{ number_format($summary['totalPaxSold'], 0, ',', '.') }}</td>
                    <td class="right">{{ format_rupiah($summary['totalRevenue']) }}</td>
                </tr>
            </tfoot>
        </table>
    @endif
</div>

<div class="footer-note">
    Laporan ini digenerate otomatis oleh sistem {{ site_setting('general_company_name', 'Wardani') }}
    &middot; {{ site_setting('contact_email', config('wardani.site.email')) }}
    &middot; {{ site_setting('contact_phone', config('wardani.site.phone')) }}
</div>

</body>
</html>
