<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-1 text-gray-800">Memantau Pengembalian</h1>
            <p class="mb-0 text-muted">Monitoring Pengembalian Peralatan</p>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-8">
                    <div class="input-group">
                        <input id="monitorSearch" type="text" class="form-control" placeholder="Cari siswa...">
                        <div class="input-group-append">
                            <button id="monitorSearchBtn" class="btn btn-primary">Cari</button>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-right">
                    <select id="monitorStatus" class="form-control d-inline-block" style="width:200px;">
                        <option value="">Semua Status</option>
                        <option value="Sudah Dikembalikan">Sudah Dikembalikan</option>
                        <option value="Belum Dikembalikan">Belum Dikembalikan</option>
                        <!-- Removed 'Ditolak' option per request -->
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="monitorTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>Alat</th>
                            <th>Jumlah</th>
                            <th>Tgl Peminjam</th>
                            <th>Tgl Kembali</th>
                            <th>Tgl pengembalian</th>
                            <th>Terlambat</th>
                            <th>Denda</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $i = 1; foreach ($headers as $h): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= html_escape(isset($h->NamaPeminjam) ? $h->NamaPeminjam : (isset($h->nama_peminjam) ? $h->nama_peminjam : 'Umum')) ?></td>
                            <?php
                                // determine kelas value
                                $kelas_val = '-';
                                if (isset($h->Kelas) && $h->Kelas) $kelas_val = $h->Kelas;
                                elseif (isset($h->kelas) && $h->kelas) $kelas_val = $h->kelas;
                                elseif (isset($h->Departemen) && $h->Departemen) $kelas_val = $h->Departemen;
                                elseif (isset($h->departemen) && $h->departemen) $kelas_val = $h->departemen;

                                // Get details and aggregate alat names and total quantity
                                $details = $this->Peminjaman_model->get_details(isset($h->PeminjamanID) ? $h->PeminjamanID : (isset($h->id) ? $h->id : null));
                                $names = [];
                                $total_qty = 0;
                                if (!empty($details) && is_array($details)){
                                    foreach ($details as $d) {
                                        $names[] = isset($d->nama_alat) ? $d->nama_alat : (isset($d->NamaAlat) ? $d->NamaAlat : '-');
                                        $qty = isset($d->jumlah_pinjam) ? (int)$d->jumlah_pinjam : (isset($d->Jumlah) ? (int)$d->Jumlah : 0);
                                        $total_qty += $qty;
                                    }
                                }
                                $alat_list = implode(', ', $names);
                            ?>
                            <td><?= html_escape($kelas_val) ?></td>
                            <td><?= html_escape($alat_list !== '' ? $alat_list : ($h->nama_alat ?? ($h->NamaAlat ?? '-'))) ?></td>
                            <td class="text-center"><?= $total_qty > 0 ? html_escape($total_qty) : (isset($h->Jumlah) ? html_escape($h->Jumlah) : '-') ?></td>
                            <td><?= !empty($h->TanggalPinjam) ? date('d F Y', strtotime($h->TanggalPinjam)) : (!empty($h->tanggal_pinjam) ? date('d F Y', strtotime($h->tanggal_pinjam)) : '-') ?></td>
                            <td><?= !empty($h->TanggalKembali) ? date('d F Y', strtotime($h->TanggalKembali)) : (!empty($h->tanggal_kembali) ? date('d F Y', strtotime($h->tanggal_kembali)) : '-') ?></td>
                            <?php
                                // Resolve expected return timestamp (scheduled)
                                $t_expected = false;
                                if (!empty($h->TanggalKembali) && $h->TanggalKembali !== '0000-00-00') $t_expected = strtotime($h->TanggalKembali);
                                elseif (!empty($h->tanggal_kembali) && $h->tanggal_kembali !== '0000-00-00') $t_expected = strtotime($h->tanggal_kembali);

                                // Resolve actual return timestamp (real return) from multiple possible field names
                                $t_real = false;
                                $real_fields = ['tanggal_pengembalian_real','TanggalPengembalianReal','TanggalPengembalian','tanggal_pengembalian'];
                                foreach ($real_fields as $f) {
                                    if (!empty($h->$f) && $h->$f !== '0000-00-00') { $t_real = strtotime($h->$f); break; }
                                }

                                // Tgl pengembalian display value
                                $tgl_pengembalian_display = '-';
                                if ($t_real) { $tgl_pengembalian_display = date('d F Y', $t_real); }

                                // Compute days late (terlambat)
                                $terlambat_display = '-';
                                $days_late = null;
                                if ($t_expected) {
                                    $compare_ts = $t_real ? $t_real : time();
                                    $diff_days = (int)floor(($compare_ts - $t_expected) / 86400);
                                    $days_late = $diff_days > 0 ? $diff_days : 0;
                                    $terlambat_display = ($days_late !== null) ? $days_late : '-';
                                }

                                // Compute denda: Rp 1.000 per day if days_late > 0
                                $denda_display = '-';
                                if ($days_late !== null && $days_late > 0) {
                                    $denda_val = $days_late * 1000;
                                    $denda_display = 'Rp ' . number_format($denda_val, 0, ',', '.');
                                }
                            ?>
                            <td class="text-center"><?= html_escape($tgl_pengembalian_display) ?></td>
                            <td class="text-center"><?= ($terlambat_display === '-') ? '-' : (int)$terlambat_display ?></td>
                            <td class="text-center"><?= $denda_display ?></td>
                            <td>
                                <?php
                                    $status_val = isset($h->Status) ? $h->Status : (isset($h->status) ? $h->status : null);
                                    // determine if actual return happened using tanggal_pengembalian_real variants
                                    $real_return = !empty($h->tanggal_pengembalian_real) || !empty($h->TanggalPengembalianReal) || !empty($h->TanggalPengembalian) || !empty($h->tanggal_pengembalian);

                                    // Status interpretation: if not returned -> Belum Dikembalikan, if returned -> Sudah Dikembalikan
                                    $approval_status_val = isset($h->approval_status) ? $h->approval_status : (isset($h->approvalStatus) ? $h->approvalStatus : null);
                                    if ($approval_status_val !== null) {
                                        if ($approval_status_val == 1 || $approval_status_val === '1') {
                                            if ($real_return) {
                                                echo '<span class="badge badge-success">Sudah Dikembalikan</span>';
                                            } else {
                                                echo '<span class="badge badge-warning">Belum Dikembalikan</span>';
                                            }
                                        } elseif ($approval_status_val == 0 || $approval_status_val === '0') {
                                            echo '<span class="badge badge-info">Menunggu Persetujuan</span>';
                                        } elseif ($approval_status_val == 2 || $approval_status_val === '2') {
                                            // Hide explicit 'Ditolak' text — show dash instead
                                            echo '-';
                                        } else {
                                            echo '<span class="badge badge-info">Menunggu Persetujuan</span>';
                                        }
                                    } else {
                                        if ($real_return) {
                                            echo '<span class="badge badge-success">Sudah Dikembalikan</span>';
                                        } else {
                                            echo '<span class="badge badge-warning">Belum Dikembalikan</span>';
                                        }
                                    }
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script>
    (function waitForjQuery(){
        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.DataTable) {
            (function($){
                $(function(){
                    var table = $('#monitorTable').DataTable({
                        dom: 'lrtip',
                        responsive: true
                    });

                    // custom search box
                    $('#monitorSearchBtn').on('click', function(){
                        var v = $('#monitorSearch').val();
                        table.search(v).draw();
                    });
                    $('#monitorSearch').on('keypress', function(e){
                        if (e.which === 13) { $('#monitorSearchBtn').click(); }
                    });

                    // status filter (filter by text in Status column)
                    $('#monitorStatus').on('change', function(){
                        var val = $(this).val();
                        // Status column is the 11th column (zero-based index 10)
                        if (val === '') table.column(10).search('').draw();
                        else table.column(10).search('^' + val + '$', true, false).draw();
                    });
                });
            })(jQuery);
        } else {
            setTimeout(waitForjQuery, 50);
        }
    })();
</script>
