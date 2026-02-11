<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title><?= $title; ?></title>

    <!-- Custom fonts for this template-->
    <link href="<?= base_url('assets/'); ?>vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">

    <!-- Custom styles for this template-->
    <link href="<?= base_url('assets/'); ?>css/sb-admin-2.min.css" rel="stylesheet">

    <style>
        /* Override background to match welcome/login dark-blue gradient */
        html, body, .bg-gradient-primary {
            background: linear-gradient(180deg,#071633 0%, #0b2a57 40%, #071732 100%) !important;
            background-attachment: fixed;
        }
        /* Left promo column background */
        .bg-registration{
            background: linear-gradient(180deg,#05213a 0%, #0b3b63 50%, #06314f 100%);
            border-top-left-radius: .35rem; border-bottom-left-radius: .35rem;
        }
        .text-white-70{ color: rgba(255,255,255,0.85); }
        .text-white-60{ color: rgba(255,255,255,0.65); }

        /* Make card container transparent so left gradient shows through; form column stays white */
        .card.o-hidden { background: transparent; }
        .registration-form{ background: rgba(255,255,255,0.98); }
    </style>

</head>

<body class="bg-gradient-primary">

    <div class="container">

        <div class="card o-hidden border-0 shadow-lg my-5 col-lg-9 mx-auto">
                <div class="card-body p-0">
                    <!-- Nested Row within Card Body: left promo + right form -->
                    <div class="row no-gutters">
                        <div class="col-lg-5 d-none d-lg-block bg-registration text-white">
                            <div class="p-5 h-100 d-flex flex-column justify-content-center">
                                <div class="text-center mb-4">
                                    <img src="<?= base_url('assets/img/logosmk.png'); ?>" alt="logo" style="width:96px;height:96px;object-fit:contain;">
                                </div>
                                <h3 class="font-weight-bold" style="letter-spacing:.6px;">SISTEM PEMINJAMAN<br>ALAT</h3>
                                <p class="mb-2 small text-muted-light">SMKN 8 JEMBER</p>

                                <ul class="list-unstyled mt-4 text-white-70">
                                    <li class="mb-3">&#128230; &nbsp; Pinjam alat lebih cepat</li>
                                    <li class="mb-3">&#128274; &nbsp; Data aman &amp; terkendali</li>
                                    <li class="mb-3">&#9889; &nbsp; Proses praktis &amp; efisien</li>
                                </ul>

                                <p class="mt-4 small text-white-60">Platform digital berbasis web untuk mendukung kegiatan pembelajaran dan praktikum.</p>
                                <div class="mt-3 small text-white-60">RPL &bull; 2026</div>
                            </div>
                        </div>

                        <div class="col-lg-7 registration-form">
                            <div class="p-5">
                                <div class="text-center">
                                    <h1 class="h4 text-gray-900 mb-4">DAFTAR AKUN</h1>
                                </div>

                                <?php if ($this->session->flashdata('message')): ?>
                                    <?php echo $this->session->flashdata('message'); ?>
                                <?php endif; ?>

                                <?php echo form_open('auth/registration', ['class' => 'user']); ?>

                                <div class="form-group">
                                    <input type="text" class="form-control form-control-user" id="nama" name="nama"
                                        placeholder="Nama Lengkap" value="<?php echo set_value('nama'); ?>">
                                    <?php echo form_error('nama', '<small class="text-danger pl-3">', '</small>'); ?>
                                </div>

                                <div class="form-group">
                                    <input type="email" class="form-control form-control-user" id="email" name="email"
                                        placeholder="Email" value="<?php echo set_value('email'); ?>">
                                    <?php echo form_error('email', '<small class="text-danger pl-3">', '</small>'); ?>
                                </div>

                                <div class="form-group">
                                    <input type="text" class="form-control form-control-user" id="kelas" name="kelas"
                                        placeholder="Kelas" value="<?php echo set_value('kelas'); ?>">
                                    <?php echo form_error('kelas', '<small class="text-danger pl-3">', '</small>'); ?>
                                </div>

                                <div class="form-group">
                                    <input type="text" class="form-control form-control-user" id="no_telepon" name="no_telepon"
                                        placeholder="No. Telepon" value="<?php echo set_value('no_telepon'); ?>">
                                    <?php echo form_error('no_telepon', '<small class="text-danger pl-3">', '</small>'); ?>
                                </div>

                                <div class="form-group">
                                    <textarea class="form-control" id="alamat" name="alamat" rows="3" placeholder="Alamat"><?php echo set_value('alamat'); ?></textarea>
                                    <?php echo form_error('alamat', '<small class="text-danger pl-3">', '</small>'); ?>
                                </div>

                                <!-- Force role to peminjam for public registration -->
                                <input type="hidden" name="role" value="peminjam">

                                <div class="form-group row">
                                    <div class="col-sm-6 mb-3 mb-sm-0">
                                        <input type="password" class="form-control form-control-user"
                                            id="password1" name="password1" placeholder="Password">
                                        <?php echo form_error('password1', '<small class="text-danger pl-3">', '</small>'); ?>
                                    </div>
                                    <div class="col-sm-6">
                                        <input type="password" class="form-control form-control-user"
                                            id="password2" name="password2" placeholder="Konfirmasi Password">
                                        <?php echo form_error('password2', '<small class="text-danger pl-3">', '</small>'); ?>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary btn-user btn-block">
                                    Daftar Akun
                                </button>

                                <?php echo form_close(); ?>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Bootstrap core JavaScript-->
    <script src="<?= base_url('assets/'); ?>vendor/jquery/jquery.min.js"></script>
    <script src="<?= base_url('assets/'); ?>vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Core plugin JavaScript-->
    <script src="<?= base_url('assets/'); ?>vendor/jquery-easing/jquery.easing.min.js"></script>

    <!-- Custom scripts for all pages-->
    <script src="<?= base_url('assets/'); ?>js/sb-admin-2.min.js"></script>
    
    <script>
        function updateRoleLabel() {
            const roleSelect = document.getElementById('role');
            const roleLabel = document.getElementById('role-label');
            
            if(roleSelect.value) {
                const selectedOption = roleSelect.options[roleSelect.selectedIndex].text;
                roleLabel.textContent = 'Selected: ' + selectedOption;
                roleLabel.className = 'text-success pl-3'; // Change color to green when selected
            } else {
                roleLabel.textContent = 'Please select your role';
                roleLabel.className = 'text-muted pl-3'; // Keep gray when not selected
            }
        }
        
        // Initialize the label on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateRoleLabel(); // Set initial state
        });
    </script>

</body>

</html>