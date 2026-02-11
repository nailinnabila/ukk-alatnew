<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?php echo $title; ?></h1>

    <?php if ($this->session->flashdata('message')): ?>
        <?php echo $this->session->flashdata('message'); ?>
    <?php endif; ?>

    <!-- "Tambah Siswa" button removed per request -->

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table id="siswa-table" class="table table-bordered">
                <thead>
                    <tr>
                        <th width="50">No</th>
                        <th>Nama Siswa</th>
                        <th>Alamat</th>
                        <th>Kelas</th>
                        <th>No Telepon</th>
                        <th width="150">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1;
                    foreach ($peminjams as $p): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo isset($p['nama_peminjam']) ? $p['nama_peminjam'] : '-'; ?></td>
                            <td>
                                <?php
                                // Handle different possible column names for address
                                if (isset($p['alamat'])) {
                                    echo $p['alamat'];
                                } elseif (isset($p['address'])) {
                                    echo $p['address'];
                                } elseif (isset($p['alamat_peminjam'])) {
                                    echo $p['alamat_peminjam'];
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td><?php echo isset($p['kelas']) ? $p['kelas'] : '-'; ?></td>
                            <td>
                                <?php
                                // Handle different possible column names for phone number
                                if (isset($p['no_telepon'])) {
                                    echo $p['no_telepon'];
                                } elseif (isset($p['telepon'])) {
                                    echo $p['telepon'];
                                } elseif (isset($p['no_hp'])) {
                                    echo $p['no_hp'];
                                } elseif (isset($p['hp'])) {
                                    echo $p['hp'];
                                } elseif (isset($p['phone'])) {
                                    echo $p['phone'];
                                } elseif (isset($p['no_telp'])) {
                                    echo $p['no_telp'];
                                } elseif (isset($p['telp'])) {
                                    echo $p['telp'];
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td>
                                <?php
                                // Determine the ID field name - look for siswa_id specifically
                                $id_field = null;
                                if (isset($p['siswa_id'])) $id_field = 'siswa_id';
                                elseif (isset($p['id'])) $id_field = 'id';
                                elseif (isset($p['peminjam_id'])) $id_field = 'peminjam_id';
                                elseif (isset($p['id_siswa'])) $id_field = 'id_siswa';

                                $id_value = $id_field ? $p[$id_field] : null;
                                ?>
                                <?php if ($id_value !== null): ?>
                                <a href="<?php echo base_url('siswa/edit/' . $id_value); ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                                <a href="<?php echo base_url('siswa/hapus/' . $id_value); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus siswa ini?');"><i class="fas fa-trash"></i></a>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <!-- Pagination controls for siswa (client-side) -->
            <div class="d-flex justify-content-center mt-3">
                <nav aria-label="Siswa pagination">
                    <ul id="siswa-pagination" class="pagination pagination-sm mb-0"></ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    const table = document.getElementById('siswa-table');
    if (!table) return;
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    const perPage = 6;

    const pagination = document.getElementById('siswa-pagination');

    if (rows.length <= perPage) {
        // nothing to do
        return;
    }

    const totalPages = Math.ceil(rows.length / perPage);

    function showPage(page) {
        const start = (page - 1) * perPage;
        const end = start + perPage;
        rows.forEach((r, i) => {
            r.style.display = (i >= start && i < end) ? '' : 'none';
        });
        // update active class
        Array.from(pagination.querySelectorAll('li')).forEach(li => li.classList.remove('active'));
        const activeLi = pagination.querySelector('li[data-page="'+page+'"]');
        if (activeLi) activeLi.classList.add('active');
        // page marker removed (pagination centered)
    }

    // build page links
    for (let p = 1; p <= totalPages; p++) {
        const li = document.createElement('li');
        li.className = 'page-item' + (p === 1 ? ' active' : '');
        li.dataset.page = p;
        const a = document.createElement('a');
        a.className = 'page-link';
        a.href = '#';
        a.textContent = p;
        a.addEventListener('click', function(e){
            e.preventDefault();
            showPage(p);
        });
        li.appendChild(a);
        pagination.appendChild(li);
    }

    // show first page
    showPage(1);
});
</script>