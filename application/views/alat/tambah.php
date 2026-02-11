<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?= $title; ?></h1>

    <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $this->session->flashdata('success') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $this->session->flashdata('error') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <div class="card shadow">
        <div class="card-body">
            <form method="post" action="">
                <div class="form-group">
                    <label>Nama Alat</label>
                    <input type="text" name="nama_alat" class="form-control" required value="<?= set_value('nama_alat') ?>">
                </div>
                <div class="form-group">
                    <label>Jumlah</label>
                    <input type="number" name="jumlah" class="form-control" required value="<?= set_value('jumlah', 0) ?>">
                </div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select name="kategori_id" class="form-control">
                        <option value="">-- Pilih Kategori --</option>
                        <?php if (!empty($kategori_list)): foreach ($kategori_list as $k):
                            $val = isset($k['id']) ? $k['id'] : (isset($k['KategoriID']) ? $k['KategoriID'] : (isset($k['kategori_id']) ? $k['kategori_id'] : ''));
                            $label = isset($k['nama']) ? $k['nama'] : (isset($k['Nama']) ? $k['Nama'] : (isset($k['nama_kategori']) ? $k['nama_kategori'] : ''));
                        ?>
                            <option value="<?= $val; ?>"><?= html_escape($label); ?></option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>
                <!-- Harga removed -->
                <button type="submit" class="btn btn-success">Simpan</button>
                <a href="<?= base_url('alat'); ?>" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
</div>
