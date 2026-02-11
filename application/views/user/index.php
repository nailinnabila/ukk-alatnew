<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?= $title ?></h1>

    <?php if ($this->session->flashdata('message')) : ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $this->session->flashdata('message') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if ($this->session->flashdata('error')) : ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $this->session->flashdata('error') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <div class="d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Daftar User</h6>
                <a href="<?= base_url('user/tambah') ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Tambah User
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama lengkap</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Level</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1;
                        foreach ($users as $user) : ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?=
                                    isset($user['nama_lengkap']) ? $user['nama_lengkap']
                                    : (isset($user['nama']) ? $user['nama'] : (isset($user['name']) ? $user['name'] : '<span class="text-muted">-</span>'))
                                ?></td>
                                <td><?= isset($user['username']) ? $user['username'] : '<span class="text-muted">-</span>' ?></td>
                                <td><?= isset($user['email']) ? $user['email'] : '<span class="text-muted">-</span>' ?></td>
                                <td>
                                    <?php
                                        $displayLevel = null;
                                        if (!empty($user['level'])) {
                                            $lvl = $user['level'];
                                            if ($lvl === 'petugas' || $lvl === 'kasir') {
                                                $displayLevel = 'Petugas';
                                            } else {
                                                $displayLevel = ucfirst($lvl);
                                            }
                                        } else {
                                            // fallback heuristics: if username or name contains 'peminjaman', show Peminjaman
                                            $uname = isset($user['username']) ? strtolower($user['username']) : '';
                                            $nname = isset($user['nama']) ? strtolower($user['nama']) : '';
                                            if ($uname === 'peminjaman' || $nname === 'peminjaman') {
                                                $displayLevel = 'Peminjaman';
                                            }
                                        }
                                        if ($displayLevel) echo $displayLevel; else echo '<span class="text-muted">-</span>';
                                    ?>
                                </td>
                                <!-- Status column removed for now -->
                                <td>
                                    <a href="<?= base_url('user/edit/' . $user['id_user']) ?>" class="btn btn-warning btn-sm edit-btn" title="Edit User">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if (empty($user['level'])): ?>
                                        <a href="<?= base_url('user/set_level/' . $user['id_user'] . '/petugas') ?>" class="btn btn-info btn-sm ml-1" onclick="return confirm('Set level user ini menjadi Petugas?')">
                                            <i class="fas fa-user-check"></i>
                                        </a>
                                        <a href="<?= base_url('user/set_level/' . $user['id_user'] . '/peminjaman') ?>" class="btn btn-primary btn-sm ml-1" onclick="return confirm('Set level user ini menjadi Peminjaman?')" title="Set as Peminjaman">
                                            <i class="fas fa-user-plus"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($user['id_user'] != $this->session->userdata('id_user')) : ?>
                                        <a href="<?= base_url('user/hapus/' . $user['id_user']) ?>" class="btn btn-danger btn-sm delete-btn">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php else: ?>
                                        <!-- Placeholder disabled delete button to keep layout consistent -->
                                        <button type="button" class="btn btn-danger btn-sm" disabled title="Tidak bisa hapus diri sendiri">
                                            <i class="fas fa-trash"></i>
                                        </button>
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

<!-- Delete Confirmation-->
<script>
    $('.delete-btn').on('click', function(e) {
        e.preventDefault();
        const href = $(this).attr('href');

        Swal.fire({
            title: 'Apakah anda yakin?',
            text: "Data user akan dihapus!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.value) {
                document.location.href = href;
            }
        })
    });
</script>