<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
    body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; font-size:9px; }
    table { border-collapse: collapse; width:100%; table-layout: fixed; }
    th, td { border: 1px solid #bbb; padding: 3px 6px; vertical-align: middle; }
    th { background: #f2f2f2; font-weight: bold; font-size:9px; }
    .center { text-align: center; }
    .nowrap { white-space: nowrap; }
    /* Prefer header no-wrap to keep alignment; allow alat to wrap inside its cell */
    th { white-space: nowrap; }
    td { overflow-wrap: break-word; word-wrap: break-word; }
    td.col-alat { white-space: normal; }
    /* adjusted column width distribution */
    /* sum ~100% */
    col.col-no{ width:4%; }
    col.col-nama{ width:20%; }
    col.col-kelas{ width:8%; }
    col.col-alat{ width:30%; }
    col.col-jumlah{ width:6%; }
    col.col-tglpinjam{ width:6%; }
    col.col-tglkembali{ width:6%; }
    col.col-tglpeng{ width:6%; }
    col.col-terlambat{ width:5%; }
    col.col-denda{ width:5%; }
    col.col-status{ width:4%; }
</style>

<h2 style="text-align:center;">Laporan Peminjaman Alat</h2>
<p>Periode: <?= isset($start) ? $start : '-' ?> s/d <?= isset($end) ? $end : '-' ?></p>

<table>
    <colgroup>
        <col class="col-no" />
        <col class="col-nama" />
        <col class="col-kelas" />
        <col class="col-alat" />
        <col class="col-jumlah" />
        <col class="col-tglpinjam" />
        <col class="col-tglkembali" />
        <col class="col-tglpeng" />
        <col class="col-terlambat" />
        <col class="col-denda" />
        <col class="col-status" />
    </colgroup>
    <thead>
        <tr>
            <th class="col-no nowrap">No</th>
            <th class="col-nama nowrap">Nama Siswa</th>
            <th class="col-kelas nowrap">Kelas</th>
            <th class="col-alat nowrap">Alat</th>
            <th class="col-jumlah center nowrap">Jumlah</th>
            <th class="col-tglpinjam nowrap">Tgl pinjam</th>
            <th class="col-tglkembali nowrap">Tgl Kembali</th>
            <th class="col-tglpeng nowrap">Tgl pengembalian</th>
            <th class="col-terlambat center nowrap">terlambat</th>
            <th class="col-denda center nowrap">denda</th>
            <th class="col-status center nowrap">Status</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($rows)): ?>
        <tr><td colspan="11" class="center">Tidak ada data</td></tr>
    <?php else: ?>
        <?php foreach ($rows as $i => $r):
            // normalize fields
            $nama = isset($r->nama_peminjam) ? $r->nama_peminjam : (isset($r->NamaPeminjam) ? $r->NamaPeminjam : '');
            $kelas = isset($r->Kelas) ? $r->Kelas : (isset($r->kelas) ? $r->kelas : '');
            $alat = '';
            if (isset($r->nama_alat_list)) {
                if (is_string($r->nama_alat_list)) $alat = $r->nama_alat_list; else $alat = implode(', ', (array)$r->nama_alat_list);
            } elseif (isset($r->NamaAlat)) $alat = $r->NamaAlat;
            $jumlah = isset($r->Jumlah) ? $r->Jumlah : (isset($r->jumlah_list) ? (is_array($r->jumlah_list) ? implode(', ', $r->jumlah_list) : $r->jumlah_list) : '');
            $tgl_pinjam = isset($r->TanggalPinjam) ? $r->TanggalPinjam : (isset($r->tanggal_pinjam) ? $r->tanggal_pinjam : '-');
            $tgl_kembali = isset($r->TanggalKembali) ? $r->TanggalKembali : (isset($r->tanggal_kembali) ? $r->tanggal_kembali : '-');
            $tgl_pengembalian = isset($r->tanggal_pengembalian_real) ? $r->tanggal_pengembalian_real : (isset($r->TanggalPengembalianReal) ? $r->TanggalPengembalianReal : (isset($r->tanggal_pengembalian) ? $r->tanggal_pengembalian : (isset($r->TanggalPengembalian) ? $r->TanggalPengembalian : null)));

            // compute terlambat (days)
            $terlambat = 0;
            if (!empty($tgl_kembali)) {
                $d0 = strtotime($tgl_kembali);
                $d1 = $tgl_pengembalian ? strtotime($tgl_pengembalian) : time();
                if ($d0 !== false && $d1 !== false) {
                    $days = floor(($d1 - $d0) / 86400);
                    $terlambat = ($days > 0) ? $days : 0;
                }
            }

            // denda: prefer explicit field if present
            $denda_val = null;
            if (isset($r->denda) && $r->denda !== null) $denda_val = $r->denda;
            elseif (isset($r->Denda) && $r->Denda !== null) $denda_val = $r->Denda;
            if ($denda_val === null) {
                $denda_val = ($terlambat > 0) ? ($terlambat * 1000) : 0;
            }
            $denda_text = ($denda_val > 0) ? number_format($denda_val,0,',','.') : '-';

            // status text
            $statusRaw = isset($r->Status) ? $r->Status : (isset($r->status) ? $r->status : null);
            if ($tgl_pengembalian) $status_text = 'Sudah Dikembalikan';
            elseif ($statusRaw === '2' || $statusRaw == 2) $status_text = 'Ditolak';
            else $status_text = 'Belum Dikembalikan';
        ?>
        <tr>
            <td class="col-no center nowrap"><?= $i+1 ?></td>
            <td class="col-nama" style="padding-left:8px;"><?= htmlspecialchars($nama) ?></td>
            <td class="col-kelas nowrap"><?= htmlspecialchars($kelas) ?></td>
            <td class="col-alat" style="padding-left:6px;"><?= htmlspecialchars($alat) ?></td>
            <td class="col-jumlah center nowrap"><?= htmlspecialchars($jumlah) ?></td>
            <td class="col-tglpinjam center nowrap"><?= $tgl_pinjam ? date('d/m/Y', strtotime($tgl_pinjam)) : '-' ?></td>
            <td class="col-tglkembali center nowrap"><?= $tgl_kembali ? date('d/m/Y', strtotime($tgl_kembali)) : '-' ?></td>
            <td class="col-tglpeng center nowrap"><?= $tgl_pengembalian ? date('d/m/Y', strtotime($tgl_pengembalian)) : '-' ?></td>
            <td class="col-terlambat center nowrap"><?= $terlambat > 0 ? $terlambat . ' hari' : '0' ?></td>
            <td class="col-denda center nowrap"><?= $denda_text ?></td>
            <td class="col-status center nowrap"><?= $status_text ?></td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<?php return; ?>
