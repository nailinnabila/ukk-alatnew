<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pengembalian extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Peminjaman_model');
        $this->load->model('Pengembalian_model');
        $this->load->model('Alat_model');
        $this->load->library('session');
        $this->load->helper(['url','form']);

        // Check if user is logged in and has admin, petugas, or peminjam level
        $allowed_levels = ['admin', 'petugas', 'peminjam'];
        $user_level = $this->session->userdata('level');

        if (!$this->session->userdata('logged_in') || !in_array($user_level, $allowed_levels)) {
            $this->session->set_flashdata('error', 'Akses ditolak: hanya admin, petugas, atau peminjam.');
            // Redirect peminjam to alat page, others to auth
            if ($user_level === 'peminjam') {
                redirect('alat');
            } else {
                redirect('auth');
            }
            return;
        }
    }

    /**
     * Ensure a numeric `status` column exists on `peminjaman` table.
     * 0 = belum dikembalikan (dipinjam), 1 = sudah dikembalikan
     */
    private function ensure_status_column_exists()
    {
        $this->load->database();
        if (!$this->db->field_exists('status', 'peminjaman')) {
            // Try to add a tinyint status column with default 0
            try {
                $this->db->query("ALTER TABLE `peminjaman` ADD `status` TINYINT(1) NOT NULL DEFAULT 0 AFTER `denda`");
            } catch (Exception $e) {
                // ignore errors; if alter fails, subsequent updates will try best-effort
            }
        }
    }

    public function index()
    {
        $data['title'] = 'Pengembalian Alat';

        // Check if form was submitted (accept POST or GET)
        $nama_peminjam = $this->input->post('nama_peminjam');
        if (empty($nama_peminjam)) {
            $nama_peminjam = $this->input->get('nama_peminjam');
        }

        // If logged in as peminjam and no search term provided, default to the logged-in user's name
        $user_level = $this->session->userdata('level');
        if (empty($nama_peminjam) && $user_level === 'peminjam') {
            $nama_peminjam = $this->session->userdata('nama') ?? null;
        }
        if ($nama_peminjam) {
            // Check for pending (not yet approved) loans first
            $this->load->model('Peminjaman_model');
            $pending_loans = $this->Peminjaman_model->get_pending_loans_by_borrower($nama_peminjam);

            if (!empty($pending_loans)) {
                $this->session->set_flashdata('info', 'Semua peminjaman untuk ' . $nama_peminjam . ' belum disetujui.');
                $data['peminjaman'] = null;
                $data['details'] = null;
                $data['borrowed_items'] = [];
            } else {
                $active_list = $this->Peminjaman_model->get_active_loans_by_borrower_all($nama_peminjam);

                if (!empty($active_list)) {
                  if (is_array($active_list) && count($active_list) === 1) {
                        $firstLoan = $active_list[0];
                        $this->session->set_userdata('current_loan_id', (int)$firstLoan->PeminjamanID);
                        redirect('pengembalian/kembalikan');
                        return;
                    }
                   $borrowed_items = [];
                    foreach ($active_list as $loan) {
                        $details = $this->Peminjaman_model->get_details($loan->PeminjamanID);
                        foreach ($details as $d) {
                            $borrowed_items[] = (object)[
                                'PeminjamanID' => $loan->PeminjamanID,
                                'NamaPeminjam' => isset($loan->NamaPeminjam) ? $loan->NamaPeminjam : (isset($loan->nama_peminjam) ? $loan->nama_peminjam : 'Umum'),
                                'nama_alat' => isset($d->nama_alat) ? $d->nama_alat : (isset($d->NamaAlat) ? $d->NamaAlat : '-'),
                                'jumlah_pinjam' => isset($d->jumlah_pinjam) ? $d->jumlah_pinjam : (isset($d->jumlah) ? $d->jumlah : 0),
                                'TanggalPinjam' => isset($loan->TanggalPinjam) ? $loan->TanggalPinjam : (isset($loan->tanggal_pinjam) ? $loan->tanggal_pinjam : null)
                            ];
                        }
                    }

                    $data['borrowed_items'] = $borrowed_items;
                    $data['peminjaman'] = $active_list[0];
                    $data['details'] = $this->Peminjaman_model->get_details($active_list[0]->PeminjamanID);
                } else {
                    $returned_loans = $this->Peminjaman_model->get_returned_loans_by_borrower($nama_peminjam);

                     if (is_array($returned_loans) && count($returned_loans) === 1) {
                        $only = $returned_loans[0];
                        redirect('pengembalian/kembalikan/' . (int)$only->PeminjamanID);
                        return;
                    }

                    if (!empty($returned_loans)) {
                         } else {
                        $this->session->set_flashdata('error', 'Tidak ditemukan peminjaman aktif untuk nama tersebut.');
                    }
                    $data['peminjaman'] = null;
                    $data['details'] = null;
                    $data['borrowed_items'] = [];
                }
            }

            // Even when searching, still provide returned and active items for the general view
            // Show only approved items (exclude pending) so data appears correctly in all menus
            $data['returned'] = $this->Peminjaman_model->get_loan_transactions_with_details(0, false); // Approved items with status 0 (returned)
            $data['active'] = $this->Peminjaman_model->get_loan_transactions_with_details(1, false); // Approved items with status 1 (active)
            // also provide the complete list (only approved items) so view can show all peminjaman
            $data['all'] = $this->Peminjaman_model->get_loan_transactions_with_details(null, false); // Only approved items
        } else {
            $data['peminjaman'] = null;
            $data['details'] = null;

            // Get returned items (Status = 0) for the view - only approved items
            $data['returned'] = $this->Peminjaman_model->get_loan_transactions_with_details(0, false);

            // Get active items (Status = 1) for the view - only approved items
            $data['active'] = $this->Peminjaman_model->get_loan_transactions_with_details(1, false);
            // provide complete list as well - only approved items
            $data['all'] = $this->Peminjaman_model->get_loan_transactions_with_details(null, false);
        }

        // Fallback: if the above queries returned nothing (possible schema mismatch),
        // provide approved-only peminjaman rows so view can still show data without exposing pending items.
        $this->load->database();
        $this->load->model('Peminjaman_model');
        $data['fallback_all'] = $this->Peminjaman_model->get_loan_transactions_with_details(null, false);

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('pengembalian/index', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Mark a peminjaman as returned (quick action for peminjam role)
     */
    public function mark_returned($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) {
            $this->session->set_flashdata('error', 'ID tidak valid');
            redirect('pengembalian');
            return;
        }

        $this->load->model('Peminjaman_model');
        $this->load->model('Alat_model');

        // Ensure numeric `status` column exists so we can write 0/1
        $this->ensure_status_column_exists();

        $header = $this->Peminjaman_model->getById($id);
        if (!$header) {
            show_404();
            return;
        }

        // If logged in as peminjam, ensure this belongs to them (best-effort by matching name)
        if ($this->session->userdata('level') === 'peminjam') {
            $sess_name = $this->session->userdata('nama') ?? '';
            $loan_name = isset($header->NamaPeminjam) ? $header->NamaPeminjam : (isset($header->nama_peminjam) ? $header->nama_peminjam : '');
            if ($sess_name && $loan_name && strcasecmp(trim($sess_name), trim($loan_name)) !== 0) {
                $this->session->set_flashdata('error', 'Anda tidak berwenang mengubah peminjaman ini.');
                redirect('pengembalian');
                return;
            }
        }

        $details = $this->Peminjaman_model->get_details($id);

        $this->db->trans_begin();
        // increase stock for each detail
        foreach ($details as $d) {
            if (isset($d->id_alat) && isset($d->jumlah_pinjam)) {
                $this->Alat_model->tambah_stok($d->id_alat, (int)$d->jumlah_pinjam);
            }
        }

        // Respect different possible column names for return date
        $return_field = $this->db->field_exists('tanggal_kembali', 'peminjaman') ? 'tanggal_kembali' : ($this->db->field_exists('TanggalKembali', 'peminjaman') ? 'TanggalKembali' : null);

        // After ensure_status_column_exists(), prefer the numeric `status` column
        $status_field = $this->db->field_exists('status', 'peminjaman') ? 'status' : (
            $this->db->field_exists('Status', 'peminjaman') ? 'Status' : 'status'
        );

        // Set numeric status flag and textual label
        // NOTE: in this app 1 = active/borrowed, 0 = returned (models expect this)
        $numeric_status = 0; // 0 = sudah dikembalikan
        $text_status = 'Dikembalikan';
        // Primary status field: write numeric value so list/report logic using 0/1 works
        $payload = [$status_field => $numeric_status];
        // Also write numeric into common variants if they exist
        if ($this->db->field_exists('status', 'peminjaman')) $payload['status'] = $numeric_status;
        if ($this->db->field_exists('Status', 'peminjaman')) $payload['Status'] = $numeric_status;
        // For backwards compatibility, set textual columns if present
        if ($this->db->field_exists('status_text', 'peminjaman')) $payload['status_text'] = $text_status;
        if ($this->db->field_exists('StatusText', 'peminjaman')) $payload['StatusText'] = $text_status;

        // Determine actual return timestamp
        $now_ts = date('Y-m-d H:i:s');
        // Set actual return timestamp into common variants (prefer full datetime)
        if ($this->db->field_exists('tanggal_pengembalian_real', 'peminjaman')) {
            $payload['tanggal_pengembalian_real'] = $now_ts;
        } elseif ($this->db->field_exists('TanggalPengembalianReal', 'peminjaman')) {
            $payload['TanggalPengembalianReal'] = $now_ts;
        } elseif ($this->db->field_exists('TanggalPengembalian', 'peminjaman')) {
            $payload['TanggalPengembalian'] = $now_ts;
        } elseif ($this->db->field_exists('tanggal_pengembalian', 'peminjaman')) {
            $payload['tanggal_pengembalian'] = $now_ts;
        }

        // Compute due date and fines (1000 per day) and persist if columns exist
        $header = $this->Peminjaman_model->getById($id);
        $due_date_raw = !empty($header->TanggalKembali) ? $header->TanggalKembali : (!empty($header->tanggal_kembali) ? $header->tanggal_kembali : null);
        $due_ts = $due_date_raw ? strtotime($due_date_raw) : false;
        $denda_amount = null;
        $days_late = 0;
        $fine_per_day = 1000;
        if ($due_ts && strtotime($now_ts) > $due_ts) {
            $days_late = (int) floor((strtotime($now_ts) - $due_ts) / 86400);
            if ($days_late > 0) $denda_amount = $days_late * $fine_per_day;
        }
        if ($denda_amount !== null) {
            if ($this->db->field_exists('denda', 'peminjaman')) $payload['denda'] = $denda_amount;
            if ($this->db->field_exists('Denda', 'peminjaman')) $payload['Denda'] = $denda_amount;
        }
        if ($days_late > 0) {
            if ($this->db->field_exists('terlambat', 'peminjaman')) $payload['terlambat'] = $days_late;
            if ($this->db->field_exists('Terlambat', 'peminjaman')) $payload['Terlambat'] = $days_late;
        }

        $this->db->where('PeminjamanID', $id)->update('peminjaman', $payload);

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            $this->session->set_flashdata('error', 'Gagal menandai pengembalian');
            redirect('pengembalian');
            return;
        }

        // Commit DB changes and show receipt
        $this->db->trans_commit();

        // Fetch updated data for receipt
        $updated_header = $this->Peminjaman_model->getById($id);
        $updated_details = $this->Peminjaman_model->get_details($id);

        $data = [];
        $data['receipt'] = $updated_header;
        $data['details'] = $updated_details;
        $data['denda_amount'] = $denda_amount;

        $this->load->view('templates/header', ['title' => 'Struk Pengembalian']);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('pengembalian/struk', $data);
        $this->load->view('templates/footer');
        return;
    }

    /**
     * Monitoring page for pengembalian (returns)
     */
    public function monitor()
    {
        $data['title'] = 'Memantau Pengembalian';
        // fetch only approved transactions for return monitoring - exclude pending (not yet approved) items
        // Only show loans that have been approved (either currently borrowed or already returned)
        $data['headers'] = $this->Peminjaman_model->get_loan_transactions_with_details(null, false);

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('pengembalian/monitor', $data);
        $this->load->view('templates/footer');
    }

    public function fetch_active()
    {
        $this->output->set_content_type('application/json');
        // Get all active (status = 1) transactions, but exclude pending (not yet approved) items
        $rows = $this->Peminjaman_model->get_loan_transactions_with_details(1, false);
        $out = [];
        foreach ($rows as $r) {
            $id = isset($r->PeminjamanID) ? $r->PeminjamanID : null;
            $details = $this->Peminjaman_model->get_details($id);
            $first = !empty($details) ? $details[0] : null;
            $nama_alat = $first ? (isset($first->nama_alat) ? $first->nama_alat : '') : '';
            $harga = 0;
            if ($first && isset($first->id_alat)) {
                $hv = $this->Alat_model->get_harga($first->id_alat);
                if (is_numeric($hv)) $harga = $hv + 0; else {
                    $clean = preg_replace('/[^0-9,.]/','',(string)$hv);
                    $clean = str_replace('.', '', $clean);
                    $clean = str_replace(',', '.', $clean);
                    if (is_numeric($clean)) $harga = (float)$clean;
                }
            }
            $out[] = [
                'PeminjamanID' => $id,
                'NamaPeminjam' => isset($r->NamaPeminjam) ? $r->NamaPeminjam : (isset($r->nama_peminjam) ? $r->nama_peminjam : 'Umum'),
                'NamaAlat' => $nama_alat,
                'TanggalPinjam' => isset($r->TanggalPinjam) ? $r->TanggalPinjam : (isset($r->tanggal_pinjam) ? $r->tanggal_pinjam : null),
                'TanggalKembali' => isset($r->TanggalKembali) ? $r->TanggalKembali : (isset($r->tanggal_kembali) ? $r->tanggal_kembali : null),
                'tanggal_pengembalian_real' => isset($r->tanggal_pengembalian_real) ? $r->tanggal_pengembalian_real : (isset($r->TanggalPengembalianReal) ? $r->TanggalPengembalianReal : (isset($r->tanggal_pengembalian) ? $r->tanggal_pengembalian : (isset($r->TanggalPengembalian) ? $r->TanggalPengembalian : null))),
                'denda' => isset($r->denda) ? $r->denda : (isset($r->Denda) ? $r->Denda : null),
                'terlambat' => isset($r->terlambat) ? $r->terlambat : (isset($r->Terlambat) ? $r->Terlambat : null),
                'Harga' => $harga,
                'Status' => isset($r->Status) ? $r->Status : (isset($r->status) ? $r->status : null)
            ];
        }
        echo json_encode($out);
    }

    public function undo($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) {
            $this->session->set_flashdata('error', 'ID tidak valid');
            redirect('pengembalian');
            return;
        }

        $this->load->model('Peminjaman_model');
        // Begin transaction: set Status back to 1 and deduct stock
        $this->db->trans_begin();

        // Determine correct column name for return date
        $return_field = $this->db->field_exists('tanggal_kembali', 'peminjaman') ? 'tanggal_kembali' : ($this->db->field_exists('TanggalKembali', 'peminjaman') ? 'TanggalKembali' : null);

        // Also determine the correct status column name
        $status_field = 'Status'; // Default
        if ($this->db->field_exists('status', 'peminjaman')) {
            $status_field = 'status';
        } elseif (!$this->db->field_exists('Status', 'peminjaman')) {
            // If neither exists, we'll try to update whatever exists
            $status_field = 'Status';
        }

        // Set numeric active status (1 = belum dikembalikan / dipinjam)
        $numeric_active = 1; // 1 = belum dikembalikan / dipinjam
        $text_active = 'Dipinjam';
        $update = [$status_field => $numeric_active];
        if ($return_field) $update[$return_field] = null;
        if ($this->db->field_exists('status', 'peminjaman')) $update['status'] = $numeric_active;
        if ($this->db->field_exists('Status', 'peminjaman')) $update['Status'] = $numeric_active;
        if ($this->db->field_exists('status_text', 'peminjaman')) $update['status_text'] = $text_active;
        if ($this->db->field_exists('StatusText', 'peminjaman')) $update['StatusText'] = $text_active;
        // Clear pengembalian real timestamp fields if present
        if ($this->db->field_exists('tanggal_pengembalian_real', 'peminjaman')) {
            $update['tanggal_pengembalian_real'] = null;
        }
        if ($this->db->field_exists('TanggalPengembalianReal', 'peminjaman')) {
            $update['TanggalPengembalianReal'] = null;
        }
        if ($this->db->field_exists('TanggalPengembalian', 'peminjaman')) {
            $update['TanggalPengembalian'] = null;
        }
        if ($this->db->field_exists('tanggal_pengembalian', 'peminjaman')) {
            $update['tanggal_pengembalian'] = null;
        }
        $this->db->where('PeminjamanID', $id)->update('peminjaman', $update);
        $details = $this->Peminjaman_model->get_details($id);
        foreach ($details as $d) {
            // reduce stock again since we're undoing a return
            $this->Alat_model->kurangi_stok($d->id_alat, $d->jumlah_pinjam);
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            $this->session->set_flashdata('error', 'Gagal membatalkan pengembalian');
        } else {
            $this->db->trans_commit();
            $this->session->set_flashdata('success', 'Pengembalian berhasil dibatalkan');
        }
        redirect('pengembalian');
    }

    /**
     * Show return form for a specific peminjaman
     * If no ID is provided, try to find active loan by logged-in user's name
     */
    public function kembalikan($id = null)
    {
        $this->load->model('Peminjaman_model');

        // If no ID provided, try to find active loan by checking session data
        if (!$id) {
            // First check if we have a current loan ID in session (set by search functions)
            $session_loan_id = $this->session->userdata('current_loan_id');

            if ($session_loan_id) {
                // Use the loan ID from session
                $id = (int)$session_loan_id;
                $header = $this->Peminjaman_model->getById($id);

                if (!$header) {
                    $this->session->set_flashdata('error', 'Data peminjaman tidak ditemukan.');
                    // For peminjam role, do not redirect based on missing data — show page instead
                    if ($this->session->userdata('level') !== 'peminjam') {
                        redirect('peminjaman');
                        return;
                    }
                    // continue and render view with empty $header
                }
            } else {
                // If no session data, try to find by logged-in user
                $user_name = $this->session->userdata('nama');
                $user_level = $this->session->userdata('level');

                if ($user_name && $user_level === 'peminjam') {
                    // Search for active loans by borrower name
                    $active_list = $this->Peminjaman_model->get_active_loans_by_borrower_all($user_name);

                    if (!empty($active_list)) {
                        if (count($active_list) === 1) {
                            // If exactly one active loan, use it
                            $header = $active_list[0];
                            $id = $header->PeminjamanID;
                        } else {
                            // Multiple active loans: don't redirect peminjam — expose choices in the view
                            $this->session->set_flashdata('info', 'Ditemukan lebih dari satu peminjaman aktif. Silakan pilih peminjaman pada tabel.');
                            $search_results = $active_list;
                        }
                    } else {
                        // No active loans found for this user — show page with empty results
                        $this->session->set_flashdata('info', 'Tidak ditemukan peminjaman aktif untuk Anda.');
                        // leave $header null and let the view display an empty table
                    }
                } else {
                    // If not logged in as peminjam or no name in session, redirect to search
                    $this->session->set_flashdata('error', 'Silakan masukkan nama peminjam untuk mencari peminjaman.');
                    redirect('peminjaman');
                    return;
                }
            }
        } else {
            $id = (int)$id;
            if ($id <= 0) show_404();

            $header = $this->Peminjaman_model->getById($id);
            if (!$header) show_404();
        }

        $details = $this->Peminjaman_model->get_details($id);

        // If still no header/search results and user is peminjam, try to locate approved loans by user id or name
        $search_results = isset($search_results) ? $search_results : null;
        if (empty($header) && empty($search_results) && $this->session->userdata('level') === 'peminjam') {
            $sess_uid = $this->session->userdata('id_user');
            $user_name = $this->session->userdata('nama');
            // Try by linked user id first
            if (!empty($sess_uid) && is_numeric($sess_uid) && (int)$sess_uid > 0) {
                $by_user = $this->Peminjaman_model->get_approved_unreturned_loans_by_user((int)$sess_uid);
                if (!empty($by_user)) {
                    if (count($by_user) === 1) {
                        $header = $by_user[0];
                        $details = $this->Peminjaman_model->get_details($header->PeminjamanID);
                    } else {
                        $search_results = $by_user;
                    }
                }
            }

            // If still empty, try a permissive name-based search directly on peminjaman
                if (empty($header) && empty($search_results) && !empty($user_name)) {
                $like = $this->db->escape_like_str($user_name);
                $this->db->from('peminjaman');
                $name_conds = [];
                $low_like = strtolower($like);
                $fields = $this->db->list_fields('peminjaman');
                if (in_array('NamaPeminjam', $fields)) {
                    $name_conds[] = "LOWER(NamaPeminjam) LIKE '%" . $low_like . "%'";
                }
                if (in_array('nama_peminjam', $fields)) {
                    $name_conds[] = "LOWER(nama_peminjam) LIKE '%" . $low_like . "%'";
                }
                if (in_array('nama', $fields)) {
                    $name_conds[] = "LOWER(nama) LIKE '%" . $low_like . "%'";
                }
                if (!empty($name_conds)) {
                    $this->db->where('(' . implode(' OR ', $name_conds) . ')');
                }

                $approval_conds = [];
                if ($this->db->field_exists('approval_status', 'peminjaman')) {
                    $approval_conds[] = 'approval_status = 1';
                }
                if ($this->db->field_exists('Status', 'peminjaman')) {
                    $approval_conds[] = "LOWER(Status) LIKE '%setujui%'";
                }
                if ($this->db->field_exists('status', 'peminjaman')) {
                    $approval_conds[] = "LOWER(status) LIKE '%setujui%'";
                }
                if (!empty($approval_conds)) $this->db->where('(' . implode(' OR ', $approval_conds) . ')');

                $return_null_conds = [];
                if ($this->db->field_exists('tanggal_kembali', 'peminjaman')) $return_null_conds[] = 'tanggal_kembali IS NULL';
                if ($this->db->field_exists('TanggalKembali', 'peminjaman')) $return_null_conds[] = 'TanggalKembali IS NULL';
                if (!empty($return_null_conds)) $this->db->where('(' . implode(' AND ', $return_null_conds) . ')');

                $this->db->order_by('PeminjamanID', 'DESC');
                $res = $this->db->get()->result();
                if (!empty($res)) {
                    if (count($res) === 1) {
                        $header = $res[0];
                        $details = $this->Peminjaman_model->get_details($header->PeminjamanID);
                    } else {
                        $search_results = $res;
                    }
                }
            }
        }

        $data['title'] = 'Mengembalikan Alat';
        $data['header'] = $header;
        $data['details'] = $details;
        $data['search_results'] = $search_results;

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('pengembalian/kembalikan', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Get return form via AJAX
     */
    public function get_return_form($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) {
            show_404();
        }

        $this->load->model('Peminjaman_model');
        $header = $this->Peminjaman_model->getById($id);
        if (!$header) {
            show_404();
        }

        $details = $this->Peminjaman_model->get_details($id);

        $data['header'] = $header;
        $data['details'] = $details;

        // Load the form without the template
        $this->load->view('pengembalian/kembalikan', $data);
    }

    /**
     * Process return submission: update stock and set return date/status
     */
    public function proses_kembalikan($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) {
            $this->session->set_flashdata('error', 'ID peminjaman tidak valid');
            redirect('peminjaman');
            return;
        }

        $this->load->model('Peminjaman_model');
        $this->load->model('Alat_model');

        // Ensure a numeric `status` column exists so lists/reports can rely on 0/1
        $this->ensure_status_column_exists();

        $dikembalikan = $this->input->post('dikembalikan');
        $tanggal_kembali = $this->input->post('tanggal_kembali');
        $tanggal_pengembalian_real_post = $this->input->post('tanggal_pengembalian_real');

        $details = $this->Peminjaman_model->get_details($id);

        // Determine header so we can compute due date and fines before writing
        $header = $this->Peminjaman_model->getById($id);

        // Normalize/decide actual return datetime (prefer explicit `tanggal_pengembalian_real` from form)
        if (!empty($tanggal_pengembalian_real_post)) {
            $actual_return_raw = $tanggal_pengembalian_real_post;
        } elseif (!empty($tanggal_kembali)) {
            $actual_return_raw = $tanggal_kembali;
        } else {
            $actual_return_raw = date('Y-m-d H:i:s');
        }

        // Ensure we have a datetime string usable by strtotime and DB
        $actual_return_ts = strtotime($actual_return_raw);
        if ($actual_return_ts === false) {
            $actual_return_ts = time();
        }
        $actual_return_dt = date('Y-m-d H:i:s', $actual_return_ts);

        // Compute due date (scheduled return) from header if available
        $due_date_raw = !empty($header->TanggalKembali) ? $header->TanggalKembali : (!empty($header->tanggal_kembali) ? $header->tanggal_kembali : null);
        $due_ts = $due_date_raw ? strtotime($due_date_raw) : false;

        // Compute days late and fine (simple rule, 1000 per day)
        $denda_amount = null;
        $days_late = 0;
        $fine_per_day = 1000;
        if ($due_ts && $actual_return_ts > $due_ts) {
            $days_late = (int) floor(($actual_return_ts - $due_ts) / 86400);
            if ($days_late > 0) {
                $denda_amount = $days_late * $fine_per_day;
            }
        }

        // Begin transaction
        $this->db->trans_begin();

        // For each detail, increase stock by returned amount (if provided)
        foreach ($details as $index => $d) {
            $returned = 0;
            if (is_array($dikembalikan) && isset($dikembalikan[$index])) {
                $r = (int)$dikembalikan[$index];
                if ($r > 0) $returned = $r;
            }
            if ($returned > 0 && isset($d->id_alat)) {
                $this->Alat_model->tambah_stok($d->id_alat, $returned);
            }
            // optional: could save keterangan/returned into detail table if columns exist
        }

        // mark header as returned and set tanggal_kembali
        // Determine correct column name (support different schemas)
        $return_date_field = null;
        if ($this->db->field_exists('tanggal_kembali', 'peminjaman')) {
            $return_date_field = 'tanggal_kembali';
        } elseif ($this->db->field_exists('TanggalKembali', 'peminjaman')) {
            $return_date_field = 'TanggalKembali';
        }

        // Prefer numeric `status` after ensuring column exists
        $status_field = $this->db->field_exists('status', 'peminjaman') ? 'status' : (
            $this->db->field_exists('Status', 'peminjaman') ? 'Status' : 'status'
        );

        // Set numeric status and textual fallback where present
        // Note: model expects 1 = active/borrowed, 0 = returned
        $numeric_status = 0; // returned
        $text_status = 'Dikembalikan';
        $payload = [$status_field => $numeric_status];
        // Persist numeric status into common variants
        if ($this->db->field_exists('status', 'peminjaman')) $payload['status'] = $numeric_status;
        if ($this->db->field_exists('Status', 'peminjaman')) $payload['Status'] = $numeric_status;
        // Store full datetime into `tanggal_pengembalian_real` or alternatives if present
        if ($this->db->field_exists('tanggal_pengembalian_real', 'peminjaman')) {
            $payload['tanggal_pengembalian_real'] = $actual_return_dt;
        } elseif ($this->db->field_exists('TanggalPengembalianReal', 'peminjaman')) {
            $payload['TanggalPengembalianReal'] = $actual_return_dt;
        } elseif ($this->db->field_exists('TanggalPengembalian', 'peminjaman')) {
            $payload['TanggalPengembalian'] = $actual_return_dt;
        } elseif ($this->db->field_exists('tanggal_pengembalian', 'peminjaman')) {
            $payload['tanggal_pengembalian'] = $actual_return_dt;
        }

        // Save computed denda and terlambat if table has those fields
        if ($denda_amount !== null) {
            if ($this->db->field_exists('denda', 'peminjaman')) {
                $payload['denda'] = $denda_amount;
            }
            if ($this->db->field_exists('Denda', 'peminjaman')) {
                $payload['Denda'] = $denda_amount;
            }
        }
        if ($days_late > 0) {
            if ($this->db->field_exists('terlambat', 'peminjaman')) {
                $payload['terlambat'] = $days_late;
            }
            if ($this->db->field_exists('Terlambat', 'peminjaman')) {
                $payload['Terlambat'] = $days_late;
            }
        }
        if ($this->db->field_exists('status_text', 'peminjaman')) $payload['status_text'] = $text_status;
        if ($this->db->field_exists('StatusText', 'peminjaman')) $payload['StatusText'] = $text_status;

        $this->db->where('PeminjamanID', $id)->update('peminjaman', $payload);

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            $this->session->set_flashdata('error', 'Terjadi kesalahan saat memproses pengembalian');
            redirect('peminjaman');
            return;
        } else {
            $this->db->trans_commit();
            // Fetch the updated header and details to build the receipt
            $receipt = $this->Peminjaman_model->getById($id);
            $details_after = $this->Peminjaman_model->get_details($id);

            // Compute denda (fine) if overdue. Use a simple rule: if due date exists
            // in the original header (scheduled return) and actual return is later,
            // charge 1000 per day. If no fine, display '-'.
            $due_date = !empty($receipt->TanggalKembali) ? $receipt->TanggalKembali : (!empty($receipt->tanggal_kembali) ? $receipt->tanggal_kembali : null);
            // Use the normalized actual return datetime (set earlier as Y-m-d H:i:s)
            $actual = isset($actual_return_dt) ? $actual_return_dt : (isset($actual_return_raw) ? $actual_return_raw : null);
            $denda_amount = null;
            $fine_per_day = 1000;
            if ($due_date && !empty($actual) && strtotime($actual) > strtotime($due_date)) {
                $days_late = floor((strtotime($actual) - strtotime($due_date)) / 86400);
                if ($days_late > 0) {
                    $denda_amount = $days_late * $fine_per_day;
                }
            }

            // Clear the current loan ID from session after successful return
            $this->session->unset_userdata('current_loan_id');

            // Load receipt view showing borrower, items, dates and denda (or '-')
            $data = [];
            $data['receipt'] = $receipt;
            $data['details'] = $details_after;
            $data['denda_amount'] = $denda_amount;

            $this->load->view('templates/header', ['title' => 'Struk Pengembalian']);
            $this->load->view('templates/sidebar');
            $this->load->view('templates/topbar');
            $this->load->view('pengembalian/struk', $data);
            $this->load->view('templates/footer');
            return;
        }
    }

    public function debug_db() {
        $this->load->database();

        // Get table fields for peminjaman
        echo "<h2>Peminjaman Table Fields:</h2>";
        $fields = $this->db->list_fields('peminjaman');
        foreach ($fields as $field) {
            echo "- " . $field . "<br>";
        }

        echo "<h2>Sample Data from Peminjaman:</h2>";
        $sample = $this->db->limit(1)->get('peminjaman')->row();
        if ($sample) {
            foreach ($sample as $key => $value) {
                echo $key . " = " . $value . "<br>";
            }
        }

        echo "<h2>Peminjaman Detail Table Fields:</h2>";
        if ($this->db->table_exists('peminjaman_detail')) {
            $detail_fields = $this->db->list_fields('peminjaman_detail');
            foreach ($detail_fields as $field) {
                echo "- " . $field . "<br>";
            }
        } else {
            echo "peminjaman_detail table does not exist<br>";
        }

        echo "<h2>Alat Table Fields:</h2>";
        if ($this->db->table_exists('alat')) {
            $alat_fields = $this->db->list_fields('alat');
            foreach ($alat_fields as $field) {
                echo "- " . $field . "<br>";
            }
        } else {
            echo "alat table does not exist<br>";
        }
    }

    public function debug_row($id = null) {
        $id = (int)$id;
        if ($id <= 0) {
            echo "Invalid ID";
            return;
        }
        $this->load->database();
        $row = $this->db->get_where('peminjaman', ['PeminjamanID' => $id])->row();
        if (!$row) {
            echo "Row not found";
            return;
        }
        echo '<pre>' . htmlspecialchars(print_r($row, true)) . '</pre>';
    }

    /**
     * Alias URL for peminjam to open the pengajuan form — reuse existing logic
     */
    public function pengajuan_pengembalian($id = null)
    {
        // Render the pengajuan_pengembalian page using the same lookup logic as kembalikan
        $this->load->model('Peminjaman_model');

        // Ensure variables are initialized to avoid undefined variable notices
        $header = null;
        $details = [];
        $search_results = null;

        // If no ID provided, try to find active loan by checking session data
        if (!$id) {
            $session_loan_id = $this->session->userdata('current_loan_id');
            if ($session_loan_id) {
                $id = (int)$session_loan_id;
                $header = $this->Peminjaman_model->getById($id);
                if (!$header) {
                    $this->session->set_flashdata('error', 'Data peminjaman tidak ditemukan.');
                    // Do not redirect peminjam based on missing data; only non-peminjam should be redirected
                    if ($this->session->userdata('level') !== 'peminjam') {
                        redirect('peminjaman');
                        return;
                    }
                    // continue and render page with empty header
                }
            } else {
                $user_name = $this->session->userdata('nama');
                $user_level = $this->session->userdata('level');
                 if ($user_level === 'peminjam') {
                    if (!empty($user_name)) {
                        $active_list = $this->Peminjaman_model->get_active_loans_by_borrower_all($user_name);
                        if (!empty($active_list)) {
                            if (count($active_list) === 1) {
                                $header = $active_list[0];
                                $id = $header->PeminjamanID;
                            } else {
                                // Multiple active loans: show choices in the pengajuan page instead of redirecting
                                $this->session->set_flashdata('info', 'Ditemukan lebih dari satu peminjaman aktif. Silakan pilih peminjaman pada tabel.');
                                $search_results = $active_list;
                                // leave $header null so the view can present the list
                            }
                        }
                        // if empty, don't redirect yet; subsequent logic will try other lookups
                    }
                } else {
                    $this->session->set_flashdata('error', 'Silakan masukkan nama peminjam untuk mencari peminjaman.');
                    redirect('peminjaman');
                    return;
                }
            }
        } else {
            $id = (int)$id;
            if ($id <= 0) show_404();
            $header = $this->Peminjaman_model->getById($id);
            if (!$header) show_404();
        }

        $details = $this->Peminjaman_model->get_details($id);

        $search_results = isset($search_results) ? $search_results : null;
        if (empty($header) && empty($search_results) && $this->session->userdata('level') === 'peminjam') {
            $sess_uid = $this->session->userdata('id_user');
            $user_name = $this->session->userdata('nama');
            if (!empty($sess_uid) && is_numeric($sess_uid) && (int)$sess_uid > 0) {
                $by_user = $this->Peminjaman_model->get_approved_unreturned_loans_by_user((int)$sess_uid);
                if (!empty($by_user)) {
                    if (count($by_user) === 1) {
                        $header = $by_user[0];
                        $details = $this->Peminjaman_model->get_details($header->PeminjamanID);
                    } else {
                        $search_results = $by_user;
                    }
                }
            }
            if (empty($header) && empty($search_results) && !empty($user_name)) {
                $like = $this->db->escape_like_str($user_name);
                $this->db->from('peminjaman');
                $name_conds = [];
                $low_like = strtolower($like);
                $fields = $this->db->list_fields('peminjaman');
                if (in_array('NamaPeminjam', $fields)) {
                    $name_conds[] = "LOWER(NamaPeminjam) LIKE '%" . $low_like . "%'";
                }
                if (in_array('nama_peminjam', $fields)) {
                    $name_conds[] = "LOWER(nama_peminjam) LIKE '%" . $low_like . "%'";
                }
                if (in_array('nama', $fields)) {
                    $name_conds[] = "LOWER(nama) LIKE '%" . $low_like . "%'";
                }
                if (!empty($name_conds)) {
                    $this->db->where('(' . implode(' OR ', $name_conds) . ')');
                }
                $approval_conds = [];
                if ($this->db->field_exists('approval_status', 'peminjaman')) $approval_conds[] = 'approval_status = 1';
                if ($this->db->field_exists('Status', 'peminjaman')) $approval_conds[] = "LOWER(Status) LIKE '%setujui%'";
                if ($this->db->field_exists('status', 'peminjaman')) $approval_conds[] = "LOWER(status) LIKE '%setujui%'";
                if (!empty($approval_conds)) $this->db->where('(' . implode(' OR ', $approval_conds) . ')');
                $return_null_conds = [];
                if ($this->db->field_exists('tanggal_kembali', 'peminjaman')) $return_null_conds[] = 'tanggal_kembali IS NULL';
                if ($this->db->field_exists('TanggalKembali', 'peminjaman')) $return_null_conds[] = 'TanggalKembali IS NULL';
                if (!empty($return_null_conds)) $this->db->where('(' . implode(' AND ', $return_null_conds) . ')');
                $this->db->order_by('PeminjamanID', 'DESC');
                $res = $this->db->get()->result();
                if (!empty($res)) {
                    if (count($res) === 1) {
                        $header = $res[0];
                        $details = $this->Peminjaman_model->get_details($header->PeminjamanID);
                    } else {
                        $search_results = $res;
                    }
                }
            }
        }

        $data['title'] = 'Mengajukan Pengembalian';
        $data['header'] = $header;
        $data['details'] = $details;
        $data['search_results'] = $search_results;
        // Get approved unreturned loans to display in the table.
        // If the current user is a peminjam, limit the list to their own loans.
        if ($this->session->userdata('level') === 'peminjam') {
            $sess_uid = $this->session->userdata('id_user');
            $data['headers'] = $this->Peminjaman_model->get_approved_unreturned_loans_by_user($sess_uid);
        } else {
            $data['headers'] = $this->Peminjaman_model->get_approved_unreturned_loans();
        }

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('pengembalian/pengajuan_pengembalian', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Peminjam action: proses pengembalian (request return)
     */
    public function proses_pengembalian($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) {
            $posted = $this->input->post('peminjaman_id');
            if (!empty($posted) && is_numeric($posted)) $id = (int)$posted;
        }
        if ($id <= 0) {
            $this->session->set_flashdata('error', 'ID peminjaman tidak valid');
            redirect('pengembalian/pengajuan_pengembalian');
            return;
        }

        if ($this->session->userdata('level') !== 'peminjam') {
            $this->session->set_flashdata('error', 'Akses ditolak');
            redirect('pengembalian/pengajuan_pengembalian');
            return;
        }

        $this->load->model('Peminjaman_model');
        $this->load->model('Pengembalian_model');
        $header = $this->Peminjaman_model->getById($id);
        if (!$header) {
            $this->session->set_flashdata('error', 'Data peminjaman tidak ditemukan.');
            redirect('pengembalian/pengajuan_pengembalian');
            return;
        }

        // Best-effort ownership check by name
        $sess_name = $this->session->userdata('nama') ?? '';
        $loan_name = isset($header->NamaPeminjam) ? $header->NamaPeminjam : (isset($header->nama_peminjam) ? $header->nama_peminjam : '');
        if ($sess_name && $loan_name && strcasecmp(trim($sess_name), trim($loan_name)) !== 0) {
            $this->session->set_flashdata('error', 'Anda tidak berwenang memproses pengembalian untuk peminjaman ini.');
            redirect('pengembalian/pengajuan_pengembalian');
            return;
        }

        // Create a pengembalian request so petugas can approve
        if (!$this->db->table_exists('pengembalian')) {
            $this->session->set_flashdata('error', 'Tabel pengembalian tidak ditemukan. Hubungi administrator.');
            redirect('pengembalian/pengajuan_pengembalian/' . $id);
            return;
        }

        $ok = $this->Pengembalian_model->create_request($id);
        if ($ok) {
            $this->session->set_flashdata('success', 'Pengembalian telah diproses. Menunggu persetujuan petugas.');
        } else {
            $this->session->set_flashdata('error', 'Gagal menyimpan pengajuan pengembalian.');
        }
        redirect('pengembalian/pengajuan_pengembalian/' . $id);
    }

    /**
     * Petugas view for approving return requests
     */
    public function menyetujui()
    {
        if ($this->session->userdata('level') !== 'petugas') {
            $this->session->set_flashdata('error', 'Akses ditolak: hanya petugas yang dapat mengakses halaman ini.');
            redirect('dashboard');
            return;
        }

        // Load pending requests from `pengembalian` table (new flow)
        $this->load->model('Peminjaman_model');
        $this->load->model('Pengembalian_model');
        $headers = $this->Pengembalian_model->get_pending_requests();
        // Fallback: if pengembalian table empty or unavailable, query legacy pending returns from peminjaman
        if (empty($headers)) {
            $headers = $this->Peminjaman_model->get_pending_return_requests_all(false);
        }

        $data['title'] = 'Menyetujui Pengembalian';
        $data['headers'] = $headers;

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('pengembalian/menyetujui', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Approve a pengembalian request (petugas action)
     * Updates pengembalian.status_pengembalian => 'disetujui' and sets tgl_pengembalian,
     * then executes the return processing on the related peminjaman.
     */
    public function approve_pengembalian($id = null)
    {
        if ($this->session->userdata('level') !== 'petugas') {
            $this->session->set_flashdata('error', 'Akses ditolak: hanya petugas yang dapat melakukan aksi ini.');
            redirect('dashboard');
            return;
        }

        $id = (int)$id;
        if ($id <= 0) {
            $this->session->set_flashdata('error', 'ID pengembalian tidak valid');
            redirect('pengembalian/menyetujui');
            return;
        }

        $this->load->model('Pengembalian_model');
        $req = $this->Pengembalian_model->get_by_id($id);
        if (!$req) {
            $this->session->set_flashdata('error', 'Permintaan pengembalian tidak ditemukan.');
            redirect('pengembalian/menyetujui');
            return;
        }

        $ok = $this->Pengembalian_model->approve($id);
        if (!$ok) {
            $this->session->set_flashdata('error', 'Gagal menyetujui pengembalian.');
            redirect('pengembalian/menyetujui');
            return;
        }

        // After approving, process the actual return (stock + peminjaman status)
        $peminjamanID = isset($req->peminjamanID) ? (int)$req->peminjamanID : 0;
        if ($peminjamanID > 0) {
            // Redirect to mark_returned which handles stock and peminjaman updates
            redirect('pengembalian/mark_returned/' . $peminjamanID);
            return;
        }

        $this->session->set_flashdata('success', 'Pengembalian disetujui.');
        redirect('pengembalian/menyetujui');
    }

}
