<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Peminjaman extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Peminjaman_model');
        $this->load->model('Alat_model');
        $this->load->helper('url', 'form');
        $this->load->library('form_validation');
        $this->load->library('session');

        // Check if user is logged in and has admin, petugas, or peminjam level
        // Petugas can approve transactions, admin/peminjam can view all transactions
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

    // Tampilkan semua data peminjaman (loan transactions) - include all items
    public function index() {
        $data['title'] = 'Data Peminjaman';
        // Use approved-only transactions by default (exclude pending approvals)
        $data['headers'] = $this->Peminjaman_model->get_loan_transactions_with_details(null, false); // Only approved items

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('peminjaman/index', $data); // Using index view for loan transactions
        $this->load->view('templates/footer');
    }

    /**
     * Show daftar (search) page for pengembalian and handle search submission.
     * This prevents 404s when views post to `peminjaman/daftar`.
     */
    public function daftar()
    {
        $data = [];
        $data['title'] = 'Daftar Peminjaman';

        $nama_peminjam = $this->input->post('nama_peminjam');
        if ($nama_peminjam) {
            $active_list = $this->Peminjaman_model->get_active_loans_by_borrower_all($nama_peminjam);
            $returned_loans = $this->Peminjaman_model->get_returned_loans_by_borrower($nama_peminjam);

            if (!empty($active_list)) {
                if (count($active_list) === 1) {
                    $loan = $active_list[0];
                    $this->session->set_userdata('current_loan_id', (int)$loan->PeminjamanID);
                    redirect('pengembalian/pengajuan_pengembalian', 'refresh');
                    return;
                } else {
                    $peminjaman = $active_list[0];
                    $data['peminjaman'] = $peminjaman;
                    $data['details'] = $this->Peminjaman_model->get_details($peminjaman->PeminjamanID);
                    $data['search_results'] = $active_list;
                }
            } elseif (!empty($returned_loans)) {
                $data['peminjaman'] = null;
                $data['details'] = null;
                $data['search_results'] = $returned_loans;
            } else {
                $pending_loans = $this->Peminjaman_model->get_pending_loans_by_borrower($nama_peminjam);
                if (!empty($pending_loans)) {
                    $this->session->set_flashdata('info', 'Semua peminjaman untuk ' . $nama_peminjam . ' belum disetujui.');
                } else {
                    $this->session->set_flashdata('error', 'Tidak ditemukan peminjaman aktif untuk nama tersebut.');
                }
                $data['peminjaman'] = null;
                $data['details'] = null;
                $data['search_results'] = null;
            }

            $data['search_nama_peminjam'] = $nama_peminjam;
        } else {
            $data['peminjaman'] = null;
            $data['details'] = null;
            $data['search_results'] = null;
            $data['search_nama_peminjam'] = null;
        }

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('peminjaman/daftar', $data);
        $this->load->view('templates/footer');
    }

    // Form tambah peminjam
    public function tambah() {
        $this->form_validation->set_rules('nama', 'Nama Siswa', 'required|trim');
        $this->form_validation->set_rules('alamat', 'Alamat', 'required|trim');
        $this->form_validation->set_rules('kelas', 'Kelas', 'required|trim');
        $this->form_validation->set_rules('telepon', 'Nomor Telepon', 'required|trim');

        if ($this->form_validation->run() == false) {
            $data['title'] = 'Tambah Data Peminjam';
            $this->load->view('templates/header', $data);
            $this->load->view('templates/sidebar');
            $this->load->view('templates/topbar');
            $this->load->view('peminjaman/form', $data); // Using view from peminjaman directory
            $this->load->view('templates/footer');
        } else {
            $nama_peminjam = $this->input->post('nama');

            // Determine the name column on the borrower table and check existence
            if ($this->db->field_exists('nama_lengkap', 'siswa')) {
                $name_col = 'nama_lengkap';
            } elseif ($this->db->field_exists('nama_peminjam', 'siswa')) {
                $name_col = 'nama_peminjam';
            } elseif ($this->db->field_exists('nama', 'siswa')) {
                $name_col = 'nama';
            } else {
                // Try common alternatives by inspecting actual table fields
                $siswa_fields = $this->db->list_fields('siswa');
                $candidates = ['nama_peminjam','nama','nama_siswa','name','namasiswa','namaSiswa','nama_lengkap'];
                $name_col = null;
                foreach ($candidates as $cand) {
                    foreach ($siswa_fields as $f) {
                        if (strtolower($f) === strtolower($cand)) {
                            $name_col = $f;
                            break 2;
                        }
                    }
                }
                if (!$name_col) {
                    // Fallback to first field if nothing matches (avoid unknown column errors)
                    $name_col = count($siswa_fields) ? $siswa_fields[0] : 'nama';
                }
            }
            $this->db->where($name_col, $nama_peminjam);
            $existing_borrower = $this->db->get('siswa')->row();

            if ($existing_borrower) {
                $this->session->set_flashdata('message', '<div class="alert alert-warning">Data peminjam dengan nama tersebut sudah ada!</div>');
                redirect('peminjaman');
            } else {
                // Map insert keys to actual columns in `siswa` table
                $siswa_fields = $this->db->list_fields('siswa');
                $insert_data = [];
                if (in_array('nama_peminjam', $siswa_fields)) $insert_data['nama_peminjam'] = $nama_peminjam;
                elseif (in_array('nama', $siswa_fields)) $insert_data['nama'] = $nama_peminjam;
                elseif (in_array('nama_siswa', $siswa_fields)) $insert_data['nama_siswa'] = $nama_peminjam;
                if (in_array('alamat', $siswa_fields)) $insert_data['alamat'] = $this->input->post('alamat');
                if (in_array('kelas', $siswa_fields)) $insert_data['kelas'] = $this->input->post('kelas');
                if (in_array('no_telepon', $siswa_fields)) $insert_data['no_telepon'] = $this->input->post('telepon');

                if ($this->Peminjaman_model->insertBorrower($insert_data)) {
                    $this->session->set_flashdata('message', '<div class="alert alert-success">Data peminjam berhasil ditambahkan!</div>');
                } else {
                    $this->session->set_flashdata('message', '<div class="alert alert-danger">Gagal menambahkan data!</div>');
                }
                redirect('peminjaman');
            }
        }
    }

    // Form edit peminjam
    public function edit($id = null) {
        if (!$id || !$this->Peminjaman_model->getBorrowerById($id)) {
            show_404();
        }

        $this->form_validation->set_rules('nama', 'Nama Siswa', 'required|trim');
        $this->form_validation->set_rules('alamat', 'Alamat', 'required|trim');
        $this->form_validation->set_rules('kelas', 'Kelas', 'required|trim');
        $this->form_validation->set_rules('telepon', 'Nomor Telepon', 'required|trim');

        if ($this->form_validation->run() == false) {
            $data['title'] = 'Edit Data Peminjam';
            $data['peminjam'] = $this->Peminjaman_model->getBorrowerById($id);

            $this->load->view('templates/header', $data);
            $this->load->view('templates/sidebar');
            $this->load->view('templates/topbar');
            $this->load->view('peminjaman/form', $data); // Using view from peminjaman directory
        } else {
            $data = [
                'nama_peminjam' => $this->input->post('nama'),
                'alamat' => $this->input->post('alamat'),
                'kelas' => $this->input->post('kelas'),
                'no_telepon' => $this->input->post('telepon')
            ];

            if ($this->Peminjaman_model->updateBorrower($id, $data)) {
                $this->session->set_flashdata('message', '<div class="alert alert-success">Data peminjam berhasil diperbarui!</div>');
            } else {
                $this->session->set_flashdata('message', '<div class="alert alert-danger">Gagal memperbarui data!</div>');
            }
            redirect('peminjaman');
        }
    }

    // Hapus peminjam
    public function hapus($id = null) {
        if ($id) {
            // If an ID is provided, delete the borrower with that ID
            if ($this->Peminjaman_model->deleteBorrower($id)) {
                $this->session->set_flashdata('message', '<div class="alert alert-success">Data peminjam berhasil dihapus!</div>');
            } else {
                $this->session->set_flashdata('message', '<div class="alert alert-danger">Gagal menghapus data peminjam!</div>');
            }
            redirect('peminjaman');
        } else {
            // If no ID provided, search for loans by borrower name (this seems to be the intended functionality based on the code)
            $nama_peminjam = $this->input->post('nama_peminjam'); // Get the borrower name from POST data

            if ($nama_peminjam) {
                // Search for active and returned loans by borrower name (fetch all matches first)
                $active_list = $this->Peminjaman_model->get_active_loans_by_borrower_all($nama_peminjam);
                $returned_loans = $this->Peminjaman_model->get_returned_loans_by_borrower($nama_peminjam);

                // If there are active loans, prefer them and redirect / show details immediately
                if (!empty($active_list)) {
                    if (count($active_list) === 1) {
                        $loan = $active_list[0];
                        $this->session->set_userdata('current_loan_id', (int)$loan->PeminjamanID);
                        redirect('pengembalian/pengajuan_pengembalian', 'refresh');
                    } else {
                        // Multiple active loans found - show them on the same page
                        $peminjaman = $active_list[0];
                        $data['peminjaman'] = $peminjaman;
                        $data['details'] = $this->Peminjaman_model->get_details($peminjaman->PeminjamanID);
                        $data['search_results'] = $active_list;
                    }
                } elseif (!empty($returned_loans)) {
                    // If no active loans but returned loans exist, show the returned list
                    $data['peminjaman'] = null;
                    $data['details'] = null;
                    $data['search_results'] = $returned_loans;
                } else {
                    // No active or returned loans found — check for pending (not yet approved) loans
                    $pending_loans = $this->Peminjaman_model->get_pending_loans_by_borrower($nama_peminjam);
                    if (!empty($pending_loans)) {
                        // Show message that loans are pending approval
                        $this->session->set_flashdata('info', 'Semua peminjaman untuk ' . $nama_peminjam . ' belum disetujui.');
                    } else {
                        $this->session->set_flashdata('error', 'Tidak ditemukan peminjaman aktif untuk nama tersebut.');
                    }

                    $data['peminjaman'] = null;
                    $data['details'] = null;
                    $data['search_results'] = null;
                }

                // Set the search value so it appears in the form after search
                $data['search_nama_peminjam'] = $nama_peminjam;
            } else {
                $data['peminjaman'] = null;
                $data['details'] = null;
                $data['search_results'] = null;
                $data['search_nama_peminjam'] = null;
            }

            $this->load->view('templates/header', $data);
            $this->load->view('templates/sidebar');
            $this->load->view('templates/topbar');
            $this->load->view('peminjaman/daftar', $data);
            $this->load->view('templates/footer');
        }
    }

    /**
     * Laporan peminjaman: halaman filter + cetak
     */
    public function laporan()
    {
        $data['title'] = 'Cetak Laporan Peminjaman Alat';

        // default filters
        $start = $this->input->post('start_date') ?? null;
        $end = $this->input->post('end_date') ?? null;
        $department = $this->input->post('kelas') ?? null;
        $type = $this->input->post('type') ?? null; // e.g., Semua Peminjaman, Hanya Dipinjam, Hanya Dikembalikan

        // fetch transactions with details - only approved items (exclude pending)
        $rows = $this->Peminjaman_model->get_loan_transactions_with_details(null, false);

        // filter in PHP by date range and department if provided
        $filtered = [];
        foreach ($rows as $r) {
            $ok = true;
            if ($start) {
                $d = !empty($r->TanggalPinjam) ? strtotime($r->TanggalPinjam) : null;
                if (!$d || $d < strtotime($start)) $ok = false;
            }
            if ($end && $ok) {
                $d = !empty($r->TanggalPinjam) ? strtotime($r->TanggalPinjam) : null;
                if (!$d || $d > strtotime($end)) $ok = false;
            }
            if ($department && $ok) {
                $deptVal = isset($r->Kelas) ? $r->Kelas : (isset($r->kelas) ? $r->kelas : (isset($r->Departemen) ? $r->Departemen : (isset($r->departemen) ? $r->departemen : '')));
                if (stripos($deptVal, $department) === false) $ok = false;
            }
            if ($type && $ok && $type !== 'Semua Peminjaman') {
                // basic type filtering based on Status or presence of TanggalKembali
                if ($type === 'Hanya Peminjaman' && !empty($r->TanggalKembali)) $ok = false;
                if ($type === 'Hanya Pengembalian' && empty($r->TanggalKembali)) $ok = false;
            }
            if ($ok) $filtered[] = $r;
        }

        $data['rows'] = $filtered;
        $data['kelas_list'] = []; // optionally fetch from DB if you have a kelas table

        // Pass filter values to the view for PDF link
        $data['filter_start_date'] = $start;
        $data['filter_end_date'] = $end;
        $data['filter_kelas'] = $department;
        $data['filter_type'] = $type;

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('peminjaman/laporan_peminjaman', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Generate PDF report for peminjaman
     */
    public function generate_pdf()
    {
        // Get the same filters as the laporan function
        $start = $this->input->get('start_date') ?? null;
        $end = $this->input->get('end_date') ?? null;
        $department = $this->input->get('kelas') ?? null;
        $type = $this->input->get('type') ?? null;

        // fetch transactions with details - only approved items (exclude pending)
        $rows = $this->Peminjaman_model->get_loan_transactions_with_details(null, false);
        // Include all items for comprehensive PDF reports
        $rows = array_values(array_filter($rows, function($r){
            $status = isset($r->Status) ? $r->Status : (isset($r->status) ? $r->status : null);
            $return_date = isset($r->TanggalKembali) ? $r->TanggalKembali : (isset($r->tanggal_kembali) ? $r->tanggal_kembali : null);
            if ($status === null) return false;
            if ($status === '1' || $status == 1) return true;
            if ($status === '0' || $status == 0) return !empty($return_date);
            $s = strtolower((string)$status);
            if (strpos($s, 'menunggu') !== false || strpos($s, 'pending') !== false || strpos($s, 'belum') !== false) return false;
            return true;
        }));

        // filter in PHP by date range and department if provided
        $filtered = [];
        foreach ($rows as $r) {
            $ok = true;
            if ($start) {
                $d = !empty($r->TanggalPinjam) ? strtotime($r->TanggalPinjam) : null;
                if (!$d || $d < strtotime($start)) $ok = false;
            }
            if ($end && $ok) {
                $d = !empty($r->TanggalPinjam) ? strtotime($r->TanggalPinjam) : null;
                if (!$d || $d > strtotime($end)) $ok = false;
            }
            if ($department && $ok) {
                $deptVal = isset($r->Kelas) ? $r->Kelas : (isset($r->kelas) ? $r->kelas : (isset($r->Departemen) ? $r->Departemen : (isset($r->departemen) ? $r->departemen : '')));
                if (stripos($deptVal, $department) === false) $ok = false;
            }
            if ($type && $ok && $type !== 'Semua Peminjaman') {
                // basic type filtering based on Status or presence of TanggalKembali
                if ($type === 'Hanya Peminjaman' && !empty($r->TanggalKembali)) $ok = false;
                if ($type === 'Hanya Pengembalian' && empty($r->TanggalKembali)) $ok = false;
            }
            if ($ok) $filtered[] = $r;
        }

        // Prepare data for PDF generation
        $data['rows'] = $filtered;
        $data['start_date'] = $start;
        $data['end_date'] = $end;
        $data['kelas_filter'] = $department;
        $data['type_filter'] = $type;

        // Return JSON data for client-side PDF generation
        $pdf_data = array(
            'success' => true,
            'rows' => $filtered,
            'start_date' => $start ?: date('Y-m-d'),
            'end_date' => $end ?: date('Y-m-d'),
            'kelas_filter' => $department,
            'type_filter' => $type
        );

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($pdf_data));
    }

    /**
     * Cetak PDF dan force download
     */
    public function cetak_pdf()
    {
        // read filters from query params (names used by the view)
        $start = $this->input->get('tanggal_awal') ?: null;
        $end = $this->input->get('tanggal_akhir') ?: null;
        $type = $this->input->get('tipe_laporan') ?: null;

        // fetch transactions with details - only approved items (exclude pending)
        $rows = $this->Peminjaman_model->get_loan_transactions_with_details(null, false);
        // Include all items for comprehensive PDF reports
        $rows = array_values(array_filter($rows, function($r){
            $status = isset($r->Status) ? $r->Status : (isset($r->status) ? $r->status : null);
            $return_date = isset($r->TanggalKembali) ? $r->TanggalKembali : (isset($r->tanggal_kembali) ? $r->tanggal_kembali : null);
            if ($status === null) return false;
            if ($status === '1' || $status == 1) return true;
            if ($status === '0' || $status == 0) return !empty($return_date);
            $s = strtolower((string)$status);
            if (strpos($s, 'menunggu') !== false || strpos($s, 'pending') !== false || strpos($s, 'belum') !== false) return false;
            return true;
        }));

        // filter rows
        $filtered = [];
        foreach ($rows as $r) {
            $ok = true;
            if ($start) {
                $d = !empty($r->TanggalPinjam) ? strtotime($r->TanggalPinjam) : ( !empty($r->tanggal_pinjam) ? strtotime($r->tanggal_pinjam) : null );
                if (!$d || $d < strtotime($start)) $ok = false;
            }
            if ($end && $ok) {
                $d = !empty($r->TanggalPinjam) ? strtotime($r->TanggalPinjam) : ( !empty($r->tanggal_pinjam) ? strtotime($r->tanggal_pinjam) : null );
                if (!$d || $d > strtotime($end)) $ok = false;
            }
            if ($type && $ok && $type !== 'semua' && $type !== 'Semua Peminjaman') {
                if ($type === 'aktif' && !empty($r->TanggalKembali)) $ok = false;
                if ($type === 'kembali' && empty($r->TanggalKembali)) $ok = false;
            }
            if ($ok) $filtered[] = $r;
        }

        $data = [];
        $data['rows'] = $filtered;
        $data['start'] = $start;
        $data['end'] = $end;

        // load PDF library and generate
        $this->load->library('Pdf');
        $pdf = $this->pdf->create();

        // render HTML view for PDF
        $html = $this->load->view('peminjaman/laporan_pdf', $data, true);

        // set document info
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('Sistem Peminjaman');
        $pdf->SetTitle('Laporan Peminjaman');
        $pdf->SetSubject('Laporan Peminjaman');

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        // Use landscape orientation for wider tables
        // narrower margins and slightly smaller font to fit wide tables
        $pdf->SetMargins(5, 5, 5);
        $pdf->SetAutoPageBreak(TRUE, 5);
        $pdf->AddPage('L');
        // set a readable sans-serif font (DejaVu) for UTF-8 and smaller size
        if (method_exists($pdf, 'SetFont')) $pdf->SetFont('dejavusans', '', 9);
        $pdf->writeHTML($html, true, false, true, false, '');

        $filename = 'laporan_peminjaman_' . date('Ymd_His') . '.pdf';
        // Output as download
        $pdf->Output($filename, 'D');
    }

    /**
     * AJAX endpoint for DataTables: return JSON rows for laporan
     */
    public function get_laporan()
    {
        $start = $this->input->get('tanggal_awal') ?: null;
        $end = $this->input->get('tanggal_akhir') ?: null;
        $type = $this->input->get('tipe_laporan') ?: null;

        // Get transactions for AJAX (only approved items - exclude pending approvals)
        $rows = $this->Peminjaman_model->get_loan_transactions_with_details(null, false);

        $out = [];
        foreach ($rows as $r) {
            $ok = true;
            // normalize date field name
            $tglPin = !empty($r->TanggalPinjam) ? $r->TanggalPinjam : ( !empty($r->tanggal_pinjam) ? $r->tanggal_pinjam : null );
            $tglKembali = !empty($r->TanggalKembali) ? $r->TanggalKembali : ( !empty($r->tanggal_kembali) ? $r->tanggal_kembali : null );

            if ($start) {
                if (!$tglPin || strtotime($tglPin) < strtotime($start)) $ok = false;
            }
            if ($end && $ok) {
                if (!$tglPin || strtotime($tglPin) > strtotime($end)) $ok = false;
            }
            if ($type && $ok && $type !== 'semua' && $type !== 'Semua Peminjaman') {
                if ($type === 'aktif' && !empty($tglKembali)) $ok = false;
                if ($type === 'kembali' && empty($tglKembali)) $ok = false;
            }

            if (!$ok) continue;

            // build row array with multiple key names used by frontend
            $row = [];
            $row['PeminjamanID'] = isset($r->PeminjamanID) ? $r->PeminjamanID : null;
            $row['kode_peminjaman'] = isset($r->Kode) ? $r->Kode : (isset($r->kode) ? $r->kode : $row['PeminjamanID']);
            $row['nama_peminjam'] = isset($r->nama_peminjam) ? $r->nama_peminjam : (isset($r->NamaPeminjam) ? $r->NamaPeminjam : null);
            $row['NamaPeminjam'] = $row['nama_peminjam'];
            $row['kelas'] = isset($r->kelas) ? $r->kelas : (isset($r->Kelas) ? $r->Kelas : null);

            // alat and jumlah may be returned as comma-separated lists by model
            if (isset($r->nama_alat_list)) {
                $list = is_string($r->nama_alat_list) ? array_map('trim', explode(',', $r->nama_alat_list)) : (array)$r->nama_alat_list;
                $row['nama_alat_list'] = $list;
                $row['NamaAlat'] = implode(', ', $list);
            } elseif (isset($r->NamaAlat)) {
                $row['NamaAlat'] = $r->NamaAlat;
                $row['nama_alat_list'] = [$r->NamaAlat];
            } else {
                $row['nama_alat_list'] = [];
                $row['NamaAlat'] = '';
            }

            if (isset($r->jumlah_list)) {
                $jlist = is_string($r->jumlah_list) ? array_map('trim', explode(',', $r->jumlah_list)) : (array)$r->jumlah_list;
                $row['jumlah_list'] = $jlist;
                $row['Jumlah'] = implode(', ', $jlist);
            } elseif (isset($r->jumlah_pinjam)) {
                $row['Jumlah'] = $r->jumlah_pinjam;
                $row['jumlah_list'] = [$r->jumlah_pinjam];
            } else {
                $row['jumlah_list'] = [];
                $row['Jumlah'] = '';
            }

            $row['TanggalPinjam'] = $tglPin;
            $row['tanggal_pinjam'] = $tglPin;
            $row['TanggalKembali'] = $tglKembali;
            $row['tanggal_kembali'] = $tglKembali;

            // include actual return timestamp and any stored fine/late fields if present
            $row['tanggal_pengembalian_real'] = isset($r->tanggal_pengembalian_real) ? $r->tanggal_pengembalian_real : (isset($r->TanggalPengembalianReal) ? $r->TanggalPengembalianReal : (isset($r->tanggal_pengembalian) ? $r->tanggal_pengembalian : (isset($r->TanggalPengembalian) ? $r->TanggalPengembalian : null)));
            $row['denda'] = isset($r->denda) ? $r->denda : (isset($r->Denda) ? $r->Denda : null);
            $row['terlambat'] = isset($r->terlambat) ? $r->terlambat : (isset($r->Terlambat) ? $r->Terlambat : null);

            $row['Status'] = isset($r->Status) ? $r->Status : (isset($r->status) ? $r->status : null);
            $row['status'] = $row['Status'];

            $out[] = $row;
        }

        $this->output->set_content_type('application/json')->set_output(json_encode(['success' => true, 'rows' => $out]));
    }

    public function approve() {
        $data['title'] = 'Approve Peminjaman';
        // Use model helper which already handles different schema variants
        // and returns all transactions (including pending) for approval view.
        $this->load->model('Peminjaman_model');
        $data['headers'] = $this->Peminjaman_model->get_all_loan_transactions_with_details();
        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('peminjaman/approve', $data);
        $this->load->view('templates/footer');
    }

    public function view($id = null) {
        if (!$id) {
            show_404();
        }

        $data['title'] = 'Detail Peminjaman';
        $data['header'] = $this->Peminjaman_model->getById($id);
        $data['details'] = $this->Peminjaman_model->get_details($id);

        if (!$data['header']) {
            show_404();
        }

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('peminjaman/view', $data);
        $this->load->view('templates/footer');
    }

    public function edit_transaksi($id = null) {
        if (!$id) {
            show_404();
        }

        $data['title'] = 'Edit Peminjaman';
        $data['header'] = $this->Peminjaman_model->getById($id);

        if (!$data['header']) {
            show_404();
        }

        $this->form_validation->set_rules('status', 'Status', 'required');

        if ($this->form_validation->run() == false) {
            $this->load->view('templates/header', $data);
            $this->load->view('templates/sidebar');
            $this->load->view('templates/topbar');
            $this->load->view('peminjaman/form', $data);
            $this->load->view('templates/footer');
        } else {
            $update_data = array(
                'Status' => $this->input->post('status'),
                'TanggalKembali' => $this->input->post('tanggal_kembali')
            );

            if ($this->Peminjaman_model->update($id, $update_data)) {
                $this->session->set_flashdata('message', '<div class="alert alert-success">Data peminjaman berhasil diperbarui!</div>');
            } else {
                $this->session->set_flashdata('message', '<div class="alert alert-danger">Gagal memperbarui data!</div>');
            }
            redirect('peminjaman');
        }
    }


    public function approve_action($id = null, $status = null) {
        if (!$id || !$status) {
            show_404();
        }

        // Validate status (1 for approved, 2 for rejected)
        if ($status != 1 && $status != 2) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Status tidak valid!</div>');
            redirect('peminjaman/approve');
        }

        // For approval actions, we should update the peminjaman table directly
        // Check which status column exists in the table
        $status_field = 'Status'; // Default
        if ($this->db->field_exists('status', 'peminjaman')) {
            $status_field = 'status';
        }

        // Determine which approval column exists (support both `approval_status` and `approvalStatus`)
        $approval_column = null;
        if ($this->db->field_exists('approval_status', 'peminjaman')) {
            $approval_column = 'approval_status';
        } elseif ($this->db->field_exists('approvalStatus', 'peminjaman')) {
            $approval_column = 'approvalStatus';
        }

        if ($approval_column) {
            // If an approval column exists, update it and the status field
            $update_data = array(
                $approval_column => $status
            );

            // Also update the status field based on approval
            if ($status == 1) { // If approved
                $update_data[$status_field] = 1; // Set to active/ongoing loan
                // Also write numeric status to common variants for compatibility
                if ($this->db->field_exists('status', 'peminjaman')) $update_data['status'] = 1;
                if ($this->db->field_exists('Status', 'peminjaman')) $update_data['Status'] = 1;
            } else { // If rejected
                $update_data[$status_field] = 2; // Set to rejected
                if ($this->db->field_exists('status', 'peminjaman')) $update_data['status'] = 2;
                if ($this->db->field_exists('Status', 'peminjaman')) $update_data['Status'] = 2;
            }
        } else {
            // If no approval_status column, only update the status field
            $update_data = array(
                $status_field => $status
            );
        }

        // Fetch previous state so we can adjust stock if approval status changes
        $previous_row = $this->Peminjaman_model->getById($id);

        // Update directly in the peminjaman table
        // Ensure database column expected by triggers exists to avoid "Unknown column 'tanggal_pengembalian_real' in 'NEW'" errors
        if (!$this->db->field_exists('tanggal_pengembalian_real', 'peminjaman')) {
            // Try to add the column; if this fails, abort with an error message
            $alter_sql = "ALTER TABLE `peminjaman` ADD COLUMN `tanggal_pengembalian_real` DATETIME NULL";
            $ok = @ $this->db->query($alter_sql);
            if ($ok === false) {
                $msg = 'Gagal memperbarui struktur database: kolom tanggal_pengembalian_real tidak dapat dibuat. Hubungi admin.';
                if ($this->input->is_ajax_request()) {
                    $this->output->set_content_type('application/json')->set_output(json_encode(['success' => false, 'message' => $msg]));
                } else {
                    $this->session->set_flashdata('message', '<div class="alert alert-danger">' . $msg . '</div>');
                    redirect('peminjaman/approve');
                }
                return;
            }
        }

        // Perform update and stock adjustments inside a DB transaction
        $this->db->trans_begin();
        $this->db->where('PeminjamanID', $id);
        $ok = $this->db->update('peminjaman', $update_data);

        // Normalize previous and new status values (handle numeric and textual variants)
        $raw_prev = isset($previous_row->Status) ? $previous_row->Status : (isset($previous_row->status) ? $previous_row->status : null);
        $raw_new = $status;

        $normalize_status = function($s) {
            if ($s === null) return null;
            if (is_numeric($s)) return (int)$s;
            $low = strtolower((string)$s);
            if (strpos($low, 'dipinjam') !== false || strpos($low, 'aktif') !== false) return 1;
            if (strpos($low, 'kembali') !== false || strpos($low, 'dikembalikan') !== false) return 0;
            if (strpos($low, 'ditolak') !== false || strpos($low, 'tolak') !== false) return 2;
            // fallback: try extract first integer
            if (preg_match('/\d+/', $low, $m)) return (int)$m[0];
            return null;
        };

        $prev_status = $normalize_status($raw_prev);
        $new_status = $normalize_status($raw_new);

        // If status changed and we need to adjust stock, do checks first
        if ($ok && $prev_status !== $new_status) {
            if (!isset($this->Alat_model)) $this->load->model('Alat_model');
            $details = $this->Peminjaman_model->get_details($id);

            // If approving (new_status == 1), ensure enough stock then decrease
            if ($new_status == 1) {
                foreach ($details as $d) {
                    if (!isset($d->id_alat) || !isset($d->jumlah_pinjam)) continue;
                    $alat = $this->Alat_model->get_by_id($d->id_alat);
                    $need = (int)$d->jumlah_pinjam;
                    $available = isset($alat->jumlah) ? (int)$alat->jumlah : 0;
                    if ($available < $need) {
                        $this->db->trans_rollback();
                        $msg = 'Stok untuk "' . ($alat->nama_alat ?? 'alat') . '" tidak cukup. Tersedia: ' . $available . ', dibutuhkan: ' . $need;
                        if ($this->input->is_ajax_request()) {
                            $this->output->set_content_type('application/json')->set_output(json_encode(['success' => false, 'message' => $msg]));
                        } else {
                            $this->session->set_flashdata('message', '<div class="alert alert-danger">' . $msg . '</div>');
                            redirect('peminjaman/approve');
                        }
                        return;
                    }
                }

                // All checks passed - decrement stock
                foreach ($details as $d) {
                    $alat_id = isset($d->id_alat) ? $d->id_alat : (isset($d->alat_id) ? $d->alat_id : null);
                    $qty = isset($d->jumlah_pinjam) ? (int)$d->jumlah_pinjam : (isset($d->Jumlah) ? (int)$d->Jumlah : (isset($d->jumlah) ? (int)$d->jumlah : 0));
                    if ($alat_id && $qty > 0) {
                        $this->Alat_model->kurangi_stok($alat_id, $qty);
                    }
                }
            }

            // If rejecting (prev_status was 1 and new_status is 2), restore stock
            if ($prev_status == 1 && $new_status == 2) {
                foreach ($details as $d) {
                    $alat_id = isset($d->id_alat) ? $d->id_alat : (isset($d->alat_id) ? $d->alat_id : null);
                    $qty = isset($d->jumlah_pinjam) ? (int)$d->jumlah_pinjam : (isset($d->Jumlah) ? (int)$d->Jumlah : (isset($d->jumlah) ? (int)$d->jumlah : 0));
                    if ($alat_id && $qty > 0) {
                        $this->Alat_model->tambah_stok($alat_id, $qty);
                    }
                }
            }

            // Also handle case where a previously rejected request (status 2) is approved (status 1)
            // In this case, we need to decrease stock since it was previously restored
            if ($prev_status == 2 && $new_status == 1) {
                foreach ($details as $d) {
                    if (!isset($d->id_alat) || !isset($d->jumlah_pinjam)) continue;
                    $alat = $this->Alat_model->get_by_id($d->id_alat);
                    $need = (int)$d->jumlah_pinjam;
                    $available = isset($alat->jumlah) ? (int)$alat->jumlah : 0;
                    if ($available < $need) {
                        $this->db->trans_rollback();
                        $msg = 'Stok untuk "' . ($alat->nama_alat ?? 'alat') . '" tidak cukup. Tersedia: ' . $available . ', dibutuhkan: ' . $need;
                        if ($this->input->is_ajax_request()) {
                            $this->output->set_content_type('application/json')->set_output(json_encode(['success' => false, 'message' => $msg]));
                        } else {
                            $this->session->set_flashdata('message', '<div class="alert alert-danger">' . $msg . '</div>');
                            redirect('peminjaman/approve');
                        }
                        return;
                    }
                }

                // All checks passed - decrement stock
                foreach ($details as $d) {
                    $alat_id = isset($d->id_alat) ? $d->id_alat : (isset($d->alat_id) ? $d->alat_id : null);
                    $qty = isset($d->jumlah_pinjam) ? (int)$d->jumlah_pinjam : (isset($d->Jumlah) ? (int)$d->Jumlah : (isset($d->jumlah) ? (int)$d->jumlah : 0));
                    if ($alat_id && $qty > 0) {
                        $this->Alat_model->kurangi_stok($alat_id, $qty);
                    }
                }
            }
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            $result = false;
        } else {
            $this->db->trans_commit();
            $result = $ok;
        }

        if ($this->input->is_ajax_request()) {
            if ($result) {
                $status_text = $status == 1 ? 'disetujui' : 'ditolak';
                $this->output->set_content_type('application/json')->set_output(json_encode(['success' => true, 'message' => 'Data peminjaman berhasil ' . $status_text . '!']));
            } else {
                $this->output->set_content_type('application/json')->set_output(json_encode(['success' => false, 'message' => 'Gagal memperbarui data!']));
            }
            return;
        }

        if ($result) {
            $status_text = $status == 1 ? 'disetujui' : 'ditolak';
            $this->session->set_flashdata('message', '<div class="alert alert-success">Data peminjaman berhasil '.$status_text.'!</div>');
        } else {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Gagal memperbarui data!</div>');
        }
        redirect('peminjaman/approve');
    }

    /**
     * Search for loan by borrower name and redirect appropriately
     */
    public function cari_peminjaman()
    {
        $nama_peminjam = $this->input->post('nama_peminjam');

        if ($nama_peminjam) {
            // Check for pending (not yet approved) loans first
            $pending_loans = $this->Peminjaman_model->get_pending_loans_by_borrower($nama_peminjam);

            if (!empty($pending_loans)) {
                // Show message that loans are pending approval
                $data['title'] = 'Daftar Peminjaman';
                $data['peminjaman'] = null;
                $data['details'] = null;
                $data['search_results'] = null;

                $this->session->set_flashdata('info', 'Semua peminjaman untuk ' . $nama_peminjam . ' belum disetujui.');

                $this->load->view('templates/header', $data);
                $this->load->view('templates/sidebar');
                $this->load->view('templates/topbar');
                $this->load->view('peminjaman/daftar', $data);
                $this->load->view('templates/footer');
            } else {
                // Search for active loans by borrower name
                $active_list = $this->Peminjaman_model->get_active_loans_by_borrower_all($nama_peminjam);

                if (!empty($active_list)) {
                    // If exactly one active loan is found, store the ID in session and redirect to pengembalian/pengajuan_pengembalian
                    if (count($active_list) === 1) {
                        $loan = $active_list[0];
                        $this->session->set_userdata('current_loan_id', (int)$loan->PeminjamanID);
                        redirect('pengembalian/pengajuan_pengembalian', 'refresh');
                    } else {
                        // Multiple loans found - show them on the same page
                        $data['title'] = 'Daftar Peminjaman';
                        $peminjaman = $active_list[0];
                        $data['peminjaman'] = $peminjaman;
                        $data['details'] = $this->Peminjaman_model->get_details($peminjaman->PeminjamanID);
                        $data['search_results'] = $active_list;

                        $this->load->view('templates/header', $data);
                        $this->load->view('templates/sidebar');
                        $this->load->view('templates/topbar');
                        $this->load->view('peminjaman/daftar', $data);
                        $this->load->view('templates/footer');
                    }
                } else {
                    // No active loans found, check for returned loans
                    $returned_loans = $this->Peminjaman_model->get_returned_loans_by_borrower($nama_peminjam);

                    if (!empty($returned_loans)) {
                        // Returned loans exist and no active loans found. The previous
                        // flash message indicating all loans are returned has been
                        // removed per request.

                        $data['title'] = 'Daftar Peminjaman';
                        $data['peminjaman'] = null;
                        $data['details'] = null;
                        $data['search_results'] = null;

                        $this->load->view('templates/header', $data);
                        $this->load->view('templates/sidebar');
                        $this->load->view('templates/topbar');
                        $this->load->view('peminjaman/daftar', $data);
                        $this->load->view('templates/footer');
                    } else {
                        // No active loans found, show error message on the same page
                        $data['title'] = 'Daftar Peminjaman';
                        $this->session->set_flashdata('error', 'Tidak ditemukan peminjaman aktif untuk nama tersebut.');
                        $data['peminjaman'] = null;
                        $data['details'] = null;
                        $data['search_results'] = null;

                        $this->load->view('templates/header', $data);
                        $this->load->view('templates/sidebar');
                        $this->load->view('templates/topbar');
                        $this->load->view('peminjaman/daftar', $data);
                        $this->load->view('templates/footer');
                    }
                }
            }
        } else {
            // No name provided, redirect back to the daftar page
            redirect('peminjaman/daftar');
        }
    }

    /**
     * Return a single peminjaman header as JSON (used by monitor AJAX)
     */
    public function header_json($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) {
            $this->output->set_status_header(400)->set_content_type('application/json')->set_output(json_encode(['error' => 'Invalid id']));
            return;
        }

        $row = $this->Peminjaman_model->getById($id);
        if (!$row) {
            $this->output->set_status_header(404)->set_content_type('application/json')->set_output(json_encode(['error' => 'Not found']));
            return;
        }

        $details = $this->Peminjaman_model->get_details($id);
        $first = !empty($details) ? $details[0] : null;

        $out = [
            'PeminjamanID' => $id,
            'NamaPeminjam' => isset($row->NamaPeminjam) ? $row->NamaPeminjam : (isset($row->nama_peminjam) ? $row->nama_peminjam : null),
            'Status' => isset($row->Status) ? $row->Status : (isset($row->status) ? $row->status : null),
            'TanggalKembali' => isset($row->TanggalKembali) ? $row->TanggalKembali : (isset($row->tanggal_kembali) ? $row->tanggal_kembali : null),
            'TanggalPinjam' => isset($row->TanggalPinjam) ? $row->TanggalPinjam : (isset($row->tanggal_pinjam) ? $row->tanggal_pinjam : null),
            'NamaAlat' => $first ? (isset($first->nama_alat) ? $first->nama_alat : '') : ''
        ];

        $this->output->set_content_type('application/json')->set_output(json_encode($out));
    }

    /**
     * Show pengajuan peminjaman form
     */
    public function pengajuan()
    {
        $this->load->model('Alat_model');
        $this->load->model('Kelas_model');
        $data['title'] = 'Mengajukan Peminjaman';
        $data['alat_list'] = $this->Alat_model->get_all();
        $data['kelas_list'] = $this->Kelas_model->get_all();

        // If logged-in user is a peminjam, try to fetch their siswa record
        $data['siswa'] = null;
        $sess_level = $this->session->userdata('level');
        if ($sess_level === 'peminjam') {
            $siswa = null;
            $sess_id_user = $this->session->userdata('id_user');
            if (!empty($sess_id_user) && $this->db->table_exists('siswa') && $this->db->field_exists('id_user', 'siswa')) {
                $siswa = $this->db->get_where('siswa', ['id_user' => $sess_id_user])->row_array();
            }
            // Fallback: try to find by name column if id_user lookup didn't find anything
            if (!$siswa && $this->session->userdata('nama') && $this->db->table_exists('siswa')) {
                $name = $this->session->userdata('nama');
                $siswa_fields = $this->db->list_fields('siswa');
                $name_col = null;
                foreach (['nama_lengkap','nama_peminjam','nama','nama_siswa'] as $cand) {
                    foreach ($siswa_fields as $f) {
                        if (strtolower($f) === strtolower($cand)) { $name_col = $f; break 2; }
                    }
                }
                if ($name_col) {
                    $siswa = $this->db->get_where('siswa', [$name_col => $name])->row_array();
                }
            }
            $data['siswa'] = $siswa;
        }

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('peminjaman/pengajuan', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Handle pengajuan submit (basic implementation)
     */
    public function pengajuan_submit()
    {
        $this->load->helper('url');
        $this->load->library('form_validation');

        $this->form_validation->set_rules('nama_peminjam','Nama Siswa','required|trim');
        // allow multiple alat -> arrays
        $this->form_validation->set_rules('alat_id[]','Nama Alat','required');
        $this->form_validation->set_rules('jumlah[]','Jumlah','required');

        if ($this->form_validation->run() == false) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('peminjaman/pengajuan');
            return;
        }

        $nama = $this->input->post('nama_peminjam');
        // If the current user is a peminjam, force the borrower name to the session's full name
        if ($this->session->userdata('level') === 'peminjam') {
            $sess_name = $this->session->userdata('nama');
            if (!empty($sess_name)) {
                $nama = $sess_name;
            }
        }
        $kelas = $this->input->post('kelas');
        $alat_ids = $this->input->post('alat_id'); // array
        $jumlahs = $this->input->post('jumlah'); // array
        $tgl_pinjam = $this->input->post('tanggal_pinjam');
        $tgl_kembali = $this->input->post('tanggal_kembali');

        // Prefer using the logged-in peminjam's siswa record when available.
        $existing_borrower = null;
        if ($this->session->userdata('level') === 'peminjam') {
            $sess_id_user = $this->session->userdata('id_user');
            if (!empty($sess_id_user) && $this->db->field_exists('id_user', 'siswa')) {
                $existing_borrower = $this->db->get_where('siswa', ['id_user' => $sess_id_user])->row();
            }
        }

        // If not found by id_user (or not a peminjam), fall back to name-based lookup
        if (!$existing_borrower) {
            // First, check if the borrower exists in the siswa table (normalize field names)
            if ($this->db->field_exists('nama_peminjam', 'siswa')) {
                $name_col = 'nama_peminjam';
            } elseif ($this->db->field_exists('nama', 'siswa')) {
                $name_col = 'nama';
            } else {
                $siswa_fields = $this->db->list_fields('siswa');
                $candidates = ['nama_peminjam','nama','nama_siswa','name','namasiswa','namaSiswa'];
                $name_col = null;
                foreach ($candidates as $cand) {
                    foreach ($siswa_fields as $f) {
                        if (strtolower($f) === strtolower($cand)) {
                            $name_col = $f;
                            break 2;
                        }
                    }
                }
                if (!$name_col) {
                    $name_col = count($siswa_fields) ? $siswa_fields[0] : 'nama';
                }
            }
            $this->db->where($name_col, $nama);
            $existing_borrower = $this->db->get('siswa')->row();
        }

        if ($existing_borrower) {
            $peminjam_id = isset($existing_borrower->siswa_id) ? $existing_borrower->siswa_id : (isset($existing_borrower->peminjam_id) ? $existing_borrower->peminjam_id : null);

            // If borrower exists but contact info is missing, update it from the form
            $posted_phone = $this->input->post('no_telepon') ?: $this->input->post('telepon');
            $posted_alamat = $this->input->post('alamat');
            $update_data = [];
            if (!empty($posted_phone) && (empty($existing_borrower->no_telepon) || $existing_borrower->no_telepon === '-')) {
                $update_data['no_telepon'] = $posted_phone;
            }
            if (!empty($posted_alamat) && (empty($existing_borrower->alamat) || $existing_borrower->alamat === '-')) {
                $update_data['alamat'] = $posted_alamat;
            }
            if (!empty($update_data)) {
                // Prefer updating by siswa_id if available
                if (isset($peminjam_id)) {
                    $this->db->where('siswa_id', $peminjam_id);
                } elseif ($this->db->field_exists('id_user', 'siswa') && $this->session->userdata('id_user')) {
                    $this->db->where('id_user', $this->session->userdata('id_user'));
                }
                $this->db->update('siswa', $update_data);
            }
        } else {
            $siswa_fields = $this->db->table_exists('siswa') ? $this->db->list_fields('siswa') : [];
            $posted_phone = $this->input->post('no_telepon') ?: $this->input->post('telepon') ?: null;

            $name_candidates = ['nama_lengkap','nama_peminjam','nama','nama_siswa','name','namasiswa','namaSiswa'];
            $name_col = null;
            foreach ($name_candidates as $cand) {
                foreach ($siswa_fields as $f) {
                    if (strtolower($f) === strtolower($cand)) {
                        $name_col = $f;
                        break 2;
                    }
                }
            }
            if (!$name_col) {
                $name_col = count($siswa_fields) ? $siswa_fields[0] : 'nama';
            }

            // Prefer the full name from `users.nama_lengkap` for logged-in users
            $borrower_name = $nama;
            if ($this->session->userdata('id_user')) {
                $uid = $this->session->userdata('id_user');
                    if ($this->db->table_exists('user')) {
                        $u = $this->db->get_where('user', ['id_user' => $uid])->row();
                    if (!empty($u)) {
                        if (isset($u->nama_lengkap) && !empty($u->nama_lengkap)) $borrower_name = $u->nama_lengkap;
                        elseif (isset($u->nama) && !empty($u->nama)) $borrower_name = $u->nama;
                    }
                }
            }

            $borrower_data = [];
            $borrower_data[$name_col] = $borrower_name;
            if (in_array('alamat', $siswa_fields)) $borrower_data['alamat'] = $this->input->post('alamat') ? $this->input->post('alamat') : '-';
            if (in_array('no_telepon', $siswa_fields)) $borrower_data['no_telepon'] = $posted_phone ? $posted_phone : '-';
            if (in_array('kelas', $siswa_fields) || $this->db->field_exists('kelas', 'siswa')) {
                $borrower_data['kelas'] = $kelas;
            }
            if ($this->db->field_exists('id_user', 'siswa') && $this->session->userdata('id_user')) {
                $borrower_data['id_user'] = $this->session->userdata('id_user');
            }

            $this->db->insert('siswa', $borrower_data);
            $peminjam_id = $this->db->insert_id();
        }

        // Insert header - use the correct foreign-key column for borrower (siswa)
        $fk_col = $this->db->field_exists('siswa_id', 'peminjaman') ? 'siswa_id' : (
            $this->db->field_exists('peminjam_id', 'peminjaman') ? 'peminjam_id' : 'siswa_id'
        );
        $header = [
            $fk_col => $peminjam_id,
            'Status' => 0
        ];

        // Only add date fields if the columns exist in the table
        if ($this->db->field_exists('TanggalPinjam', 'peminjaman')) {
            $header['TanggalPinjam'] = $tgl_pinjam;
        } elseif ($this->db->field_exists('tanggal_pinjam', 'peminjaman')) {
            $header['tanggal_pinjam'] = $tgl_pinjam;
        }

        if ($this->db->field_exists('TanggalKembali', 'peminjaman')) {
            $header['TanggalKembali'] = $tgl_kembali;
        } elseif ($this->db->field_exists('tanggal_kembali', 'peminjaman')) {
            $header['tanggal_kembali'] = $tgl_kembali;
        }

        // Only add kelas if the column exists in the table
        if ($this->db->field_exists('kelas', 'peminjaman')) {
            $header['kelas'] = $kelas;
        }

        $this->db->insert('peminjaman', $header);
        $insert_id = $this->db->insert_id();

        if ($insert_id) {
            // Insert multiple details (if provided)
            if (is_array($alat_ids) && count($alat_ids) > 0) {
                for ($i = 0; $i < count($alat_ids); $i++) {
                    $aid = $alat_ids[$i];
                    $j = isset($jumlahs[$i]) ? (int)$jumlahs[$i] : 1;
                    if (empty($aid)) continue;
                    $detail = [
                        'PeminjamanID' => $insert_id,
                        'id_alat' => $aid,
                        'jumlah_pinjam' => $j
                    ];
                    $this->db->insert('peminjaman_detail', $detail);
                }
            }

            // Get the inserted data to show in receipt
            $this->db->select('peminjaman.*, peminjam.*');
            $this->db->from('peminjaman');
            // join siswa table as peminjam so existing alias-based selects work
            $this->db->join('siswa as peminjam', 'peminjam.siswa_id = peminjaman.siswa_id', 'left');
            $this->db->where('peminjaman.PeminjamanID', $insert_id);
            $receipt_data = $this->db->get()->row();

            // Normalize borrower fields so views can rely on `nama_peminjam`, `alamat`, `no_telepon`
            if ($receipt_data) {
                // helper to find a property case-insensitively
                $find_prop_ci = function($obj, $candidates) {
                    foreach ($candidates as $cand) {
                        foreach ($obj as $k => $v) {
                            if (strtolower($k) === strtolower($cand)) return $k;
                        }
                    }
                    return null;
                };

                $props = (array)$receipt_data;
                $name_key = $find_prop_ci($props, ['nama_peminjam','nama','nama_siswa','nama_lengkap','name']);
                if ($name_key && !isset($receipt_data->nama_peminjam)) {
                    $receipt_data->nama_peminjam = $props[$name_key];
                }
                // If still no name, but there is an id_user reference, fetch user's nama_lengkap
                if (empty($receipt_data->nama_peminjam)) {
                    $id_key = $find_prop_ci($props, ['id_user','user_id','iduser','id_user']);
                    if ($id_key && !empty($props[$id_key])) {
                        $u = $this->db->select('nama_lengkap')->get_where('user', array('id_user' => $props[$id_key]))->row_array();
                        if ($u && !empty($u['nama_lengkap'])) {
                            $receipt_data->nama_peminjam = $u['nama_lengkap'];
                        }
                    }
                }
                $addr_key = $find_prop_ci($props, ['alamat','address','alamat_siswa']);
                if ($addr_key && !isset($receipt_data->alamat)) $receipt_data->alamat = $props[$addr_key];
                $phone_key = $find_prop_ci($props, ['no_telepon','telepon','no_hp','hp','phone','no_telp','telp']);
                if ($phone_key && !isset($receipt_data->no_telepon)) $receipt_data->no_telepon = $props[$phone_key];
            }

            // Get details for the receipt
            $this->load->model('Alat_model');
            $receipt_details = $this->Peminjaman_model->get_details($insert_id);

            // Prepare data for receipt view
            $data['receipt'] = $receipt_data;
            $data['details'] = $receipt_details;
            $data['title'] = 'Struk Peminjaman';

            $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan berhasil dikirim.</div>');

            // Load receipt view instead of redirecting to peminjaman
            $this->load->view('templates/header', $data);
            $this->load->view('templates/sidebar');
            $this->load->view('templates/topbar');
            $this->load->view('peminjaman/struk', $data);
            $this->load->view('templates/footer');
            return;
        }

        $this->session->set_flashdata('message', '<div class="alert alert-danger">Gagal mengirim pengajuan.</div>');
        redirect('peminjaman/pengajuan');
    }
}