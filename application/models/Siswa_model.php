<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Siswa Model
 *
 * Model class for handling student data operations
 */
class Siswa_model extends CI_Model {

    private $table = 'siswa'; // Using the new table for students

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    /**
     * Get all students
     *
     * @param int|null $limit Limit the number of results
     * @param int|null $offset Offset for pagination
     * @return array List of all students
     */
    public function getAll($limit = NULL, $offset = NULL)
    {
        if ($limit !== NULL && !is_numeric($limit)) {
            log_message('error', 'Invalid limit provided to getAll: ' . $limit);
            return [];
        }

        if ($offset !== NULL && !is_numeric($offset)) {
            log_message('error', 'Invalid offset provided to getAll: ' . $offset);
            return [];
        }

        // Check if the expected columns exist, if not try common alternatives
        $columns = $this->db->list_fields($this->table);
        $columns = array_map('strtolower', $columns); // Convert to lowercase for comparison

        // Select all fields, but alias common alternatives to expected names
        if (in_array('alamat', $columns)) {
            // Standard column names exist
            $this->db->select('*');
        } else {
            // Try to map common alternative column names
            $select_fields = [];

            // Add all fields
            foreach($columns as $column) {
                $select_fields[] = $column;
            }

            // Add conditional selection for common alternative names
            if (in_array('address', $columns)) {
                $select_fields[] = 'address as alamat';
            } elseif (in_array('alamat_siswa', $columns)) {
                $select_fields[] = 'alamat_siswa as alamat';
            }

            if (in_array('telepon', $columns)) {
                $select_fields[] = 'telepon as no_telepon';
            } elseif (in_array('no_hp', $columns)) {
                $select_fields[] = 'no_hp as no_telepon';
            } elseif (in_array('hp', $columns)) {
                $select_fields[] = 'hp as no_telepon';
            } elseif (in_array('phone', $columns)) {
                $select_fields[] = 'phone as no_telepon';
            } elseif (in_array('no_telp', $columns)) {
                $select_fields[] = 'no_telp as no_telepon';
            } elseif (in_array('telp', $columns)) {
                $select_fields[] = 'telp as no_telepon';
            }

            $this->db->select(implode(', ', array_unique($select_fields)));
        }

        if ($limit !== NULL) {
            $this->db->limit((int)$limit);
        }

        if ($offset !== NULL) {
            $this->db->offset((int)$offset);
        }

        $query = $this->db->get($this->table);

        if ($query === FALSE) {
            log_message('error', 'Database error: ' . $this->db->error()['message']);
            return [];
        }

        // Normalize column names in results to match expected format
        $results = $query->result_array();
        $normalized_results = [];

        foreach ($results as $row) {
            $normalized_row = $row;

            // helper: find a key in $row case-insensitively
            $find_key_ci = function($arr, $candidates) {
                $keys = array_keys($arr);
                foreach ($candidates as $cand) {
                    foreach ($keys as $k) {
                        if (strtolower($k) === strtolower($cand)) return $k;
                    }
                }
                return null;
            };

            // Map alternative column names to expected names (case-insensitive)
            $k = $find_key_ci($row, ['address']);
            if ($k && !isset($normalized_row['alamat'])) $normalized_row['alamat'] = $row[$k];
            $k = $find_key_ci($row, ['alamat_siswa']);
            if ($k && !isset($normalized_row['alamat'])) $normalized_row['alamat'] = $row[$k];

            // Map possible name columns to expected 'nama_peminjam'
            $k = $find_key_ci($row, ['nama_lengkap','nama','nama_siswa','name','namasiswa']);
            if ($k && !isset($normalized_row['nama_peminjam'])) $normalized_row['nama_peminjam'] = $row[$k];

            // If no name column but there is a user id reference, try to fetch from `user` table
            if (!isset($normalized_row['nama_peminjam'])) {
                $id_key = $find_key_ci($row, ['id_user','user_id','id_user']);
                if ($id_key && !empty($row[$id_key])) {
                    $uid = $row[$id_key];
                    // attempt to fetch user's full name
                    $u = $this->db->select('nama_lengkap')->get_where('user', array('id_user' => $uid))->row_array();
                    if ($u && isset($u['nama_lengkap'])) {
                        $normalized_row['nama_peminjam'] = $u['nama_lengkap'];
                    }
                }
            }

            // Map phone columns
            $k = $find_key_ci($row, ['telepon','no_hp','hp','phone','no_telp','telp']);
            if ($k && !isset($normalized_row['no_telepon'])) $normalized_row['no_telepon'] = $row[$k];

            $normalized_results[] = $normalized_row;
        }

        return $normalized_results;
    }

    /**
     * Get student by ID
     *
     * @param int $id Student ID
     * @return array|null Student data or null if not found
     */
    public function getById($id)
    {
        if (!is_numeric($id)) {
            log_message('error', 'Invalid ID provided to getById: ' . $id);
            return NULL;
        }

        // Check if the expected columns exist, if not try common alternatives
        $columns = $this->db->list_fields($this->table);
        $columns = array_map('strtolower', $columns); // Convert to lowercase for comparison

        // Select all fields, but alias common alternatives to expected names
        if (in_array('alamat', $columns)) {
            // Standard column names exist
            $this->db->select('*');
        } else {
            // Try to map common alternative column names
            $select_fields = [];

            // Add all fields
            foreach($columns as $column) {
                $select_fields[] = $column;
            }

            // Add conditional selection for common alternative names
            if (in_array('address', $columns)) {
                $select_fields[] = 'address as alamat';
            } elseif (in_array('alamat_siswa', $columns)) {
                $select_fields[] = 'alamat_siswa as alamat';
            }

            if (in_array('telepon', $columns)) {
                $select_fields[] = 'telepon as no_telepon';
            } elseif (in_array('no_hp', $columns)) {
                $select_fields[] = 'no_hp as no_telepon';
            } elseif (in_array('hp', $columns)) {
                $select_fields[] = 'hp as no_telepon';
            } elseif (in_array('phone', $columns)) {
                $select_fields[] = 'phone as no_telepon';
            } elseif (in_array('no_telp', $columns)) {
                $select_fields[] = 'no_telp as no_telepon';
            } elseif (in_array('telp', $columns)) {
                $select_fields[] = 'telp as no_telepon';
            }

            $this->db->select(implode(', ', array_unique($select_fields)));
        }

        $query = $this->db->get_where($this->table, array('siswa_id' => (int)$id));

        if ($query === FALSE) {
            log_message('error', 'Database error: ' . $this->db->error()['message']);
            return NULL;
        }

        $result = $query->row_array();

        if ($result) {
            // Normalize column names in results to match expected format
            $normalized_result = $result;

            // case-insensitive key finder
            $find_key_ci = function($arr, $candidates) {
                $keys = array_keys($arr);
                foreach ($candidates as $cand) {
                    foreach ($keys as $k) {
                        if (strtolower($k) === strtolower($cand)) return $k;
                    }
                }
                return null;
            };

            $k = $find_key_ci($result, ['address','alamat_siswa']);
            if ($k && !isset($normalized_result['alamat'])) $normalized_result['alamat'] = $result[$k];

            $k = $find_key_ci($result, ['nama_lengkap','nama','nama_siswa','name','namasiswa']);
            if ($k && !isset($normalized_result['nama_peminjam'])) $normalized_result['nama_peminjam'] = $result[$k];

            // If still no name, try lookup via linked user id (id_user/user_id)
            if (!isset($normalized_result['nama_peminjam'])) {
                $id_key = $find_key_ci($result, ['id_user','user_id','id_user']);
                if ($id_key && !empty($result[$id_key])) {
                    $uid = $result[$id_key];
                    $u = $this->db->select('nama_lengkap')->get_where('user', array('id_user' => $uid))->row_array();
                    if ($u && isset($u['nama_lengkap'])) {
                        $normalized_result['nama_peminjam'] = $u['nama_lengkap'];
                    }
                }
            }

            $k = $find_key_ci($result, ['telepon','no_hp','hp','phone','no_telp','telp']);
            if ($k && !isset($normalized_result['no_telepon'])) $normalized_result['no_telepon'] = $result[$k];

            return $normalized_result;
        }

        return $result;
    }

    /**
     * Insert new student
     *
     * @param array $data Student data to insert
     * @return bool|int Result of insert operation (ID of inserted record or FALSE on failure)
     */
    public function insert($data)
    {
        if (!is_array($data) || empty($data)) {
            log_message('error', 'Invalid data provided to insert method');
            return FALSE;
        }

        // Check if id_user field exists in the table and ensure it's properly handled
        $fields = $this->db->list_fields($this->table);

        // If id_user is provided but not in the table, try to map it to
        // a possible alternative user-id column name (e.g. user_id, iduser)
        if (isset($data['id_user']) && !in_array('id_user', $fields)) {
            $candidates = ['user_id', 'iduser', 'id'];
            $mapped = false;
            foreach ($candidates as $cand) {
                if (in_array($cand, $fields)) {
                    $data[$cand] = $data['id_user'];
                    unset($data['id_user']);
                    $mapped = true;
                    break;
                }
            }
            // If no alternative column exists, remove to prevent SQL error
            if (!$mapped) unset($data['id_user']);
        }

        // Validate required fields if needed
        $result = $this->db->insert($this->table, $data);

        if ($result === FALSE) {
            log_message('error', 'Database insert error: ' . $this->db->error()['message']);
            return FALSE;
        }

        return $this->db->insert_id();
    }

    /**
     * Update student
     *
     * @param int $id Student ID
     * @param array $data Updated student data
     * @return bool TRUE on success, FALSE on failure
     */
    public function update($id, $data)
    {
        if (!is_numeric($id) || !is_array($data) || empty($data)) {
            log_message('error', 'Invalid parameters provided to update method');
            return FALSE;
        }

        // Check if id_user field exists in the table and ensure it's properly handled
        $fields = $this->db->list_fields($this->table);

        // If id_user is provided but not in the table, try to map it to
        // a possible alternative user-id column name (e.g. user_id, iduser)
        if (isset($data['id_user']) && !in_array('id_user', $fields)) {
            $candidates = ['user_id', 'iduser', 'id'];
            $mapped = false;
            foreach ($candidates as $cand) {
                if (in_array($cand, $fields)) {
                    $data[$cand] = $data['id_user'];
                    unset($data['id_user']);
                    $mapped = true;
                    break;
                }
            }
            // If no alternative column exists, remove to prevent SQL error
            if (!$mapped) unset($data['id_user']);
        }

        $this->db->where('siswa_id', (int)$id);
        $result = $this->db->update($this->table, $data);

        if ($result === FALSE) {
            log_message('error', 'Database update error: ' . $this->db->error()['message']);
            return FALSE;
        }

        return $result;
    }

    /**
     * Delete student
     *
     * @param int $id Student ID
     * @return bool TRUE on success, FALSE on failure
     */
    public function delete($id)
    {
        if (!is_numeric($id)) {
            log_message('error', 'Invalid ID provided to delete method');
            return FALSE;
        }

        $result = $this->db->delete($this->table, array('siswa_id' => (int)$id));

        if ($result === FALSE) {
            log_message('error', 'Database delete error: ' . $this->db->error()['message']);
            return FALSE;
        }

        return $result;
    }

    /**
     * Check if student exists
     *
     * @param int $id Student ID
     * @return bool TRUE if student exists, FALSE otherwise
     */
    public function exists($id)
    {
        if (!is_numeric($id)) {
            return FALSE;
        }

        $query = $this->db->get_where($this->table, array('siswa_id' => (int)$id), 1);
        return $query->num_rows() > 0;
    }

    /**
     * Update user ID for a student
     *
     * @param int $siswa_id Student ID
     * @param int $user_id New user ID to associate with the student
     * @return bool TRUE on success, FALSE on failure
     */
    public function updateUserId($siswa_id, $user_id)
    {
        if (!is_numeric($siswa_id) || !is_numeric($user_id)) {
            log_message('error', 'Invalid parameters provided to updateUserId method');
            return FALSE;
        }

        $data = array('id_user' => (int)$user_id);

        $this->db->where('siswa_id', (int)$siswa_id);
        $result = $this->db->update($this->table, $data);

        if ($result === FALSE) {
            log_message('error', 'Database update error in updateUserId: ' . $this->db->error()['message']);
            return FALSE;
        }

        return $result;
    }
}