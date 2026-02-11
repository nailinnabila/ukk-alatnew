<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kategori_model extends CI_Model {

    private $table = 'kategori';
    private $pk = null;
    private $nameCol = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->database();

        // detect primary key column name (compat with different schemas)
        $candidates = ['KategoriID','KategoriId','kategoriID','kategori_id','id','ID'];
        foreach ($candidates as $c) {
            if ($this->db->field_exists($c, $this->table)) {
                $this->pk = $c;
                break;
            }
        }
        // fallback: use first field returned by field_data()
        if (empty($this->pk)) {
            $fields = $this->db->field_data($this->table);
            if (!empty($fields) && isset($fields[0]->name)) {
                $this->pk = $fields[0]->name;
            } else {
                $this->pk = 'id';
            }
        }

        // detect name column once for reuse
        $nameCandidates = ['Nama','nama','NamaKategori','nama_kategori','Nama_Kategori'];
        foreach ($nameCandidates as $nc) { if ($this->db->field_exists($nc, $this->table)) { $this->nameCol = $nc; break; } }
    }

    public function get_all()
    {
        // provide a stable shape to views: id, nama
        // detect name column
        $nameCandidates = ['Nama','nama','NamaKategori','Nama_Kategori','nama_kategori','NamaKategori'];
        $nameCol = null;
        foreach ($nameCandidates as $nc) { if ($this->db->field_exists($nc, $this->table)) { $nameCol = $nc; break; } }
        if ($nameCol) {
            $this->db->select($this->pk . ' AS id, ' . $nameCol . ' AS nama', FALSE);
        } else {
            // fallback: select all and map in consumer
            $this->db->select('*');
        }
        $this->db->from($this->table);
        $this->db->order_by($this->pk, 'DESC');
        return $this->db->get()->result_array();
    }

    public function get_by_id($id)
    {
        $row = $this->db->get_where($this->table, [$this->pk => (int)$id])->row_array();
        if (empty($row)) return [];

        // normalize keys to 'id', 'nama', 'keterangan' for compatibility with views
        $out = [];
        $out['id'] = isset($row[$this->pk]) ? $row[$this->pk] : (isset($row['id']) ? $row['id'] : null);

        // detect name column
        $nameCandidates = ['Nama','nama','NamaKategori','nama_kategori','Nama_Kategori'];
        $out['nama'] = '';
        foreach ($nameCandidates as $nc) { if (isset($row[$nc]) && $row[$nc] !== null) { $out['nama'] = $row[$nc]; break; } }
        if ($out['nama'] === '' && isset($row['nama'])) $out['nama'] = $row['nama'];

        return $out;
    }

    public function insert($data)
    {
        $filtered = [];
        foreach ($data as $k => $v) {
            // map conventional key 'nama' to actual column name
            if (strtolower($k) === 'nama' && !empty($this->nameCol)) {
                $filtered[$this->nameCol] = $v;
                continue;
            }
            if ($this->db->field_exists($k, $this->table)) $filtered[$k] = $v;
        }
        if (empty($filtered)) return false;
        $this->db->insert($this->table, $filtered);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $filtered = [];
        foreach ($data as $k => $v) {
            if (strtolower($k) === 'nama' && !empty($this->nameCol)) {
                $filtered[$this->nameCol] = $v;
                continue;
            }
            if ($this->db->field_exists($k, $this->table)) $filtered[$k] = $v;
        }
        if (empty($filtered)) return false;
        $this->db->where($this->pk, (int)$id);
        return $this->db->update($this->table, $filtered);
    }

    public function delete($id)
    {
        return $this->db->where($this->pk, (int)$id)->delete($this->table);
    }
}
