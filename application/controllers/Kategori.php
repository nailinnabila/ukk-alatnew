<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kategori extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Kategori_model');
        $this->load->library('form_validation');
        $this->load->library('session');
        $this->load->helper(['url','form']);

        // Check if user is logged in and has admin or peminjam level
        $level = $this->session->userdata('level');
        if (!$this->session->userdata('logged_in') ||
            ($level !== 'admin' && $level !== 'peminjam')) {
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
        $data['title'] = 'Daftar Kategori';
        $data['kategori'] = $this->Kategori_model->get_all();

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('kategori/index', $data);
        $this->load->view('templates/footer');
    }

    public function create()
    {
        $data['title'] = 'Tambah Kategori';

        $this->form_validation->set_rules('nama', 'Nama Kategori', 'required');

        if ($this->form_validation->run() === FALSE) {
            $this->load->view('templates/header', $data);
            $this->load->view('templates/sidebar');
            $this->load->view('templates/topbar');
            $this->load->view('kategori/form', $data);
            $this->load->view('templates/footer');
            return;
        }

        $insert = [
            'nama' => $this->input->post('nama', true)
        ];
        $this->Kategori_model->insert($insert);
        $this->session->set_flashdata('success', 'Kategori berhasil ditambahkan');
        redirect('kategori');
    }

    public function edit($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) show_404();
        $data['kategori'] = $this->Kategori_model->get_by_id($id);
        if (empty($data['kategori'])) show_404();
        $data['title'] = 'Edit Kategori';

        $this->form_validation->set_rules('nama', 'Nama Kategori', 'required');

        if ($this->form_validation->run() === FALSE) {
            $this->load->view('templates/header', $data);
            $this->load->view('templates/sidebar');
            $this->load->view('templates/topbar');
            $this->load->view('kategori/form', $data);
            $this->load->view('templates/footer');
            return;
        }

        $update = [
            'nama' => $this->input->post('nama', true)
        ];
        $this->Kategori_model->update($id, $update);
        $this->session->set_flashdata('success', 'Kategori berhasil diperbarui');
        redirect('kategori');
    }

    public function delete($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) show_404();
        $this->Kategori_model->delete($id);
        $this->session->set_flashdata('success', 'Kategori berhasil dihapus');
        redirect('kategori');
    }
}
