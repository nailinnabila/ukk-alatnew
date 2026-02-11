<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * User management controller
 *
 * @property CI_Session $session
 * @property CI_Form_validation $form_validation
 * @property CI_Input $input
 * @property CI_Loader $load
 * @property User_model $user_model
 */
class User extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('User_model', 'user_model');
        $this->load->library(['session', 'form_validation']);
        $this->load->helper(['url', 'form']);

        // Check if user is logged in
        if (!$this->session->userdata('logged_in')) {
            redirect('auth');
        }

        // Check if user has admin level
        if ($this->session->userdata('level') !== 'admin') {
            show_error('Anda tidak memiliki akses ke halaman ini.', 403, 'Akses Ditolak');
        }
    }
    public function index()
    {
        $data['title'] = 'Manajemen User';
        $data['users'] = $this->user_model->get_all();

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar', $data);
        $this->load->view('templates/topbar', $data);
        $this->load->view('user/index', $data);
        $this->load->view('templates/footer');
    }

    public function tambah()
    {
        $this->load->library('form_validation');

        $this->form_validation->set_rules('nama', 'Nama', 'required|trim');
        $this->form_validation->set_rules('username', 'Username', 'required|trim|is_unique[user.username]');
        $this->form_validation->set_rules('email', 'Email', 'trim|valid_email');
        $this->form_validation->set_rules('password', 'Password', 'required|trim|min_length[4]');
        $this->form_validation->set_rules('level', 'Level', 'required|trim|in_list[admin,petugas,peminjam]', [
            'in_list' => 'Level harus admin, petugas, atau peminjam'
        ]);

        if ($this->form_validation->run() == false) {
            $data['title'] = 'Tambah User';

            $this->load->view('templates/header', $data);
            $this->load->view('templates/sidebar', $data);
            $this->load->view('templates/topbar', $data);
            $this->load->view('user/form_tambah', $data);
            $this->load->view('templates/footer');
        } else {
                // normalize level explicitly so posted 'peminjam' is preserved
                $level = $this->input->post('level', true);
                if ($level === 'kasir') $level = 'petugas';
                // if no level chosen, default to 'peminjam' instead of 'petugas'
                if (empty($level)) $level = 'peminjam';

                $data = [
                    'nama' => $this->input->post('nama', true),
                    'username' => $this->input->post('username', true),
                    'email' => $this->input->post('email', true),
                    'password' => password_hash($this->input->post('password'), PASSWORD_DEFAULT),
                    'role' => $level  // Changed from 'level' to 'role' to match database column
                ];

            // debug logging: record incoming post and prepared data
            try {
                $logPath = FCPATH . 'application/logs/debug_user_create.log';
                $payload = [
                    'post' => $this->input->post(),
                    'prepared' => $data,
                    'time' => date('c')
                ];
                file_put_contents($logPath, json_encode($payload) . PHP_EOL, FILE_APPEND | LOCK_EX);
            } catch (Exception $e) {
                // ignore logging errors
            }

            $insert_id = $this->user_model->insert($data);

            // fetch saved row and append to log for verification
            try {
                $saved = $this->user_model->get_by_id($insert_id);
                file_put_contents(FCPATH . 'application/logs/debug_user_create.log', json_encode(['saved' => $saved, 'time' => date('c')]) . PHP_EOL, FILE_APPEND | LOCK_EX);
            } catch (Exception $e) {
                // ignore
            }

            $this->session->set_flashdata('message', 'User berhasil ditambahkan!');
            redirect('user');
        }
    }

    public function edit($id = null)
    {
        if (!$id) redirect('user');

        $user = $this->user_model->get_by_id($id);
        if (!$user) {
            show_404();
            return;
        }

        $this->load->library('form_validation');

        $this->form_validation->set_rules('nama', 'Nama', 'required|trim');
        $this->form_validation->set_rules('username', 'Username', 'required|trim|callback_username_check[' . $id . ']');
        $this->form_validation->set_rules('email', 'Email', 'trim|valid_email');
        if ($this->input->post('password')) {
            $this->form_validation->set_rules('password', 'Password', 'trim|min_length[4]');
        }
        $this->form_validation->set_rules('level', 'Level', 'required|trim|in_list[admin,petugas,peminjam]', [
            'in_list' => 'Level harus admin, petugas, atau peminjam'
        ]);

        if ($this->form_validation->run() == false) {
            $data['title'] = 'Edit User';
            $data['user'] = $user;

            $this->load->view('templates/header', $data);
            $this->load->view('templates/sidebar', $data);
            $this->load->view('templates/topbar', $data);
            $this->load->view('user/form_edit', $data);
            $this->load->view('templates/footer');
        } else {
                // normalize posted level
                $level = $this->input->post('level', true);
                if ($level === 'kasir') $level = 'petugas';
                if ($level === null || $level === '') $level = $user['level'];

                $data = [
                    'nama' => $this->input->post('nama', true),
                    'username' => $this->input->post('username', true),
                    'email' => $this->input->post('email', true),
                    // avoid overwriting existing level with empty value
                    'role' => $level
                ];

            // Only update password if new password is provided
            if ($this->input->post('password')) {
                $data['password'] = password_hash($this->input->post('password'), PASSWORD_DEFAULT);
            }

            // Handle the relationship with the siswa table
            // If user is being changed from peminjam to another role, remove from siswa table
            // If user is being changed to peminjam from another role, add to siswa table
            $old_level = $user['level'];
            $new_level = $level;

            $this->user_model->update($id, $data);

            // Manage siswa table relationship
            if ($old_level === 'peminjam' && $new_level !== 'peminjam') {
                // User was peminjam and is now a different role - remove from siswa table
                $this->load->model('Siswa_model');
                $this->db->where('id_user', $id);
                $this->db->delete('siswa');
            } elseif ($old_level !== 'peminjam' && $new_level === 'peminjam') {
                // User was not peminjam and is now peminjam - add to siswa table if not already exists
                $this->load->model('Siswa_model');

                // Check if already exists in siswa table
                $this->db->where('id_user', $id);
                $existing_siswa = $this->db->get('siswa')->row();

                if (!$existing_siswa) {
                    // Create entry in siswa table
                    $siswa_data = [
                        'nama_peminjam' => $this->input->post('nama', true),
                        'id_user' => $id
                    ];

                    $this->Siswa_model->insert($siswa_data);
                }
            }

            $this->session->set_flashdata('message', 'User berhasil diupdate!');
            redirect('user');
        }
    }

    public function hapus($id = null)
    {
        if (!$id) redirect('user');

        $user = $this->user_model->get_by_id($id);
        if (!$user) {
            show_404();
            return;
        }

        // Prevent deleting own account
        if ($user['id_user'] == $this->session->userdata('id_user')) {
            $this->session->set_flashdata('error', 'Tidak dapat menghapus akun sendiri!');
            redirect('user');
            return;
        }

        $this->user_model->delete($id);
        $this->session->set_flashdata('message', 'User berhasil dihapus!');
        redirect('user');
    }

    /**
     * Set level for a user (quick action). Only admin can access this controller.
     * Usage: user/set_level/{id}/{level}
     */
    public function set_level($id = null, $level = 'petugas')
    {
        if (!$id) redirect('user');

        $user = $this->user_model->get_by_id($id);
        if (!$user) {
            show_404();
            return;
        }

        // only allow specific known levels
        $allowed = ['admin', 'petugas', 'peminjam'];
        if (!in_array($level, $allowed)) {
            $this->session->set_flashdata('error', 'Level tidak valid.');
            redirect('user');
        }

        // Normalize 'kasir' to DB value 'petugas'
        $normalized = $level === 'kasir' ? 'petugas' : $level;

        // Get the old level before updating
        $old_level = $user['level'];

        $this->user_model->update($id, ['role' => $normalized]);

        // Manage siswa table relationship
        if ($old_level === 'peminjam' && $normalized !== 'peminjam') {
            // User was peminjam and is now a different role - remove from siswa table
            $this->load->model('Siswa_model');
            $this->db->where('id_user', $id);
            $this->db->delete('siswa');
        } elseif ($old_level !== 'peminjam' && $normalized === 'peminjam') {
            // User was not peminjam and is now peminjam - add to siswa table if not already exists
            $this->load->model('Siswa_model');

            // Check if already exists in siswa table
            $this->db->where('id_user', $id);
            $existing_siswa = $this->db->get('siswa')->row();

            if (!$existing_siswa) {
                // Create entry in siswa table
                $siswa_data = [
                    'nama_peminjam' => $user['nama'],
                    'id_user' => $id
                ];

                $this->Siswa_model->insert($siswa_data);
            }
        }

        $this->session->set_flashdata('message', 'Level user diperbarui menjadi: ' . ucfirst($level));
        redirect('user');
    }

    public function username_check($username, $user_id)
    {
        if ($this->user_model->is_username_exists($username, $user_id)) {
            $this->form_validation->set_message('username_check', 'Username sudah digunakan.');
            return false;
        }
        return true;
    }
}
