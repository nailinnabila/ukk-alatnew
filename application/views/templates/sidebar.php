<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

    <!-- Sidebar - Brand -->
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= base_url('dashboard'); ?>">
        <div class="sidebar-brand-icon rotate-n-15">
            <i class="fas fa-cash-register"></i>
        </div>
        <div class="sidebar-brand-text mx-3">Peminjaman Alat</div>
    </a>

    <hr class="sidebar-divider my-0">

    <?php
        $level = $this->session->userdata('level');
            $level = is_string($level) ? strtolower($level) : '';
            if ($level === 'kasir') $level = 'petugas';
            if ($level === 'administrator') $level = 'admin';
    ?>
    <!-- session_level: <?= html_escape($level) ?> -->

    <!-- Dashboard: visible to admin, petugas, and peminjam -->
    <?php if (in_array($level, ['admin','petugas','peminjam'])): ?>
    <li class="nav-item <?= ($this->uri->segment(1) == 'dashboard') ? 'active' : ''; ?>">
        <a class="nav-link" href="<?= base_url('dashboard'); ?>">
            <i class="fas fa-fw fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
    </li>
    <?php endif; ?>

    <!-- spacing before Transaksi -->
    <hr class="sidebar-divider">

    <?php if ($level === 'peminjam'): ?>
        <div class="sidebar-heading">Peminjaman</div>

        <li class="nav-item <?= ($this->uri->segment(1) == 'profil') ? 'active' : ''; ?>">
            <a class="nav-link" href="<?= site_url('profil'); ?>">
                <i class="fas fa-fw fa-user"></i>
                <span>Profil</span>
            </a>
        </li>

        <li class="nav-item <?= ($this->uri->segment(1) == 'alat') ? 'active' : ''; ?>">
            <a class="nav-link" href="<?= site_url('alat'); ?>">
                <i class="fas fa-fw fa-list"></i>
                <span>Daftar Alat</span>
            </a>
        </li>

        <li class="nav-item <?= ($this->uri->segment(1) == 'peminjaman' && $this->uri->segment(2) == 'pengajuan') ? 'active' : ''; ?>">
            <a class="nav-link d-flex align-items-center" href="<?= site_url('peminjaman/pengajuan'); ?>">
                <i class="fas fa-fw fa-plus-circle"></i>
                <span class="text-nowrap ml-2">Mengajukan Peminjaman</span>
            </a>
        </li>

        <li class="nav-item <?= ($this->uri->segment(1) == 'pengembalian' && ($this->uri->segment(2) == '' || $this->uri->segment(2) == 'kembalikan' || $this->uri->segment(2) == 'pengajuan_pengembalian')) ? 'active' : ''; ?>">
            <a class="nav-link d-flex align-items-center" href="<?= site_url('pengembalian/pengajuan_pengembalian'); ?>">
                <i class="fas fa-fw fa-undo"></i>
                <span class="text-nowrap ml-2">Mengajukan Pengembalian</span>
            </a>
        </li>


        <hr class="sidebar-divider">
    <?php endif; ?>

    <!-- Transaksi -->
    <?php if ($level !== 'peminjaman' && $level !== 'admin'): ?>
    <?php if ($level !== 'petugas'): ?>
    <div class="sidebar-heading">Transaksi</div>
    <!-- Logout placed under Transaksi for non-admin users -->
    <li class="nav-item">
        <a class="nav-link" href="<?= site_url('auth/logout'); ?>">
            <i class="fas fa-fw fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </li>
    
    <?php if ($level !== 'peminjam'): // hide Pengembalian menu for peminjam ?>
    <!-- Keep other non-petugas transaksi links here if needed -->
    <?php endif; ?>
    <?php endif; ?>
    <?php endif; // end if level !== 'peminjam' ?>

    <?php if ($level === 'petugas'): ?>
        <hr class="sidebar-divider">
        <div class="sidebar-heading">Petugas</div>
        <li class="nav-item <?= ($this->uri->segment(2) == 'approve' || $this->uri->segment(1) == 'peminjaman' && $this->uri->segment(2) == 'approve') ? 'active' : ''; ?>">
            <a class="nav-link" href="<?= base_url('peminjaman/approve'); ?>">
                <i class="fas fa-fw fa-check-circle"></i>
                <span>Menyetujui Peminjaman</span>
            </a>
        </li>
        <li class="nav-item <?= ($this->uri->segment(1) == 'pengembalian' && $this->uri->segment(2) == 'menyetujui') ? 'active' : ''; ?>">
            <a class="nav-link d-flex align-items-center" href="<?= base_url('pengembalian/menyetujui'); ?>">
                <i class="fas fa-fw fa-check"></i>
                <span class="text-nowrap">Menyetujui Pengembalian</span>
            </a>
        </li>
        <!-- Mengembalikan Alat: only peminjam should see this menu -->
        <li class="nav-item <?= ($this->uri->segment(1) == 'pengembalian' && $this->uri->segment(2) == 'monitor') ? 'active' : ''; ?>">
            <a class="nav-link" href="<?= site_url('pengembalian/monitor'); ?>">
                <i class="fas fa-fw fa-eye"></i>
                <span>Memantau Pengembalian</span>
            </a>
        </li>
        <li class="nav-item <?= ($this->uri->segment(1) == 'laporan_peminjaman') ? 'active' : ''; ?>">
            <a class="nav-link" href="<?= site_url('laporan_peminjaman'); ?>">
                <i class="fas fa-fw fa-print"></i>
                <span>Mencetak Laporan</span>
            </a>
        </li>
        <!-- Logout for petugas placed under Petugas section -->
        <li class="nav-item">
            <a class="nav-link" href="<?= site_url('auth/logout'); ?>">
                <i class="fas fa-fw fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </li>
    <?php endif; ?>

    <?php if ($level === 'admin') : ?>
        <hr class="sidebar-divider">
        <!-- Admin-limited menu: Master Data + Transaksi links + Admin logs/user -->
        <div class="sidebar-heading">Master Data</div>

        <li class="nav-item <?= ($this->uri->segment(1) == 'alat') ? 'active' : ''; ?>">
            <a class="nav-link" href="<?= site_url('alat/manage'); ?>">
                <i class="fas fa-fw fa-box"></i>
                <span>Data Alat</span>
            </a>
        </li>

        <li class="nav-item <?= ($this->uri->segment(1) == 'siswa') ? 'active' : ''; ?>">
            <a class="nav-link" href="<?= site_url('siswa'); ?>">
                <i class="fas fa-fw fa-users"></i>
                <span>Data Siswa</span>
            </a>
        </li>

        <li class="nav-item <?= ($this->uri->segment(1) == 'kategori') ? 'active' : ''; ?>">
            <a class="nav-link" href="<?= site_url('kategori'); ?>">
                <i class="fas fa-fw fa-tags"></i>
                <span>Kategori</span>
            </a>
        </li>

        <li class="nav-item <?= ($this->uri->segment(1) == 'kelas') ? 'active' : ''; ?>">
            <a class="nav-link" href="<?= site_url('kelas'); ?>">
                <i class="fas fa-fw fa-chalkboard"></i>
                <span>Kelas</span>
            </a>
        </li>

        <hr class="sidebar-divider">

        <div class="sidebar-heading">Transaksi</div>

        <li class="nav-item <?= ($this->uri->segment(1) == 'peminjaman') ? 'active' : ''; ?>">
            <a class="nav-link" href="<?= site_url('peminjaman'); ?>">
                <i class="fas fa-fw fa-shopping-cart"></i>
                <span>Data Peminjaman</span>
            </a>
        </li>

        <li class="nav-item <?= ($this->uri->segment(1) == 'pengembalian') ? 'active' : ''; ?>">
            <a class="nav-link" href="<?= site_url('pengembalian'); ?>">
                <i class="fas fa-fw fa-undo"></i>
                <span>Pengembalian</span>
            </a>
        </li>
        <!-- Admin Pengembalian link removed to restrict access to 'Mengembalikan Alat' for peminjam only -->

        <!-- Logout placed under Transaksi for admin users -->
        <li class="nav-item">
            <a class="nav-link" href="<?= site_url('auth/logout'); ?>">
                <i class="fas fa-fw fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </li>

        <hr class="sidebar-divider">

        <div class="sidebar-heading">Administrator</div>

        <li class="nav-item <?= ($this->uri->segment(1) == 'user') ? 'active' : ''; ?>">
            <a class="nav-link" href="<?= site_url('user'); ?>">
                <i class="fas fa-fw fa-user-cog"></i>
                <span>Manajemen User</span>
            </a>
        </li>

        <li class="nav-item <?= ($this->uri->segment(1) == 'activity') ? 'active' : ''; ?>">
            <a class="nav-link" href="<?= site_url('activity/logs'); ?>">
                <i class="fas fa-fw fa-list"></i>
                <span>Log Aktifitas</span>
            </a>
        </li>

        <hr class="sidebar-divider">
    <?php else: ?>
        <!-- non-admin users: keep minimal spacing before Transaksi -->
        <hr class="sidebar-divider">
    <?php endif; ?>

</ul>
