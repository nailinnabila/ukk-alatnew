<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?= $title; ?></h1>

    <div class="card shadow">
        <div class="card-body">
            <form method="post" action="<?= base_url('siswa/edit/' . ($peminjam['siswa_id'] ?? $peminjam['id'] ?? $peminjam['peminjam_id'] ?? $peminjam['id_siswa'] ?? '')); ?>">
                <div class="form-group">
                    <label>Nama Siswa</label>
                    <input type="text" name="nama" class="form-control" value="<?= $peminjam['nama_peminjam']; ?>" required>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" class="form-control">
                        <?php
                        // Handle different possible column names for address
                        if (isset($peminjam['alamat'])) {
                            echo $peminjam['alamat'];
                        } elseif (isset($peminjam['address'])) {
                            echo $peminjam['address'];
                        } elseif (isset($peminjam['alamat_peminjam'])) {
                            echo $peminjam['alamat_peminjam'];
                        } else {
                            echo '';
                        }
                        ?>
                    </textarea>
                </div>
                <div class="form-group">
                    <label>Kelas</label>
                    <input type="text" name="kelas" class="form-control" value="<?= $peminjam['kelas']; ?>">
                </div>
                <div class="form-group">
                    <label>No Telepon</label>
                    <input type="text" name="telepon" class="form-control" value="
                        <?php
                        // Handle different possible column names for phone number
                        if (isset($peminjam['no_telepon'])) {
                            echo $peminjam['no_telepon'];
                        } elseif (isset($peminjam['telepon'])) {
                            echo $peminjam['telepon'];
                        } elseif (isset($peminjam['no_hp'])) {
                            echo $peminjam['no_hp'];
                        } elseif (isset($peminjam['hp'])) {
                            echo $peminjam['hp'];
                        } elseif (isset($peminjam['phone'])) {
                            echo $peminjam['phone'];
                        } elseif (isset($peminjam['no_telp'])) {
                            echo $peminjam['no_telp'];
                        } elseif (isset($peminjam['telp'])) {
                            echo $peminjam['telp'];
                        } else {
                            echo '';
                        }
                        ?>
                    ">
                </div>
                <button type="submit" class="btn btn-primary">Update</button>
                <a href="<?= base_url('siswa'); ?>" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
</div>