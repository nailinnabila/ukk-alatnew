<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?= $title ?></h1>

    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <dl class="row">
                        <dt class="col-sm-4">Nama</dt>
                        <dd class="col-sm-8 font-weight-bold text-capitalize"><?= html_escape($user['nama']) ?></dd>

                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8"><?= html_escape(isset($user['email']) ? $user['email'] : '-') ?></dd>

                        <dt class="col-sm-4">Role</dt>
                        <dd class="col-sm-8 text-muted"><?= html_escape($user['level']) ?></dd>
                    </dl>
                </div>
            </div>
            <a href="<?= base_url('dashboard') ?>" class="btn btn-secondary">Kembali</a>
        </div>
    </div>
</div>
