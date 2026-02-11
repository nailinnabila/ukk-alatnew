<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Activity_model extends CI_Model
{
    protected $table = 'activity';

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        // try to detect the actual activity table name (handles prefixes and alternative names)
        $this->detect_table();
    }

    public function table_exists()
    {
        return !empty($this->table) && $this->db->table_exists($this->table);
    }

    protected function detect_table()
    {
        // common candidate names
        $candidates = [
            'activity', 'activities', 'activity_log', 'activity_logs',
            'log_activity', 'logs_activity', 'activitys'
        ];

        // try each candidate with and without dbprefix
        foreach ($candidates as $c) {
            $prefixed = $this->db->dbprefix($c);
            if ($this->db->table_exists($prefixed)) {
                $this->table = $prefixed;
                return;
            }
            if ($this->db->table_exists($c)) {
                $this->table = $c;
                return;
            }
        }

        // if configured default exists (try with prefix)
        $default_prefixed = $this->db->dbprefix($this->table);
        if ($this->db->table_exists($default_prefixed)) {
            $this->table = $default_prefixed;
            return;
        }

        // otherwise leave as-is (table_exists will return false)
    }

    public function get_all($limit = 1000, $start_date = null, $end_date = null)
    {
        if (!$this->table_exists()) return [];

        // Detect available columns to build a compatible select
        $cols = $this->db->list_fields($this->table);
        $has_id_user = in_array('id_user', $cols);
        $has_user = in_array('user', $cols) || in_array('username', $cols);
        $has_aktivitas = in_array('aktivitas', $cols) || in_array('activity', $cols);
        $has_waktu = in_array('waktu', $cols) || in_array('created_at', $cols) || in_array('time', $cols);

        // determine which time column to use for filtering/sorting
        $time_col = '';
        if (in_array('waktu', $cols)) $time_col = 'waktu';
        elseif (in_array('created_at', $cols)) $time_col = 'created_at';
        elseif (in_array('time', $cols)) $time_col = 'time';

        $this->db->from($this->table . ' as a');

        if ($has_id_user) {
            // try to join user table to resolve username
            if ($this->db->table_exists('user')) {
                $this->db->select('a.id, a.aktivitas, a.waktu, u.username as user');
                $this->db->join('user u', 'u.id_user = a.id_user', 'left');
            } else {
                $this->db->select('a.*');
            }
        } elseif ($has_user) {
            // table already stores username in a column
            $user_col = in_array('user', $cols) ? 'user' : 'username';
            $aktiv_col = in_array('aktivitas', $cols) ? 'aktivitas' : (in_array('activity', $cols) ? 'activity' : '');
            $time_col = in_array('waktu', $cols) ? 'waktu' : (in_array('created_at', $cols) ? 'created_at' : (in_array('time', $cols) ? 'time' : ''));
            $select = [];
            if (in_array('id', $cols)) $select[] = 'a.id';
            if ($aktiv_col) $select[] = 'a.' . $aktiv_col . ' as aktivitas';
            if ($time_col) $select[] = 'a.' . $time_col . ' as waktu';
            $select[] = 'a.' . $user_col . ' as user';
            $this->db->select(implode(', ', $select));
        } else {
            // fallback: select all
            $this->db->select('a.*');
        }

        // apply date range filter if provided and time column exists
        if (($start_date || $end_date) && $time_col) {
            if (!empty($start_date)) {
                $s = date('Y-m-d 00:00:00', strtotime($start_date));
                $this->db->where('a.' . $time_col . ' >=', $s);
            }
            if (!empty($end_date)) {
                $e = date('Y-m-d 23:59:59', strtotime($end_date));
                $this->db->where('a.' . $time_col . ' <=', $e);
            }
            $this->db->order_by($time_col, 'DESC');
        } else {
            // fallback ordering
            $this->db->order_by($time_col ? $time_col : 'waktu', 'DESC');
        }
        if ($limit) $this->db->limit((int)$limit);
        return $this->db->get()->result_array();
    }

    /**
     * Insert an activity record.
     * @param string $user username or label
     * @param string $aktivitas activity text
     * @param string|null $waktu datetime string (optional, default NOW)
     * @return bool
     */
    public function insert($user, $aktivitas, $waktu = null)
    {
        $data = [];
        if (!$this->table_exists()) {
            // fallback: write to log file if table not available
            $line = sprintf("%s | %s | %s\n", date('Y-m-d H:i:s'), $user, $aktivitas);
            $path = APPPATH . 'logs/activity_fallback.log';
            file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
            return false;
        }

        // detect available columns and map accordingly
        $cols = $this->db->list_fields($this->table);
        if (in_array('user', $cols)) $data['user'] = $user;
        elseif (in_array('username', $cols)) $data['username'] = $user;
        elseif (in_array('id_user', $cols) && is_numeric($user)) $data['id_user'] = (int)$user;
        else $data['user'] = $user; // best effort

        if (in_array('aktivitas', $cols)) $data['aktivitas'] = $aktivitas;
        elseif (in_array('activity', $cols)) $data['activity'] = $aktivitas;
        else $data['aktivitas'] = $aktivitas;

        if ($waktu !== null) {
            if (in_array('waktu', $cols)) $data['waktu'] = $waktu;
            elseif (in_array('created_at', $cols)) $data['created_at'] = $waktu;
            elseif (in_array('time', $cols)) $data['time'] = $waktu;
            else $data['waktu'] = $waktu;
        }

        return (bool)$this->db->insert($this->table, $data);
    }

    /**
     * Delete a record by id.
     * Returns true on success, false otherwise.
     */
    public function delete($id)
    {
        if (!$this->table_exists()) return false;
        $cols = $this->db->list_fields($this->table);
        $id_col = in_array('id', $cols) ? 'id' : (in_array('id_user', $cols) ? 'id_user' : null);
        if ($id_col === null) {
            return false;
        }
        $this->db->where($id_col, $id);
        return (bool)$this->db->delete($this->table);
    }
}
