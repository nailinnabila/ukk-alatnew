<div class="container-fluid">

<h1 class="h3 mb-4 text-gray-800">Menyetujui Pengembalian</h1>

<p>Halaman ini digunakan oleh petugas untuk menyetujui pengembalian alat dari siswa</p>

<?php if (!empty($this->session->flashdata('error'))): ?>
	<div class="alert alert-danger"><?= $this->session->flashdata('error') ?></div>
<?php endif ?>
<?php if (!empty($this->session->flashdata('success'))): ?>
	<div class="alert alert-success"><?= $this->session->flashdata('success') ?></div>
<?php endif ?>

<div class="card shadow mb-4">
	<div class="card-body p-0">
		<div class="table-responsive">
			<style>
				.table-menyetujui {
					box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15) !important;
				}
				.table-menyetujui table { 
					min-width: 1200px;
					border-collapse: collapse;
				}
				.table-menyetujui thead {
					background-color: #f8f9fa;
					color: #333;
				}
				.table-menyetujui thead th {
					padding: 15px;
					font-weight: 600;
					border: 1px solid #dee2e6;
					text-align: center;
					vertical-align: middle;
				}
				.table-menyetujui tbody td {
					padding: 12px 15px;
					border: 1px solid #e3e6f0;
					vertical-align: middle;
				}
				.table-menyetujui tbody tr:hover {
					background-color: #f8f9fa;
					transition: background-color 0.2s ease;
				}
				.badge-info {
					display: inline-block;
					white-space: nowrap;
					padding: 6px 12px;
					border-radius: 14px;
					font-size: 0.85rem;
					font-weight: 600;
					background-color: #17a2b8;
					color: #fff;
					vertical-align: middle;
					text-align: center;
					box-shadow: none;
					line-height: 1;
				}
				.table-menyetujui tbody td .badge-info { display: inline-block; }
				.btn-group-action {
					display: flex;
					gap: 5px;
					justify-content: center;
					flex-wrap: wrap;
				}
			</style>
			<div class="table-menyetujui">
				<table class="table table-borderless m-0" width="100%">
					<thead>
						<tr>
							<th style="width: 6%;">No</th>
							<th style="width: 13%; text-align: left;">Nama Siswa</th>
							<th style="width: 10%; text-align: center;">Kelas</th>
							<th style="width: 13%; text-align: left;">Alat</th>
							<th style="width: 8%; text-align: center;">Jumlah</th>
							<th style="width: 11%; text-align: center;">Tgl Peminjam</th>
							<th style="width: 11%; text-align: center;">Tgl Kembali</th>
							<th style="width: 11%; text-align: center;">Tgl Pengembalian</th>
							<th style="width: 10%; text-align: center;">Status</th>
							<th style="width: 15%; text-align: center;">Aksi</th>
						</tr>
					</thead>
					<tbody>
					<?php if (empty($headers)): ?>
						<tr><td colspan="10" class="text-center">Tidak ada pengajuan pengembalian.</td></tr>
					<?php else: ?>
						<?php $i = 1; foreach ($headers as $h): ?>
							<?php
								// helper-like lookups (common variants)
								$get = function($obj, $variants) {
									foreach ($variants as $v) {
										if (isset($obj->{$v}) && $obj->{$v} !== null) return $obj->{$v};
									}
									return null;
								};
								$nama = $get($h, ['nama_peminjam','NamaPeminjam','nama_lengkap','nama','nama_siswa']);
								$kelas = $get($h, ['kelas','Kelas','kelas_siswa']);
								$alat = $get($h, ['nama_alat_list','nama_alat','nama_alat_list']);
								$jumlah = $get($h, ['jumlah_list','jumlah_pinjam','jumlah']);
								$tgl_pinjam = $get($h, ['tanggal_pinjam','TanggalPinjam']);
								$tgl_kembali = $get($h, ['tanggal_kembali','TanggalKembali']);
								$tgl_pengembalian = $get($h, ['tgl_pengembalian','tanggal_pengembalian_real','TanggalPengembalianReal','TanggalPengembalian','tanggal_pengembalian']);
								// normalize status like in other view
								$raw_status = $get($h, ['status_text','StatusText','Status','status']);
								// Prefer pengembalian.status_pengembalian when present
								$pb_status = $get($h, ['status_pengembalian','status_pengembalian']);
								if ($pb_status !== null && $pb_status !== '') {
									$ps = strtolower((string)$pb_status);
									if (strpos($ps, 'menunggu') !== false) $status = 'Menunggu Persetujuan';
									elseif (strpos($ps, 'disetujui') !== false) $status = 'Dikembalikan';
									else $status = $pb_status;
								} else {
									if ($raw_status === null || $raw_status === '') {
										$status = 'Menunggu Persetujuan';
									} else {
										$rs = strtolower((string)$raw_status);
										if ($rs === '1' || $rs === 'dipinjam') {
											$status = 'Dipinjam';
										} elseif ($rs === '0' || strpos($rs, 'menunggu') !== false) {
											$status = 'Menunggu Persetujuan';
										} elseif (strpos($rs, 'setujui') !== false || strpos($rs, 'disetujui') !== false) {
											$status = 'Dikembalikan';
										} elseif (strpos($rs, 'kembali') !== false || strpos($rs, 'dikembalikan') !== false) {
											$status = 'Sudah Dikembalikan';
										} else {
											$status = (string)$raw_status;
										}
									}
								}
								$id_peng = $get($h, ['id_pengembalian','id_pengembalian']);
								$peminjaman_ref = $get($h, ['peminjamanID','PeminjamanID','peminjaman_id']);
							?>
							<tr>
								<td class="text-center"><strong><?= $i++ ?></strong></td>
								<td><?= html_escape($nama ?? '-') ?></td>
								<td class="text-center"><?= html_escape($kelas ?? '-') ?></td>
								<td><?= html_escape($alat ?? '-') ?></td>
								<td class="text-center"><?= html_escape($jumlah ?? '-') ?></td>
								<td class="text-center"><?= (!empty($tgl_pinjam) && strtotime($tgl_pinjam) && strtotime($tgl_pinjam) > 0) ? date('d/m/Y', strtotime($tgl_pinjam)) : '-' ?></td>
								<td class="text-center"><?= (!empty($tgl_kembali) && strtotime($tgl_kembali) && strtotime($tgl_kembali) > 0) ? date('d/m/Y', strtotime($tgl_kembali)) : '-' ?></td>
								<td class="text-center"><?= (!empty($tgl_pengembalian) && strtotime($tgl_pengembalian) && strtotime($tgl_pengembalian) > 0) ? date('d/m/Y', strtotime($tgl_pengembalian)) : '-' ?></td>
								<td class="text-center"><span class="badge-info"><?= html_escape($status) ?></span></td>
								<td class="text-center">
									<div class="btn-group-action">
										<?php if (!empty($id_peng)): ?>
											<?php $cur_pb_status = strtolower((string)($get($h, ['status_pengembalian','status_pengembalian']) ?? 'menunggu')); ?>
											<?php if ($cur_pb_status === 'disetujui'): ?>
												<span class="text-muted">-</span>
											<?php else: ?>
												<a href="<?= site_url('pengembalian/approve_pengembalian/' . (int)$id_peng) ?>" class="btn btn-sm btn-success" onclick="return confirm('Setujui pengembalian ini?')">Setujui</a>
											<?php endif; ?>
										<?php elseif (!empty($peminjaman_ref)): ?>
											<?php // fallback: no pengembalian record exists; show Setujui to mark returned directly ?>
											<a href="<?= site_url('pengembalian/mark_returned/' . (int)$peminjaman_ref) ?>" class="btn btn-sm btn-success" onclick="return confirm('Setujui pengembalian ini?')">Setujui</a>
										<?php endif ?>
									</div>
								</td>
							</tr>
						<?php endforeach ?>
					<?php endif ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>