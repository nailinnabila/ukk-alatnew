<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <div>
                <h1 class="h3 mb-4 text-gray-800">Data Pengembalian</h1>
                    <div class="table-responsive">
                    <style>
                    .pengembalian-table {
                        box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15) !important;
                    }
                    .pengembalian-table table { 
                        min-width: 1100px;
                        border-collapse: collapse;
                    }
                    .pengembalian-table thead {
                        background-color: #f8f9fa;
                        color: #333;
                    }
                    .pengembalian-table thead th {
                        padding: 15px;
                        font-weight: 600;
                        border: 1px solid #dee2e6;
                        text-align: center;
                    }
                    .pengembalian-table tbody td {
                        padding: 12px 15px;
                        border: 1px solid #e3e6f0;
                        vertical-align: middle;
                    }
                    .pengembalian-table tbody tr:hover {
                        background-color: #f8f9fa;
                        transition: background-color 0.2s ease;
                    }
                    .badge {
                        padding: 8px 12px;
                        font-size: 0.85rem;
                        font-weight: 600;
                        border-radius: 4px;
                    }
                    .badge-success {
                        background-color: #1cc88a;
                        color: white;
                    }
                    .badge-warning {
                        background-color: #f6c23e;
                        color: white;
                    }
                    .badge-secondary {
                        background-color: #858796;
                        color: white;
                    }
                    @media (max-width: 576px) { 
                        .pengembalian-table table { min-width: 800px; }
                        .pengembalian-table thead th {
                            padding: 10px;
                            font-size: 0.9rem;
                        }
                        .pengembalian-table tbody td {
                            padding: 8px 10px;
                            font-size: 0.9rem;
                        }
                    }
                     </style>
                    <div class="card shadow pengembalian-table">
                        <div class="card-body p-0">
                        <?php $showPetugas = ($this->session->userdata('level') === 'petugas'); ?>
                        <table class="table table-borderless m-0" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                            <th style="width: 5%;">No</th>
                            <th style="width: 12%;">Nama</th>
                            <th style="width: 10%;">Kelas</th>
                            <th style="width: 15%;">Alat</th>
                            <th style="width: 8%;">Jumlah</th>
                            <th style="width: 11%;">Tgl Peminjam</th>
                            <th style="width: 11%;">Tgl Kembali</th>
                            <th style="width: 11%;">Tgl Pengembalian</th>
                            <?php if ($showPetugas): ?><th style="width: 8%;">Terlambat</th>
                            <th style="width: 10%;">Denda</th><?php endif; ?>
                            <th style="width: 11%;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            // Prefer full list if provided; otherwise fallback to active items
                            $list = !empty($all) ? $all : (!empty($active) ? $active : []);
                            if (!empty($list)): foreach ($list as $i => $h):
                        ?>
                            <tr>
                                <td class="text-center"><strong><?= $i+1 ?></strong></td>
                                        <?php
                                            // kelas
                                            $kelas_val = '-';
                                            if (isset($h->Kelas) && $h->Kelas) $kelas_val = $h->Kelas;
                                            elseif (isset($h->kelas) && $h->kelas) $kelas_val = $h->kelas;
                                            elseif (isset($h->Departemen) && $h->Departemen) $kelas_val = $h->Departemen;
                                            elseif (isset($h->departemen) && $h->departemen) $kelas_val = $h->departemen;

                                            // alat/jumlah (try to fetch details). If there are multiple detail rows, aggregate them.
                                            $pd = $this->Peminjaman_model->get_details(isset($h->PeminjamanID) ? $h->PeminjamanID : (isset($h->PeminjamanID) ? $h->PeminjamanID : null));
                                            $display_alat = '-';
                                            $display_jumlah = (isset($h->Jumlah) ? (int)$h->Jumlah : 0);
                                            if (!empty($pd) && is_array($pd)) {
                                                $parts = [];
                                                $total = 0;
                                                foreach ($pd as $d) {
                                                    $name = $d->nama_alat ?? ($d->NamaAlat ?? '-');
                                                    $qty = isset($d->jumlah_pinjam) ? (int)$d->jumlah_pinjam : (isset($d->Jumlah) ? (int)$d->Jumlah : 0);
                                                    $parts[] = $name . ' (' . $qty . ')';
                                                    $total += $qty;
                                                }
                                                $display_alat = implode(', ', $parts);
                                                $display_jumlah = $total;
                                            } else {
                                                // fallback to header fields
                                                $display_alat = $h->nama_alat ?? ($h->NamaAlat ?? '-');
                                                if (!isset($display_jumlah) || $display_jumlah === 0) {
                                                    $display_jumlah = isset($h->Jumlah) ? (int)$h->Jumlah : '-';
                                                }
                                            }
                                        ?>
                                <td><?= html_escape($h->NamaPeminjam ?? ($h->nama_peminjam ?? 'Umum')) ?></td>
                                <td><?= html_escape($kelas_val) ?></td>
                                <td><?= html_escape($display_alat) ?></td>
                                <td class="text-center"><?= html_escape($display_jumlah) ?></td>
                                <td><?= !empty($h->TanggalPinjam) ? date('d F Y', strtotime($h->TanggalPinjam)) : (!empty($h->tanggal_pinjam) ? date('d F Y', strtotime($h->tanggal_pinjam)) : '-') ?></td>
                                <td><?= !empty($h->TanggalKembali) ? date('d F Y', strtotime($h->TanggalKembali)) : (!empty($h->tanggal_kembali) ? date('d F Y', strtotime($h->tanggal_kembali)) : '-') ?></td>
                                <?php
                                    // expected and actual return timestamps (try several possible field names)
                                    $tExpected = !empty($h->TanggalKembali) ? strtotime($h->TanggalKembali) : (!empty($h->tanggal_kembali) ? strtotime($h->tanggal_kembali) : false);
                                    $tReal = false;
                                    if (!empty($h->tanggal_pengembalian_real)) $tReal = strtotime($h->tanggal_pengembalian_real);
                                    elseif (!empty($h->TanggalPengembalianReal)) $tReal = strtotime($h->TanggalPengembalianReal);
                                    elseif (!empty($h->TanggalPengembalian)) $tReal = strtotime($h->TanggalPengembalian);
                                    elseif (!empty($h->tanggal_pengembalian)) $tReal = strtotime($h->tanggal_pengembalian);

                                    // compute days late (use actual return if present, otherwise compare to today)
                                    $now = time();
                                    $diffDays = null;
                                    if ($tExpected) {
                                        if ($tReal) {
                                            $diffDays = (int) floor(($tReal - $tExpected) / 86400);
                                        } else {
                                            $diffDays = (int) floor(($now - $tExpected) / 86400);
                                        }
                                        if ($diffDays < 0) $diffDays = 0; // not late
                                    }
                                ?>
                                <td>
                                    <?php
                                        // show actual return date only when available
                                        if ($tReal) {
                                            echo date('d F Y', $tReal);
                                        } else {
                                            echo '-';
                                        }
                                    ?>
                                </td>
                                <?php if ($showPetugas): ?>
                                <td>
                                    <?php
                                    // terlambat: show numeric days (0 when not late), or '-' when no expected date
                                    if ($tExpected !== false && $diffDays !== null) {
                                        echo (int)$diffDays;
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    // denda: 1000 per day, only when actually late (>0), otherwise show '-'
                                    if ($tExpected !== false && $diffDays !== null && $diffDays > 0) {
                                        $fine = $diffDays * 1000;
                                        echo number_format($fine, 0, ',', '.');
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <?php endif; ?>
                                <td>
                                        <?php
                                        $status_val = isset($h->Status) ? $h->Status : (isset($h->status) ? $h->status : null);
                                        // determine returned state from tanggal_pengembalian_real
                                        $real_return = !empty($h->tanggal_pengembalian_real) || !empty($h->TanggalPengembalianReal) || !empty($h->TanggalPengembalian) || !empty($h->tanggal_pengembalian);

                                        // Prefer actual return timestamp to decide returned state.
                                        // Some rows may have numeric status flags set incorrectly without a return date,
                                        // so only treat as returned when we have a real return timestamp.
                                        if ($tReal) {
                                            echo '<span class="badge badge-success">Sudah Dikembalikan</span>';
                                        } elseif ($status_val === '2' || $status_val == 2) {
                                            echo '<span class="badge badge-secondary">Ditolak</span>';
                                        } else {
                                            echo '<span class="badge badge-warning">Belum Dikembalikan</span>';
                                        }
                                        ?>
                                </td>
                            </tr>
                        <?php endforeach; else:
                            // If no results from normal queries, try fallback raw rows from peminjaman table
                            if (!empty($fallback_all)):
                                foreach ($fallback_all as $i => $h):
                                    $nama = isset($h->NamaPeminjam) ? $h->NamaPeminjam : (isset($h->nama_peminjam) ? $h->nama_peminjam : (isset($h->nama) ? $h->nama : 'Umum'));
                                    $kelas_val = isset($h->Kelas) ? $h->Kelas : (isset($h->kelas) ? $h->kelas : '-');
                                    $alat = isset($h->nama_alat) ? $h->nama_alat : (isset($h->NamaAlat) ? $h->NamaAlat : '-');
                                    $tgl_pinjam = !empty($h->TanggalPinjam) ? date('d F Y', strtotime($h->TanggalPinjam)) : (!empty($h->tanggal_pinjam) ? date('d F Y', strtotime($h->tanggal_pinjam)) : '-');
                                    $tgl_kembali = !empty($h->TanggalKembali) ? date('d F Y', strtotime($h->TanggalKembali)) : (!empty($h->tanggal_kembali) ? date('d F Y', strtotime($h->tanggal_kembali)) : '-');
                                    $status_val = isset($h->Status) ? $h->Status : (isset($h->status) ? $h->status : null);
                        ?>
                            <tr>
                                <td><?= $i+1 ?></td>
                                <td><?= html_escape($nama) ?></td>
                                <td><?= html_escape($kelas_val) ?></td>
                                <td><?= html_escape($alat) ?></td>
                                <td><?= html_escape(isset($h->Jumlah) ? $h->Jumlah : (isset($h->jumlah) ? $h->jumlah : '-')) ?></td>
                                <td><?= $tgl_pinjam ?></td>
                                <td><?= $tgl_kembali ?></td>
                                <?php
                                    $tExpected = !empty($h->TanggalKembali) ? strtotime($h->TanggalKembali) : (!empty($h->tanggal_kembali) ? strtotime($h->tanggal_kembali) : false);
                                    $tReal = false;
                                    if (!empty($h->tanggal_pengembalian_real)) $tReal = strtotime($h->tanggal_pengembalian_real);
                                    elseif (!empty($h->TanggalPengembalianReal)) $tReal = strtotime($h->TanggalPengembalianReal);
                                    elseif (!empty($h->TanggalPengembalian)) $tReal = strtotime($h->TanggalPengembalian);
                                    elseif (!empty($h->tanggal_pengembalian)) $tReal = strtotime($h->tanggal_pengembalian);

                                    $now = time();
                                    $diffDays = null;
                                    if ($tExpected) {
                                        if ($tReal) {
                                            $diffDays = (int) floor(($tReal - $tExpected) / 86400);
                                        } else {
                                            $diffDays = (int) floor(($now - $tExpected) / 86400);
                                        }
                                        if ($diffDays < 0) $diffDays = 0;
                                    }
                                ?>
                                <td>
                                    <?php
                                        if ($tReal) echo date('d F Y', $tReal); else echo '-';
                                    ?>
                                </td>
                                <?php if ($showPetugas): ?>
                                <td>
                                    <?php
                                    if ($tExpected !== false && $diffDays !== null) {
                                        echo (int)$diffDays;
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    if ($tExpected !== false && $diffDays !== null && $diffDays > 0) {
                                        $fine = $diffDays * 1000;
                                        echo number_format($fine, 0, ',', '.');
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <?php endif; ?>
                                <td>
                                    <?php
                                    // fallback status: rely on actual return timestamp first
                                    $real_return = !empty($h->tanggal_pengembalian_real) || !empty($h->TanggalPengembalianReal) || !empty($h->TanggalPengembalian) || !empty($h->tanggal_pengembalian);
                                    if ($real_return) {
                                        echo '<span class="badge badge-success">Sudah Dikembalikan</span>';
                                    } elseif ($status_val === '2' || $status_val == 2) {
                                        echo '<span class="badge badge-secondary">Ditolak</span>';
                                    } else {
                                        echo '<span class="badge badge-warning">Belum Dikembalikan</span>';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="<?= $showPetugas ? 11 : 9 ?>" class="text-center text-muted">Tidak ada data peminjaman.</td></tr>
                        <?php endif; endif; ?>
                    </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>                    </tbody>
                        </table>
                        </div>
                    </div>
                    </div>
                </div>
            </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var table = $('#dataTable').DataTable({
        responsive: true,
        pageLength: 10,
        lengthChange: true,
        ordering: true,
        info: true,
        autoWidth: false,
        language: {
            lengthMenu: "_MENU_",
            paginate: { previous: "<", next: ">" }
        }
    });
});
</script>



<!-- End container -->