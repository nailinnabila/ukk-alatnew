<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Siswa extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Siswa_model');
        $this->load->helper('url', 'form');
        $this->load->library('form_validation');
        $this->load->library('session');

        // Check if user is logged in and has admin or peminjam level
        if (!$this->session->userdata('logged_in') ||
            ($this->session->userdata('level') !== 'admin' && $this->session->userdata('level') !== 'peminjam')) {
            $this->session->set_flashdata('error', 'Akses ditolak: hanya admin atau peminjam.');
            redirect('dashboard');
            return;
        }
    }

    public function index() {
        $data['title'] = 'Data Siswa';
        $data['peminjams'] = $this->Siswa_model->getAll(); // Using the dedicated model for siswa

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('siswa/index', $data); // Using view from siswa directory
        $this->load->view('templates/footer');
    }

    // Form tambah siswa
    public function tambah() {
        $this->form_validation->set_rules('nama', 'Nama Siswa', 'required|trim');
        $this->form_validation->set_rules('alamat', 'Alamat', 'required|trim');
        $this->form_validation->set_rules('kelas', 'Kelas', 'required|trim');
        $this->form_validation->set_rules('telepon', 'Nomor Telepon', 'required|trim');

        if ($this->form_validation->run() == false) {
            $data['title'] = 'Tambah Data Siswa';
            $this->load->view('templates/header', $data);
            $this->load->view('templates/sidebar');
            $this->load->view('templates/topbar');
            $this->load->view('siswa/form', $data); // Using view from siswa directory
            $this->load->view('templates/footer');
        } else {
            // Determine actual name column in siswa table
            $siswa_fields = $this->db->list_fields('siswa');
            $name_col = null;
            $candidates = ['nama_peminjam','nama','nama_siswa','nama_lengkap','name','namasiswa'];
            foreach ($candidates as $cand) {
                foreach ($siswa_fields as $f) {
                    if (strtolower($f) === strtolower($cand)) {
                        $name_col = $f;
                        break 2;
                    }
                }
            }
            if (!$name_col) $name_col = (count($siswa_fields) ? $siswa_fields[0] : 'nama_peminjam');

            $data = [];
            $data[$name_col] = $this->input->post('nama');
            if (in_array('alamat', $siswa_fields)) $data['alamat'] = $this->input->post('alamat');
            if (in_array('kelas', $siswa_fields)) $data['kelas'] = $this->input->post('kelas');
            if (in_array('no_telepon', $siswa_fields)) $data['no_telepon'] = $this->input->post('telepon');

            // Add the user ID of the currently logged in user (if available)
            $current_user_id = $this->session->userdata('id_user');
            if (is_numeric($current_user_id) && (int)$current_user_id > 0) {
                if (in_array('id_user', $siswa_fields)) {
                    $data['id_user'] = (int)$current_user_id;
                } else {
                    $candidates = ['user_id','iduser','id'];
                    foreach ($candidates as $cand) {
                        if (in_array($cand, $siswa_fields)) {
                            $data[$cand] = (int)$current_user_id;
                            break;
                        }
                    }
                }
            }

            if ($this->Siswa_model->insert($data)) {
                $this->session->set_flashdata('message', '<div class="alert alert-success">Data siswa berhasil ditambahkan!</div>');
            } else {
                $this->session->set_flashdata('message', '<div class="alert alert-danger">Gagal menambahkan data!</div>');
            }
            redirect('siswa');
        }
    }

    // Form edit siswa
    public function edit($id = null) {
        if (!$id || !$this->Siswa_model->getById($id)) {
            show_404();
        }

        $this->form_validation->set_rules('nama', 'Nama Siswa', 'required|trim');
        $this->form_validation->set_rules('alamat', 'Alamat', 'required|trim');
        $this->form_validation->set_rules('kelas', 'Kelas', 'required|trim');
        $this->form_validation->set_rules('telepon', 'Nomor Telepon', 'required|trim');

        if ($this->form_validation->run() == false) {
            $data['title'] = 'Edit Data Siswa';
            $data['peminjam'] = $this->Siswa_model->getById($id);

            $this->load->view('templates/header', $data);
            $this->load->view('templates/sidebar');
            $this->load->view('templates/topbar');
            $this->load->view('siswa/edit', $data); // Using view from siswa directory
            $this->load->view('templates/footer');
        } else {
            // Determine name column similarly to tambah()
            $siswa_fields = $this->db->list_fields('siswa');
            $name_col = null;
            $candidates = ['nama_peminjam','nama','nama_siswa','nama_lengkap','name','namasiswa'];
            foreach ($candidates as $cand) {
                foreach ($siswa_fields as $f) {
                    if (strtolower($f) === strtolower($cand)) {
                        $name_col = $f;
                        break 2;
                    }
                }
            }
            if (!$name_col) $name_col = (count($siswa_fields) ? $siswa_fields[0] : 'nama_peminjam');

            $data = [];
            $data[$name_col] = $this->input->post('nama');
            if (in_array('alamat', $siswa_fields)) $data['alamat'] = $this->input->post('alamat');
            if (in_array('kelas', $siswa_fields)) $data['kelas'] = $this->input->post('kelas');
            if (in_array('no_telepon', $siswa_fields)) $data['no_telepon'] = $this->input->post('telepon');

            // Add the user ID of the currently logged in user (if available)
            $current_user_id = $this->session->userdata('id_user');
            if (is_numeric($current_user_id) && (int)$current_user_id > 0) {
                if (in_array('id_user', $siswa_fields)) {
                    $data['id_user'] = (int)$current_user_id;
                } else {
                    $candidates = ['user_id','iduser','id'];
                    foreach ($candidates as $cand) {
                        if (in_array($cand, $siswa_fields)) {
                            $data[$cand] = (int)$current_user_id;
                            break;
                        }
                    }
                }
            }

            if ($this->Siswa_model->update($id, $data)) {
                $this->session->set_flashdata('message', '<div class="alert alert-success">Data siswa berhasil diperbarui!</div>');
            } else {
                $this->session->set_flashdata('message', '<div class="alert alert-danger">Gagal memperbarui data!</div>');
            }
            redirect('siswa');
        }
    }

    // Hapus siswa
    public function hapus($id = null) {
        if (!$id) {
            show_404();
        }

        if ($this->Siswa_model->delete($id)) {
            $this->session->set_flashdata('message', '<div class="alert alert-success">Data siswa berhasil dihapus!</div>');
        } else {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Gagal menghapus data!</div>');
        }
        redirect('siswa');
    }
}