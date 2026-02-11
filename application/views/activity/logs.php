<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?= $title ?></h1>

    <form method="post" class="mb-3">
        <div class="form-row align-items-end">
            <div class="col-auto">
                <label>Cari Berdasarkan Tanggal</label>
                <div class="input-group">
                    <input type="date" name="start_date" class="form-control" value="<?= isset($start_date) ? html_escape($start_date) : set_value('start_date') ?>">
                    <input type="date" name="end_date" class="form-control" value="<?= isset($end_date) ? html_escape($end_date) : set_value('end_date') ?>">
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">Cari</button>
            </div>
            <div class="col-auto">
                <a href="<?= site_url('activity/logs') ?>" class="btn btn-secondary">Reset</a>
            </div>
            <div class="col-auto ml-auto">
                <!-- PDF Print Button -->
                <a href="<?= site_url('activity/print_pdf') . (isset($start_date) && isset($end_date) ? '?start_date=' . urlencode($start_date) . '&end_date=' . urlencode($end_date) : '') ?>"
                   class="btn btn-success" target="_blank">
                    <i class="fas fa-print"></i> Cetak PDF
                </a>
            </div>
        </div>
    </form>

    <?php if (!empty($error)): ?>
        <div class="alert alert-warning"><?= html_escape($error) ?></div>
    <?php endif; ?>

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-bordered" style="text-align: center;">
                    <thead>
                        <tr style="text-align: center;">
                            <th width="50">No</th>
                            <th>User</th>
                            <th>Aktivitas</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                    <tbody style="text-align: center;">
                        <?php if (empty($records)): ?>
                            <tr><td colspan="4" class="text-center text-muted">Tidak ada data aktivitas.</td></tr>
                        <?php else: $no=1; foreach ($records as $r): ?>
                            <tr style="text-align: center;">
                                <td><?= $no++; ?></td>
                                <td><?= html_escape(isset($r['user']) ? $r['user'] : (isset($r['username']) ? $r['username'] : '-')) ?></td>
                                <td><?= html_escape(isset($r['aktivitas']) ? $r['aktivitas'] : (isset($r['activity']) ? $r['activity'] : '-')) ?></td>
                                <td><?= html_escape(isset($r['waktu']) ? $r['waktu'] : (isset($r['created_at']) ? $r['created_at'] : '-')) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>