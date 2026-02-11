<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Profil extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(['session']);
        $this->load->helper(['url']);

        // Only allow peminjam role to access profiling pages
        $level = $this->session->userdata('level');
        // normalize legacy values
        if ($level === 'kasir') $level = 'petugas';
        if ($level !== 'peminjam') {
            $this->session->set_flashdata('error', 'Akses ditolak: hanya peminjam yang dapat melihat profil.');
            redirect('dashboard');
            return;
        }
    }

    public function index()
    {
        $data['title'] = 'Profil Saya';
        $data['user'] = [
            'nama' => $this->session->userdata('nama'),
            'email' => $this->session->userdata('email'),
            'level' => $this->session->userdata('level')
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar');
        $this->load->view('templates/topbar');
        $this->load->view('profil/index', $data);
        $this->load->view('templates/footer');
    }
}
