<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Mengajukan Pengembalian</h1>
    <p>halaman ini digunakan oleh petugas untuk melihat mengajukan pengembalian alat</p>

    <?php if (!empty($this->session->flashdata('error'))): ?>
        <div class="alert alert-danger"><?= $this->session->flashdata('error') ?></div>
    <?php endif; ?>
    <?php if (!empty($this->session->flashdata('success'))): ?>
        <div class="alert alert-success"><?= $this->session->flashdata('success') ?></div>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <style>
                    .table-pengajuan {
                        box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15) !important;
                    }
                    .table-pengajuan table { 
                        min-width: 1200px;
                        border-collapse: collapse;
                    }
                    .table-pengajuan thead {
                        background-color: #f8f9fa;
                        color: #333;
                    }
                    .table-pengajuan thead th {
                        padding: 15px;
                        font-weight: 600;
                        border: 1px solid #dee2e6;
                        text-align: center;
                        vertical-align: middle;
                    }
                    .table-pengajuan tbody td {
                        padding: 12px 15px;
                        border: 1px solid #e3e6f0;
                        vertical-align: middle;
                    }
                    .table-pengajuan tbody tr:hover {
                        background-color: #f8f9fa;
                        transition: background-color 0.2s ease;
                    }
                    .badge-success {
                        background-color: #1cc88a;
                        color: white;
                        padding: 6px 10px;
                        border-radius: 4px;
                        font-size: 0.85rem;
                        font-weight: 600;
                    }
                </style>
                <div class="table-pengajuan">
                    <table class="table table-borderless m-0" width="100%">
                        <thead>
                            <tr>
                                <th style="width: 6%;">No</th>
                                <th style="width: 15%; text-align: left;">Nama Siswa</th>
                                <th style="width: 10%; text-align: center;">Kelas</th>
                                <th style="width: 15%; text-align: left;">Alat</th>
                                <th style="width: 8%; text-align: center;">Jumlah</th>
                                <th style="width: 11%; text-align: center;">Tgl Peminjam</th>
                                <th style="width: 11%; text-align: center;">Tanggal Kembali</th>
                                <th style="width: 11%; text-align: center;">Tgl Pengembalian</th>
                                <th style="width: 10%; text-align: center;">Status</th>
                                <th style="width: 15%; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                    <tbody>
                    <?php
                    // If controller provided $headers (petugas view), use it
                    $rows = [];
                    if (!empty($headers) && is_array($headers)) {
                        $rows = $headers;
                    }

                    if (empty($rows)) {
                        echo '<tr><td colspan="10" class="text-center">Tidak ada pengajuan pengembalian.</td></tr>';
                    } else {
                        $i = 1;
                        foreach ($rows as $r) {
                            // helper to get variants
                            $get = function($obj, $variants) {
                                foreach ($variants as $v) {
                                    if (isset($obj->{$v}) && $obj->{$v} !== null) return $obj->{$v};
                                }
                                return null;
                            };

                            $nama = $get($r, ['nama_peminjam','NamaPeminjam','nama','nama_siswa']);
                            $kelas = $get($r, ['kelas','Kelas','kelas_siswa']);
                            $alat = $get($r, ['nama_alat_list','nama_alat','nama_alat_list']);
                            $jumlah = $get($r, ['jumlah_list','jumlah_pinjam','jumlah']);
                            $tgl_pinjam = $get($r, ['tanggal_pinjam','TanggalPinjam']);
                            $tgl_kembali = $get($r, ['tanggal_kembali','TanggalKembali']);
                            $tgl_peng = $get($r, ['tgl_pengembalian','tanggal_pengembalian','tanggal_pengembalian_real','TanggalPengembalianReal','TanggalPengembalian']);
                            // status coming from pengembalian.status_pengembalian or peminjaman status fields
                            $raw_status = $get($r, ['status_pengembalian','status_text','StatusText','Status','status']);
                            $status = '-';
                            if ($raw_status !== null && $raw_status !== '') {
                                $rs = strtolower((string)$raw_status);
                                if (strpos($rs, 'menunggu') !== false || $rs === 'menunggu' || $rs === '0') $status = 'Menunggu';
                                elseif (strpos($rs, 'disetujui') !== false || $rs === 'disetujui' || $rs === '1') $status = 'Disetujui';
                                else $status = (string)$raw_status;
                            }

                            // determine ids
                            $id_peng = $get($r, ['id_pengembalian']);
                            $peminjaman_ref = $get($r, ['peminjamanID','PeminjamanID','peminjaman_id']);

                            echo '<tr>';
                            echo '<td>'.($i++).'</td>';
                            echo '<td>'.html_escape($nama ?? '-').'</td>';
                            echo '<td>'.html_escape($kelas ?? '-').'</td>';
                            echo '<td>'.html_escape($alat ?? '-').'</td>';
                            echo '<td>'.html_escape($jumlah ?? '-').'</td>';
                            echo '<td>'.((!empty($tgl_pinjam) && strtotime($tgl_pinjam)) ? date('d/m/Y', strtotime($tgl_pinjam)) : '-').'</td>';
                            echo '<td>'.((!empty($tgl_kembali) && strtotime($tgl_kembali)) ? date('d/m/Y', strtotime($tgl_kembali)) : '-').'</td>';
                            echo '<td>'.((!empty($tgl_peng) && strtotime($tgl_peng)) ? date('d/m/Y', strtotime($tgl_peng)) : '-').'</td>';
                            // render status cell with id so JS can update it immediately
                            $status_id = !empty($peminjaman_ref) ? 'status-' . (int)$peminjaman_ref : '';
                            echo '<td class="status-cell" id="'.html_escape($status_id).'">'.html_escape($status).'</td>';
                            echo '<td class="text-center">';
                            if (!empty($peminjaman_ref)) {
                                // use POST form to avoid accidental GET and enable JS control
                                echo '<form method="post" action="'.site_url('pengembalian/proses_pengembalian').'" class="inline-form d-inline">';
                                echo '<input type="hidden" name="peminjaman_id" value="'.(int)$peminjaman_ref.'">';
                                echo '<button type="submit" class="btn btn-sm btn-primary proses-btn" data-pid="'.(int)$peminjaman_ref.'">Proses Pengembalian</button>';
                                echo '</form>';
                            }
                            echo '</td>';
                            echo '</tr>';
                        }
                    }
                    ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
        <script>
        document.addEventListener('DOMContentLoaded', function(){
            // handle inline form submit: disable button and update status cell immediately
            document.querySelectorAll('.inline-form').forEach(function(form){
                form.addEventListener('submit', function(e){
                    var btn = form.querySelector('.proses-btn');
                    if (btn) {
                        // update button text and disable to prevent double click
                        btn.disabled = true;
                        btn.innerText = 'Menunggu...';
                        btn.classList.remove('btn-primary');
                        btn.classList.add('btn-secondary');
                    }
                    // update status cell in the same row if present
                    var pid = btn ? btn.getAttribute('data-pid') : null;
                    if (pid) {
                        var statusCell = document.getElementById('status-' + pid);
                        if (statusCell) statusCell.innerText = 'Menunggu';
                    }
                    // allow the form to submit normally
                });
            });
        });
        </script>
</div>
