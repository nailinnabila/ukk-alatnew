<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Peminjaman_model extends CI_Model {

    private $table = 'peminjaman'; // This is for loan transactions
   private $borrower_table = 'siswa'; // borrower management table (e.g. siswa)
    // Primary key column name for borrower table. Typical value: 'siswa_id'
    private $borrower_pk = 'siswa_id';
    private $detail_table = 'peminjaman_detail'; // This is for loan details

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    // Cached fk column name on peminjaman table that references the borrower table
    private $loan_fk_col = null;

    /**
     * Resolve which column on `peminjaman` references the borrower PK (e.g. siswa_id or peminjam_id).
     */
    private function _get_loan_fk_col()
    {
        if ($this->loan_fk_col !== null) return $this->loan_fk_col;
        // Prefer exact match to borrower_pk
        if ($this->db->field_exists($this->borrower_pk, $this->table)) {
            $this->loan_fk_col = $this->borrower_pk;
            return $this->loan_fk_col;
        }
        // Common alternative names
        $alts = ['peminjam_id', 'peminjamid', 'peminjamID', 'id_peminjam'];
        $table_fields = $this->db->list_fields($this->table);
        foreach ($table_fields as $f) {
            $lf = strtolower($f);
            foreach ($alts as $a) {
                if ($lf === strtolower($a)) {
                    $this->loan_fk_col = $f; // use actual column name
                    return $this->loan_fk_col;
                }
            }
        }
        // Fallback: find any column that contains 'peminjam' or contains 'siswa'
        foreach ($this->db->list_fields($this->table) as $f) {
            $lf = strtolower($f);
            if (strpos($lf, 'peminjam') !== false || strpos($lf, 'siswa') !== false) {
                $this->loan_fk_col = $f;
                return $this->loan_fk_col;
            }
        }
        // As last resort, assume borrower_pk
        $this->loan_fk_col = $this->borrower_pk;
        return $this->loan_fk_col;
    }


    private function _resolve_borrower_selects()
    {
        $cols = $this->db->list_fields($this->borrower_table);
        $lc = array_map('strtolower', $cols);

        // helper to find original column name by possible variants
        $find = function ($candidates) use ($cols, $lc) {
            foreach ($candidates as $cand) {
                $idx = array_search(strtolower($cand), $lc);
                if ($idx !== false) return $cols[$idx];
            }
            return null;
        };

        $name_col = $find(['nama_peminjam', 'namapeminjam', 'nama', 'nama_siswa', 'nama_lengkap', 'name', 'namaSiswa', 'NamaPeminjam']);
        $addr_col = $find(['alamat', 'address', 'alamat_peminjam', 'address_peminjam']);
        $phone_col = $find(['no_telepon', 'telepon', 'no_hp', 'hp', 'phone', 'no_telp', 'telp']);

        $parts = [];
        if ($name_col) {
            $parts[] = 'peminjam.`'.$name_col.'` AS nama_peminjam';
        } else {
            // If borrower table doesn't have a name column but references a user id, try to fetch
            // user's full name (nama_lengkap) via subquery. This covers schemas where siswa only
            // stores `id_user` linking to `user` table.
            $id_col = $find(['id_user','user_id','iduser']);
            if ($id_col) {
                $parts[] = '(SELECT u.nama_lengkap FROM `user` u WHERE u.id_user = peminjam.`'.$id_col.'` LIMIT 1) AS nama_peminjam';
            } else {
                $parts[] = "NULL AS nama_peminjam";
            }
        }
        $parts[] = $addr_col ? 'peminjam.`'.$addr_col.'` AS alamat' : "NULL AS alamat";
        $parts[] = $phone_col ? 'peminjam.`'.$phone_col.'` AS no_telepon' : "NULL AS no_telepon";

        return implode(', ', $parts);
    }

    /**
     * Build a SQL snippet to match borrower name columns against a search term.
     * Returns a string like "peminjam.`nama` LIKE '%term%' OR peminjam.`nama_siswa` LIKE '%term%'"
     */
    private function _build_borrower_name_like($term)
    {
        $cols = $this->db->list_fields($this->borrower_table);
        $lc = array_map('strtolower', $cols);
        $candidates = ['nama_peminjam','namapeminjam','nama','nama_siswa','nama_lengkap','name','namasiswa','namap'];

        $conds = [];
        $term_esc = $this->db->escape_like_str($term);
        foreach ($cols as $col) {
            if (in_array(strtolower($col), $candidates)) {
                $conds[] = "peminjam.`{$col}` LIKE '%" . $term_esc . "%'";
            }
        }

        if (empty($conds)) {
            // No recognizable name column; if borrower table links to `user` via id_user, match user.nama_lengkap
            if (in_array('id_user', $lc) || in_array('user_id', $lc)) {
                return "(EXISTS (SELECT 1 FROM `user` u WHERE u.id_user = peminjam.`" . (in_array('id_user', $lc) ? 'id_user' : 'user_id') . "` AND u.nama_lengkap LIKE '%" . $term_esc . "%'))";
            }
            // fallback false condition
            return '1=0';
        }

        return implode(' OR ', $conds);
    }

    /**
     * Build borrower name LIKE clause; if $alias provided it will prefix column names
     * with the alias (e.g. 'peminjam'), otherwise column names are unprefixed.
     */
    private function _build_borrower_name_like_clause($term, $alias = null)
    {
        $cols = $this->db->list_fields($this->borrower_table);
        $candidates = ['nama_peminjam','namapeminjam','nama','nama_siswa','nama_lengkap','name','namasiswa'];
        $conds = [];
        $term_esc = $this->db->escape_like_str($term);
        foreach ($cols as $col) {
            if (in_array(strtolower($col), $candidates)) {
                $prefix = $alias ? $alias.'.' : '';
                $conds[] = $prefix."`{$col}` LIKE '%" . $term_esc . "%'";
            }
        }
        if (empty($conds)) {
            // If no name columns, try matching via linked user table if id_user/user_id exists
            $lc = array_map('strtolower', $cols);
            if (in_array('id_user', $lc) || in_array('user_id', $lc)) {
                $idcol = in_array('id_user', $lc) ? 'id_user' : 'user_id';
                $prefix = $alias ? $alias.'.' : '';
                return "(EXISTS (SELECT 1 FROM `user` u WHERE u.id_user = {$prefix}`{$idcol}` AND u.nama_lengkap LIKE '%" . $term_esc . "%'))";
            }
            return '1=0';
        }
        return implode(' OR ', $conds);
    }

    // Methods for borrower management
    public function getAll()
    {
        return $this->db->get($this->borrower_table)->result_array();
    }

    public function getBorrowerById($id)
    {
        return $this->db->get_where($this->borrower_table, array($this->borrower_pk => $id))->row_array();
    }

    public function insertBorrower($data)
    {
        return $this->db->insert($this->borrower_table, $data);
    }

    public function updateBorrower($id, $data)
    {
        $this->db->where($this->borrower_pk, $id);
        return $this->db->update($this->borrower_table, $data);
    }

    public function deleteBorrower($id)
    {
        return $this->db->delete($this->borrower_table, array($this->borrower_pk => $id));
    }

    // Methods for loan transactions (to maintain compatibility)
    public function get_headers($status = null, $limit = false)
    {
        // Check if the peminjam table has the expected columns, if not try common alternatives
        $peminjam_columns = $this->db->list_fields($this->borrower_table);
        $peminjam_columns = array_map('strtolower', $peminjam_columns); // Convert to lowercase for comparison

        // Prefer an explicit approval column if present. This separates approval
        // (pending/approved/rejected) from return status semantics which vary.
        if ($this->db->field_exists('approval_status', $this->table)) {
            $status_column = 'approval_status';
        } elseif ($this->db->field_exists('approvalStatus', $this->table)) {
            $status_column = 'approvalStatus';
        } else {
            // fall back to legacy 'status' or 'Status'
            $status_column = $this->db->field_exists('status', $this->table) ? 'status' : 'Status';
        }

        // Build safe selects for borrower fields and alias them to expected names
        $borrower_selects = $this->_resolve_borrower_selects();
        $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);

        $this->db->from($this->table);
        // join borrower table using alias `peminjam` so existing SQL references remain valid
        $fk = $this->_get_loan_fk_col();
        $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');

        // Only show transactions with specific status if requested, otherwise show all except pending
        if ($status !== null) {
            $this->db->where('peminjaman.'.$status_column, $status);
        } else {
            // When no specific status is requested, exclude pending items (status = 0 with no return date) from general display
            // Only show approved items (status = 1) and returned items (status = 0 with return date) in the general view
            // This ensures pending items (awaiting approval) don't appear in regular views
            // In the system, status 0 means 'pending approval', status 1 means 'approved', status 2 means 'rejected'
            // So we need to exclude status 0 (pending) from regular views until approved
            // Only show items with status 1 (approved) or status 0 that have a return date (already returned)

            // Determine the correct return date column name
            $return_date_column = null;
            if ($this->db->field_exists('tanggal_kembali', $this->table)) {
                $return_date_column = 'tanggal_kembali';
            } elseif ($this->db->field_exists('TanggalKembali', $this->table)) {
                $return_date_column = 'TanggalKembali';
            }

            if ($return_date_column) {
                // If return date column exists, show status 1 OR (status 0 with return date)
                // Exclude status 0 items that have no return date (these are pending approval)
                $this->db->where("(peminjaman.$status_column = 1 OR peminjaman.$status_column = '1' OR (peminjaman.$status_column = 0 AND peminjaman.$return_date_column IS NOT NULL) OR (peminjaman.$status_column = '0' AND peminjaman.$return_date_column IS NOT NULL))");
            } else {
                // If no return date column exists, only show status 1 (approved) items
                // Since we can't differentiate between returned and pending status 0 items without return date column
                $this->db->where("(peminjaman.$status_column = 1 OR peminjaman.$status_column = '1')");
            }
        }

        if ($limit) {
            $this->db->limit($limit);
        }

        // Order by the correct date column name (checking both possible names)
        if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
            $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC');
        } else {
            $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');
        }

        return $this->db->get()->result();
    }

    // Special function to get all headers including pending ones (for approve page)
    public function get_all_headers($status = null, $limit = false)
    {
        // Check if the peminjam table has the expected columns, if not try common alternatives
        $peminjam_columns = $this->db->list_fields($this->borrower_table);
        $peminjam_columns = array_map('strtolower', $peminjam_columns); // Convert to lowercase for comparison

        if (in_array('alamat', $peminjam_columns) && in_array('no_telepon', $peminjam_columns)) {
            // Standard column names exist
            $borrower_selects = $this->_resolve_borrower_selects();
            $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
        } else {
            // Try to map common alternative column names
        // Build safe selects for borrower fields and alias them to expected names
        $borrower_selects = $this->_resolve_borrower_selects();
        $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
        }

        $this->db->from($this->table);
        $fk = $this->_get_loan_fk_col();
        $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');

        if ($status !== null) {
            $this->db->where('peminjaman.Status', $status);
        }

        if ($limit) {
            $this->db->limit($limit);
        }

        // Order by the correct date column name (checking both possible names)
        if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
            $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC');
        } else {
            $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');
        }

        return $this->db->get()->result();
    }

    public function get_details($id)
    {
        // Get loan details joined with equipment info.
        // Be flexible about column names: some schemas use `PeminjamanID`, others `peminjaman_id`.
        $detail_fields = $this->db->list_fields($this->detail_table);
        $lc = array_map('strtolower', $detail_fields);

        // Find the column that references peminjaman primary key
        $peminjaman_fk = null;
        $candidates = ['peminjamanid', 'peminjaman_id', 'peminjamanID', 'PeminjamanID', 'peminjamanId'];
        foreach ($detail_fields as $f) {
            $lf = strtolower($f);
            if (in_array($lf, array_map('strtolower', $candidates))) {
                $peminjaman_fk = $f;
                break;
            }
        }
        if ($peminjaman_fk === null) {
            // fallback: any field containing 'peminjaman'
            foreach ($detail_fields as $f) {
                if (strpos(strtolower($f), 'peminjaman') !== false) { $peminjaman_fk = $f; break; }
            }
        }

        // Find alat id column in detail table (common names: id_alat, alat_id)
        $alat_fk = null;
        foreach ($detail_fields as $f) {
            $lf = strtolower($f);
            if (in_array($lf, ['id_alat','alat_id','alatid','idalat'])) { $alat_fk = $f; break; }
        }
        if ($alat_fk === null) {
            // fallback: any field containing 'alat' and 'id'
            foreach ($detail_fields as $f) {
                $lf = strtolower($f);
                if (strpos($lf, 'alat') !== false && strpos($lf, 'id') !== false) { $alat_fk = $f; break; }
            }
        }

        // Build select and join dynamically
        $select = 'pd.*';
        $join_on = null;
        if ($alat_fk !== null) {
            $select .= ', a.nama_alat';
            // Use actual column names for join
            $join_on = 'a.alat_id = pd.' . $alat_fk;
        }

        $this->db->select($select);
        $this->db->from($this->detail_table.' as pd');
        if ($join_on) $this->db->join('alat as a', $join_on, 'left');

        if ($peminjaman_fk !== null) {
            $this->db->where('pd.' . $peminjaman_fk, $id);
        } else {
            // last resort: try common column name PeminjamanID
            $this->db->where('pd.PeminjamanID', $id);
        }

        return $this->db->get()->result();
    }

    public function getById($id)
    {
        // Check if it's a borrower ID first
        $borrower = $this->db->get_where($this->borrower_table, array($this->borrower_pk => $id))->row_array();
        if ($borrower) {
            return (object)$borrower; // Return as object to maintain compatibility
        }

        // If not found in borrower table, check loan transaction table
        // Check if the peminjam table has the expected columns, if not try common alternatives
        $peminjam_columns = $this->db->list_fields($this->borrower_table);
        $peminjam_columns = array_map('strtolower', $peminjam_columns); // Convert to lowercase for comparison

        if (in_array('alamat', $peminjam_columns) && in_array('no_telepon', $peminjam_columns)) {
            // Standard column names exist
            $borrower_selects = $this->_resolve_borrower_selects();
            $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
        } else {
            // Try to map common alternative column names
            $borrower_selects = $this->_resolve_borrower_selects();
            $select_fields = ['peminjaman.*', $borrower_selects];

            if (in_array('alamat', $peminjam_columns)) {
                $select_fields[] = 'peminjam.alamat';
            } elseif (in_array('address', $peminjam_columns)) {
                $select_fields[] = 'peminjam.address as alamat';
            } elseif (in_array('alamat_peminjam', $peminjam_columns)) {
                $select_fields[] = 'peminjam.alamat_peminjam as alamat';
            }

            if (in_array('no_telepon', $peminjam_columns)) {
                $select_fields[] = 'peminjam.no_telepon';
            } elseif (in_array('telepon', $peminjam_columns)) {
                $select_fields[] = 'peminjam.telepon as no_telepon';
            } elseif (in_array('no_hp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.no_hp as no_telepon';
            } elseif (in_array('hp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.hp as no_telepon';
            } elseif (in_array('phone', $peminjam_columns)) {
                $select_fields[] = 'peminjam.phone as no_telepon';
            } elseif (in_array('no_telp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.no_telp as no_telepon';
            } elseif (in_array('telp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.telp as no_telepon';
            }

            $this->db->select(implode(', ', $select_fields));
        }

        $this->db->from($this->table);
        $fk = $this->_get_loan_fk_col();
        $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');
        $this->db->where('PeminjamanID', $id);
        return $this->db->get()->row();
    }

    public function insert($data)
    {
        // Determine which table to insert based on the data structure
        if (isset($data['nama_peminjam']) || isset($data['alamat']) || isset($data['no_telepon'])) {
            // This is borrower data
            return $this->db->insert($this->borrower_table, $data);
        } else {
            // This is loan transaction data
            return $this->db->insert($this->table, $data);
        }
    }

    public function update($id, $data)
    {
        // Check if the ID exists in the borrower table first
        $borrower_exists = $this->db->get_where($this->borrower_table, array($this->borrower_pk => $id))->row();
        if ($borrower_exists) {
            // This is borrower data
            $this->db->where($this->borrower_pk, $id);
            return $this->db->update($this->borrower_table, $data);
        } else {
            // This is loan transaction data
            // Check if status field is being updated and use correct column name
            if (isset($data['Status']) || isset($data['status'])) {
                // Determine the correct status column name in the peminjaman table
                $status_column = $this->db->field_exists('status', $this->table) ? 'status' : 'Status';

                // Rename the status field to match the actual column name
                if (isset($data['Status']) && $status_column === 'status') {
                    $data['status'] = $data['Status'];
                    unset($data['Status']);
                } elseif (isset($data['status']) && $status_column === 'Status') {
                    $data['Status'] = $data['status'];
                    unset($data['status']);
                }
            }

            $this->db->where('PeminjamanID', $id);
            return $this->db->update($this->table, $data);
        }
    }

    public function delete($id)
    {
        // Check if the ID exists in the borrower table first
        $borrower_exists = $this->db->get_where($this->borrower_table, array($this->borrower_pk => $id))->row();
        if ($borrower_exists) {
            return $this->db->delete($this->borrower_table, array($this->borrower_pk => $id));
        } else {
            // Check if it exists in the loan transaction table
            return $this->db->delete($this->table, array('PeminjamanID' => $id));
        }
    }

    // Method to get loan transactions with equipment details - exclude pending (not yet approved) items
    public function get_loan_transactions_with_details($status = null, $limit = false)
    {
        // Determine the correct status column name in the peminjaman table
        $status_column = $this->db->field_exists('status', $this->table) ? 'status' : 'Status';

        // Check if approval_status column exists (new column added by user)
        $has_approval_status = $this->db->field_exists('approval_status', $this->table);

        // Check if peminjaman_detail table exists
        if ($this->db->table_exists($this->detail_table)) {
            // If detail table exists, use the full join query
            // Check if the peminjam table has the expected columns, if not try common alternatives
            $peminjam_columns = $this->db->list_fields($this->borrower_table);
            $peminjam_columns = array_map('strtolower', $peminjam_columns); // Convert to lowercase for comparison

            if (in_array('alamat', $peminjam_columns) && in_array('no_telepon', $peminjam_columns)) {
                // Standard column names exist
                    // Build safe selects for borrower fields and alias them to expected names
                    $borrower_selects = $this->_resolve_borrower_selects();
                    $this->db->select('peminjaman.*,' . $borrower_selects . ', GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat_list, GROUP_CONCAT(peminjaman_detail.jumlah_pinjam SEPARATOR ", ") as jumlah_list', FALSE);
            } else {
                // Try to map common alternative column names
                $borrower_selects = $this->_resolve_borrower_selects();
                $select_fields = ['peminjaman.*', $borrower_selects, 'GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat_list', 'GROUP_CONCAT(peminjaman_detail.jumlah_pinjam SEPARATOR ", ") as jumlah_list'];

                if (in_array('alamat', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.alamat';
                } elseif (in_array('address', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.address as alamat';
                } elseif (in_array('alamat_peminjam', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.alamat_peminjam as alamat';
                }

                if (in_array('no_telepon', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_telepon';
                } elseif (in_array('telepon', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.telepon as no_telepon';
                } elseif (in_array('no_hp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_hp as no_telepon';
                } elseif (in_array('hp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.hp as no_telepon';
                } elseif (in_array('phone', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.phone as no_telepon';
                } elseif (in_array('no_telp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_telp as no_telepon';
                } elseif (in_array('telp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.telp as no_telepon';
                }

                $this->db->select(implode(', ', $select_fields));
            }

            $this->db->from($this->table);
            $fk = $this->_get_loan_fk_col();
            $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');
            $this->db->join($this->detail_table, $this->detail_table.'.PeminjamanID = '.$this->table.'.PeminjamanID', 'left');
            $this->db->join('alat', 'alat.alat_id = '.$this->detail_table.'.id_alat', 'left');

            // Only show transactions with specific status if requested
            if ($status !== null) {
                $this->db->where('peminjaman.'.$status_column, $status);
            } else {
                // Default behavior: only show approved items (approval_status = 1)
                // Build approval filter only with columns that actually exist
                $approval_conditions = [];
                if ($this->db->field_exists('approval_status', $this->table)) {
                    $approval_conditions[] = "peminjaman.approval_status = 1";
                }
                if ($this->db->field_exists('approvalStatus', $this->table)) {
                    $approval_conditions[] = "peminjaman.approvalStatus = 1";
                }
                if (!empty($approval_conditions)) {
                    $this->db->where('(' . implode(' OR ', $approval_conditions) . ')');
                }

                // Determine the correct return date column name
                $return_date_column = null;
                if ($this->db->field_exists('tanggal_kembali', $this->table)) {
                    $return_date_column = 'tanggal_kembali';
                } elseif ($this->db->field_exists('TanggalKembali', $this->table)) {
                    $return_date_column = 'TanggalKembali';
                }

                // For approved items, show status 1 (active) and status 0 (returned with return date)
                if ($return_date_column) {
                    $this->db->where("(peminjaman.$status_column = 1 OR peminjaman.$status_column = '1' OR (peminjaman.$status_column = 0 AND peminjaman.$return_date_column IS NOT NULL) OR (peminjaman.$status_column = '0' AND peminjaman.$return_date_column IS NOT NULL))");
                } else {
                    $this->db->where("(peminjaman.$status_column = 1 OR peminjaman.$status_column = '1')");
                }
            }

            $this->db->group_by('peminjaman.PeminjamanID');

            // Order by the correct date column name (checking both possible names)
            if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
                $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC');
            } else {
                $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');
            }

            if ($limit) {
                $this->db->limit($limit);
            }

            return $this->db->get()->result();
        } else {
            // If detail table doesn't exist, just return basic loan info with borrower names
            // Check if the peminjam table has the expected columns, if not try common alternatives
            $peminjam_columns = $this->db->list_fields($this->borrower_table);
            $peminjam_columns = array_map('strtolower', $peminjam_columns); // Convert to lowercase for comparison

            if (in_array('alamat', $peminjam_columns) && in_array('no_telepon', $peminjam_columns)) {
                // Standard column names exist
                $borrower_selects = $this->_resolve_borrower_selects();
                $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
            } else {
                // Try to map common alternative column names
                $borrower_selects = $this->_resolve_borrower_selects();
                $select_fields = ['peminjaman.*', $borrower_selects];

                if (in_array('alamat', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.alamat';
                } elseif (in_array('address', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.address as alamat';
                } elseif (in_array('alamat_peminjam', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.alamat_peminjam as alamat';
                }

                if (in_array('no_telepon', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_telepon';
                } elseif (in_array('telepon', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.telepon as no_telepon';
                } elseif (in_array('no_hp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_hp as no_telepon';
                } elseif (in_array('hp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.hp as no_telepon';
                } elseif (in_array('phone', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.phone as no_telepon';
                } elseif (in_array('no_telp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_telp as no_telepon';
                } elseif (in_array('telp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.telp as no_telepon';
                }

                $this->db->select(implode(', ', $select_fields));
            }

            $this->db->from($this->table);
            $fk = $this->_get_loan_fk_col();
            $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');

            // Only show approved transactions by default, unless specific status is requested
            if ($status !== null) {
                $this->db->where('peminjaman.Status', $status);
            } else {
                // Default behavior: only show approved items (approval_status = 1)
                // Build approval filter only with columns that actually exist
                $approval_conditions = [];
                if ($this->db->field_exists('approval_status', $this->table)) {
                    $approval_conditions[] = "peminjaman.approval_status = 1";
                }
                if ($this->db->field_exists('approvalStatus', $this->table)) {
                    $approval_conditions[] = "peminjaman.approvalStatus = 1";
                }
                if (!empty($approval_conditions)) {
                    $this->db->where('(' . implode(' OR ', $approval_conditions) . ')');
                }

                // Determine the correct return date column name
                $return_date_column = null;
                if ($this->db->field_exists('tanggal_kembali', $this->table)) {
                    $return_date_column = 'tanggal_kembali';
                } elseif ($this->db->field_exists('TanggalKembali', $this->table)) {
                    $return_date_column = 'TanggalKembali';
                }

                // For approved items, show status 1 (active) and status 0 (returned with return date)
                if ($return_date_column) {
                    $this->db->where("(peminjaman.Status = 1 OR peminjaman.Status = '1' OR (peminjaman.Status = 0 AND peminjaman.$return_date_column IS NOT NULL) OR (peminjaman.Status = '0' AND peminjaman.$return_date_column IS NOT NULL))");
                } else {
                    $this->db->where("(peminjaman.Status = 1 OR peminjaman.Status = '1')");
                }
            }

            // Order by the correct date column name (checking both possible names)
            if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
                $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC');
            } else {
                $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');
            }

            if ($limit) {
                $this->db->limit($limit);
            }

            return $this->db->get()->result();
        }
    }

    // Special function to get all loan transactions with equipment details including pending ones (for approve page)
    public function get_all_loan_transactions_with_details($status = null, $limit = false)
    {
        // Check if peminjaman_detail table exists
        if ($this->db->table_exists($this->detail_table)) {
            // If detail table exists, use the full join query
            // Check if the peminjam table has the expected columns, if not try common alternatives
            $peminjam_columns = $this->db->list_fields($this->borrower_table);
            $peminjam_columns = array_map('strtolower', $peminjam_columns); // Convert to lowercase for comparison

            if (in_array('alamat', $peminjam_columns) && in_array('no_telepon', $peminjam_columns)) {
                // Standard column names exist
                $borrower_selects = $this->_resolve_borrower_selects();
                $this->db->select('peminjaman.*,' . $borrower_selects . ', GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat_list, GROUP_CONCAT(peminjaman_detail.jumlah_pinjam SEPARATOR ", ") as jumlah_list', FALSE);
            } else {
                // Try to map common alternative column names
                $borrower_selects = $this->_resolve_borrower_selects();
                $select_fields = ['peminjaman.*', $borrower_selects, 'GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat_list', 'GROUP_CONCAT(peminjaman_detail.jumlah_pinjam SEPARATOR ", ") as jumlah_list'];

                if (in_array('alamat', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.alamat';
                } elseif (in_array('address', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.address as alamat';
                } elseif (in_array('alamat_peminjam', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.alamat_peminjam as alamat';
                }

                if (in_array('no_telepon', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_telepon';
                } elseif (in_array('telepon', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.telepon as no_telepon';
                } elseif (in_array('no_hp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_hp as no_telepon';
                } elseif (in_array('hp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.hp as no_telepon';
                } elseif (in_array('phone', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.phone as no_telepon';
                } elseif (in_array('no_telp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_telp as no_telepon';
                } elseif (in_array('telp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.telp as no_telepon';
                }

                $this->db->select(implode(', ', $select_fields));
            }

            $this->db->from($this->table);
            $fk = $this->_get_loan_fk_col();
            $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');
            $this->db->join($this->detail_table, $this->detail_table.'.PeminjamanID = '.$this->table.'.PeminjamanID', 'left');
            $this->db->join('alat', 'alat.alat_id = '.$this->detail_table.'.id_alat', 'left');

            if ($status !== null) {
                $this->db->where('peminjaman.Status', $status);
            } else {
                // For monitoring/overview purposes, include ALL items (pending, approved, and returned)
                // Don't filter anything - show complete picture for admin/petugas oversight
                // This allows petugas to see everything including pending approval items
            }

            $this->db->group_by('peminjaman.PeminjamanID');

            // Order by the correct date column name (checking both possible names)
            if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
                $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC');
            } else {
                $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');
            }

            if ($limit) {
                $this->db->limit($limit);
            }

            return $this->db->get()->result();
        } else {
            // If detail table doesn't exist, just return basic loan info with borrower names
            // Check if the peminjam table has the expected columns, if not try common alternatives
            $peminjam_columns = $this->db->list_fields($this->borrower_table);
            $peminjam_columns = array_map('strtolower', $peminjam_columns); // Convert to lowercase for comparison

            if (in_array('alamat', $peminjam_columns) && in_array('no_telepon', $peminjam_columns)) {
                // Standard column names exist
                $borrower_selects = $this->_resolve_borrower_selects();
                $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
            } else {
                // Try to map common alternative column names
                $borrower_selects = $this->_resolve_borrower_selects();
                $select_fields = ['peminjaman.*', $borrower_selects];

                if (in_array('alamat', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.alamat';
                } elseif (in_array('address', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.address as alamat';
                } elseif (in_array('alamat_peminjam', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.alamat_peminjam as alamat';
                }

                if (in_array('no_telepon', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_telepon';
                } elseif (in_array('telepon', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.telepon as no_telepon';
                } elseif (in_array('no_hp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_hp as no_telepon';
                } elseif (in_array('hp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.hp as no_telepon';
                } elseif (in_array('phone', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.phone as no_telepon';
                } elseif (in_array('no_telp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_telp as no_telepon';
                } elseif (in_array('telp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.telp as no_telepon';
                }

                $this->db->select(implode(', ', $select_fields));
            }

            $this->db->from($this->table);
            $fk = $this->_get_loan_fk_col();
            $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');

            if ($status !== null) {
                $this->db->where('peminjaman.Status', $status);
            } else {
                // For monitoring/overview purposes, include ALL items (pending, approved, and returned)
                // Don't filter anything - show complete picture for admin/petugas oversight
                // This allows petugas to see everything including pending approval items
            }

            // Order by the correct date column name (checking both possible names)
            if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
                $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC');
            } else {
                $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');
            }

            if ($limit) {
                $this->db->limit($limit);
            }

            return $this->db->get()->result();
        }


    }

    /**
     * Get active loan by borrower name
     */
    public function get_active_loans_by_borrower($nama_peminjam)
    {
        // Search for active loans (Status = 1) by borrower name
        // Check if the peminjam table has the expected columns, if not try common alternatives
        $peminjam_columns = $this->db->list_fields($this->borrower_table);
        $peminjam_columns = array_map('strtolower', $peminjam_columns); // Convert to lowercase for comparison

        if (in_array('alamat', $peminjam_columns) && in_array('no_telepon', $peminjam_columns)) {
            // Standard column names exist
            $borrower_selects = $this->_resolve_borrower_selects();
            $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
        } else {
            // Try to map common alternative column names
            $borrower_selects = $this->_resolve_borrower_selects();
            $select_fields = ['peminjaman.*', $borrower_selects];

            if (in_array('alamat', $peminjam_columns)) {
                $select_fields[] = 'peminjam.alamat';
            } elseif (in_array('address', $peminjam_columns)) {
                $select_fields[] = 'peminjam.address as alamat';
            } elseif (in_array('alamat_peminjam', $peminjam_columns)) {
                $select_fields[] = 'peminjam.alamat_peminjam as alamat';
            }

            if (in_array('no_telepon', $peminjam_columns)) {
                $select_fields[] = 'peminjam.no_telepon';
            } elseif (in_array('telepon', $peminjam_columns)) {
                $select_fields[] = 'peminjam.telepon as no_telepon';
            } elseif (in_array('no_hp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.no_hp as no_telepon';
            } elseif (in_array('hp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.hp as no_telepon';
            } elseif (in_array('phone', $peminjam_columns)) {
                $select_fields[] = 'peminjam.phone as no_telepon';
            } elseif (in_array('no_telp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.no_telp as no_telepon';
            } elseif (in_array('telp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.telp as no_telepon';
            }

            $this->db->select(implode(', ', $select_fields));
        }

        $this->db->from($this->table);
        $fk = $this->_get_loan_fk_col();
        $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');
        $like_sql = $this->_build_borrower_name_like_clause($nama_peminjam, 'peminjam');
        $sub_like = $this->_build_borrower_name_like_clause($nama_peminjam, null);
        $fk = $this->_get_loan_fk_col();
        $this->db->where("($like_sql OR peminjaman.".$fk." IN (
            SELECT " . $this->borrower_pk . " FROM " . $this->borrower_table . " WHERE (" . $sub_like . ")
        ))");
        // Active loans: either Status indicates active OR there is no return date recorded
        $active_conditions = [];
        $active_conditions[] = "peminjaman.Status = 'Dipinjam'";
        $active_conditions[] = "peminjaman.status = 'Dipinjam'";
        // Also accept textual approvals like 'Disetujui' or variations containing 'setujui'
        $active_conditions[] = "(LOWER(peminjaman.Status) LIKE '%setujui%' OR LOWER(peminjaman.status) LIKE '%setujui%')";
        $active_conditions[] = "peminjaman.Status = 1";
        $active_conditions[] = "peminjaman.status = 1";
        if ($this->db->field_exists('TanggalKembali', $this->table)) {
            $active_conditions[] = 'peminjaman.TanggalKembali IS NULL';
        }
        if ($this->db->field_exists('tanggal_kembali', $this->table)) {
            $active_conditions[] = 'peminjaman.tanggal_kembali IS NULL';
        }
        $this->db->where('(' . implode(' OR ', $active_conditions) . ')'); // Active loans
        // Order by the correct date column name (checking both possible names)
        if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
            $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC');
        } else {
            $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');
        }
        $query = $this->db->get();

        if ($query->num_rows() > 0) {
            return $query->row(); // Return the first active loan found (backwards compatible)
        }

        return null;
    }

    /**
     * Like get_active_loans_by_borrower but return all matching active loans as an array.
     * Useful when caller needs to know whether any active loans exist for that borrower.
     */
    public function get_active_loans_by_borrower_all($nama_peminjam)
    {
        // Build same query as get_active_loans_by_borrower but return result set
        $peminjam_columns = $this->db->list_fields($this->borrower_table);
        $peminjam_columns = array_map('strtolower', $peminjam_columns);

        $borrower_selects = $this->_resolve_borrower_selects();

        // If detail table exists, include aggregated alat name and jumlah lists so views can show them
        if ($this->db->table_exists($this->detail_table)) {
            $this->db->select('peminjaman.*,' . $borrower_selects . ', GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat_list, GROUP_CONCAT(peminjaman_detail.jumlah_pinjam SEPARATOR ", ") as jumlah_list', FALSE);
        } else {
            // Build selects mapping borrower fields and common alternatives
            if (in_array('alamat', $peminjam_columns) && in_array('no_telepon', $peminjam_columns)) {
                $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
            } else {
                $select_fields = ['peminjaman.*', $borrower_selects];
                if (in_array('alamat', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.alamat';
                } elseif (in_array('address', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.address as alamat';
                } elseif (in_array('alamat_peminjam', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.alamat_peminjam as alamat';
                }
                if (in_array('no_telepon', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_telepon';
                } elseif (in_array('telepon', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.telepon as no_telepon';
                } elseif (in_array('no_hp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_hp as no_telepon';
                } elseif (in_array('hp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.hp as no_telepon';
                } elseif (in_array('phone', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.phone as no_telepon';
                } elseif (in_array('no_telp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.no_telp as no_telepon';
                } elseif (in_array('telp', $peminjam_columns)) {
                    $select_fields[] = 'peminjam.telp as no_telepon';
                }
                $this->db->select(implode(', ', $select_fields));
            }
        }

        $this->db->from($this->table);
        $fk = $this->_get_loan_fk_col();
        $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');

        // If detail table exists, join it and the alat table to produce aggregated lists
        if ($this->db->table_exists($this->detail_table)) {
            $this->db->join($this->detail_table, $this->detail_table.'.PeminjamanID = '.$this->table.'.PeminjamanID', 'left');
            $this->db->join('alat', 'alat.alat_id = '.$this->detail_table.'.id_alat', 'left');
        }

        $like_sql = $this->_build_borrower_name_like_clause($nama_peminjam, 'peminjam');
        $sub_like = $this->_build_borrower_name_like_clause($nama_peminjam, null);
        $fk = $this->_get_loan_fk_col();
        $this->db->where("($like_sql OR peminjaman.".$fk." IN (
            SELECT " . $this->borrower_pk . " FROM " . $this->borrower_table . " WHERE (" . $sub_like . ")
        ))");

        // Only show approved loans (exclude pending approval items)
        $approval_conditions = [];
        if ($this->db->field_exists('approval_status', $this->table)) {
            $approval_conditions[] = "peminjaman.approval_status = 1";
        }
        if ($this->db->field_exists('approvalStatus', $this->table)) {
            $approval_conditions[] = "peminjaman.approvalStatus = 1";
        }
        if (!empty($approval_conditions)) {
            $this->db->where('(' . implode(' OR ', $approval_conditions) . ')');
        }

        // Active loans: textual 'Dipinjam', numeric 1 or no return date
        $active_conditions = [];
        $active_conditions[] = "peminjaman.Status = 'Dipinjam'";
        $active_conditions[] = "peminjaman.status = 'Dipinjam'";
        $active_conditions[] = "(LOWER(peminjaman.Status) LIKE '%setujui%' OR LOWER(peminjaman.status) LIKE '%setujui%')";
        $active_conditions[] = "peminjaman.Status = 1";
        $active_conditions[] = "peminjaman.status = 1";
        if ($this->db->field_exists('TanggalKembali', $this->table)) {
            $active_conditions[] = 'peminjaman.TanggalKembali IS NULL';
        }
        if ($this->db->field_exists('tanggal_kembali', $this->table)) {
            $active_conditions[] = 'peminjaman.tanggal_kembali IS NULL';
        }
        $this->db->where('(' . implode(' OR ', $active_conditions) . ')');

        // If we joined details, group so GROUP_CONCAT works
        if ($this->db->table_exists($this->detail_table)) {
            $this->db->group_by('peminjaman.PeminjamanID');
        }

        if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
            $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC');
        } else {
            $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');
        }

        $query = $this->db->get();
        if ($query->num_rows() > 0) {
            return $query->result();
        }
        return [];
    }

    /**
     * Find active loans for a logged-in user by their `user.id_user`.
     * This helps when borrower info is linked via `siswa.id_user` or when
     * `peminjaman` stores `user_id` directly.
     */
    public function get_active_loans_by_user($id_user)
    {
        $id_user = (int)$id_user;
        if ($id_user <= 0) return [];

        $peminjam_columns = $this->db->list_fields($this->borrower_table);
        $peminjam_columns = array_map('strtolower', $peminjam_columns);
        $borrower_selects = $this->_resolve_borrower_selects();

        if ($this->db->table_exists($this->detail_table)) {
            $this->db->select('peminjaman.*,' . $borrower_selects . ', GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat_list, GROUP_CONCAT(peminjaman_detail.jumlah_pinjam SEPARATOR ", ") as jumlah_list', FALSE);
        } else {
            $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
        }

        $this->db->from($this->table);
        $fk = $this->_get_loan_fk_col();
        $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');
        if ($this->db->table_exists($this->detail_table)) {
            $this->db->join($this->detail_table, $this->detail_table.'.PeminjamanID = '.$this->table.'.PeminjamanID', 'left');
            $this->db->join('alat', 'alat.alat_id = '.$this->detail_table.'.id_alat', 'left');
        }

        // Try to match by peminjam table's id_user if it exists
        $conds = [];
        if (in_array('id_user', $peminjam_columns)) {
            $conds[] = 'peminjam.id_user = ' . $this->db->escape($id_user);
        }
        if (in_array('user_id', $peminjam_columns)) {
            $conds[] = 'peminjam.user_id = ' . $this->db->escape($id_user);
        }
        // Also check peminjaman for direct user columns
        if ($this->db->field_exists('id_user', $this->table)) $conds[] = 'peminjaman.id_user = ' . $this->db->escape($id_user);
        if ($this->db->field_exists('user_id', $this->table)) $conds[] = 'peminjaman.user_id = ' . $this->db->escape($id_user);

        if (!empty($conds)) {
            $this->db->where('(' . implode(' OR ', $conds) . ')');
        } else {
            // fallback to no results
            return [];
        }

        // Only show approved + active loans
        $approval_conditions = [];
        if ($this->db->field_exists('approval_status', $this->table)) $approval_conditions[] = "peminjaman.approval_status = 1";
        if ($this->db->field_exists('approvalStatus', $this->table)) $approval_conditions[] = "peminjaman.approvalStatus = 1";
        if (!empty($approval_conditions)) $this->db->where('(' . implode(' OR ', $approval_conditions) . ')');

        $active_conditions = [];
        $active_conditions[] = "peminjaman.Status = 'Dipinjam'";
        $active_conditions[] = "peminjaman.status = 'Dipinjam'";
        $active_conditions[] = "peminjaman.Status = 1";
        $active_conditions[] = "peminjaman.status = 1";
        if ($this->db->field_exists('TanggalKembali', $this->table)) $active_conditions[] = 'peminjaman.TanggalKembali IS NULL';
        if ($this->db->field_exists('tanggal_kembali', $this->table)) $active_conditions[] = 'peminjaman.tanggal_kembali IS NULL';
        $this->db->where('(' . implode(' OR ', $active_conditions) . ')');

        if ($this->db->table_exists($this->detail_table)) $this->db->group_by('peminjaman.PeminjamanID');
        if ($this->db->field_exists('tanggal_pinjam', $this->table)) $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC'); else $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');

        $q = $this->db->get();
        if ($q->num_rows() > 0) return $q->result();
        return [];
    }

    /**
     * Return loans that are approved ('disetujui') and not yet returned.
     * If $user_id provided, limit to loans belonging to that user (via siswa.id_user or peminjaman.user_id).
     */
    public function get_approved_unreturned_loans_by_user($user_id = null)
    {
        // Build selects similar to other methods
        $peminjam_columns = $this->db->list_fields($this->borrower_table);
        $peminjam_columns = array_map('strtolower', $peminjam_columns);
        $borrower_selects = $this->_resolve_borrower_selects();

        if ($this->db->table_exists($this->detail_table)) {
            $this->db->select('peminjaman.*,' . $borrower_selects . ', GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat_list, GROUP_CONCAT(peminjaman_detail.jumlah_pinjam SEPARATOR ", ") as jumlah_list', FALSE);
        } else {
            $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
        }

        $this->db->from($this->table);
        $fk = $this->_get_loan_fk_col();
        $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'inner'); // Use inner join to ensure relationship
        if ($this->db->table_exists($this->detail_table)) {
            $this->db->join($this->detail_table, $this->detail_table.'.PeminjamanID = '.$this->table.'.PeminjamanID', 'left');
            $this->db->join('alat', 'alat.alat_id = '.$this->detail_table.'.id_alat', 'left');
        }

        // If user_id provided, match via siswa.id_user (which connects to user table)
        if (!empty($user_id) && is_numeric($user_id) && (int)$user_id > 0) {
            // Explicitly match user through siswa.id_user
            $this->db->where('peminjam.id_user', (int)$user_id);
        }

        // Approved condition: approval_status = 1 (use whichever approval column exists)
        $approval_conditions = [];
        if ($this->db->field_exists('approval_status', $this->table)) $approval_conditions[] = "peminjaman.approval_status = 1";
        if ($this->db->field_exists('approvalStatus', $this->table)) $approval_conditions[] = "peminjaman.approvalStatus = 1";
        if (!empty($approval_conditions)) $this->db->where('(' . implode(' OR ', $approval_conditions) . ')');

        // Determine return timestamp column if present
        $return_ts_col = null;
        if ($this->db->field_exists('tanggal_pengembalian_real', $this->table)) $return_ts_col = 'tanggal_pengembalian_real';
        elseif ($this->db->field_exists('TanggalPengembalianReal', $this->table)) $return_ts_col = 'TanggalPengembalianReal';

        // Active/unreturned loans: different schemas use different conventions for `status`.
        // Accept either convention (status = 1 meaning borrowed OR status = 0 meaning borrowed)
        // but ensure we exclude rows that already have a real return timestamp when that column exists.
        $status_conditions = [];
        $status_conditions[] = "peminjaman.status = 1";
        $status_conditions[] = "peminjaman.status = 0";
        $this->db->where('(' . implode(' OR ', $status_conditions) . ')');
        if ($return_ts_col) {
            $this->db->where('peminjaman.' . $return_ts_col . ' IS NULL');
        }

        // Group/order
        if ($this->db->table_exists($this->detail_table)) $this->db->group_by('peminjaman.PeminjamanID');
        if ($this->db->field_exists('tanggal_pinjam', $this->table)) $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC'); else $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');

        $q = $this->db->get();
        if ($q->num_rows() > 0) return $q->result();
        return [];
    }

    /**
     * Get returned loans by borrower name
     */
    public function get_returned_loans_by_borrower($nama_peminjam)
    {
        // Search for returned loans (Status = 0 or TanggalKembali is not null) by borrower name
        // Check if the peminjam table has the expected columns, if not try common alternatives
        $peminjam_columns = $this->db->list_fields($this->borrower_table);
        $peminjam_columns = array_map('strtolower', $peminjam_columns); // Convert to lowercase for comparison

        if (in_array('alamat', $peminjam_columns) && in_array('no_telepon', $peminjam_columns)) {
            // Standard column names exist
            $borrower_selects = $this->_resolve_borrower_selects();
            $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
        } else {
            // Try to map common alternative column names
            $borrower_selects = $this->_resolve_borrower_selects();
            $select_fields = ['peminjaman.*', $borrower_selects];

            if (in_array('alamat', $peminjam_columns)) {
                $select_fields[] = 'peminjam.alamat';
            } elseif (in_array('address', $peminjam_columns)) {
                $select_fields[] = 'peminjam.address as alamat';
            } elseif (in_array('alamat_peminjam', $peminjam_columns)) {
                $select_fields[] = 'peminjam.alamat_peminjam as alamat';
            }

            if (in_array('no_telepon', $peminjam_columns)) {
                $select_fields[] = 'peminjam.no_telepon';
            } elseif (in_array('telepon', $peminjam_columns)) {
                $select_fields[] = 'peminjam.telepon as no_telepon';
            } elseif (in_array('no_hp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.no_hp as no_telepon';
            } elseif (in_array('hp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.hp as no_telepon';
            } elseif (in_array('phone', $peminjam_columns)) {
                $select_fields[] = 'peminjam.phone as no_telepon';
            } elseif (in_array('no_telp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.no_telp as no_telepon';
            } elseif (in_array('telp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.telp as no_telepon';
            }

            $this->db->select(implode(', ', $select_fields));
        }

        $this->db->from($this->table);
        $fk = $this->_get_loan_fk_col();
        $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');
        $like_sql = $this->_build_borrower_name_like_clause($nama_peminjam, 'peminjam');
        $sub_like = $this->_build_borrower_name_like_clause($nama_peminjam, null);
        $fk = $this->_get_loan_fk_col();
        $this->db->where("($like_sql OR peminjaman.".$fk." IN (
            SELECT " . $this->borrower_pk . " FROM " . $this->borrower_table . " WHERE (" . $sub_like . ")
        ))");

        // Check for returned loans - either numeric Status = 0, textual status indicating returned, or TanggalKembali is not null
        $where_conditions = [];

        // Numeric zero statuses (0) - include both column name variants
        $where_conditions[] = "(peminjaman.Status = '0' OR peminjaman.status = '0')";
        $where_conditions[] = "(peminjaman.Status = 0 OR peminjaman.status = 0)";

        // Textual status values that indicate returned (various possible strings)
        $where_conditions[] = "(peminjaman.Status = 'Dikembalikan' OR peminjaman.status = 'Dikembalikan')";
        $where_conditions[] = "(peminjaman.Status = 'Kembali' OR peminjaman.status = 'Kembali')";
        $where_conditions[] = "(LOWER(peminjaman.Status) LIKE '%kembali%' OR LOWER(peminjaman.status) LIKE '%kembali%')";

        // Check TanggalKembali conditions if the columns exist
        if ($this->db->field_exists('TanggalKembali', $this->table)) {
            $where_conditions[] = 'peminjaman.TanggalKembali IS NOT NULL';
        }
        if ($this->db->field_exists('tanggal_kembali', $this->table)) {
            $where_conditions[] = 'peminjaman.tanggal_kembali IS NOT NULL';
        }

        $where_clause = '(' . implode(' OR ', $where_conditions) . ')';
        $this->db->where($where_clause);

        // Order by the correct date column name (checking both possible names)
        if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
            $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC');
        } else {
            $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');
        }

        $query = $this->db->get();

        if ($query->num_rows() > 0) {
            return $query->result(); // Return all returned loans found
        }

        return null;
    }

    /**
     * Get pending (not yet approved) loans by borrower name
     */
    public function get_pending_loans_by_borrower($nama_peminjam)
    {
        // Search for pending loans (typically these would have status indicating not yet approved) by borrower name
        // Check if the peminjam table has the expected columns, if not try common alternatives
        $peminjam_columns = $this->db->list_fields($this->borrower_table);
        $peminjam_columns = array_map('strtolower', $peminjam_columns); // Convert to lowercase for comparison

        if (in_array('alamat', $peminjam_columns) && in_array('no_telepon', $peminjam_columns)) {
            // Standard column names exist
            $borrower_selects = $this->_resolve_borrower_selects();
            $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
        } else {
            // Try to map common alternative column names
            $borrower_selects = $this->_resolve_borrower_selects();
            $select_fields = ['peminjaman.*', $borrower_selects];

            if (in_array('alamat', $peminjam_columns)) {
                $select_fields[] = 'peminjam.alamat';
            } elseif (in_array('address', $peminjam_columns)) {
                $select_fields[] = 'peminjam.address as alamat';
            } elseif (in_array('alamat_peminjam', $peminjam_columns)) {
                $select_fields[] = 'peminjam.alamat_peminjam as alamat';
            }

            if (in_array('no_telepon', $peminjam_columns)) {
                $select_fields[] = 'peminjam.no_telepon';
            } elseif (in_array('telepon', $peminjam_columns)) {
                $select_fields[] = 'peminjam.telepon as no_telepon';
            } elseif (in_array('no_hp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.no_hp as no_telepon';
            } elseif (in_array('hp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.hp as no_telepon';
            } elseif (in_array('phone', $peminjam_columns)) {
                $select_fields[] = 'peminjam.phone as no_telepon';
            } elseif (in_array('no_telp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.no_telp as no_telepon';
            } elseif (in_array('telp', $peminjam_columns)) {
                $select_fields[] = 'peminjam.telp as no_telepon';
            }

            $this->db->select(implode(', ', $select_fields));
        }

        $this->db->from($this->table);
        $fk = $this->_get_loan_fk_col();
        $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');
        $like_sql = $this->_build_borrower_name_like_clause($nama_peminjam, 'peminjam');
        $sub_like = $this->_build_borrower_name_like_clause($nama_peminjam, null);
        $fk = $this->_get_loan_fk_col();
        $this->db->where("($like_sql OR peminjaman.".$fk." IN (
            SELECT " . $this->borrower_pk . " FROM " . $this->borrower_table . " WHERE (" . $sub_like . ")
        ))");

        // In the original system, status 0 typically meant 'pending approval'
        // So we'll check for records with status '0' that might represent pending loans
        // In the current system, status '0' means 'returned', but in the original numeric system
        // status 0 meant 'pending', so we'll check for loans that have status '0' but might not have been processed yet
        $pending_conditions = [];

        // Check for loans with status '0' that might be pending (not yet processed for approval)
        // This assumes that in the transition from numeric to text system, some records might still
        // have status '0' but not yet be marked as returned (tanggal_kembali still NULL)
        $pending_conditions[] = "(peminjaman.status = '0' AND peminjaman.tanggal_kembali IS NULL AND peminjaman.tanggal_pinjam IS NOT NULL)";

        // Alternative approach: check for loans that are not yet marked as 'Dipinjam' but also not as '0'
        // This could indicate loans that are pending approval
        $pending_conditions[] = "(peminjaman.status != 'Dipinjam' AND peminjaman.status != '0' AND peminjaman.tanggal_kembali IS NULL)";

        // Check for common pending status values if they exist
        $pending_conditions[] = "peminjaman.status = 'Pending'";
        $pending_conditions[] = "peminjaman.status = 'pending'";
        $pending_conditions[] = "peminjaman.status = 'Belum Disetujui'";
        $pending_conditions[] = "peminjaman.status = 'belum_disetujui'";
        $pending_conditions[] = "peminjaman.status = ''";  // Empty status might indicate pending

        $this->db->where('(' . implode(' OR ', $pending_conditions) . ')');

        // Order by the correct date column name (checking both possible names)
        if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
            $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC');
        } else {
            $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');
        }

        $query = $this->db->get();

        if ($query->num_rows() > 0) {
            return $query->result(); // Return all pending loans found
        }

        return [];
    }

    /**
     * Get only loans that have an explicit return request / pending approval
     * This is used by the `menyetujui` page so petugas sees only items peminjam requested to return.
     */
    public function get_pending_return_requests_all($limit = false)
    {
        // Similar select to other methods: include borrower selects and aggregated alat lists when possible
        $peminjam_columns = $this->db->list_fields($this->borrower_table);
        $peminjam_columns = array_map('strtolower', $peminjam_columns);
        $borrower_selects = $this->_resolve_borrower_selects();

        if ($this->db->table_exists($this->detail_table)) {
            $this->db->select('peminjaman.*,' . $borrower_selects . ', GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat_list, GROUP_CONCAT(peminjaman_detail.jumlah_pinjam SEPARATOR ", ") as jumlah_list', FALSE);
        } else {
            $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
        }

        $this->db->from($this->table);
        $fk = $this->_get_loan_fk_col();
        $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');
        if ($this->db->table_exists($this->detail_table)) {
            $this->db->join($this->detail_table, $this->detail_table.'.PeminjamanID = '.$this->table.'.PeminjamanID', 'left');
            $this->db->join('alat', 'alat.alat_id = '.$this->detail_table.'.id_alat', 'left');
        }

        // Pending if textual status indicates 'Menunggu' OR a dedicated return_request flag is set
        // OR approval_status is 0 (pending)
        $pending_conds = [];

        // Check for textual 'Menunggu' status in various possible columns
        if ($this->db->field_exists('status_text', $this->table)) {
            $pending_conds[] = "LOWER(peminjaman.status_text) LIKE '%menunggu%'";
        }
        if ($this->db->field_exists('StatusText', $this->table)) {
            $pending_conds[] = "LOWER(peminjaman.StatusText) LIKE '%menunggu%'";
        }
        if ($this->db->field_exists('status', $this->table)) {
            $pending_conds[] = "LOWER(peminjaman.status) LIKE '%menunggu%'";
        }
        if ($this->db->field_exists('Status', $this->table)) {
            $pending_conds[] = "LOWER(peminjaman.Status) LIKE '%menunggu%'";
        }

        // Check for return_request flag if column exists
        if ($this->db->field_exists('return_request', $this->table)) {
            $pending_conds[] = "peminjaman.return_request = 1";
        }

        // Check for approval_status = 0 (pending approval)
        if ($this->db->field_exists('approval_status', $this->table)) {
            $pending_conds[] = "peminjaman.approval_status = 0";
        }

        if (!empty($pending_conds)) {
            $this->db->where('(' . implode(' OR ', $pending_conds) . ')');
        } else {
            // As ultimate fallback, look for textual 'menunggu' in any common status columns
            $this->db->where("(LOWER(peminjaman.Status) LIKE '%menunggu%' OR LOWER(peminjaman.status) LIKE '%menunggu%')");
        }

        $this->db->group_by('peminjaman.PeminjamanID');
        // Order by newest first
        if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
            $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC');
        } else {
            $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');
        }

        if ($limit) $this->db->limit($limit);

        return $this->db->get()->result();
    }

    /**
     * Get all loans that are approved ('disetujui') and not yet returned.
     * This method returns loans with status = 'disetujui' or approval_status = 1
     * and where return date columns are NULL (meaning not yet returned).
     */
    public function get_approved_unreturned_loans()
    {
        // Build selects similar to other methods
        $peminjam_columns = $this->db->list_fields($this->borrower_table);
        $peminjam_columns = array_map('strtolower', $peminjam_columns);
        $borrower_selects = $this->_resolve_borrower_selects();

        if ($this->db->table_exists($this->detail_table)) {
            $this->db->select('peminjaman.*,' . $borrower_selects . ', GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat_list, GROUP_CONCAT(peminjaman_detail.jumlah_pinjam SEPARATOR ", ") as jumlah_list', FALSE);
        } else {
            $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
        }

        $this->db->from($this->table);
        $fk = $this->_get_loan_fk_col();
        $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');
        if ($this->db->table_exists($this->detail_table)) {
            $this->db->join($this->detail_table, $this->detail_table.'.PeminjamanID = '.$this->table.'.PeminjamanID', 'left');
            $this->db->join('alat', 'alat.alat_id = '.$this->detail_table.'.id_alat', 'left');
        }

        // Approved condition: approval_status = 1
        if ($this->db->field_exists('approval_status', $this->table)) {
            $this->db->where('peminjaman.approval_status = 1', NULL, FALSE);
        }

        // Not returned: tanggal_pengembalian_real IS NULL
        if ($this->db->field_exists('tanggal_pengembalian_real', $this->table)) {
            $this->db->where('peminjaman.tanggal_pengembalian_real IS NULL', NULL, FALSE);
        }

        // Group if using detail table
        if ($this->db->table_exists($this->detail_table)) {
            $this->db->group_by('peminjaman.PeminjamanID');
        }

        // Order by date
        if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
            $this->db->order_by('peminjaman.tanggal_pinjam', 'DESC');
        } else {
            $this->db->order_by('peminjaman.TanggalPinjam', 'DESC');
        }

        $q = $this->db->get();
        if ($q->num_rows() > 0) return $q->result();
        return [];
    }

    /**
     * Get loans that are approved (approval_status = 1) and currently borrowed (status = 1)
     * Used specifically for the pengajuan_pengembalian page to show only eligible loans
     */
    public function get_approved_and_borrowed_loans_by_borrower($nama_peminjam)
    {
        $peminjam_columns = $this->db->list_fields($this->borrower_table);
        $peminjam_columns = array_map('strtolower', $peminjam_columns);
        $borrower_selects = $this->_resolve_borrower_selects();

        if ($this->db->table_exists($this->detail_table)) {
            $this->db->select('peminjaman.*,' . $borrower_selects . ', GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat_list, GROUP_CONCAT(peminjaman_detail.jumlah_pinjam SEPARATOR ", ") as jumlah_list', FALSE);
        } else {
            $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
        }

        $this->db->from($this->table);
        $fk = $this->_get_loan_fk_col();
        $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');

        if ($this->db->table_exists($this->detail_table)) {
            $this->db->join($this->detail_table, $this->detail_table.'.PeminjamanID = '.$this->table.'.PeminjamanID', 'left');
            $this->db->join('alat', 'alat.alat_id = '.$this->detail_table.'.id_alat', 'left');
        }

        // Match borrower name
        $like_sql = $this->_build_borrower_name_like_clause($nama_peminjam, 'peminjam');
        $sub_like = $this->_build_borrower_name_like_clause($nama_peminjam, null);
        $this->db->where("($like_sql OR peminjaman.".$fk." IN (
            SELECT " . $this->borrower_pk . " FROM " . $this->borrower_table . " WHERE (" . $sub_like . ")
        ))");

        // Only approved loans (approval_status = 1)
        $approval_conditions = [];
        if ($this->db->field_exists('approval_status', $this->table)) {
            $approval_conditions[] = "peminjaman.approval_status = 1";
        }
        if ($this->db->field_exists('approvalStatus', $this->table)) {
            $approval_conditions[] = "peminjaman.approvalStatus = 1";
        }
        if (!empty($approval_conditions)) {
            $this->db->where('(' . implode(' OR ', $approval_conditions) . ')');
        }

        // Only borrowed status (status = 1)
        $status_conditions = [];
        $status_conditions[] = "peminjaman.status = 1";
        $status_conditions[] = "peminjaman.Status = 1";
        $status_conditions[] = "peminjaman.status = '1'";
        $status_conditions[] = "peminjaman.Status = '1'";
        $status_conditions[] = "LOWER(peminjaman.status) = 'dipinjam'";
        $status_conditions[] = "LOWER(peminjaman.Status) = 'dipinjam'";
        $this->db->where('(' . implode(' OR ', $status_conditions) . ')');

        // Group if using detail table
        if ($this->db->table_exists($this->detail_table)) {
            $this->db->group_by('peminjaman.PeminjamanID');
        }

        // Order by date
        if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
            $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC');
        } else {
            $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');
        }

        $query = $this->db->get();
        if ($query->num_rows() > 0) {
            return $query->result();
        }
        return [];
    }

    /**
     * Get loans that are approved (approval_status = 1) and currently borrowed (status = 1)
     * by user ID
     */
    public function get_approved_and_borrowed_loans_by_user($id_user)
    {
        $id_user = (int)$id_user;
        if ($id_user <= 0) return [];

        $peminjam_columns = $this->db->list_fields($this->borrower_table);
        $peminjam_columns = array_map('strtolower', $peminjam_columns);
        $borrower_selects = $this->_resolve_borrower_selects();

        if ($this->db->table_exists($this->detail_table)) {
            $this->db->select('peminjaman.*,' . $borrower_selects . ', GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat_list, GROUP_CONCAT(peminjaman_detail.jumlah_pinjam SEPARATOR ", ") as jumlah_list', FALSE);
        } else {
            $this->db->select('peminjaman.*,' . $borrower_selects, FALSE);
        }

        $this->db->from($this->table);
        $fk = $this->_get_loan_fk_col();
        $this->db->join($this->borrower_table.' as peminjam', 'peminjam.'.$this->borrower_pk.' = '.$this->table.'.'.$fk, 'left');

        if ($this->db->table_exists($this->detail_table)) {
            $this->db->join($this->detail_table, $this->detail_table.'.PeminjamanID = '.$this->table.'.PeminjamanID', 'left');
            $this->db->join('alat', 'alat.alat_id = '.$this->detail_table.'.id_alat', 'left');
        }

        // Match by user ID
        $conds = [];
        if (in_array('id_user', $peminjam_columns)) {
            $conds[] = 'peminjam.id_user = ' . $this->db->escape($id_user);
        }
        if (in_array('user_id', $peminjam_columns)) {
            $conds[] = 'peminjam.user_id = ' . $this->db->escape($id_user);
        }
        if ($this->db->field_exists('id_user', $this->table)) $conds[] = 'peminjaman.id_user = ' . $this->db->escape($id_user);
        if ($this->db->field_exists('user_id', $this->table)) $conds[] = 'peminjaman.user_id = ' . $this->db->escape($id_user);

        if (!empty($conds)) {
            $this->db->where('(' . implode(' OR ', $conds) . ')');
        } else {
            return [];
        }

        // Only approved loans (approval_status = 1)
        $approval_conditions = [];
        if ($this->db->field_exists('approval_status', $this->table)) {
            $approval_conditions[] = "peminjaman.approval_status = 1";
        }
        if ($this->db->field_exists('approvalStatus', $this->table)) {
            $approval_conditions[] = "peminjaman.approvalStatus = 1";
        }
        if (!empty($approval_conditions)) {
            $this->db->where('(' . implode(' OR ', $approval_conditions) . ')');
        }

        // Only borrowed status (status = 1)
        $status_conditions = [];
        $status_conditions[] = "peminjaman.status = 1";
        $status_conditions[] = "peminjaman.Status = 1";
        $status_conditions[] = "peminjaman.status = '1'";
        $status_conditions[] = "peminjaman.Status = '1'";
        $status_conditions[] = "LOWER(peminjaman.status) = 'dipinjam'";
        $status_conditions[] = "LOWER(peminjaman.Status) = 'dipinjam'";
        $this->db->where('(' . implode(' OR ', $status_conditions) . ')');

        // Group if using detail table
        if ($this->db->table_exists($this->detail_table)) {
            $this->db->group_by('peminjaman.PeminjamanID');
        }

        // Order by date
        if ($this->db->field_exists('tanggal_pinjam', $this->table)) {
            $this->db->order_by($this->table.'.tanggal_pinjam', 'DESC');
        } else {
            $this->db->order_by($this->table.'.TanggalPinjam', 'DESC');
        }

        $query = $this->db->get();
        if ($query->num_rows() > 0) {
            return $query->result();
        }
        return [];
    }
}