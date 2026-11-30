<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Persetujuan & Pengeluaran Gudang - {{ $loan->kode_transaksi }}</title>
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
            background-color: #166534;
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
            background-color: #14532d;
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
        /* Judul Dokumen */
        .judul-dokumen {
            text-align: center;
            margin-bottom: 20px;
        }
        .judul-dokumen h1 {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
        }
        .judul-dokumen p {
            font-size: 12px;
            margin-top: 3px;
        }
        /* Badge Status */
        .status-badge {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            border: 1px solid #16a34a;
            padding: 4px 12px;
            font-size: 11.5px;
            font-weight: bold;
            border-radius: 4px;
            margin-top: 6px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        /* Rincian */
        .rincian-table {
            width: 100%;
            margin: 10px 0 16px 0;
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
        .ketentuan {
            font-size: 11.5px;
            line-height: 1.5;
            text-align: justify;
            margin-top: 10px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 10px 14px;
            border-radius: 4px;
        }
        /* Tanda Tangan */
        .ttd-section {
            display: flex;
            justify-content: space-between;
            margin-top: 25px;
            font-size: 12px;
            text-align: center;
        }
        .ttd-box {
            width: 31%;
        }
        .ttd-space {
            height: 60px;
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
            <span style="font-size: 13px; color: #475569;">Dokumen 2: Surat Persetujuan & Bon Pengambilan Gudang (Dicetak Admin Kantor)</span>
        </div>
        <button class="btn-print" onclick="window.print()">
            <svg width="15" height="15" fill="currentColor" viewBox="0 0 16 16">
                <path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/>
                <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/>
            </svg>
            Cetak Surat Approval (Print)
        </button>
    </div>

    <div class="page-container">
        <div>
            <!-- KOP SURAT RESMI -->
            <div class="kop-surat">
                <div class="kop-instansi">INVENIO BROADCAST NETWORK</div>
                <div class="kop-sub">Divisi Logistik, Operasional & Manajemen Aset Perusahaan</div>
                <div class="kop-alamat">
                    Gedung Trans Media Tower Lt. 4, Jl. Kapten Tendean No. 12-14, Mampang Prapatan, Jakarta Selatan 12790
                </div>
                <div class="kop-kontak">
                    Telepon: (021) 7918-8888 | Email: logistic@invenio.tv | Website: invenio.tv
                </div>
            </div>

            <!-- JUDUL SURAT APPROVAL -->
            <div class="judul-dokumen">
                <h1>SURAT PERSETUJUAN & PENGELUARAN BARANG GUDANG</h1>
                <p>Nomor Izin: <strong>INV-APP/{{ $loan->kode_transaksi }}</strong></p>
                <div class="status-badge">
                    &#10003; TELAH DISETUJUI & DITERBITKAN OLEH ADMIN KANTOR
                </div>
            </div>

            <div style="font-size: 12px; margin-bottom: 10px;">
                Berdasarkan permohonan peminjaman aset nomor <strong>{{ $loan->kode_transaksi }}</strong>, Admin Kantor memberikan persetujuan kepada kru yang bersangkutan untuk mengambil peralatan inventaris berikut dari loket gudang penyimpanan:
            </div>

            <table class="rincian-table">
                <tr>
                    <td style="width: 150px;">Nama Penerima (Kru)</td>
                    <td style="width: 12px;">:</td>
                    <td><strong>{{ $loan->nama_peminjam }}</strong> (NIP: {{ $loan->nip_peminjam ?? '-' }})</td>
                    <td style="width: 130px;">Tgl. Persetujuan</td>
                    <td style="width: 12px;">:</td>
                    <td>{{ $loan->disetujui_pada ? $loan->disetujui_pada->translatedFormat('d F Y') : now()->translatedFormat('d F Y') }}</td>
                </tr>
                <tr>
                    <td>Divisi / Unit Kerja</td>
                    <td>:</td>
                    <td>{{ $loan->peminjam_divisi ?? '-' }}</td>
                    <td>Tgl. Pinjam</td>
                    <td>:</td>
                    <td>{{ $loan->tanggal_pinjam ? $loan->tanggal_pinjam->translatedFormat('d F Y') : '-' }}</td>
                </tr>
                <tr>
                    <td>Keperluan Liputan/Siaran</td>
                    <td>:</td>
                    <td>{{ $loan->keperluan ?? $loan->catatan ?? '-' }}</td>
                    <td>Jatuh Tempo Kembali</td>
                    <td>:</td>
                    <td style="font-weight: bold; color: #b91c1c;">{{ $loan->batas_kembali ? $loan->batas_kembali->translatedFormat('d F Y') : '-' }}</td>
                </tr>
            </table>

            <div style="font-size: 12px; font-weight: bold; margin-bottom: 4px;">
                Daftar Checklist Pengeluaran Fisik Barang Gudang:
            </div>

            <!-- TABEL BARANG DENGAN CHECKBOX -->
            <table class="tabel-barang">
                <thead>
                    <tr>
                        <th style="width: 35px;">Cek</th>
                        <th style="width: 110px;">Kode Barang</th>
                        <th>Nama Peralatan</th>
                        <th>Lokasi Rak Gudang</th>
                        <th style="width: 65px;">Jumlah</th>
                        <th style="width: 120px;">Kelengkapan Awal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($loan->items as $it)
                        <tr>
                            <td style="text-align: center; font-size: 14px;">&#9633;</td>
                            <td style="font-family: monospace; font-weight: bold;">{{ $it->kode }}</td>
                            <td><strong>{{ $it->nama }}</strong></td>
                            <td>{{ $it->lokasi }}</td>
                            <td style="text-align: center; font-weight: bold;">{{ $it->pivot->jumlah }} Unit</td>
                            <td style="font-size: 10.5px; color: #334155;">Unit, Kabel, Hardcase</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- KETENTUAN -->
            <div class="ketentuan">
                <strong>Ketentuan Pengambilan & Pengembalian Alat:</strong><br>
                1. Surat ini wajib diserahkan kepada Petugas Gudang Alat (Equipment Room) saat serah terima barang.<br>
                2. Petugas Gudang wajib memeriksa kondisi fisik dan fungsi alat sebelum barang dikeluarkan dari gudang.<br>
                3. Kru wajib mengembalikan peralatan tepat waktu sebelum tanggal jatuh tempo dalam kondisi bersih dan lengkap.
            </div>
        </div>

        <!-- TANDA TANGAN 3 PIHAK -->
        <div class="ttd-section">
            <div class="ttd-box">
                <div>Menyetujui,</div>
                <div style="font-size: 11px; color: #475569;">Admin Kantor / Logistik</div>
                <div class="ttd-space"></div>
                <div class="ttd-nama">{{ $loan->disetujuiOleh?->nama ?? '( TTD & Cap Resmi )' }}</div>
                <div class="ttd-nip">Admin Operasional Kantor</div>
            </div>
            <div class="ttd-box">
                <div>Petugas Serah Terima,</div>
                <div style="font-size: 11px; color: #475569;">Admin Gudang Alat</div>
                <div class="ttd-space"></div>
                <div class="ttd-nama">{{ $loan->petugas?->nama ?? '( ........................................ )' }}</div>
                <div class="ttd-nip">Logistik Equipment Room</div>
            </div>
            <div class="ttd-box">
                <div>Penerima Fisik Barang,</div>
                <div style="font-size: 11px; color: #475569;">Kru TV / Karyawan</div>
                <div class="ttd-space"></div>
                <div class="ttd-nama">{{ $loan->nama_peminjam }}</div>
                <div class="ttd-nip">NIP. {{ $loan->nip_peminjam ?? '.......................' }}</div>
            </div>
        </div>
    </div>

</body>
</html>
