<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Mengajukan Peminjaman</h1>

    <?php if ($this->session->flashdata('message')): ?>
        <?= $this->session->flashdata('message'); ?>
    <?php endif; ?>
    <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger"><?= $this->session->flashdata('error'); ?></div>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-body">
            <form action="<?= site_url('peminjaman/pengajuan_submit') ?>" method="post">
                <div class="form-group">
                    <label>Nama Siswa</label>
                    <?php
                        $sess_nama = $this->session->userdata('nama');
                        $sess_level = $this->session->userdata('level');
                        $siswa = isset($siswa) ? $siswa : null;
                        // Prefer siswa record values when available
                        if ($sess_level === 'peminjam' && !empty($siswa)) {
                            $name_val = isset($siswa['nama_lengkap']) ? $siswa['nama_lengkap'] : (isset($siswa['nama_peminjam']) ? $siswa['nama_peminjam'] : (isset($siswa['nama']) ? $siswa['nama'] : $sess_nama));
                            $readonly_attr = 'readonly';
                        } else {
                            $name_val = set_value('nama_peminjam', isset($sess_nama) ? $sess_nama : '');
                            $readonly_attr = ($sess_level === 'peminjam') ? 'readonly' : '';
                        }
                    ?>
                    <input type="text" name="nama_peminjam" class="form-control" placeholder="Nama Siswa" required value="<?= html_escape($name_val) ?>" <?= $readonly_attr ?>>
                </div>

                <div class="form-group">
                    <label>Kelas</label>
                    <?php
                        $kelas_val = '';
                        if ($sess_level === 'peminjam' && !empty($siswa)) {
                            $kelas_val = isset($siswa['kelas']) ? $siswa['kelas'] : (isset($siswa['Kelas']) ? $siswa['Kelas'] : '');
                            $kelas_readonly = 'readonly';
                        } else {
                            $kelas_val = set_value('kelas');
                            $kelas_readonly = '';
                        }
                    ?>
                    <input list="kelas-list" name="kelas" class="form-control" placeholder="Kelas" value="<?= html_escape($kelas_val) ?>" <?= $kelas_readonly ?>>
                    <datalist id="kelas-list">
                        <?php if (!empty($kelas_list)): ?>
                            <?php foreach ($kelas_list as $k):
                                $val = isset($k['nama_kelas']) ? $k['nama_kelas'] : (isset($k['Kelas']) ? $k['Kelas'] : (isset($k['kelas']) ? $k['kelas'] : ''));
                            ?>
                                <option value="<?= html_escape($val) ?>"></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </datalist>
                </div>

                <div class="form-group">
                    <label>No. Telepon</label>
                    <?php
                        $phone_val = '';
                        if ($sess_level === 'peminjam' && !empty($siswa)) {
                            $phone_val = isset($siswa['no_telepon']) ? $siswa['no_telepon'] : (isset($siswa['telepon']) ? $siswa['telepon'] : '');
                            $phone_readonly = 'readonly';
                        } else {
                            $phone_val = set_value('no_telepon');
                            $phone_readonly = '';
                        }
                    ?>
                    <input type="text" name="no_telepon" class="form-control" placeholder="08xxxxxxxxxx" value="<?= html_escape($phone_val) ?>" <?= $phone_readonly ?> >
                </div>

                <div class="form-group">
                    <label>Alamat</label>
                    <?php
                        $alamat_val = '';
                        if ($sess_level === 'peminjam' && !empty($siswa)) {
                            $alamat_val = isset($siswa['alamat']) ? $siswa['alamat'] : (isset($siswa['address']) ? $siswa['address'] : '');
                            $alamat_readonly = 'readonly';
                        } else {
                            $alamat_val = set_value('alamat');
                            $alamat_readonly = '';
                        }
                    ?>
                    <textarea name="alamat" class="form-control" rows="3" placeholder="Alamat Lengkap" <?= $alamat_readonly ?>><?= html_escape($alamat_val) ?></textarea>
                </div>

                <div class="form-group">
                    <label>Daftar Alat</label>
                    <table class="table table-bordered" id="items-table" style="text-align: center;">
                        <thead>
                            <tr style="text-align: center;">
                                <th style="width:70%">Nama Alat</th>
                                <th style="width:20%">Jumlah</th>
                                <th style="width:10%"></th>
                            </tr>
                        </thead>
                        <tbody style="text-align: center;" id="items-tbody">
                            <tr class="item-row" style="text-align: center;">
                                <td>
                                    <select name="alat_id[]" class="form-control alat-select" required>
                                        <option value="">-- Pilih Alat --</option>
                                        <?php foreach ($alat_list as $a):
                                            $id = isset($a['alat_id']) ? $a['alat_id'] : (isset($a['AlatID']) ? $a['AlatID'] : '');
                                            $name = isset($a['nama_alat']) ? $a['nama_alat'] : (isset($a['NamaAlat']) ? $a['NamaAlat'] : '');
                                        ?>
                                            <option value="<?= $id ?>"><?= html_escape($name) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" name="jumlah[]" class="form-control" min="1" value="1" required>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-danger btn-remove-row" disabled>&times;</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <button type="button" id="add-item" class="btn btn-primary" onclick="addItemRow()"><i class="fas fa-plus"></i> Tambah Alat</button>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Tanggal Peminjaman</label>
                        <input type="date" name="tanggal_pinjam" id="tanggal-pinjam" class="form-control">
                    </div>
                    <div class="form-group col-md-6">
                        <label>Tanggal Pengembalian</label>
                        <input type="date" name="tanggal_kembali" class="form-control">
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">Ajukan Peminjaman</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Store alat list as JSON to use in JavaScript
    var alatList = [
        <?php
        $options = [];
        foreach ($alat_list as $a) {
            $id = isset($a['alat_id']) ? $a['alat_id'] : (isset($a['AlatID']) ? $a['AlatID'] : '');
            $name = isset($a['nama_alat']) ? $a['nama_alat'] : (isset($a['NamaAlat']) ? $a['NamaAlat'] : '');
            $options[] = json_encode(['id' => $id, 'name' => html_escape($name)]);
        }
        echo implode(',', $options);
        ?>
    ];

    function addItemRow() {
        var tbody = document.getElementById('items-tbody');
        var newRow = document.createElement('tr');
        newRow.className = 'item-row';
        newRow.style.textAlign = 'center';

        // Create dropdown for alat selection
        var tdSelect = document.createElement('td');
        var select = document.createElement('select');
        select.name = 'alat_id[]';
        select.className = 'form-control alat-select';
        select.required = true;

        // Add empty option
        var emptyOption = document.createElement('option');
        emptyOption.value = '';
        emptyOption.textContent = '-- Pilih Alat --';
        select.appendChild(emptyOption);

        // Add options from alatList
        for(var i = 0; i < alatList.length; i++) {
            if(alatList[i] && alatList[i].id && alatList[i].name) {
                var option = document.createElement('option');
                option.value = alatList[i].id;
                option.textContent = alatList[i].name;
                select.appendChild(option);
            }
        }

        tdSelect.appendChild(select);

        // Create input for quantity
        var tdInput = document.createElement('td');
        var input = document.createElement('input');
        input.type = 'number';
        input.name = 'jumlah[]';
        input.className = 'form-control';
        input.min = '1';
        input.value = '1';
        input.required = true;
        tdInput.appendChild(input);

        // Create remove button
        var tdButton = document.createElement('td');
        tdButton.className = 'text-center';
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-sm btn-danger btn-remove-row';
        button.innerHTML = '&times;';
        button.onclick = function() {
            removeItemRow(this);
        };
        tdButton.appendChild(button);

        // Append all cells to the row
        newRow.appendChild(tdSelect);
        newRow.appendChild(tdInput);
        newRow.appendChild(tdButton);

        // Append the row to the table body
        tbody.appendChild(newRow);

        // Enable remove buttons since we now have more than one row
        var removeButtons = document.querySelectorAll('#items-tbody .btn-remove-row');
        removeButtons.forEach(function(btn) {
            btn.disabled = false;
        });
    }

    function removeItemRow(button) {
        var tbody = document.getElementById('items-tbody');
        var row = button.closest('tr');

        if (tbody.rows.length <= 1) return; // keep at least one row

        row.remove();

        // Disable remove button if only one row remains
        if (tbody.rows.length === 1) {
            var singleRemoveBtn = tbody.querySelector('.btn-remove-row');
            if (singleRemoveBtn) {
                singleRemoveBtn.disabled = true;
            }
        }
    }

    // Set today's date as default for tanggal pinjam and initialize the form
    document.addEventListener('DOMContentLoaded', function() {
        var today = new Date().toISOString().split('T')[0];
        document.getElementById('tanggal-pinjam').value = today;

        // Initialize the remove button for the first row
        var firstRemoveBtn = document.querySelector('.btn-remove-row');
        if (firstRemoveBtn) {
            firstRemoveBtn.disabled = true;
        }
    });
</script>