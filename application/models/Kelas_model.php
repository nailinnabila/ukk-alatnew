<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kelas_model extends CI_Model {

    protected $table = 'kelas';
    protected $pk = 'kelas_id';

    public function __construct()
    {
        parent::__construct();
    }

    public function get_all()
    {
        return $this->db->order_by($this->pk, 'ASC')->get($this->table)->result_array();
    }

    public function get_by_id($id)
    {
        return $this->db->where($this->pk, $id)->get($this->table)->row_array();
    }

    public function insert($data)
    {
        return $this->db->insert($this->table, $data);
    }

    public function update($id, $data)
    {
        return $this->db->where($this->pk, $id)->update($this->table, $data);
    }

    public function delete($id)
    {
        return $this->db->where($this->pk, $id)->delete($this->table);
    }
}
