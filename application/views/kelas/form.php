<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?= isset($title) ? $title : 'Form Kelas'; ?></h1>

    <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success"><?= $this->session->flashdata('success'); ?></div>
    <?php endif; ?>

    <?= form_open(current_url()); ?>
        <?php if (!empty($kelas) && isset($kelas['kelas_id'])): ?>
            <input type="hidden" name="kelas_id" value="<?= html_escape($kelas['kelas_id']); ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="nama_kelas">Nama Kelas</label>
            <input type="text" name="nama_kelas" id="nama_kelas" class="form-control" value="<?= set_value('nama_kelas', isset($kelas['nama_kelas']) ? $kelas['nama_kelas'] : ''); ?>">
            <?= form_error('nama_kelas', '<small class="text-danger">', '</small>'); ?>
        </div>

        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="<?= base_url('kelas'); ?>" class="btn btn-secondary">Batal</a>
    <?= form_close(); ?>

</div>
