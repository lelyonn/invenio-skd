<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Izin Peminjaman Aset - {{ $loan->kode_transaksi }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Times New Roman', Times, serif;
        }
        body {
            background-color: #f1f5f9;
            padding: 25px 15px;
            color: #000000;
        }
        .no-print-toolbar {
            max-width: 820px;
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
            padding: 9px 18px;
            border-radius: 5px;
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
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            padding: 35px 45px;
        }
        /* Kop Surat Resmi */
        .kop-surat {
            text-align: center;
            border-bottom: 3px double #000000;
            padding-bottom: 8px;
            margin-bottom: 18px;
        }
        .kop-instansi {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .kop-sub {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 1px;
        }
        .kop-alamat {
            font-size: 11px;
            font-style: italic;
            margin-top: 3px;
            line-height: 1.3;
        }
        .kop-kontak {
            font-size: 10px;
            margin-top: 2px;
        }
        /* Atribut Nomor & Perihal */
        .atribut-table {
            width: 100%;
            font-size: 12px;
            margin-bottom: 14px;
            line-height: 1.4;
        }
        .atribut-table td {
            vertical-align: top;
        }
        /* Tujuan Surat */
        .tujuan-surat {
            font-size: 12px;
            margin-bottom: 14px;
            line-height: 1.4;
        }
        /* Paragraf Surat */
        .isi-surat {
            font-size: 12px;
            line-height: 1.5;
            text-align: justify;
            margin-bottom: 10px;
        }
        .rincian-kegiatan {
            margin: 8px 0 12px 25px;
            font-size: 12px;
            line-height: 1.5;
        }
        .rincian-kegiatan td {
            vertical-align: top;
            padding: 1px 0;
        }
        /* Tabel Barang */
        table.tabel-barang {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin: 10px 0 14px 0;
        }
        table.tabel-barang th {
            border: 1px solid #000000;
            padding: 5px 6px;
            background: #f8fafc;
            text-align: center;
            font-weight: bold;
        }
        table.tabel-barang td {
            border: 1px solid #000000;
            padding: 5px 6px;
        }
        /* Tanda Tangan */
        .ttd-container {
            width: 100%;
            margin-top: 15px;
            font-size: 12px;
            text-align: center;
        }
        .ttd-box {
            display: inline-block;
            vertical-align: top;
            width: 32%;
        }
        .ttd-space {
            height: 55px;
        }
        .ttd-nama {
            font-weight: bold;
            text-decoration: underline;
        }
        .ttd-nip {
            font-size: 11px;
            margin-top: 2px;
        }
        /* Garis Sobekan / Perforasi */
        .garis-sobekan {
            position: relative;
            margin: 25px 0 18px 0;
            border-top: 2px dashed #475569;
            text-align: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .label-sobekan {
            position: absolute;
            top: -10px;
            left: 50%;
            transform: translateX(-50%);
            background: #ffffff;
            padding: 0 12px;
            font-size: 10px;
            font-weight: bold;
            color: #475569;
            letter-spacing: 0.5px;
        }
        /* Slip Gudang */
        .slip-gudang {
            border: 1.5px solid #000000;
            padding: 12px 16px;
            background: #ffffff;
            font-size: 11px;
        }
        .slip-title {
            text-align: center;
            font-weight: bold;
            font-size: 12px;
            text-transform: uppercase;
            border-bottom: 1px solid #000000;
            padding-bottom: 4px;
            margin-bottom: 8px;
        }
        .slip-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            line-height: 1.4;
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
            <span style="font-size: 12px; color: #475569;">Format Cetak Resmi &bull; Invenio Broadcast Network</span>
        </div>
        <button class="btn-print" onclick="window.print()">
            <svg width="15" height="15" fill="currentColor" viewBox="0 0 16 16">
                <path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/>
                <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/>
            </svg>
            Cetak Surat (Print)
        </button>
    </div>

    <div class="page-container">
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

        <!-- NOMOR & HAL SURAT -->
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
            Sehubungan dengan dilaksanakannya agenda operasional produksi siaran / liputan lapangan oleh <strong>{{ $loan->peminjam_divisi ?? 'Kru Operasional' }}</strong>, kami bermaksud mengajukan permohonan izin untuk meminjam serta menggunakan peralatan inventaris kantor sebagai berikut:
        </div>

        <table class="rincian-kegiatan">
            <tr>
                <td style="width: 140px;">Nama Pemohon / Kru</td>
                <td style="width: 12px;">:</td>
                <td><strong>{{ $loan->nama_peminjam }}</strong> (NIP: {{ $loan->nip_peminjam ?? '-' }})</td>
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
                <td>Batas Pengembalian</td>
                <td>:</td>
                <td>{{ $loan->batas_kembali ? $loan->batas_kembali->translatedFormat('l, d F Y') : '-' }}</td>
            </tr>
        </table>

        <!-- TABEL RINCIAN PERALATAN -->
        <table class="tabel-barang">
            <thead>
                <tr>
                    <th style="width: 30px;">No</th>
                    <th style="width: 110px;">Kode Barang</th>
                    <th>Nama Peralatan</th>
                    <th>Lokasi Rak / Gudang</th>
                    <th style="width: 65px;">Jumlah</th>
                    <th style="width: 90px;">Kondisi Awal</th>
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
            Maka dengan ini, kami memohon kesediaan Bapak/Ibu untuk memberikan izin peminjaman peralatan tersebut. Kami bertanggung jawab penuh atas keamanan, keutuhan kondisi fisik, dan pengembalian tepat waktu barang-barang inventaris di atas.<br>
            Demikian permohonan ini kami ajukan. Atas perhatian dan izin yang diberikan, kami ucapkan terima kasih.
        </div>

        <!-- TANDA TANGAN 3 PIHAK -->
        <div class="ttd-container">
            <div class="ttd-box">
                <div>Pemohon (Kru TV)</div>
                <div class="ttd-space"></div>
                <div class="ttd-nama">{{ $loan->nama_peminjam }}</div>
                <div class="ttd-nip">NIP. {{ $loan->nip_peminjam ?? '.......................' }}</div>
            </div>
            <div class="ttd-box">
                <div>Mengetahui,</div>
                <div style="font-size: 11px; color: #475569;">Produser / Koordinator</div>
                <div class="ttd-space"></div>
                <div class="ttd-nama">( .................................... )</div>
                <div class="ttd-nip">NIP. ..................................</div>
            </div>
            <div class="ttd-box">
                <div>Menyetujui,</div>
                <div style="font-size: 11px; color: #475569;">Admin Kantor / Logistik</div>
                <div class="ttd-space"></div>
                <div class="ttd-nama">{{ $loan->disetujuiOleh?->nama ?? '( TTD & Cap Resmi )' }}</div>
                <div class="ttd-nip">
                    @if($loan->disetujui_pada)
                        Tgl: {{ $loan->disetujui_pada->format('d/m/Y') }}
                    @else
                        NIP. ..................................
                    @endif
                </div>
            </div>
        </div>

        <!-- GARIS SOBEKAN / PERFORASI -->
        <div class="garis-sobekan">
            <span class="label-sobekan">&#9986; POTONG / SOBEK DI SINI (DISERAHKAN KE ADMIN GUDANG UNTUK PENGAMBILAN BARANG) &#9986;</span>
        </div>

        <!-- BAGIAN BAWAH: SLIP BON PENGAMBILAN GUDANG -->
        <div class="slip-gudang">
            <div class="slip-title">
                SLIP BON PENGAMBILAN BARANG GUDANG (WAREHOUSE RELEASE SLIP)
            </div>
            <div class="slip-meta">
                <div>
                    <strong>No. Transaksi:</strong> {{ $loan->kode_transaksi }}<br>
                    <strong>Peminjam:</strong> {{ $loan->nama_peminjam }} ({{ $loan->peminjam_divisi ?? '-' }})
                </div>
                <div style="text-align: right;">
                    <strong>Status Approval:</strong> [ &#10003; ] Telah Disetujui Admin Kantor<br>
                    <strong>Jatuh Tempo:</strong> {{ $loan->batas_kembali ? $loan->batas_kembali->format('d/m/Y') : '-' }}
                </div>
            </div>

            <table class="tabel-barang" style="margin-bottom: 8px;">
                <thead>
                    <tr>
                        <th style="width: 25px;">Cek</th>
                        <th style="width: 100px;">Kode Barang</th>
                        <th>Nama Peralatan</th>
                        <th style="width: 60px;">Qty</th>
                        <th>Lokasi Rak Gudang</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($loan->items as $it)
                        <tr>
                            <td style="text-align: center; font-size: 13px;">&#9633;</td>
                            <td style="font-family: monospace; font-weight: bold;">{{ $it->kode }}</td>
                            <td>{{ $it->nama }}</td>
                            <td style="text-align: center; font-weight: bold;">{{ $it->pivot->jumlah }} Unit</td>
                            <td>{{ $it->lokasi }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div style="display: flex; justify-content: space-between; font-size: 11px; margin-top: 10px; text-align: center;">
                <div style="width: 45%;">
                    <p>Penerima Fisik (Kru Lapangan)</p>
                    <div style="height: 35px;"></div>
                    <p style="font-weight: bold; border-top: 1px dotted #000; padding-top: 2px;">{{ $loan->nama_peminjam }}</p>
                </div>
                <div style="width: 45%;">
                    <p>Petugas Serah Terima (Admin Gudang)</p>
                    <div style="height: 35px;"></div>
                    <p style="font-weight: bold; border-top: 1px dotted #000; padding-top: 2px;">{{ $loan->petugas?->nama ?? '( ........................................ )' }}</p>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
