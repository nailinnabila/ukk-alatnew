<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?= $title; ?></h1>

    <div class="card shadow">
        <div class="card-body">
            <form method="post" action="">
                <div class="form-group">
                    <label>Nama Alat</label>
                    <?php
                        $existing_nama = '';
                        if (isset($alat)) {
                            if (is_object($alat)) {
                                $existing_nama = isset($alat->nama_alat) ? $alat->nama_alat : (isset($alat->NamaAlat) ? $alat->NamaAlat : '');
                            } elseif (is_array($alat)) {
                                $existing_nama = isset($alat['nama_alat']) ? $alat['nama_alat'] : (isset($alat['NamaAlat']) ? $alat['NamaAlat'] : '');
                            }
                        }
                    ?>
                    <input type="text" name="nama_alat" class="form-control" value="<?= set_value('nama_alat', $existing_nama); ?>" required>
                </div>
                <div class="form-group">
                    <label>Jumlah</label>
                    <?php
                        $existing_jumlah = 0;
                        if (isset($alat)) {
                            if (is_object($alat)) {
                                $existing_jumlah = isset($alat->jumlah) ? $alat->jumlah : (isset($alat->Jumlah) ? $alat->Jumlah : 0);
                            } elseif (is_array($alat)) {
                                $existing_jumlah = isset($alat['jumlah']) ? $alat['jumlah'] : (isset($alat['Jumlah']) ? $alat['Jumlah'] : 0);
                            }
                        }
                    ?>
                    <input type="number" name="jumlah" class="form-control" value="<?= set_value('jumlah', $existing_jumlah); ?>" required>
                </div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select name="kategori_id" class="form-control">
                        <option value="">-- Pilih Kategori --</option>
                        <?php if (!empty($kategori_list)): foreach ($kategori_list as $k):
                            $val = isset($k['id']) ? $k['id'] : (isset($k['KategoriID']) ? $k['KategoriID'] : (isset($k['kategori_id']) ? $k['kategori_id'] : ''));
                            $label = isset($k['nama']) ? $k['nama'] : (isset($k['Nama']) ? $k['Nama'] : (isset($k['nama_kategori']) ? $k['nama_kategori'] : ''));
                            $sel = (isset($kategori_selected) && (string)$kategori_selected === (string)$val) ? 'selected' : '';
                        ?>
                            <option value="<?= $val; ?>" <?= $sel; ?>><?= html_escape($label); ?></option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Update</button>
                <a href="<?= base_url('alat'); ?>" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
</div>
