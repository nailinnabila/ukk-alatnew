<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Auth controller
 *
 * @property CI_Session $session
 * @property CI_Form_validation $form_validation
 * @property CI_Input $input
 * @property CI_Loader $load
 * @property User_model $user_model
 */
class Auth extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper(['form', 'url']);
        $this->load->library(['form_validation', 'session']);
        $this->load->model('User_model', 'user_model');
    }

    /**
     * Display login form without redirecting logged in users.
     * This is used for explicit "auth/login" links so clicking
     * the welcome "Masuk Aplikasi" button always shows the login
     * form first; submission is handled by index().
     */
    public function login_view()
    {
        $data['title'] = 'Login';
        $this->load->view('templates/header', $data);
        $this->load->view('auth/login', $data);
        $this->load->view('templates/footer');
    }

    // tampilkan form login dan proses login POST
    public function index()
    {
        if ($this->session->userdata('username')) {
            redirect('dashboard');
        }

        // jika form disubmit
        if ($this->input->method() === 'post') {
            // deteksi apakah form mengirim 'nama' (nama lengkap), 'username' atau 'email'
            if ($this->input->post('nama') !== null) {
                $post_field = 'nama';
            } elseif ($this->input->post('username') !== null) {
                $post_field = 'username';
            } else {
                $post_field = ($this->input->post('email') !== null) ? 'email' : 'username';
            }

            // set rule sesuai nama field yang dikirim form
            $label = $post_field === 'nama' ? 'Nama Lengkap' : 'Username';
            $this->form_validation->set_rules($post_field, $label, 'required|trim');
            $this->form_validation->set_rules('password', 'Password', 'required|trim');
            // Role selection removed from form: role is determined from user record

            if ($this->form_validation->run() == false) {
                $data['title'] = 'Login';
                $this->load->view('templates/header', $data);
                $this->load->view('auth/login', $data);
                $this->load->view('templates/footer');
            } else {
                // ambil nilai dari field yang dikirim
                $login_value = $this->input->post($post_field, true);
                $password = $this->input->post('password', true);

                // cari user: if using 'nama' we require exact match on `nama_lengkap`
                if ($post_field === 'nama') {
                    $user = $this->user_model->get_by_nama_lengkap($login_value);
                } else {
                    $user = $this->user_model->get_by_username($login_value);
                }

                if ($user && password_verify($password, $user['password'])) {
                    // detect role/level from user record (db may use 'level' or 'role')
                    $db_role = isset($user['level']) ? $user['level'] : (isset($user['role']) ? $user['role'] : '');

                    // set session dan redirect ke dashboard
                    // normalize role/level and nama for compatibility with older code
                    $detected_level = $db_role;
                    $final_level = $detected_level;

                    $sess = [
                        'id_user' => $user['id_user'],
                        'username' => $user['username'],
                        'nama' => isset($user['nama']) ? $user['nama'] : $user['username'],
                        'email' => isset($user['email']) ? $user['email'] : '',
                        'level' => $final_level,
                        'logged_in' => true
                    ];

                    // If logging in as peminjam, only try to resolve the name from `siswa`
                    // when the user table didn't provide a proper name (avoid overriding
                    // the name coming from user management table).
                    if ($final_level === 'peminjam') {
                        if (empty($sess['nama']) || $sess['nama'] === $user['username']) {
                            $this->load->database();
                            $resolved_name = null;

                            // Try matching by common columns in siswa table
                            $try_cols = ['username', 'nama_peminjam', 'nama', 'name'];
                            foreach ($try_cols as $col) {
                                if ($this->db->field_exists($col, 'siswa')) {
                                    $row = $this->db->get_where('siswa', [$col => $user['username']])->row_array();
                                    if ($row) {
                                        if (isset($row['nama_peminjam']) && $row['nama_peminjam']) $resolved_name = $row['nama_peminjam'];
                                        elseif (isset($row['nama']) && $row['nama']) $resolved_name = $row['nama'];
                                        elseif (isset($row['name']) && $row['name']) $resolved_name = $row['name'];
                                        break;
                                    }
                                }
                            }

                            if ($resolved_name) {
                                $sess['nama'] = $resolved_name;
                            }
                        }
                    }

                    $this->session->set_userdata($sess);

                    // log activity: successful login
                    try {
                        $this->load->model('Activity_model');
                        $uname = isset($user['username']) ? $user['username'] : ($sess['nama'] ?? 'unknown');
                        $level_label = !empty($final_level) ? $final_level : '';
                        $this->Activity_model->insert($uname, 'Login sebagai ' . $level_label);
                    } catch (Exception $e) {
                        // don't break login on logging failure
                    }

                    // Redirect based on user role
                    if ($final_level === 'peminjam') {
                        redirect('dashboard'); // Send borrowers directly to dashboard
                    } else {
                        redirect('dashboard'); // Admin and staff go to dashboard
                    }
                } else {
                    $this->session->set_flashdata('message', 'akun anda salah');
                    redirect('auth');
                }
            }
        } else {
            $data['title'] = 'Login';
            $this->load->view('templates/header', $data);
            $this->load->view('auth/login', $data);
            $this->load->view('templates/footer');
        }
    }

    // logout
    public function logout()
    {
        $this->session->sess_destroy();
        redirect('auth');
    }

    public function registration()
    {
        // Allow access to registration page even if a session exists.
        // Previously this redirected logged-in users to 'dashboard', which
        // caused users who happened to have an active session to be sent
        // away from the registration form. To ensure the "Daftar di sini"
        // link always shows the registration form, do not auto-redirect here.

        // rules disesuaikan dengan kolom tabel: nama, role
        // Username is not required for public registration; allow NULL
        $this->form_validation->set_rules('nama', 'Nama Lengkap', 'required|trim');
        // Role is forced to 'peminjam' for public registration
        $this->form_validation->set_rules('role', 'Role', 'required|trim|in_list[peminjam]', [
            'in_list' => 'Role tidak valid.'
        ]);

        // add email rule only if user table supports email column
        $this->load->database();
        if ($this->db->field_exists('email', 'user')) {
            $this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email|is_unique[user.email]', [
                'is_unique' => 'Email ini sudah terdaftar'
            ]);
        } else {
            $this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email');
        }
        // Additional user details to collect for siswa table
        $this->form_validation->set_rules('kelas', 'Kelas', 'trim');
        $this->form_validation->set_rules('no_telepon', 'No. Telepon', 'trim');
        $this->form_validation->set_rules('alamat', 'Alamat', 'trim');
        $this->form_validation->set_rules('password1', 'Password', 'required|trim|min_length[6]|matches[password2]');
        $this->form_validation->set_rules('password2', 'Ulangi Password', 'required|trim|matches[password1]');

        if ($this->form_validation->run() == false) {
            $data['title'] = 'Kasir Registration';
            $this->load->view('templates/header', $data);
            $this->load->view('auth/registration', $data);
            $this->load->view('templates/footer');
        } else {

                // Force role to 'peminjam' regardless of input
                $role = 'peminjam';

                // Generate a safe username from the full name when not provided.
                // The `user` table requires `username` NOT NULL, so avoid inserting NULL.
                $raw_name = $this->input->post('nama', true);
                $base = strtolower(trim($raw_name));
                $base = preg_replace('/[^a-z0-9]+/i', '_', $base);
                $base = trim($base, '_');
                if ($base === '') $base = 'user';

                // Ensure uniqueness by appending numbers when needed
                $username = $base;
                $suffix = 0;
                while ($this->user_model->is_username_exists($username)) {
                    $suffix++;
                    $username = $base . ($suffix > 1 ? $suffix : '1');
                    if ($suffix > 1000) break; // safety
                }

                $insert = [
                    'username' => $username,
                    'password' => password_hash($this->input->post('password1'), PASSWORD_DEFAULT),
                    'nama' => htmlspecialchars($raw_name),
                    'role' => $role
                ];

            // include email if provided
            $email = $this->input->post('email', true);
            if (!empty($email)) $insert['email'] = $email;

            // Insert user and get the inserted ID
            $user_id = $this->user_model->insert($insert);

            // If the role is peminjam/siswa, also create an entry in the siswa table
            if ($role === 'peminjam') {
                $this->load->model('Siswa_model');

                // Prepare data for siswa table using available columns
                $siswa_fields = $this->db->table_exists('siswa') ? $this->db->list_fields('siswa') : [];
                $siswa_fields_lc = array_map('strtolower', $siswa_fields);

                $siswa_data = [];
                // Name mapping
                if (in_array('nama_lengkap', $siswa_fields_lc)) {
                    $siswa_data['nama_lengkap'] = htmlspecialchars($this->input->post('nama', true));
                } elseif (in_array('nama_peminjam', $siswa_fields_lc)) {
                    $siswa_data['nama_peminjam'] = htmlspecialchars($this->input->post('nama', true));
                } elseif (in_array('nama', $siswa_fields_lc)) {
                    $siswa_data['nama'] = htmlspecialchars($this->input->post('nama', true));
                } else {
                    // fallback: try to insert under 'nama_lengkap'
                    $siswa_data['nama_lengkap'] = htmlspecialchars($this->input->post('nama', true));
                }

                // Link to user
                $siswa_data['id_user'] = $user_id;

                // Kelas
                $kelas_post = $this->input->post('kelas', true);
                if (!empty($kelas_post)) {
                    if (in_array('kelas', $siswa_fields_lc)) $siswa_data['kelas'] = $kelas_post;
                    else {
                        // try common alternatives
                        foreach (['Kelas','kelas_name','kelas_siswa'] as $alt) {
                            if (in_array(strtolower($alt), $siswa_fields_lc)) { $siswa_data[$alt] = $kelas_post; break; }
                        }
                    }
                }

                // No. telepon
                $phone_post = $this->input->post('no_telepon', true);
                if (!empty($phone_post)) {
                    $phone_cols = ['no_telepon','telepon','no_hp','hp','phone','no_telp','telp'];
                    foreach ($phone_cols as $pc) {
                        if (in_array($pc, $siswa_fields_lc)) { $siswa_data[$pc] = $phone_post; break; }
                    }
                }

                // Alamat
                $alamat_post = $this->input->post('alamat', true);
                if (!empty($alamat_post)) {
                    $addr_cols = ['alamat','address','alamat_siswa'];
                    foreach ($addr_cols as $ac) {
                        if (in_array($ac, $siswa_fields_lc)) { $siswa_data[$ac] = $alamat_post; break; }
                    }
                }

                // Attempt to insert into siswa table
                $this->Siswa_model->insert($siswa_data);
            }

            $this->session->set_flashdata('message', '<div class="alert alert-success" role="alert">Akun berhasil dibuat. Silakan login.</div>');
            redirect('auth');
        }
    }
}
