<div class="container-fluid">
    <?php $lvl = $this->session->userdata('level'); $lvl = is_string($lvl) ? strtolower($lvl) : ''; if ($lvl === 'kasir') $lvl = 'petugas'; ?>
    <h1 class="h3 mb-4 text-gray-800"><?= $lvl === 'peminjam' ? 'Daftar Alat' : $title; ?></h1>

    <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success"><?= $this->session->flashdata('success'); ?></div>
    <?php endif; ?>
    <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger"><?= $this->session->flashdata('error'); ?></div>
    <?php endif; ?>

    <?php if ($lvl !== 'peminjam'): ?>
    <a href="<?= base_url('alat/tambah'); ?>" class="btn btn-primary mb-3">
        <i class="fas fa-plus"></i> Tambah Alat
    </a>
    <?php endif; ?>

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
            <table id="alat-table" class="table table-bordered table-sm" style="text-align: center;">
                <thead>
                        <tr style="text-align: center;">
                            <th width="50">No</th>
                            <th>Nama Alat</th>
                            <?php if ($lvl !== 'peminjam'): ?>
                                <th>Kategori</th>
                            <?php endif; ?>
                            <th>Jumlah</th>
                            <?php if ($lvl !== 'peminjam'): ?>
                                <th width="160">Aksi</th>
                            <?php endif; ?>
                        </tr>
                </thead>
                <tbody style="text-align: center;">
                    <?php $no = 1;
                    foreach ($alat as $p):
                        $name = isset($p['NamaAlat']) ? $p['NamaAlat'] : (isset($p['nama_alat']) ? $p['nama_alat'] : (isset($p['NamaProduk']) ? $p['NamaProduk'] : '-'));
                        $jml  = isset($p['Jumlah']) ? $p['Jumlah'] : (isset($p['jumlah']) ? $p['jumlah'] : '0');
                        $kategori = isset($p['nama_kategori']) ? $p['nama_kategori'] : (isset($p['NamaKategori']) ? $p['NamaKategori'] : (isset($p['kategori']) ? $p['kategori'] : '-'));
                        // detect id column
                        $id_val = null;
                        if (isset($p['alat_id'])) $id_val = $p['alat_id'];
                        elseif (isset($p['id'])) $id_val = $p['id'];
                        elseif (isset($p['AlatID'])) $id_val = $p['AlatID'];
                    ?>
                        <tr style="text-align: center;">
                            <td><?= $no++; ?></td>
                                    <td><?= html_escape($name); ?></td>
                                    <?php if ($lvl !== 'peminjam'): ?>
                                        <td><?= html_escape($kategori); ?></td>
                                    <?php endif; ?>
                                    <td><?= html_escape($jml); ?></td>
                                    <?php if ($lvl !== 'peminjam'): ?>
                                    <td class="text-center">
                                            <?php if ($id_val !== null): ?>
                                                <a href="<?= site_url('alat/edit/' . urlencode($id_val)) ?>" class="btn btn-sm btn-warning" title="Edit Alat">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="<?= site_url('alat/hapus/' . urlencode($id_val)) ?>" class="btn btn-sm btn-danger ml-1" onclick="return confirm('Yakin ingin menghapus alat ini?');" title="Hapus Alat">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-warning" disabled title="Tidak dapat mengedit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger ml-1" disabled title="Tidak dapat menghapus">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                    </td>
                                    <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <!-- pagination controls inserted here -->
            <nav id="alat-pagination" aria-label="Page navigation" style="display:none;">
                <ul class="pagination mt-3 justify-content-center"></ul>
            </nav>
        </div>
    </div>
</div>

<script>
    (function(){
        var rowsPerPage = 6;
        var table = document.getElementById('alat-table');
        if (!table) return;
        var tbody = table.querySelector('tbody');
        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
        var pagination = document.getElementById('alat-pagination');
        var pagerList = pagination ? pagination.querySelector('ul.pagination') : null;
        if (rows.length <= rowsPerPage) {
            if (pagination) pagination.style.display = 'none';
            return;
        }

        var pageCount = Math.ceil(rows.length / rowsPerPage);
        function showPage(page) {
            var start = (page - 1) * rowsPerPage;
            var end = start + rowsPerPage;
            rows.forEach(function(r, idx){
                r.style.display = (idx >= start && idx < end) ? '' : 'none';
            });
            // update active class
            if (pagerList) {
                Array.prototype.forEach.call(pagerList.children, function(li){ li.classList.remove('active'); });
                var activeLi = pagerList.querySelector('li[data-page="'+page+'"]');
                if (activeLi) activeLi.classList.add('active');
            }
        }

        // build pager
        for (var i=1;i<=pageCount;i++) {
            var li = document.createElement('li');
            li.className = 'page-item' + (i===1? ' active':'');
            li.setAttribute('data-page', i);
            var a = document.createElement('a');
            a.className = 'page-link';
            a.href = '#';
            a.textContent = i;
            (function(page){
                a.addEventListener('click', function(e){ e.preventDefault(); showPage(page); });
            })(i);
            li.appendChild(a);
            if (pagerList) pagerList.appendChild(li);
        }

        if (pagination) pagination.style.display = '';
        // show first page
        showPage(1);
    })();
</script>