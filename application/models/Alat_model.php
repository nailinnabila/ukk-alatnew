<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Alat_model extends CI_Model
{
    private $table = 'alat';

    public function get_all()
    {
        return $this->db
            ->select('alat.*, kategori.nama_kategori')
            ->from($this->table)
            ->join('kategori', 'kategori.kategori_id = alat.kategori_id', 'left')
            ->get()
            ->result_array();
    }

    public function get_by_id($id)
    {
        return $this->db
            ->get_where($this->table, ['alat_id' => $id])
            ->row();
    }

    public function insert($data)
    {
        return $this->db->insert($this->table, $data);
    }

    /**
     * Check if alat dengan nama yang sama sudah ada
     */
    public function exists_by_name($name)
    {
        $name = trim((string)$name);
        if ($name === '') return false;

        return $this->db
            ->where('nama_alat', $name)
            ->get($this->table)
            ->num_rows() > 0;
    }

    public function update($id, $data)
    {
        return $this->db
            ->where('alat_id', $id)
            ->update($this->table, $data);
    }

    public function delete($id)
    {
        return $this->db
            ->where('alat_id', $id)
            ->delete($this->table);
    }

    // ======================
    // STOK / JUMLAH ALAT
    // ======================

    public function kurangi_stok($alat_id, $jumlah)
    {
        $this->db
            ->set('jumlah', 'jumlah - '.(int)$jumlah, FALSE)
            ->set('alat_tersedia', 'alat_tersedia - '.(int)$jumlah, FALSE)
            ->where('alat_id', $alat_id)
            ->update($this->table);
    }

    public function tambah_stok($alat_id, $jumlah)
    {
        $this->db
            ->set('jumlah', 'jumlah + '.(int)$jumlah, FALSE)
            ->set('alat_tersedia', 'alat_tersedia + '.(int)$jumlah, FALSE)
            ->where('alat_id', $alat_id)
            ->update($this->table);
    }
}
