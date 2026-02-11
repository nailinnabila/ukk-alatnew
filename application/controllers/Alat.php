<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Alat extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Alat_model');
        $this->load->model('Kategori_model');
        $this->load->library('session');
        $this->load->helper(['url', 'form']);

        // Cek login
        if (!$this->session->userdata('logged_in')) {
            redirect('auth');
            exit;
        }

        // Access control:
        // - Only users with level 'peminjam' may access the public `index` (view list)
        // - Add/edit/delete remain restricted to admin (and optionally peminjam for some cases)
        $method = $this->router->fetch_method();
        $lvl = $this->session->userdata('level');
        $lvl = is_string($lvl) ? strtolower(trim($lvl)) : '';
        if ($lvl === 'kasir') $lvl = 'petugas';
        if ($lvl === 'administrator') $lvl = 'admin';

        if ($method === 'index') {
            // allow peminjam and admin to view the list
            if ($lvl !== 'peminjam' && $lvl !== 'admin') {
                $this->session->set_flashdata('error', 'Akses ditolak: hanya peminjam atau admin dapat melihat daftar alat.');
                redirect('alat');
                exit;
            }
        } else {
            // for other methods, require admin
            if ($lvl !== 'admin') {
                // If user is peminjam, redirect them to the equipment list instead of dashboard
                if ($lvl === 'peminjam') {
                    $this->session->set_flashdata('error', 'Akses ditolak: hanya admin dapat mengelola alat.');
                    redirect('alat');
                    exit;
                }
                $this->session->set_flashdata('error', 'Akses ditolak: hanya admin dapat mengelola alat.');
                redirect('alat');
                exit;
            }
        }
    }

    // ======================
    // TAMPIL DATA ALAT
    // ======================
    public function index()
    {
        $data['title'] = 'Data Alat';
        $data['alat']  = $this->Alat_model->get_all();

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('alat/alat', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Admin management view for Data Alat
     * Accessible only to admin per __construct rules
     */
    public function manage()
    {
        $data['title'] = 'Data Alat';
        $data['alat']  = $this->Alat_model->get_all();

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('alat/alat', $data);
        $this->load->view('templates/footer');
    }

    // ======================
    // TAMBAH ALAT
    // ======================
    public function tambah()
    {
        $data['title'] = 'Tambah Alat';
        $data['kategori_list'] = $this->Kategori_model->get_all();

        if ($this->input->post()) {
            $nama_alat = trim((string)$this->input->post('nama_alat'));

            if ($nama_alat === '') {
                $this->session->set_flashdata('error', 'Nama alat tidak boleh kosong');
                redirect('alat/tambah');
                return;
            }

            if ($this->Alat_model->exists_by_name($nama_alat)) {
                $this->session->set_flashdata('error', 'Nama alat sudah ada');
                redirect('alat/tambah');
                return;
            }

            $kat = (int)$this->input->post('kategori_id');
            $insert = [
                'nama_alat'   => $nama_alat,
                'jumlah'      => (int)$this->input->post('jumlah'),
                'kategori_id' => $kat > 0 ? $kat : null
            ];

            $this->Alat_model->insert($insert);
            $this->session->set_flashdata('success', 'Data alat berhasil ditambahkan');
            redirect('alat');
        }

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('alat/tambah', $data);
        $this->load->view('templates/footer');
    }

    // ======================
    // EDIT ALAT
    // ======================
    public function edit($id)
    {
        $data['title'] = 'Edit Alat';
        $data['alat']  = $this->Alat_model->get_by_id($id);
        $data['kategori_list'] = $this->Kategori_model->get_all();
        // detect selected kategori value from returned row (support multiple column namings)
        $kategori_selected = '';
        $row = $data['alat'];
        if (is_object($row)) {
            if (isset($row->kategori_id)) $kategori_selected = $row->kategori_id;
            elseif (isset($row->KategoriID)) $kategori_selected = $row->KategoriID;
            elseif (isset($row->kategoriID)) $kategori_selected = $row->kategoriID;
            elseif (isset($row->KategoriId)) $kategori_selected = $row->KategoriId;
        } elseif (is_array($row)) {
            if (isset($row['kategori_id'])) $kategori_selected = $row['kategori_id'];
            elseif (isset($row['KategoriID'])) $kategori_selected = $row['KategoriID'];
        }
        $data['kategori_selected'] = $kategori_selected;
        if (!$data['alat']) {
            show_404();
        }

        if ($this->input->post()) {
            $nama_alat = trim((string)$this->input->post('nama_alat'));
            if ($nama_alat === '') {
                $this->session->set_flashdata('error', 'Nama alat tidak boleh kosong');
                redirect('alat/edit/' . $id);
                return;
            }

            $kat = (int)$this->input->post('kategori_id');
            $update = [
                'nama_alat'   => $nama_alat,
                'jumlah'      => (int)$this->input->post('jumlah'),
                'kategori_id' => $kat > 0 ? $kat : null
            ];

            $this->Alat_model->update($id, $update);
            $this->session->set_flashdata('success', 'Data alat berhasil diperbarui');
            redirect('alat');
        }

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('alat/edit', $data);
        $this->load->view('templates/footer');
    }

    // ======================
    // HAPUS ALAT
    // ======================
    public function hapus($id)
    {
        $this->Alat_model->delete($id);
        $this->session->set_flashdata('success', 'Data alat berhasil dihapus');
        redirect('alat');
    }
}
