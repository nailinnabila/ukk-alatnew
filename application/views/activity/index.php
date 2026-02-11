<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800"><?= $title ?></h1>

    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">Log Files</div>
                <div class="card-body">
                    <ul class="list-group">
                        <?php if (empty($log_files)): ?>
                            <li class="list-group-item">No log files found.</li>
                        <?php else: ?>
                            <?php foreach ($log_files as $f): ?>
                                <a class="list-group-item list-group-item-action <?= ($selected_file === $f) ? 'active' : '' ?>" href="?file=<?= urlencode($f) ?>"><?= html_escape($f) ?></a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">Preview</div>
                <div class="card-body">
                    <?php if (empty($log_content)): ?>
                        <div class="text-muted">Pilih file log di kiri untuk melihat isinya.</div>
                    <?php else: ?>
                        <pre style="white-space:pre-wrap;max-height:600px;overflow:auto;background:#f8f9fa;padding:12px;border-radius:6px;"><?= html_escape($log_content) ?></pre>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
