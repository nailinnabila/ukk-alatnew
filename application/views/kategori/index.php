<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?= isset($title) ? $title : 'Daftar Kategori'; ?></h1>

    <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success"><?= $this->session->flashdata('success'); ?></div>
    <?php endif; ?>

    <a href="<?= base_url('kategori/create'); ?>" class="btn btn-primary mb-3">
        <i class="fas fa-plus"></i> Tambah Kategori
    </a>

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table id="kategori-table" class="table table-bordered table-sm" style="text-align: center;">
                    <thead>
                        <tr style="text-align: center;">
                            <th>No</th>
                            <th>Nama</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody style="text-align: center;">
                            <?php if (!empty($kategori)): ?>
                                <?php $i = 1; foreach ($kategori as $k): ?>
                                    <tr style="text-align: center;">
                                        <td><?= $i++; ?></td>
                                        <td><?= html_escape(isset($k['nama']) ? $k['nama'] : (isset($k['Nama']) ? $k['Nama'] : '')); ?></td>
                                        <td>
                                            <a href="<?= base_url('kategori/edit/' . (isset($k['id']) ? $k['id'] : (isset($k['KategoriID']) ? $k['KategoriID'] : ''))); ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                                            <a href="<?= base_url('kategori/delete/' . (isset($k['id']) ? $k['id'] : (isset($k['KategoriID']) ? $k['KategoriID'] : ''))); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus kategori ini?');"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center">&nbsp;</td>
                                </tr>
                            <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- optional pagination placeholder similar to alat -->
            <nav id="kategori-pagination" aria-label="Page navigation" style="display:none;">
                <ul class="pagination mt-3 justify-content-center"></ul>
            </nav>
        </div>
    </div>
</div>

<script>
    // simple client-side pager for kategori table (keeps behavior like alat)
    (function(){
        var rowsPerPage = 6;
        var table = document.getElementById('kategori-table');
        if (!table) return;
        var tbody = table.querySelector('tbody');
        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
        var pagination = document.getElementById('kategori-pagination');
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
            if (pagerList) {
                Array.prototype.forEach.call(pagerList.children, function(li){ li.classList.remove('active'); });
                var activeLi = pagerList.querySelector('li[data-page="'+page+'"]');
                if (activeLi) activeLi.classList.add('active');
            }
        }

        for (var i=1;i<=pageCount;i++) {
            var li = document.createElement('li');
            li.className = 'page-item' + (i===1? ' active':'');
            li.setAttribute('data-page', i);
            var a = document.createElement('a');
            a.className = 'page-link';
            a.href = '#';
            a.textContent = i;
            (function(page){ a.addEventListener('click', function(e){ e.preventDefault(); showPage(page); }); })(i);
            li.appendChild(a);
            if (pagerList) pagerList.appendChild(li);
        }

        if (pagination) pagination.style.display = '';
        showPage(1);
    })();
</script>
