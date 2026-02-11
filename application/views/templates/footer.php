 <!-- Bootstrap core JavaScript-->
    <script src="<?= base_url('assets/'); ?>/vendor/jquery/jquery.min.js"></script>
    <script src="<?= base_url('assets/'); ?>/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Core plugin JavaScript-->
    <script src="<?= base_url('assets/'); ?>/vendor/jquery-easing/jquery.easing.min.js"></script>

    <!-- DataTables JS -->
    <script src="<?= base_url('assets/'); ?>/vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="<?= base_url('assets/'); ?>/vendor/datatables/dataTables.bootstrap4.min.js"></script>

    <!-- jsPDF + AutoTable: prefer local copies to avoid Tracking Prevention blocking third-party storage access -->
    <?php
    // paths relative to FCPATH (public root)
    $local_jspdf = FCPATH . 'assets/vendor/jspdf/jspdf.umd.min.js';
    $local_autotable = FCPATH . 'assets/vendor/jspdf-autotable/jspdf.plugin.autotable.min.js';

    if (file_exists($local_jspdf)) {
        echo '<script src="' . base_url('assets/vendor/jspdf/jspdf.umd.min.js') . '"></script>' . PHP_EOL;
    } else {
        echo '<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" referrerpolicy="no-referrer"></script>' . PHP_EOL;
    }

    if (file_exists($local_autotable)) {
        echo '<script src="' . base_url('assets/vendor/jspdf-autotable/jspdf.plugin.autotable.min.js') . '"></script>' . PHP_EOL;
    } else {
        echo '<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js" referrerpolicy="no-referrer"></script>' . PHP_EOL;
    }
    ?>

    <!-- Custom scripts for all pages-->
    <script src="<?= base_url('assets/'); ?>/js/sb-admin-2.min.js"></script>

</body>

</html>
