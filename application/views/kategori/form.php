<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid">
    <h1 class="h3 mb-3 text-gray-800"><?= isset($title) ? $title : 'Form Kategori'; ?></h1>

    <?php echo validation_errors('<div class="alert alert-danger">', '</div>'); ?>

    <div class="card">
        <div class="card-body">
            <?php $is_edit = isset($kategori) && !empty($kategori); 
                  $kategori_id = $is_edit ? (isset($kategori['id']) ? $kategori['id'] : (isset($kategori['KategoriID']) ? $kategori['KategoriID'] : '')) : '';
                  $kategori_nama = $is_edit ? (isset($kategori['nama']) ? $kategori['nama'] : (isset($kategori['Nama']) ? $kategori['Nama'] : '')) : '';
            ?>
            <form method="post" action="<?= $is_edit ? base_url('kategori/edit/' . $kategori_id) : base_url('kategori/create'); ?>">
                <div class="form-group">
                    <label>Nama Kategori <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" value="<?= set_value('nama', $kategori_nama); ?>" required>
                </div>
                <!-- Keterangan field removed per request -->
                <div class="text-right">
                    <a href="<?= base_url('kategori'); ?>" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary"><?= $is_edit ? 'Simpan Perubahan' : 'Tambah Kategori'; ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
