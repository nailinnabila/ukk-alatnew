<div class="flex-grow-1">
    <nav class="navbar navbar-light bg-light justify-content-between">
        <form class="form-inline">
        </form>
        <span class="navbar-text me-3">
            <?= $this->session->userdata('nama'); ?>
            <?php
                $lvl = $this->session->userdata('level');
                // normalize legacy values
                if ($lvl === 'kasir') $lvl = 'petugas';
                $label = 'Petugas';
                $cls = 'text-success';
                if ($lvl === 'admin') { $label = 'Admin'; $cls = 'text-danger'; }
                elseif ($lvl === 'peminjaman') { $label = 'Peminjaman'; $cls = 'text-primary'; }
                elseif ($lvl === 'peminjam') { $label = 'Peminjam'; $cls = 'text-primary'; }
                elseif ($lvl === 'petugas') { $label = 'Petugas'; $cls = 'text-success'; }
                else { $label = ucfirst($lvl ?: 'User'); $cls = 'text-muted'; }
            ?>
            <small class="<?= $cls; ?> fw-bold">(<?= $label; ?>)</small>
        </span>

    </nav>