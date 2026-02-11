<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-1 text-gray-800">Approve Peminjaman</h1>
            <p class="mb-0 text-muted">Berikut adalah daftar peminjaman.</p>
        </div>
    </div>

    <?php if ($this->session->flashdata('message')): ?>
        <?= $this->session->flashdata('message'); ?>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Peminjaman</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>No Telepon</th>
                            <th>Alat</th>
                            <th>Jumlah</th>
                            <th>Tgl Peminjam</th>
                            <th>Tgl Kembali</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $i = 1; foreach ($headers as $h): ?>
                        <?php
                            // normalize fields
                            $name = isset($h->nama_peminjam) ? $h->nama_peminjam : (isset($h->NamaPeminjam) ? $h->NamaPeminjam : 'Umum');
                            $kelas = isset($h->Kelas) && $h->Kelas ? $h->Kelas : (isset($h->kelas) && $h->kelas ? $h->kelas : '-');
                            $phone = isset($h->no_telepon) ? $h->no_telepon : (isset($h->telepon) ? $h->telepon : (isset($h->no_hp) ? $h->no_hp : (isset($h->hp) ? $h->hp : (isset($h->phone) ? $h->phone : (isset($h->no_telp) ? $h->no_telp : (isset($h->telp) ? $h->telp : '-'))))));

                            // details
                            $details = $this->Peminjaman_model->get_details(isset($h->PeminjamanID) ? $h->PeminjamanID : (isset($h->peminjaman_id) ? $h->peminjaman_id : 0));
                            $alat_names = [];
                            $total_qty = 0;
                            if (!empty($details) && is_array($details)){
                                foreach ($details as $d){
                                    $alat_names[] = isset($d->nama_alat) ? $d->nama_alat : (isset($d->NamaAlat) ? $d->NamaAlat : '-');
                                    $qty = isset($d->jumlah_pinjam) ? (int)$d->jumlah_pinjam : (isset($d->Jumlah) ? (int)$d->Jumlah : 0);
                                    $total_qty += $qty;
                                }
                            }
                            $alat_list = $alat_names ? implode(', ', $alat_names) : (isset($h->nama_alat) ? $h->nama_alat : (isset($h->NamaAlat) ? $h->NamaAlat : '-'));

                            // dates
                            $tgl_pinjam = !empty($h->TanggalPinjam) ? date('d-m-Y', strtotime($h->TanggalPinjam)) : (!empty($h->tanggal_pinjam) ? date('d-m-Y', strtotime($h->tanggal_pinjam)) : '-');
                            $tgl_kembali = !empty($h->TanggalKembali) ? date('d-m-Y', strtotime($h->TanggalKembali)) : (!empty($h->tanggal_kembali) ? date('d-m-Y', strtotime($h->tanggal_kembali)) : '-');

                            // determine status: prefer approval_status then Status/status
                            $status_val = null;
                            if (isset($h->approval_status)) $status_val = $h->approval_status;
                            elseif (isset($h->approvalStatus)) $status_val = $h->approvalStatus;
                            elseif (isset($h->Status)) $status_val = $h->Status;
                            elseif (isset($h->status)) $status_val = $h->status;

                            // normalize to 0=menunggu,1=disetujui,2=ditolak
                            $norm = null;
                            if ($status_val === null) $norm = 0;
                            elseif (is_numeric($status_val)) $norm = (int)$status_val;
                            else {
                                $s = strtolower((string)$status_val);
                                if (strpos($s,'setuju') !== false || strpos($s,'disetujui') !== false || strpos($s,'aktif') !== false || strpos($s,'dipinjam') !== false) $norm = 1;
                                elseif (strpos($s,'tolak') !== false || strpos($s,'ditolak') !== false) $norm = 2;
                                else $norm = 0;
                            }

                            $status_label = ($norm === 1) ? '<span class="badge badge-success">Disetujui</span>' : (($norm === 2) ? '<span class="badge badge-danger">Ditolak</span>' : '<span class="badge badge-warning">Menunggu</span>');
                        ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= html_escape($name) ?></td>
                            <td><?= html_escape($kelas) ?></td>
                            <td><?= html_escape($phone) ?></td>
                            <td><?= html_escape($alat_list) ?></td>
                            <td class="text-center"><?= ($total_qty > 0) ? html_escape($total_qty) : (isset($h->Jumlah) ? html_escape($h->Jumlah) : '-') ?></td>
                            <td><?= $tgl_pinjam ?></td>
                            <td><?= $tgl_kembali ?></td>
                            <td><?= $status_label ?></td>
                            <td>
                                <?php if ($norm === 0): // only show actions when pending ?>
                                    <?php $aid = ($h->PeminjamanID ?? $h->peminjaman_id ?? (isset($h->PeminjamanID) ? $h->PeminjamanID : 0)); ?>
                                    <a href="<?= base_url('peminjaman/approve_action/' . $aid . '/1') ?>" class="btn btn-sm btn-success approve-action" data-id="<?= $aid ?>" data-status="1">Setujui</a>
                                    <a href="<?= base_url('peminjaman/approve_action/' . $aid . '/2') ?>" class="btn btn-sm btn-danger approve-action" data-id="<?= $aid ?>" data-status="2">Tolak</a>
                                <?php else: ?>
                                    &mdash;
                                <?php endif; ?>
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
document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('.approve-action').forEach(function(el){
        el.addEventListener('click', function(e){
            e.preventDefault();
            var id = this.getAttribute('data-id');
            var status = this.getAttribute('data-status');
            var href = this.getAttribute('href');
            var row = this.closest('tr');
            var text = (status == '1') ? 'Setujui peminjaman ini?' : 'Tolak peminjaman ini?';
            if (!confirm(text)) return;

            // optimistic hide
            var actionBtns = Array.prototype.slice.call(row.querySelectorAll('.approve-action'));
            actionBtns.forEach(function(btn){ try { btn.dataset._prevDisplay = btn.style.display || ''; btn.style.display = 'none'; btn.disabled = true; } catch(e){} });

            fetch(href, { method: 'GET', credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                .then(function(resp){ if (!resp.ok) throw new Error('Server error: ' + resp.status); return resp.text(); })
                .then(function(text){
                    var data = null;
                    try { data = JSON.parse(text); } catch(e) { console.error('approve_action returned non-JSON response', text); throw new Error('Server returned non-JSON response'); }
                    if (data && data.success) {
                        try {
                            var tds = row.querySelectorAll('td');
                            var statusCell = (tds && tds.length >= 9) ? tds[8] : null;
                            var actionCell = (tds && tds.length >= 10) ? tds[9] : null;
                            var statusHtml = (status == '1') ? '<span class="badge badge-success">Disetujui</span>' : '<span class="badge badge-danger">Ditolak</span>';
                            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.dataTable) {
                                var $ = window.jQuery;
                                var $table = $(row).closest('table');
                                if ($.fn.DataTable.isDataTable($table)) {
                                    var dt = $table.DataTable();
                                    if (statusCell) dt.cell(statusCell).data(statusHtml);
                                    if (actionCell) dt.cell(actionCell).data('');
                                    dt.draw(false);
                                } else {
                                    if (statusCell) statusCell.innerHTML = statusHtml;
                                    if (actionCell) actionCell.innerHTML = '';
                                }
                            } else {
                                if (statusCell) statusCell.innerHTML = statusHtml;
                                if (actionCell) actionCell.innerHTML = '';
                            }
                        } catch (err) { console.error('Error updating row after approval action', err); }
                        var alert = document.createElement('div'); alert.className = 'alert alert-success'; alert.textContent = data.message || 'Aksi berhasil'; document.querySelector('.container-fluid').insertBefore(alert, document.querySelector('.card')); setTimeout(function(){ if (alert.parentNode) alert.parentNode.removeChild(alert); }, 3000);
                    } else {
                        actionBtns.forEach(function(btn){ try { btn.style.display = btn.dataset._prevDisplay || ''; btn.disabled = false; delete btn.dataset._prevDisplay; } catch(e){} });
                        throw new Error((data && data.message) ? data.message : 'Aksi gagal');
                    }
                })
                .catch(function(err){ console.error('approve_action error', err); actionBtns.forEach(function(btn){ try { btn.style.display = btn.dataset._prevDisplay || ''; btn.disabled = false; delete btn.dataset._prevDisplay; } catch(e){} }); alert('Gagal memproses aksi: ' + err.message); });
        });
    });
});
</script>
