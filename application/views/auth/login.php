<style>
        /* Page-specific background to match welcome blue gradient */
        html, body, .bg-gradient-primary {
                background: linear-gradient(180deg,#071633 0%, #0b2a57 40%, #071732 100%) !important;
                background-attachment: fixed;
        }
        /* Make card slightly translucent to match design */
        .card.o-hidden { background: rgba(255,255,255,0.98); }
        /* Registration link styling (muted text + blue link) */
        .register-link, .register-link a {
            color: #6b6b6b !important;
            font-size: 15px;
            font-weight: 400;
            text-decoration: none;
        }
        .register-link a:hover {
            color: #2f6ef2 !important;
            text-decoration: underline;
        }
</style>

<div class="container">

    <!-- Outer Row -->
    <div class="row justify-content-center">

        <div class="col-lg-7">

            <div class="card o-hidden border-0 shadow-lg my-5">
                <div class="card-body p-0">
                    <!-- Nested Row within Card Body -->
                    <div class="row">
                        <div class="col-lg">
                            <div class="p-5">
                                <div class="text-center mb-4">
                                    <img src="<?php echo base_url('assets/img/logosmk.png'); ?>" alt="Logo" style="width:90px;height:90px;object-fit:contain;margin-bottom:10px;">
                                    <h1 class="h4 text-gray-900 mb-2" style="font-weight:700;">Login</h1>
                                    <div class="text-muted" style="margin-bottom:18px;">Masuk ke Sistem Peminjaman Alat</div>
                                </div>

                                <?php if ($msg = $this->session->flashdata('message')): ?>
                                    <?php
                                        if (strpos($msg, '<') !== false) {
                                            echo $msg;
                                        } else {
                                            echo '<div class="text-center mb-3"><div class="alert alert-danger alert-dismissible fade show d-inline-block" role="alert" style="text-align:center; position:relative; padding: .45rem 2.75rem .45rem .9rem; border-radius: .5rem;">' . html_escape($msg) . '<button type="button" class="close" data-dismiss="alert" aria-label="Close" style="position:absolute; right:.6rem; top:50%; transform:translateY(-50%);"> <span aria-hidden="true">&times;</span></button></div></div>';
                                        }
                                    ?>
                                <?php endif; ?>

                                <?php echo form_open('auth', ['class' => 'user']); ?>

                                <div class="form-group">
                                    <input type="text" class="form-control form-control-user rounded-pill px-4 py-3"
                                        id="nama" name="nama"
                                        placeholder="Nama Lengkap" value="<?php echo set_value('nama'); ?>">
                                    <?php echo form_error('nama', '<small class="text-danger pl-3">', '</small>'); ?>
                                </div>
                                <div class="form-group">
                                    <input type="password" class="form-control form-control-user rounded-pill px-4 py-3"
                                        id="password" name="password" placeholder="Password">
                                    <?php echo form_error('password', '<small class="text-danger pl-3">', '</small>'); ?>
                                </div>

                                <button type="submit" class="btn btn-primary btn-user btn-block rounded-pill py-3" style="background:#3b5bd8;border-color:#3b5bd8;font-weight:600">Login</button>

                                <?php echo form_close(); ?>

                                <hr>
                                <div class="text-center register-link">
                                    Belum punya akun? <a href="<?= base_url('auth/registration'); ?>">Daftar di sini</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>