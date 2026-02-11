<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-1 text-gray-800">Struk Peminjaman</h1>
            <p class="mb-0 text-muted">Detail peminjaman alat</p>
        </div>
    </div>

    <?php if ($this->session->flashdata('message')): ?>
        <?= $this->session->flashdata('message'); ?>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Detail Peminjaman</h6>
        </div>
        <div class="card-body">
            <?php if (isset($_GET['debug']) && $_GET['debug'] == '1'): ?>
                <div class="alert alert-info"><pre><?php echo htmlspecialchars(print_r($receipt, true)); ?></pre></div>
            <?php endif; ?>
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <td width="150"><strong>Nama Siswa</strong></td>
                            <td>: <?= html_escape($receipt->nama_peminjam ?? $receipt->NamaPeminjam ?? 'Umum') ?></td>
                        </tr>
                        <tr>
                            <td><strong>Alamat</strong></td>
                            <td>: <?= html_escape($receipt->alamat ?? ($receipt->address ?? ($receipt->alamat_peminjam ?? '-'))) ?></td>
                        </tr>
                        <tr>
                            <td><strong>No Telepon</strong></td>
                            <td>: <?= html_escape($receipt->no_telepon ?? ($receipt->telepon ?? ($receipt->no_hp ?? ($receipt->hp ?? ($receipt->phone ?? ($receipt->no_telp ?? ($receipt->telp ?? '-'))))))) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Tanggal Peminjam</strong></td>
                            <td>: <?= !empty($receipt->TanggalPinjam) ? date('d F Y', strtotime($receipt->TanggalPinjam)) : (!empty($receipt->tanggal_pinjam) ? date('d F Y', strtotime($receipt->tanggal_pinjam)) : '-') ?></td>
                        </tr>
                        <tr>
                            <td><strong>Tanggal kembali</strong></td>
                            <td>: <?= !empty($receipt->TanggalKembali) ? date('d F Y', strtotime($receipt->TanggalKembali)) : (!empty($receipt->tanggal_kembali) ? date('d F Y', strtotime($receipt->tanggal_kembali)) : '-') ?></td>
                        </tr>
                        <tr>
                            <td><strong>Denda</strong></td>
                            <td>: Rp. 1000 / hari keterlambatan</td>
                        </tr>
                    </table>
                </div>
            </div>

            <h6 class="mt-4">Daftar Alat yang Dipinjam</h6>
            <div class="table-responsive mt-2">
                <table class="table table-bordered table-striped" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th style="width:40px;">No</th>
                            <th>Nama Alat</th>
                            <th style="width:160px;">Jumlah Dipinjam</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $j = 1; foreach ($details as $d): ?>
                        <tr>
                            <td><?= $j++ ?></td>
                            <td><?= html_escape($d->nama_alat ?? $d->NamaAlat ?? '-') ?></td>
                            <td><?= html_escape(($d->jumlah_pinjam ?? $d->Jumlah ?? 0) . ' ' . ($d->satuan ?? 'Unit')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 text-center">
                <h5>Terima kasih telah meminjam alat</h5>
                <p class="text-muted">Mohon gunakan alat dengan bijak dan kembalikan sesuai tanggal yang telah ditentukan</p>
                
                <div class="mt-3">
                    <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Cetak Struk</button>
                    <a href="<?= base_url('peminjaman/pengajuan') ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Ajukan Lagi</a>
                </div>
            </div>
        </div>
    </div>
</div>