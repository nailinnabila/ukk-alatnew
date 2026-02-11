<div class="container-fluid">
	<h1 class="h3 mb-4 text-gray-800">Struk Pengembalian</h1>

	<div class="card shadow mb-4">
		<div class="card-body">
			<?php if (empty($receipt)): ?>
				<div class="alert alert-warning">Data struk tidak tersedia.</div>
			<?php else: ?>
				<div class="row mb-3">
					<div class="col-md-6">
						<strong>Nama Peminjam:</strong>
						<div><?= isset($receipt->NamaPeminjam) ? html_escape($receipt->NamaPeminjam) : (isset($receipt->nama_peminjam) ? html_escape($receipt->nama_peminjam) : '-') ?></div>
						<strong>Peminjaman ID:</strong>
						<div><?= isset($receipt->PeminjamanID) ? (int)$receipt->PeminjamanID : '-' ?></div>
					</div>
					<div class="col-md-6">
						<strong>Tanggal Pinjam:</strong>
						<div><?= !empty($receipt->TanggalPinjam) ? date('d/m/Y', strtotime($receipt->TanggalPinjam)) : (!empty($receipt->tanggal_pinjam) ? date('d/m/Y', strtotime($receipt->tanggal_pinjam)) : '-') ?></div>
						<strong>Tanggal Kembali (Jadwal):</strong>
						<div><?= !empty($receipt->TanggalKembali) ? date('d/m/Y', strtotime($receipt->TanggalKembali)) : (!empty($receipt->tanggal_kembali) ? date('d/m/Y', strtotime($receipt->tanggal_kembali)) : '-') ?></div>
						<strong>Tanggal Pengembalian:</strong>
						<div><?= !empty($receipt->tanggal_pengembalian_real) ? date('d/m/Y H:i', strtotime($receipt->tanggal_pengembalian_real)) : (!empty($receipt->TanggalPengembalianReal) ? date('d/m/Y H:i', strtotime($receipt->TanggalPengembalianReal)) : '-') ?></div>
					</div>
				</div>

				<div class="table-responsive">
					<table class="table table-bordered">
						<thead>
							<tr>
								<th>No</th>
								<th>Nama Alat</th>
								<th>Jumlah</th>
							</tr>
						</thead>
						<tbody>
							<?php if (!empty($details) && is_array($details)): $n=1; foreach($details as $d): ?>
								<tr>
									<td><?= $n++ ?></td>
									<td><?= isset($d->nama_alat) ? html_escape($d->nama_alat) : (isset($d['nama_alat']) ? html_escape($d['nama_alat']) : '-') ?></td>
									<td><?= isset($d->jumlah_pinjam) ? (int)$d->jumlah_pinjam : (isset($d['jumlah']) ? (int)$d['jumlah'] : '-') ?></td>
								</tr>
							<?php endforeach; else: ?>
								<tr><td colspan="3" class="text-center">Tidak ada detail.</td></tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>

				<div class="row mt-3">
					<div class="col-md-6">
						<strong>Terlambat (hari):</strong>
						<?php
						$late = 0;
						if (isset($receipt->terlambat)) {
							$late = (int)$receipt->terlambat;
						} elseif (isset($days_late)) {
							$late = (int)$days_late;
						} elseif (isset($denda_amount) && $denda_amount) {
							$late = (int) ceil($denda_amount / 1000);
						}
						?>
						<div><?= $late ?></div>
					</div>
					<div class="col-md-6">
						<strong>Denda (Rp):</strong>
						<div><?= isset($denda_amount) ? 'Rp ' . number_format($denda_amount,0,',','.') : (isset($receipt->denda) ? 'Rp ' . number_format($receipt->denda,0,',','.') : 'Rp 0') ?></div>
					</div>
				</div>

				<div class="mt-4">
					<a href="javascript:window.print()" class="btn btn-primary">Cetak Struk</a>
					<a href="<?= site_url('pengembalian') ?>" class="btn btn-secondary">Kembali</a>
				</div>

			<?php endif; ?>
		</div>
	</div>
</div>
