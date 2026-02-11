<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?= $title; ?></h1>

    <div class="row">
        <?php
        $level = $this->session->userdata('level');
        $level = is_string($level) ? strtolower($level) : '';
        if ($level === 'kasir') $level = 'petugas';
        if ($level === 'administrator') $level = 'admin';
        ?>

        <?php if ($level === 'peminjam' || $level === 'siswa'): ?>
            <div class="col-lg-12 mb-3">
                <div class="card shadow-sm mb-0">
                    <div class="card-body">
                        <h4 class="mb-0">Halo, <?= html_escape($this->session->userdata('nama') ? $this->session->userdata('nama') : $this->session->userdata('username')); ?>!</h4>
                    </div>
                </div>
            </div>
            <!-- For borrowers: Show only nama alat and jumlah peminjam as simple information -->
            
            <div class="col-lg-12">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Daftar Barang Tersedia</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>Nama Alat</th>
                                        <th>Jumlah Tersedia</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($barang_tersedia as $barang): ?>
                                    <tr>
                                        <td><?= $barang['nama_alat']; ?></td>
                                        <td><?= $barang['jumlah']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jumlah Peminjam card removed per request -->

        <?php else: ?>
            <?php if ($level === 'petugas'): ?>
                <!-- Petugas: compact dashboard (three cards) -->
                <div class="col-lg-12 mb-4">
                    <div class="row justify-content-start">
                        <!-- total denda -->
                        <div class="col-lg-3 col-md-6 mb-4">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">total denda</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">Rp <?= number_format(isset($total_denda) ? $total_denda : 0, 0, ',', '.'); ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Jumlah Barang -->
                        <div class="col-lg-3 col-md-6 mb-4">
                            <div class="card border-left-info shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Jumlah Barang</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $jumlah_barang; ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Jumlah Siswa -->
                        <div class="col-lg-3 col-md-6 mb-4">
                            <div class="card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Jumlah Siswa</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo isset($jumlah_siswa) ? $jumlah_siswa : 0; ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Jumlah Kelas -->
                        <div class="col-lg-3 col-md-6 mb-4">
                            <div class="card border-left-secondary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">Jumlah Kelas</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $jumlah_kelas; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- For petugas: show daftar barang tersedia under the cards -->
                <?php if (!empty($barang_tersedia) && is_array($barang_tersedia)): ?>
                    <div class="col-lg-12">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Daftar Barang Tersedia</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered" width="100%" cellspacing="0">
                                        <thead>
                                            <tr>
                                                <th>Nama Alat</th>
                                                <th>Jumlah Tersedia</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($barang_tersedia as $barang): ?>
                                            <tr>
                                                <td><?= isset($barang['nama_alat']) ? $barang['nama_alat'] : (isset($barang->nama_alat) ? $barang->nama_alat : '-'); ?></td>
                                                <td><?= isset($barang['jumlah']) ? $barang['jumlah'] : (isset($barang->jumlah) ? $barang->jumlah : '-'); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Admin / other staff: full dashboard cards -->

                <!-- total denda -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">total denda</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">Rp <?= number_format(isset($total_denda) ? $total_denda : 0, 0, ',', '.'); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Barang Aktif -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-info shadow h-100 py-2">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Jumlah Barang</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $jumlah_barang; ?></div>
                        </div>
                    </div>
                </div>

                <!-- Jumlah Siswa (admin) -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Jumlah Siswa</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= isset($jumlah_siswa) ? $jumlah_siswa : (isset($siswa_list) && is_array($siswa_list) ? count($siswa_list) : 0); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Jumlah Kelas -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-secondary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">Jumlah Kelas</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $jumlah_kelas; ?></div>
                        </div>
                    </div>
                </div>

            <?php endif; ?>

        <?php endif; ?>
    </div>
</div>
