<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-1 text-gray-800">Detail Peminjaman</h1>
            <p class="mb-0 text-muted">Informasi lengkap tentang peminjaman alat</p>
        </div>
    </div>

    <?php if ($this->session->flashdata('message')): ?>
        <?= $this->session->flashdata('message'); ?>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Informasi siswa</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <td width="150"><strong>Nama Siswa</strong></td>
                            <td>: <?= html_escape($header->nama_peminjam ?? $header->NamaPeminjam ?? 'Umum') ?></td>
                        </tr>
                        <tr>
                            <td><strong>Alamat</strong></td>
                            <td>: <?= html_escape($header->alamat ?? ($header->address ?? ($header->alamat_peminjam ?? '-'))) ?></td>
                        </tr>
                        <tr>
                            <td><strong>No Telepon</strong></td>
                            <td>: <?= html_escape($header->no_telepon ?? ($header->telepon ?? ($header->no_hp ?? ($header->hp ?? ($header->phone ?? ($header->no_telp ?? ($header->telp ?? '-'))))))) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Kelas</strong></td>
                            <td>: <?= html_escape($header->kelas ?? $header->Kelas ?? '-') ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <td width="150"><strong>ID Peminjaman</strong></td>
                            <td>: <?= html_escape('PJM'.str_pad($header->PeminjamanID ?? $header->peminjaman_id ?? 0, 3, '0', STR_PAD_LEFT)) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Tanggal Peminjaman</strong></td>
                            <td>: <?= !empty($header->TanggalPinjam) ? date('d F Y', strtotime($header->TanggalPinjam)) : (!empty($header->tanggal_pinjam) ? date('d F Y', strtotime($header->tanggal_pinjam)) : '-') ?></td>
                        </tr>
                        <tr>
                            <td><strong>Tanggal Pengembalian</strong></td>
                            <td>: <?= !empty($header->TanggalKembali) ? date('d F Y', strtotime($header->TanggalKembali)) : (!empty($header->tanggal_kembali) ? date('d F Y', strtotime($header->tanggal_kembali)) : '-') ?></td>
                        </tr>
                    
                        <tr>
                            <td><strong>Status</strong></td>
                            <td>:
                                <?php
                                $status_val = isset($header->Status) ? $header->Status : (isset($header->status) ? $header->status : null);
                                $has_return_date = !empty($header->TanggalKembali) || !empty($header->tanggal_kembali);
                                $is_text_returned = is_string($status_val) && stripos($status_val, 'kembali') !== false;

                                // If the status text mentions "kembali" OR status is 0 with a return date, treat as returned
                                if ($is_text_returned || (($status_val === '0' || $status_val == 0) && $has_return_date)): ?>
                                    <span class="badge badge-success">Sudah Dikembalikan</span>
                                <?php elseif ($status_val === '1' || $status_val == 1): ?>
                                    <span class="badge badge-warning">Belum Dikembalikan</span>
                                <?php elseif ($status_val === '2' || $status_val == 2): ?>
                                    <span class="badge badge-secondary">Ditolak</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Menunggu</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Alat yang Dipinjam</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th style="width:40px;">No</th>
                            <th>Nama Alat</th>
                            <th style="width:160px;">Jumlah Dipinjam</th>
                            <th style="width:120px;">Satuan</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($details)): ?>
                        <?php $j = 1; foreach ($details as $d): ?>
                            <tr>
                                <td><?= $j++ ?></td>
                                <td><?= html_escape($d->nama_alat ?? $d->NamaAlat ?? '-') ?></td>
                                <td><?= html_escape($d->jumlah_pinjam ?? $d->Jumlah ?? 0) ?></td>
                                <td><?= html_escape($d->satuan ?? 'Unit') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted">Tidak ada detail peminjaman.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12 text-center">
            <a href="<?= base_url('peminjaman') ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali ke Daftar</a>
            <a href="<?= base_url('peminjaman/edit_transaksi/'.($header->PeminjamanID ?? $header->peminjaman_id ?? 0)) ?>" class="btn btn-warning"><i class="fas fa-edit"></i> Edit</a>
        </div>
    </div>
</div>