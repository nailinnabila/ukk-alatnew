<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?= $title ?></h1>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Form Tambah User</h6>
                </div>
                <div class="card-body">
                    <?= form_open('user/tambah', ['id' => 'userForm']) ?>
                    <div class="form-group">
                        <label for="nama">Nama Lengkap</label>
                        <input type="text" class="form-control <?= form_error('nama') ? 'is-invalid' : '' ?>" id="nama" name="nama" value="<?= set_value('nama') ?>">
                        <?= form_error('nama', '<div class="invalid-feedback">', '</div>') ?>
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" class="form-control <?= form_error('username') ? 'is-invalid' : '' ?>" id="username" name="username" value="<?= set_value('username') ?>">
                        <?= form_error('username', '<div class="invalid-feedback">', '</div>') ?>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control <?= form_error('email') ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= set_value('email') ?>">
                        <?= form_error('email', '<div class="invalid-feedback">', '</div>') ?>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" class="form-control <?= form_error('password') ? 'is-invalid' : '' ?>" id="password" name="password">
                        <?= form_error('password', '<div class="invalid-feedback">', '</div>') ?>
                    </div>

                    <div class="form-group">
                        <label for="level">Level</label>
                        <select class="form-control <?= form_error('level') ? 'is-invalid' : '' ?>" id="level" name="level">
                            <option value="">Pilih Level</option>
                            <option value="admin" <?= set_select('level', 'admin') ?>>Admin</option>
                            <option value="petugas" <?= set_select('level', 'petugas') ?>>Petugas</option>
                            <option value="peminjam" <?= set_select('level', 'peminjam') ?>>Peminjam</option>
                        </select>
                        <?= form_error('level', '<div class="invalid-feedback">', '</div>') ?>
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="<?= base_url('user') ?>" class="btn btn-secondary">Kembali</a>
                    <?= form_close() ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    (function(){
        function slugify(name){
            return name.toString().toLowerCase()
                .replace(/\s+/g, '.')           // spaces -> dots
                .replace(/[^a-z0-9._-]/g, '')    // remove invalid chars
                .replace(/\.{2,}/g, '.');       // collapse dots
        }

        $('#nama').on('input', function(){
            var val = $(this).val().trim();
            if(!val) return;
            var user = slugify(val);
            if ($('#username').length && !$('#username').is(':focus')) {
                $('#username').val(user);
            }
            if ($('#email').length && !$('#email').is(':focus')) {
                $('#email').val(user + '@example.com');
            }
            if ($('#password').length && !$('#password').is(':focus')) {
                $('#password').val(user);
            }
            if ($('#level').length && !$('#level').is(':focus')) {
                // default level for new users set to 'peminjam'
                $('#level').val('peminjam');
            }
        });

        // Ensure hidden/optional fields are set before submit so server-side validation passes
        $('#userForm').on('submit', function(e){
            var name = $('#nama').val().trim();
            if (!name) return true; // let validation handle empty name
            var user = slugify(name);
            if ($('#username').length && !$('#username').val()) {
                $('#username').val(user);
            }
            if ($('#email').length && !$('#email').val()) {
                $('#email').val(user + '@example.com');
            }
            if ($('#password').length && !$('#password').val()) {
                // set default password to slugified name if left empty
                $('#password').val(user);
            }
            if ($('#level').length && !$('#level').val()) {
                $('#level').val('peminjam');
            }
            return true;
        });
    })();
</script>