<?php
// application/scripts/backfill_siswa.php
// Run once via CLI from project root: php application/scripts/backfill_siswa.php
// Or run from browser (not recommended in production).

// WARNING: backup your database before running this script.

// Bootstrap CodeIgniter (load index.php from project root)
require __DIR__ . '/../../index.php';

$CI =& get_instance();
$CI->load->database();

$rows = $CI->db->select('siswa_id, id_user, nama_lengkap')
               ->where('id_user IS NOT NULL', null, false)
               ->where("(nama_lengkap IS NULL OR nama_lengkap = '')", null, false)
               ->get('siswa')
               ->result();

$updated = 0;
foreach ($rows as $r) {
    $u = $CI->db->select('nama_lengkap')->get_where('user', ['id_user' => $r->id_user])->row();
    if ($u && !empty($u->nama_lengkap)) {
        $CI->db->where('siswa_id', $r->siswa_id)->update('siswa', ['nama_lengkap' => $u->nama_lengkap]);
        $updated++;
    }
}

echo "Backfill completed. Rows updated: $updated\n";
