<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Dashboard controller
 *
 * @property CI_Session $session
 * @property CI_Loader $load
 * @property Dashboard_model $dashboard_model
 */
class Dashboard extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->helper('url');

        // jika belum login redirect ke halaman auth
        if (!$this->session->userdata('logged_in')) {
            redirect('auth');
            return;
        }

        // allow admin, petugas, and peminjam to access dashboard
        $lvl = $this->session->userdata('level');
        $lvl = is_string($lvl) ? strtolower(trim($lvl)) : '';
        if ($lvl === 'kasir') $lvl = 'petugas';
        if ($lvl === 'administrator') $lvl = 'admin';

        // Check if user has valid level
        if (!in_array($lvl, ['admin', 'petugas', 'peminjam'])) {
            show_error('Anda tidak memiliki akses ke dashboard.', 403, 'Akses Ditolak');
            return;
        }
    }

    // method yang dipetakan ke /dashboard
    public function index()
    {
        $this->load->model('Dashboard_model');
        $this->load->model('Alat_model');

        $data['title'] = 'Dashboard';

        $level = $this->session->userdata('level');
        $level = is_string($level) ? strtolower($level) : '';
        if ($level === 'kasir') $level = 'petugas';
        if ($level === 'administrator') $level = 'admin';

        if ($level === 'peminjam') {
            // For borrowers: only show nama alat and jumlah peminjam
            $data['barang_tersedia'] = $this->Dashboard_model->get_alat_tersedia();
            $data['jumlah_peminjam'] = $this->Dashboard_model->get_jumlah_peminjam();
        } else {
            // For admin and staff: show all dashboard data
            $data['peminjaman_aktif'] = $this->Dashboard_model->get_peminjaman_aktif();
            $data['alat_habis'] = $this->Dashboard_model->get_alat_habis();

            // Additional data for full dashboard
            $this->load->model('Peminjaman_model');

            // Calculate today's sales (total value of items borrowed today)
            $today = date('Y-m-d');
            $data['total_penjualan'] = 0; // Default value (kept for backward compatibility)

            // (existing total_penjualan calculation preserved)
            if ($this->db->table_exists('peminjaman_detail')) {
                if ($this->db->field_exists('harga', 'alat')) {
                    $this->db->select('SUM(pd.jumlah_pinjam * a.harga) as total_harga');
                    $this->db->from('peminjaman p');
                    $this->db->join('peminjaman_detail pd', 'p.PeminjamanID = pd.PeminjamanID');
                    $this->db->join('alat a', 'pd.id_alat = a.alat_id');

                    if ($this->db->field_exists('TanggalPinjam', 'peminjaman')) {
                        $this->db->where('p.TanggalPinjam', $today);
                        $total_penjualan_result = $this->db->get()->row();
                        $data['total_penjualan'] = $total_penjualan_result ? (int)$total_penjualan_result->total_harga : 0;
                    } else {
                        $date_columns = ['TanggalPinjam', 'tanggal_pinjam', 'tanggal_peminjaman', 'created_at', 'date_created'];
                        foreach ($date_columns as $col) {
                            if ($this->db->field_exists($col, 'peminjaman')) {
                                $this->db->where('p.'.$col, $today);
                                $total_penjualan_result = $this->db->get()->row();
                                $data['total_penjualan'] = $total_penjualan_result ? (int)$total_penjualan_result->total_harga : 0;
                                break;
                            }
                        }
                    }
                } else {
                    $data['total_penjualan'] = 0;
                }
            }

            // Calculate total denda (fine): Rp 1000 per late day for all peminjaman rows
            $data['total_denda'] = 0;
            // Attempt to fetch all peminjaman rows (be tolerant of differing column names)
            if ($this->db->table_exists('peminjaman')) {
                $rows = $this->db->get('peminjaman')->result();
                $now = time();
                foreach ($rows as $r) {
                    // determine expected return date (try common field names)
                    $tExpected = false;
                    if (!empty($r->TanggalKembali)) $tExpected = strtotime($r->TanggalKembali);
                    elseif (!empty($r->tanggal_kembali)) $tExpected = strtotime($r->tanggal_kembali);

                    // determine actual return timestamp if present
                    $tReal = false;
                    if (!empty($r->tanggal_pengembalian_real)) $tReal = strtotime($r->tanggal_pengembalian_real);
                    elseif (!empty($r->TanggalPengembalianReal)) $tReal = strtotime($r->TanggalPengembalianReal);
                    elseif (!empty($r->TanggalPengembalian)) $tReal = strtotime($r->TanggalPengembalian);
                    elseif (!empty($r->tanggal_pengembalian)) $tReal = strtotime($r->tanggal_pengembalian);

                    if ($tExpected) {
                        if ($tReal) {
                            $diffDays = (int) floor(($tReal - $tExpected) / 86400);
                        } else {
                            $diffDays = (int) floor(($now - $tExpected) / 86400);
                        }
                        if ($diffDays > 0) {
                            $data['total_denda'] += $diffDays * 1000;
                        }
                    }
                }
            }

            // Count total items
            $data['jumlah_barang'] = $this->db->count_all_results('alat');

            // Count total borrowers
            $data['jumlah_peminjam'] = $this->Dashboard_model->get_jumlah_peminjam();

            // Count total kelas
            $this->load->model('Kelas_model');
            $data['jumlah_kelas'] = $this->db->count_all('kelas');

            // Count total siswa (students)
            // Prefer using the siswa table if available; fallback to 0
            if ($this->db->table_exists('siswa')) {
                $data['jumlah_siswa'] = (int) $this->db->count_all('siswa');
            } else {
                $data['jumlah_siswa'] = 0;
            }

            // Provide list of available items for admin/petugas dashboards
            // so petugas can see the 'Daftar Barang Tersedia' below the cards.
            $data['barang_tersedia'] = $this->Dashboard_model->get_alat_tersedia();
        }

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('dashboard/dashboard', $data);
        $this->load->view('templates/footer');
    }
}
