<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Permohonan Peminjaman Aset - {{ $loan->kode_transaksi }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Times New Roman', Times, serif;
        }
        body {
            background-color: #f1f5f9;
            padding: 30px 15px;
            color: #000000;
        }
        .no-print-toolbar {
            max-width: 800px;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .btn-print {
            background-color: #1e3a8a;
            color: #ffffff;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-print:hover {
            background-color: #172554;
        }
        .page-container {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            padding: 45px 50px;
            min-height: 1050px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        /* Kop Surat Resmi */
        .kop-surat {
            text-align: center;
            border-bottom: 3px double #000000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .kop-instansi {
            font-size: 19px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .kop-sub {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 2px;
        }
        .kop-alamat {
            font-size: 11px;
            font-style: italic;
            margin-top: 4px;
            line-height: 1.4;
        }
        .kop-kontak {
            font-size: 10.5px;
            margin-top: 2px;
        }
        /* Atribut Surat */
        .atribut-table {
            width: 100%;
            font-size: 12px;
            margin-bottom: 16px;
            line-height: 1.5;
        }
        .atribut-table td {
            vertical-align: top;
        }
        /* Tujuan */
        .tujuan-surat {
            font-size: 12px;
            margin-bottom: 18px;
            line-height: 1.5;
        }
        /* Isi Surat */
        .isi-surat {
            font-size: 12px;
            line-height: 1.6;
            text-align: justify;
            margin-bottom: 14px;
        }
        .rincian-table {
            margin: 10px 0 16px 25px;
            font-size: 12px;
            line-height: 1.6;
        }
        .rincian-table td {
            vertical-align: top;
            padding: 1px 0;
        }
        /* Tabel Barang */
        table.tabel-barang {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
            margin: 14px 0 18px 0;
        }
        table.tabel-barang th {
            border: 1px solid #000000;
            padding: 6px 8px;
            background: #f8fafc;
            text-align: center;
            font-weight: bold;
        }
        table.tabel-barang td {
            border: 1px solid #000000;
            padding: 6px 8px;
        }
        /* Tanda Tangan */
        .ttd-section {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            font-size: 12px;
            text-align: center;
        }
        .ttd-box {
            width: 45%;
        }
        .ttd-space {
            height: 65px;
        }
        .ttd-nama {
            font-weight: bold;
            text-decoration: underline;
        }
        .ttd-nip {
            font-size: 11px;
            margin-top: 2px;
        }
        @media print {
            body {
                background: none;
                padding: 0;
            }
            .page-container {
                box-shadow: none;
                padding: 0;
                width: 100%;
                max-width: 100%;
                min-height: auto;
            }
            .no-print-toolbar {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <div class="no-print-toolbar">
        <div>
            <span style="font-size: 13px; color: #475569;">Dokumen 1: Surat Permohonan Kru (Diserahkan ke Admin Kantor)</span>
        </div>
        <button class="btn-print" onclick="window.print()">
            <svg width="15" height="15" fill="currentColor" viewBox="0 0 16 16">
                <path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/>
                <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/>
            </svg>
            Cetak Surat Permohonan (Print)
        </button>
    </div>

    <div class="page-container">
        <div>
            <!-- KOP SURAT RESMI -->
            <div class="kop-surat">
                <div class="kop-instansi">INVENIO BROADCAST NETWORK</div>
                <div class="kop-sub">Divisi Produksi Siaran & Manajemen Konten Televisi</div>
                <div class="kop-alamat">
                    Gedung Trans Media Tower Lt. 4, Jl. Kapten Tendean No. 12-14, Mampang Prapatan, Jakarta Selatan 12790
                </div>
                <div class="kop-kontak">
                    Telepon: (021) 7918-8888 | Email: production@invenio.tv | Website: invenio.tv
                </div>
            </div>

            <!-- ATRIBUT SURAT -->
            <table class="atribut-table">
                <tr>
                    <td style="width: 80px;">Nomor</td>
                    <td style="width: 10px;">:</td>
                    <td><strong>{{ $loan->kode_transaksi }}</strong></td>
                    <td style="text-align: right;">Jakarta, {{ $loan->created_at ? $loan->created_at->translatedFormat('d F Y') : now()->translatedFormat('d F Y') }}</td>
                </tr>
                <tr>
                    <td>Lampiran</td>
                    <td>:</td>
                    <td>-</td>
                    <td></td>
                </tr>
                <tr>
                    <td>Hal</td>
                    <td>:</td>
                    <td><strong>Permohonan Izin Peminjaman Peralatan Produksi & Siaran</strong></td>
                    <td></td>
                </tr>
            </table>

            <!-- TUJUAN SURAT -->
            <div class="tujuan-surat">
                Yth. <strong>Kepala Bagian Operasional & Logistik Aset</strong><br>
                Invenio Broadcast Network<br>
                Di Tempat
            </div>

            <!-- ISI SURAT -->
            <div class="isi-surat">
                Dengan hormat,<br>
                Sehubungan dengan dilaksanakannya agenda operasional produksi siaran / liputan lapangan oleh <strong>{{ $loan->peminjam_divisi ?? 'Kru Lapangan' }}</strong>, bersama surat ini kami bermaksud mengajukan permohonan izin untuk meminjam dan menggunakan peralatan aset inventaris perusahaan dengan rincian sebagai berikut:
            </div>

            <table class="rincian-table">
                <tr>
                    <td style="width: 150px;">Nama Pemohon / Kru</td>
                    <td style="width: 12px;">:</td>
                    <td><strong>{{ $loan->nama_peminjam }}</strong></td>
                </tr>
                <tr>
                    <td>NIP / ID Karyawan</td>
                    <td>:</td>
                    <td>{{ $loan->nip_peminjam ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Divisi / Unit Kerja</td>
                    <td>:</td>
                    <td>{{ $loan->peminjam_divisi ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Keperluan Pemakaian</td>
                    <td>:</td>
                    <td>{{ $loan->keperluan ?? $loan->catatan ?? 'Operasional Liputan / Taping Program' }}</td>
                </tr>
                <tr>
                    <td>Hari, Tanggal Pinjam</td>
                    <td>:</td>
                    <td>{{ $loan->tanggal_pinjam ? $loan->tanggal_pinjam->translatedFormat('l, d F Y') : '-' }}</td>
                </tr>
                <tr>
                    <td>Batas Waktu Pengembalian</td>
                    <td>:</td>
                    <td>{{ $loan->batas_kembali ? $loan->batas_kembali->translatedFormat('l, d F Y') : '-' }}</td>
                </tr>
            </table>

            <div class="isi-surat" style="font-weight: bold; margin-bottom: 6px;">
                Adapun daftar peralatan inventaris yang kami mohonkan adalah sebagai berikut:
            </div>

            <!-- TABEL BARANG -->
            <table class="tabel-barang">
                <thead>
                    <tr>
                        <th style="width: 35px;">No</th>
                        <th style="width: 120px;">Kode Barang</th>
                        <th>Nama Peralatan</th>
                        <th>Lokasi Rak / Gudang</th>
                        <th style="width: 70px;">Jumlah</th>
                        <th style="width: 100px;">Kondisi Awal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($loan->items as $idx => $it)
                        <tr>
                            <td style="text-align: center;">{{ $idx + 1 }}</td>
                            <td style="font-family: monospace; font-weight: bold;">{{ $it->kode }}</td>
                            <td><strong>{{ $it->nama }}</strong></td>
                            <td>{{ $it->lokasi }}</td>
                            <td style="text-align: center; font-weight: bold;">{{ $it->pivot->jumlah }} Unit</td>
                            <td style="text-align: center; text-transform: capitalize;">{{ str_replace('_', ' ', $it->kondisi) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: #94a3b8;">Tidak ada rincian peralatan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="isi-surat">
                Maka dengan ini, kami selaku tim yang bertugas memohon kesediaan Bapak/Ibu memberikan izin peminjaman peralatan tersebut di atas. Kami bertanggung jawab penuh atas pemeliharaan keamanan, keutuhan kondisi fisik peralatan, dan siap mengembalikan tepat pada waktu yang telah ditetapkan.<br><br>
                Demikian permohonan ini kami ajukan. Atas perhatian, kesediaan, dan izin yang diberikan oleh Bapak/Ibu, kami ucapkan terima kasih.
            </div>
        </div>

        <!-- TANDA TANGAN PEMOHON -->
        <div class="ttd-section">
            <div class="ttd-box">
                <div>Pemohon (Kru TV / Karyawan),</div>
                <div class="ttd-space"></div>
                <div class="ttd-nama">{{ $loan->nama_peminjam }}</div>
                <div class="ttd-nip">NIP. {{ $loan->nip_peminjam ?? '....................................' }}</div>
            </div>
            <div class="ttd-box">
                <div>Mengetahui,</div>
                <div style="font-size: 11px; color: #475569;">Produser / Koordinator Liputan</div>
                <div class="ttd-space"></div>
                <div class="ttd-nama">( ............................................ )</div>
                <div class="ttd-nip">NIP. ............................................</div>
            </div>
        </div>
    </div>

</body>
</html>
