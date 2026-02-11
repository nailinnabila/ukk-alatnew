<?php
defined('BASEPATH') or exit('No direct script access allowed');

class User_model extends CI_Model
{
    protected $table = 'user';
    protected $pk = 'id_user';

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    public function get_all()
    {
        $this->db->order_by($this->pk, 'DESC');
        $rows = $this->db->get($this->table)->result_array();
        // map DB columns to expected keys: provide 'level' and 'nama' for compatibility
        $mapped = [];
        foreach ($rows as $r) {
            $mapped[] = $this->map_row($r);
        }
        return $mapped;
    }

    public function get_by_id($id)
    {
        $r = $this->db->get_where($this->table, [$this->pk => $id])->row_array();
        if (!$r) return null;
        return $this->map_row($r);
    }

    public function get_by_username($username)
    {
        $r = $this->db->get_where($this->table, ['username' => $username])->row_array();
        if (!$r) return null;
        return $this->map_row($r);
    }

    /**
     * Get user by their full name (search common name columns)
     * Tries 'nama_lengkap', 'nama', then 'name' columns if available.
     */
    public function get_by_nama($nama)
    {
        $cols = ['nama_lengkap', 'nama', 'name'];
        foreach ($cols as $col) {
            if ($this->db->field_exists($col, $this->table)) {
                $r = $this->db->get_where($this->table, [$col => $nama])->row_array();
                if ($r) return $this->map_row($r);
            }
        }
        return null;
    }

    /**
     * Strictly get user by the `nama_lengkap` column only.
     * Returns mapped row or null. This enforces exact full-name authentication.
     */
    public function get_by_nama_lengkap($nama)
    {
        if ($this->db->field_exists('nama_lengkap', $this->table)) {
            $r = $this->db->get_where($this->table, ['nama_lengkap' => $nama])->row_array();
            if ($r) return $this->map_row($r);
        }
        return null;
    }

    public function insert($data)
    {
        // prepare insert mapping: DB has columns: username, password, role
        $role = null;
        if (isset($data['role'])) $role = $data['role'];
        if (isset($data['level'])) $role = $data['level']; // level takes precedence if both are provided
        if ($role === 'petugas') $role = 'petugas';
        // Map 'siswa' to 'peminjam' since the system still uses 'peminjam' internally
        if ($role === 'siswa') $role = 'peminjam';
        // default to 'peminjam' for users created without explicit role
        if (empty($role)) $role = 'peminjam';
        $insert = [
            'username' => $data['username'],
            'password' => $data['password'],
            'role' => $role
        ];

        // add optional name column only if it exists in the DB
        if ($this->db->field_exists('nama_lengkap', $this->table)) {
            $insert['nama_lengkap'] = isset($data['nama_lengkap']) ? $data['nama_lengkap'] : (isset($data['nama']) ? $data['nama'] : (isset($data['name']) ? $data['name'] : null));
        } elseif ($this->db->field_exists('nama', $this->table)) {
            $insert['nama'] = isset($data['nama']) ? $data['nama'] : (isset($data['name']) ? $data['name'] : null);
        } elseif ($this->db->field_exists('name', $this->table)) {
            $insert['name'] = isset($data['nama']) ? $data['nama'] : (isset($data['name']) ? $data['name'] : null);
        }

        // include email if provided and DB supports it
        if (isset($data['email'])) {
            if ($this->db->field_exists('email', $this->table)) {
                $insert['email'] = $data['email'];
            }
        }

        $this->db->insert($this->table, $insert);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        // map incoming fields to DB columns
        $update = [];
        // support posted 'nama_lengkap', 'nama' or 'name' keys
        if (isset($data['nama_lengkap'])) {
            if ($this->db->field_exists('nama_lengkap', $this->table)) $update['nama_lengkap'] = $data['nama_lengkap'];
            elseif ($this->db->field_exists('nama', $this->table)) $update['nama'] = $data['nama_lengkap'];
            elseif ($this->db->field_exists('name', $this->table)) $update['name'] = $data['nama_lengkap'];
        } elseif (isset($data['nama'])) {
            if ($this->db->field_exists('nama', $this->table)) $update['nama'] = $data['nama'];
            elseif ($this->db->field_exists('nama_lengkap', $this->table)) $update['nama_lengkap'] = $data['nama'];
            elseif ($this->db->field_exists('name', $this->table)) $update['name'] = $data['nama'];
        }
        if (isset($data['username']) && $this->db->field_exists('username', $this->table)) $update['username'] = $data['username'];
        if (isset($data['password']) && $this->db->field_exists('password', $this->table)) $update['password'] = $data['password'];
        if (isset($data['email']) && $this->db->field_exists('email', $this->table)) $update['email'] = $data['email'];
        // level -> role
        if (isset($data['level'])) {
            $lvl = $data['level'] === 'kasir' ? 'petugas' : $data['level'];
            if ($this->db->field_exists('role', $this->table)) $update['role'] = $lvl;
            elseif ($this->db->field_exists('level', $this->table)) $update['level'] = $lvl;
        }
        if (isset($data['role']) && $this->db->field_exists('role', $this->table)) $update['role'] = $data['role'];
        elseif (isset($data['role']) && $this->db->field_exists('level', $this->table)) $update['level'] = $data['role'];

        // Skip 'nama' field as it's not stored in the database

        if (empty($update)) return true;
        $this->db->where($this->pk, $id);
        return $this->db->update($this->table, $update);
    }

    public function delete($id)
    {
        $this->db->where($this->pk, $id);
        return $this->db->delete($this->table);
    }

    public function is_username_exists($username, $exclude_id = null)
    {
        if ($exclude_id) {
            $this->db->where($this->pk . ' !=', $exclude_id);
        }
        $this->db->where('username', $username);
        return $this->db->get($this->table)->num_rows() > 0;
    }

    /**
     * Map DB row to the expected application keys 'nama' and 'level'
     */
    protected function map_row(array $r)
    {
        // prefer existing keys
        $mapped = $r;
        if (!isset($mapped['level'])) {
            if (isset($mapped['role'])) $mapped['level'] = $mapped['role'];
            else $mapped['level'] = '';
        }
        // Normalize available name columns into 'nama' for views
        if (!isset($mapped['nama'])) {
            if (isset($mapped['nama_lengkap'])) $mapped['nama'] = $mapped['nama_lengkap'];
            elseif (isset($mapped['name'])) $mapped['nama'] = $mapped['name'];
            else $mapped['nama'] = isset($mapped['username']) ? $mapped['username'] : '';
        }
        return $mapped;
    }
}
