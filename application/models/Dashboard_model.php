<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dashboard_model extends CI_Model
{
    // jumlah peminjaman hari ini
    public function get_jumlah_peminjaman_hari_ini()
    {
        $tanggal = date('Y-m-d');
        $this->db->where('TanggalPinjam', $tanggal);
        return $this->db->count_all_results('peminjaman');
    }

    // jumlah peminjaman yang sedang dipinjam
    public function get_peminjaman_aktif()
    {
        $this->db->where('Status', 'dipinjam');
        return $this->db->count_all_results('peminjaman');
    }

    // jumlah alat tersedia
    public function get_jumlah_alat_tersedia()
    {
        $this->db->where('jumlah >', 0);
        return $this->db->count_all_results('alat');
    }

    // jumlah peminjam / peminjam
    public function get_jumlah_peminjam()
    {
        // Prefer the existing 'siswa' table; fall back to legacy 'peminjam' if present
        if ($this->db->table_exists('siswa')) {
            return $this->db->count_all_results('siswa');
        }
        if ($this->db->table_exists('peminjam')) {
            return $this->db->count_all_results('peminjam');
        }
        return 0;
    }

    // daftar alat habis
    public function get_alat_habis()
    {
        // try multiple column names for 'kondisi' field (kondisi, harta, keterangan, deskripsi, harga)
        // include legacy PascalCase names as fallback
        $altCols = ['kondisi','harta','keterangan','deskripsi','harga','Kondisi','Harta','Keterangan','Deskripsi','Harga'];
        $found = null;
        foreach ($altCols as $c) { if ($this->db->field_exists($c, 'alat')) { $found = $c; break; } }
        $kondisi_select = $found ? $found . ' AS kondisi' : 'NULL AS kondisi';
        $this->db->select('alat_id AS id_alat, nama_alat AS nama_alat, jumlah AS jumlah, ' . $kondisi_select, FALSE);
        $this->db->from('alat');
        $this->db->where('jumlah', 0);
        return $this->db->get()->result_array();
    }

    // daftar alat tersedia
    public function get_alat_tersedia()
    {
        $altCols = ['kondisi','harta','keterangan','deskripsi','harga','Kondisi','Harta','Keterangan','Deskripsi','Harga'];
        $found = null;
        foreach ($altCols as $c) { if ($this->db->field_exists($c, 'alat')) { $found = $c; break; } }
        $kondisi_select = $found ? $found . ' AS kondisi' : 'NULL AS kondisi';
        $this->db->select('alat_id AS id_alat, nama_alat AS nama_alat, jumlah AS jumlah, ' . $kondisi_select, FALSE);
        $this->db->from('alat');
        $this->db->where('jumlah >', 0);
        return $this->db->get()->result_array();
    }
}
