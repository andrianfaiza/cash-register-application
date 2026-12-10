<!DOCTYPE html>
<html lang="{{ $appSettings->bahasa ?? 'id' }}">
<head>
    <meta charset="UTF-8">
    <title>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Company Cash Report' : 'Laporan Kas Perusahaan' }} - {{ $start->format('d M Y') }} s/d {{ $end->format('d M Y') }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 14px; color: #1e293b; margin: 20px; }
        .header { text-align: center; margin-bottom: 10px; border-bottom: 2px solid #0f172a; padding-bottom: 10px; }
        .header h1 { margin: 0; font-size: 18px; color: #0f172a; }
        .header p { margin: 4px 0 0 0; font-size: 12px; color: #64748b; }
        .header1 { text-align: center;  border-bottom: 2px solid #0f172a; padding-bottom: 10px; }
        .header1 h3 { margin: 0; color: #0f172a; }
        .header1 p { margin: 4px 0 0 0; font-size: 12px; color: #64748b; }
        .summary { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .card { border: 1px solid #cbd5e1; padding: 12px; border-radius: 6px; width: 30%; }
        .card-title { font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .card-value { font-size: 16px; font-weight: bold; margin-top: 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 12px; text-align: left; }
        th { background-color: #f8fafc; font-size: 11px; text-transform: uppercase; }
        .text-right { text-align: right; }
        .masuk { color: #16a34a; }
        .keluar { color: #dc2626; }
        .print-btn { background: #0f172a; color: #fff; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-size: 12px; margin-bottom: 20px; }
        @media print { .no-print { display: none; } }
        @media (max-width: 640px) {
            body { margin: 10px; font-size: 12px; }
            .summary { display: block; }
            .card { width: auto; margin-bottom: 10px; }
            table { display: block; overflow-x: auto; white-space: nowrap; }
        }
        @media (prefers-color-scheme: dark) {
            body { background: #0f172a; color: #e2e8f0; }
            .header, .header1 { border-color: #475569; }
            .header h1, .header1 h3, .header h2 { color: #e2e8f0 !important; }
            .header p, .header1 p, .card-title { color: #94a3b8 !important; }
            .card, th, td { border-color: #475569; }
            th { background: #1e293b; color: #e2e8f0; }
            td { background: #0f172a; color: #e2e8f0; }
        }
        @media print {
            body { background: #fff; color: #1e293b; }
            th { background: #f8fafc; color: #1e293b; }
            td { background: #fff; color: #1e293b; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="print-btn" onclick="window.print()">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Print / Save as PDF' : 'Cetak / Simpan sebagai PDF' }}</button>
    </div>

    <div class="header">
       <!-- TABEL HEADER / KOP SURAT (Tanpa Border) -->
<table style="width: 100%; border-collapse: collapse; border: none;">
    <tr>
        <!-- Kolom Kiri: Logo Perusahaan -->
        <td style="width: 20%; border: none; vertical-align: middle; text-align: left;">
            <img src="{{ asset('logo-winner.png') }}" alt="Logo" style="max-height: 110px; width: auto;">
        </td>

        <!-- Kolom Tengah: Judul & Alamat Perusahaan (Berada di Tengah Halaman) -->
        <td style="width: 60%; border: none; text-align: center; vertical-align: middle;">
            <h2 style="margin: 0; font-size: 20px; font-weight: bold; color: #1e293b; text-transform: uppercase;">
                WINNER NUSANTARA JAYA .Tbk
            </h2>
            <p style="margin: 4px 0 0 0; font-size: 11px; color: #64748b;">
                Developer, Property Agent, Agent, Interior Design
            </p>
            <p style="margin: 2px 0 0 0; font-size: 10px; color: #64748b;">
                Head Office Seraya Mas Blok H No.1 Telp. (0778) - 426066, Fax. (0778) - 458014
            </p>
        </td>

        <!-- Kolom Kanan: Penyeimbang Grid Agar Judul Benar-benar Pas di Tengah -->
        <td style="width: 20%; border: none;"></td>
    </tr>
</table>
    </div>
    <div class="header1">
        <h3>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'COMPANY CASH REPORT' : 'LAPORAN KAS PERUSAHAAN' }}</h3>
        <p>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Period' : 'Periode' }}: {{ $start->translatedFormat('d F Y') }} - {{ $end->translatedFormat('d F Y') }}</p>
    </div>

    <table style="width: 100%; margin-bottom: 25px;">
        <tr>
            <td style="border:none; padding: 0;">
                <div class="card" style="width: 90%;">
                    <div class="card-title">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Total Income' : 'Total Pemasukan' }}</div>
                    <div class="card-value masuk">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</div>
                </div>
            </td>
            <td style="border:none; padding: 0;">
                <div class="card" style="width: 90%;">
                    <div class="card-title">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Total Expenses' : 'Total Pengeluaran' }}</div>
                    <div class="card-value keluar">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</div>
                </div>
            </td>
            <td style="border:none; padding: 0;">
                <div class="card" style="width: 90%;">
                    <div class="card-title">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Net Balance' : 'Saldo Bersih' }}</div>
                    <div class="card-value">Rp {{ number_format($totalMasuk - $totalKeluar, 0, ',', '.') }}</div>
                </div>
            </td>
        </tr>
    </table>

    <h3>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Successful Cash Transactions' : 'Rincian Transaksi Kas Sukses' }}</h3>
    <table>
        <thead>
            <tr>
                <th>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No' : 'No' }}</th>
                <th>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Date' : 'Tanggal' }}</th>
                <th>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Type' : 'Tipe' }}</th>
                <th>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Responsible' : 'Penanggung Jawab' }}</th>
                <th>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Category' : 'Kategori' }}</th>
                <th>{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Description' : 'Deskripsi' }}</th>
                <th class="text-right">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'Amount' : 'Nominal' }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $index => $t)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $t->tanggal->format('d/m/Y') }}</td>
                    <td>{{ ucfirst($t->tipe) }}</td>
                    <td>{{ $t->responsible?->name ?? '-' }}</td>
                    <td>{{ ucfirst($t->kategori) }}</td>
                    <td>{{ $t->deskripsi ?: '-' }}</td>
                    <td class="text-right {{ $t->tipe === 'masuk' ? 'masuk' : 'keluar' }}">
                        {{ $t->tipe === 'masuk' ? '+' : '-' }} Rp {{ number_format($t->nominal, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center;">{{ ($appSettings->bahasa ?? 'id') === 'en' ? 'No transaction data for this period.' : 'Tidak ada data transaksi pada periode ini.' }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
