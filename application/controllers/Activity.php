<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Activity extends CI_Controller {
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->helper('url');

        // Check if user is logged in and has admin or peminjam level
        if (!$this->session->userdata('logged_in')) {
            redirect('auth');
            return;
        }

        $level = $this->session->userdata('level');
        if ($level !== 'admin' && $level !== 'peminjam') {
            $this->session->set_flashdata('error', 'Akses ditolak: hanya admin atau peminjam.');
            // Redirect peminjam to alat page, others to auth
            if ($level === 'peminjam') {
                redirect('alat');
            } else {
                redirect('auth');
            }
            return;
        }
    }

    public function index()
    {
        // Redirect to logs view which shows DB activity records (or helpful message if table missing)
        redirect('activity/logs');
    }

    /**
     * Display activity records from DB table `activity` if available.
     * Columns: No, User, Aktivitas, Waktu
     */
    public function logs()
    {
        $this->load->model('Activity_model', 'activity_model');
        $data['title'] = 'Log Aktifitas (Records)';

        if (!$this->activity_model->table_exists()) {
            $data['error'] = 'Tabel activity tidak ditemukan. Buat tabel `activity` dengan kolom setidaknya: user, aktivitas, waktu.';
            $data['records'] = [];
        } else {
            // accept optional date range from POST (or GET)
            $start = $this->input->post('start_date');
            $end = $this->input->post('end_date');
            if (empty($start)) $start = $this->input->get('start_date');
            if (empty($end)) $end = $this->input->get('end_date');

            $data['start_date'] = $start;
            $data['end_date'] = $end;

            $data['records'] = $this->activity_model->get_all(1000, $start, $end);
            $data['error'] = '';
        }

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('activity/logs', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Show create form (GET) and handle create (POST)
     */
    public function create()
    {
        $this->load->model('Activity_model', 'activity_model');
        $data['title'] = 'Buat Aktivitas';

        if ($this->input->method() === 'post') {
            $user = $this->input->post('user', true);
            $aktivitas = $this->input->post('aktivitas', true);
            $waktu = $this->input->post('waktu', true);
            if (empty($user) || empty($aktivitas)) {
                $this->session->set_flashdata('error', 'Field user dan aktivitas harus diisi.');
                redirect('activity/create');
                return;
            }
            $ok = $this->activity_model->insert($user, $aktivitas, $waktu ?: null);
            if ($ok) $this->session->set_flashdata('success', 'Aktivitas berhasil dibuat.');
            else $this->session->set_flashdata('error', 'Gagal menyimpan aktivitas (cek konfigurasi tabel).');
            redirect('activity/logs');
            return;
        }

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('activity/create', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Delete an activity record by id
     */
    public function delete($id = null)
    {
        if ($id === null) {
            $this->session->set_flashdata('error', 'ID aktivitas tidak diberikan.');
            redirect('activity/logs');
            return;
        }
        $this->load->model('Activity_model', 'activity_model');
        $ok = $this->activity_model->delete($id);
        if ($ok) $this->session->set_flashdata('success', 'Aktivitas berhasil dihapus.');
        else $this->session->set_flashdata('error', 'Gagal menghapus aktivitas (cek konfigurasi tabel).');
        redirect('activity/logs');
    }

    /**
     * Generate PDF of activity logs
     */
    public function print_pdf()
    {
        // Load the PDF library
        $this->load->library('pdf');

        // Load the model
        $this->load->model('Activity_model', 'activity_model');

        // Get date range from GET parameters
        $start_date = $this->input->get('start_date');
        $end_date = $this->input->get('end_date');

        // Get records with the date range filter
        if (!$this->activity_model->table_exists()) {
            $records = [];
        } else {
            $records = $this->activity_model->get_all(1000, $start_date, $end_date);
        }

        // Create new PDF document
        $pdf = $this->pdf->create();

        // Set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('System');
        $pdf->SetTitle('Laporan Log Aktifitas');
        $pdf->SetSubject('Log Aktifitas');

        // Set default header data
        $pdf->SetHeaderData('', 0, 'Laporan Log Aktifitas', 'Tanggal: ' . date('Y-m-d H:i:s'));

        // Set header and footer fonts
        $pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
        $pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

        // Set default monospaced font
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

        // Set margins
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

        // Set auto page breaks
        $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

        // Set image scale factor
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

        // Add a page
        $pdf->AddPage();

        // Set font
        $pdf->SetFont('helvetica', 'B', 16);

        // Title
        $pdf->Cell(0, 10, 'Laporan Log Aktifitas', 0, 1, 'C');

        // Date range info
        $pdf->SetFont('helvetica', '', 12);
        $date_info = '';
        if ($start_date && $end_date) {
            $date_info = 'Periode: ' . date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date));
        } elseif ($start_date) {
            $date_info = 'Sejak: ' . date('d/m/Y', strtotime($start_date));
        } elseif ($end_date) {
            $date_info = 'Sampai: ' . date('d/m/Y', strtotime($end_date));
        }

        if ($date_info) {
            $pdf->Cell(0, 8, $date_info, 0, 1, 'C');
        }

        $pdf->Ln(10); // Line break

        // Table header
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetFillColor(200, 200, 200); // Gray background for headers

        // Header cells
        $pdf->Cell(15, 8, 'No', 1, 0, 'C', true);
        $pdf->Cell(40, 8, 'User', 1, 0, 'C', true);
        $pdf->Cell(80, 8, 'Aktivitas', 1, 0, 'C', true);
        $pdf->Cell(40, 8, 'Waktu', 1, 0, 'C', true);
        $pdf->Ln(); // Line break after header

        // Table content
        $pdf->SetFont('helvetica', '', 9);

        if (empty($records)) {
            $pdf->Cell(175, 8, 'Tidak ada data aktivitas.', 1, 0, 'C');
            $pdf->Ln();
        } else {
            $no = 1;
            foreach ($records as $r) {
                $user = isset($r['user']) ? $r['user'] : (isset($r['username']) ? $r['username'] : '-');
                $aktivitas = isset($r['aktivitas']) ? $r['aktivitas'] : (isset($r['activity']) ? $r['activity'] : '-');
                $waktu = isset($r['waktu']) ? $r['waktu'] : (isset($r['created_at']) ? $r['created_at'] : '-');

                $pdf->Cell(15, 8, $no++, 1, 0, 'C');
                $pdf->Cell(40, 8, $user, 1, 0, 'L');
                $pdf->Cell(80, 8, $aktivitas, 1, 0, 'L');
                $pdf->Cell(40, 8, $waktu, 1, 0, 'L');
                $pdf->Ln();
            }
        }

        // Output the PDF
        $filename = 'log_aktivitas_' . date('Y-m-d_H-i-s') . '.pdf';
        $pdf->Output($filename, 'D'); // 'D' forces download
    }

    private function tail_file($filepath, $lines = 100)
    {
        if (!is_readable($filepath)) return '';
        $fp = fopen($filepath, 'r');
        $pos = -1;
        $beginning = false;
        $text = '';
        $linecount = 0;
        while ($linecount < $lines) {
            while ($pos * -1 <= ftell($fp)) {
                if (fseek($fp, $pos, SEEK_END) == 0) {
                    $char = fgetc($fp);
                    if ($char === "\n") {
                        $linecount++;
                        if ($linecount === $lines) break 2;
                    }
                } else {
                    $beginning = true;
                    break;
                }
                $pos--;
            }
            if ($beginning) break;
        }
        if ($beginning) rewind($fp);
        $text = stream_get_contents($fp);
        fclose($fp);
        return $text;
    }
}
