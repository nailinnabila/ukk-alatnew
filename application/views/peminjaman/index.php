
<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-1 text-gray-800">Kelola Data Peminjaman</h1>
            <p class="mb-0 text-muted">Berikut adalah daftar peminjaman alat yang terdaftar.</p>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between mb-3">
                <div>
                    <!-- left toolbar (can add bulk actions here) -->
                </div>
                <div>
                    <!-- DataTables will render a search box; keep this div for potential custom search -->
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>Alat</th>
                            <th>Jumlah</th>
                            <th>Tgl Pinjam</th>
                            <th>Tgl Kembali</th>
                            <th>Tgl Pengembalian</th>
                            <th>Terlambat</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $i=1; foreach ($headers as $h): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= html_escape($h->NamaPeminjam ?? ($h->nama_peminjam ?? 'Umum')) ?></td>
                            <td><?= html_escape($h->Kelas ?? ($h->kelas ?? '-')) ?></td>
                            <td>
                            <?php
                            // Get details for this transaction to show the equipment names
                            $details = $this->Peminjaman_model->get_details($h->PeminjamanID);
                            $alat_names = [];
                            foreach ($details as $detail) {
                                $alat_names[] = $detail->nama_alat ?? '';
                            }
                            echo implode(', ', $alat_names);
                            ?>
                            </td>
                            <td>
                            <?php
                            // Show quantities for each equipment (aggregate)
                            $quantities = [];
                            foreach ($details as $detail) {
                                $quantities[] = $detail->jumlah_pinjam ?? $detail->Jumlah ?? 0;
                            }
                            echo implode(', ', $quantities);
                            ?>
                            </td>
                            <td><?= !empty($h->TanggalPinjam) ? date('d F Y', strtotime($h->TanggalPinjam)) : (!empty($h->tanggal_pinjam) ? date('d F Y', strtotime($h->tanggal_pinjam)) : '-') ?></td>
                            <td><?= !empty($h->TanggalKembali) ? date('d F Y', strtotime($h->TanggalKembali)) : (!empty($h->tanggal_kembali) ? date('d F Y', strtotime($h->tanggal_kembali)) : '-') ?></td>
                            <td><?= !empty($h->tanggal_pengembalian_real) ? date('d F Y', strtotime($h->tanggal_pengembalian_real)) : (!empty($h->TanggalPengembalianReal) ? date('d F Y', strtotime($h->TanggalPengembalianReal)) : '-') ?></td>
                            <td>
                                <?php
                                    // compute terlambat: if actual return date exists, diff real-expected; else if today past expected, diff today-expected
                                    $tExpected = !empty($h->TanggalKembali) ? strtotime($h->TanggalKembali) : (!empty($h->tanggal_kembali) ? strtotime($h->tanggal_kembali) : false);
                                    $tReal = !empty($h->tanggal_pengembalian_real) ? strtotime($h->tanggal_pengembalian_real) : (!empty($h->TanggalPengembalianReal) ? strtotime($h->TanggalPengembalianReal) : false);
                                    if ($tExpected && $tReal) {
                                        $diff = (int)round(($tReal - $tExpected) / 86400);
                                        echo $diff > 0 ? $diff . ' hari' : '-';
                                    } elseif ($tExpected && !$tReal) {
                                        $now = time();
                                        $diff = (int)round(($now - $tExpected) / 86400);
                                        echo $diff > 0 ? $diff . ' hari' : '-';
                                    } else {
                                        echo '-';
                                    }
                                ?>
                            </td>
                            <td>
                                <?php
                                // determine returned state based on tanggal_pengembalian_real
                                $real_return = !empty($h->tanggal_pengembalian_real) || !empty($h->TanggalPengembalianReal) || !empty($h->TanggalPengembalian) || !empty($h->tanggal_pengembalian);
                                if ($real_return) {
                                    echo '<span class="badge badge-success">Sudah Dikembalikan</span>';
                                } elseif (isset($h->status) && ($h->status === '2' || $h->status == 2)) {
                                    echo '<span class="badge badge-secondary">Ditolak</span>';
                                } else {
                                    echo '<span class="badge badge-warning">Belum Dikembalikan</span>';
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