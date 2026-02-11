<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?= $title ?></h1>

    <?php if (!empty($this->session->flashdata('error'))): ?>
        <div class="alert alert-danger"><?= html_escape($this->session->flashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (!empty($this->session->flashdata('success'))): ?>
        <div class="alert alert-success"><?= html_escape($this->session->flashdata('success')) ?></div>
    <?php endif; ?>

    <div class="card shadow">
        <div class="card-body">
            <form method="post" action="<?= site_url('activity/create') ?>">
                <div class="form-group">
                    <label>User</label>
                    <input type="text" name="user" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Aktivitas</label>
                    <input type="text" name="aktivitas" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Waktu (opsional, format Y-m-d H:i:s)</label>
                    <input type="text" name="waktu" class="form-control" placeholder="2026-01-16 10:00:00">
                </div>
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a href="<?= site_url('activity/logs') ?>" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
</div>
