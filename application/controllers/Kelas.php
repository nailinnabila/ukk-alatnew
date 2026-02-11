<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kelas extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('Kelas_model');
        $this->load->library('form_validation');
        $this->load->helper(['url']);
        $this->load->helper(['form']);

        // normalize level similar to sidebar
        $level = $this->session->userdata('level');
        $level = is_string($level) ? strtolower($level) : '';
        if ($level === 'kasir') $level = 'petugas';
        if ($level === 'administrator') $level = 'admin';

        // restrict access to admin only
        if (!$this->session->userdata('logged_in') || $level !== 'admin') {
            $this->session->set_flashdata('error', 'Akses ditolak: hanya admin.');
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
        $data['title'] = 'Data Kelas';
        $data['kelas'] = $this->Kelas_model->get_all();

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('kelas/index', $data);
        $this->load->view('templates/footer');
    }

    public function create()
    {
        $data['title'] = 'Tambah Kelas';

        $this->form_validation->set_rules('nama_kelas', 'Nama Kelas', 'required|trim');

        if ($this->form_validation->run() === FALSE) {
            $this->load->view('templates/header', $data);
            $this->load->view('templates/sidebar');
            $this->load->view('templates/topbar');
            $this->load->view('kelas/form', $data);
            $this->load->view('templates/footer');
            return;
        }

        $insert = [
            'nama_kelas' => $this->input->post('nama_kelas', true)
        ];

        $this->Kelas_model->insert($insert);
        $this->session->set_flashdata('success', 'Kelas berhasil ditambahkan');
        redirect('kelas');
    }

    public function edit($id = null)
    {
        $id = $id ? $id : $this->input->post('kelas_id');
        if (empty($id)) show_404();

        $data['kelas'] = $this->Kelas_model->get_by_id($id);
        if (empty($data['kelas'])) show_404();
        $data['title'] = 'Edit Kelas';

        $this->form_validation->set_rules('nama_kelas', 'Nama Kelas', 'required|trim');

        if ($this->form_validation->run() === FALSE) {
            $this->load->view('templates/header', $data);
            $this->load->view('templates/sidebar');
            $this->load->view('templates/topbar');
            $this->load->view('kelas/form', $data);
            $this->load->view('templates/footer');
            return;
        }

        $update = [
            'nama_kelas' => $this->input->post('nama_kelas', true)
        ];

        $this->Kelas_model->update($id, $update);
        $this->session->set_flashdata('success', 'Kelas berhasil diperbarui');
        redirect('kelas');
    }

    public function delete($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) show_404();

        $this->Kelas_model->delete($id);
        $this->session->set_flashdata('success', 'Kelas berhasil dihapus');
        redirect('kelas');
    }
}
