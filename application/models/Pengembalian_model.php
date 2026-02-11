<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pengembalian_model extends CI_Model {

    private $table = 'pengembalian';

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    private function ensure_table_exists()
    {
        if ($this->db->table_exists($this->table)) return;
        $sql = "CREATE TABLE IF NOT EXISTS `pengembalian` (
            `id_pengembalian` INT AUTO_INCREMENT PRIMARY KEY,
            `peminjamanID` INT NOT NULL,
            `tgl_pengembalian` DATETIME DEFAULT NULL,
            `status_pengembalian` ENUM('menunggu','disetujui') DEFAULT 'menunggu',
            INDEX (`peminjamanID`),
            CONSTRAINT `fk_pengembalian_peminjaman` FOREIGN KEY (`peminjamanID`) REFERENCES `peminjaman`(`PeminjamanID`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        try {
            $this->db->query($sql);
        } catch (Exception $e) {
            // ignore; if table creation fails due to privileges, methods will handle missing table
        }
    }

    public function create_request($peminjamanID)
    {
        $this->ensure_table_exists();
        $data = [
            'peminjamanID' => (int)$peminjamanID,
            'tgl_pengembalian' => null,
            'status_pengembalian' => 'menunggu'
        ];
        return $this->db->insert($this->table, $data);
    }

    public function get_pending_requests()
    {
        $this->ensure_table_exists();
        if (!$this->db->table_exists($this->table)) return [];
        // Build richer result set: include borrower (siswa) and equipment details
        // so petugas view can show name, alat, jumlah and pengembalian timestamp.
        $this->db->select('pengembalian.*, p.*, peminjam.nama_lengkap as nama_peminjam, peminjam.kelas as kelas_siswa, GROUP_CONCAT(alat.nama_alat SEPARATOR ", ") as nama_alat_list, GROUP_CONCAT(pd.jumlah_pinjam SEPARATOR ", ") as jumlah_list', FALSE);
        $this->db->from('pengembalian');
        $this->db->join('peminjaman p', 'p.PeminjamanID = pengembalian.peminjamanID', 'left');
        // join siswa table (borrower). Try common PK name `siswa_id` on siswa and peminjaman
        if ($this->db->table_exists('siswa')) {
            // Use left join in case older schemas don't have siswa table
            $this->db->join('siswa peminjam', 'p.siswa_id = peminjam.siswa_id', 'left');
        }
        // join details and alat
        if ($this->db->table_exists('peminjaman_detail')) {
            $this->db->join('peminjaman_detail pd', 'pd.PeminjamanID = p.PeminjamanID', 'left');
            if ($this->db->table_exists('alat')) {
                $this->db->join('alat', 'alat.alat_id = pd.id_alat', 'left');
            }
        }

        // Return all pengembalian rows (pending and approved) so petugas can see current status
        $this->db->group_by('pengembalian.id_pengembalian');
        $this->db->order_by('pengembalian.id_pengembalian', 'DESC');
        return $this->db->get()->result();
    }

    public function get_by_id($id)
    {
        $this->ensure_table_exists();
        if (!$this->db->table_exists($this->table)) return null;
        return $this->db->get_where($this->table, ['id_pengembalian' => (int)$id])->row();
    }

    public function approve($id)
    {
        $this->ensure_table_exists();
        if (!$this->db->table_exists($this->table)) return false;
        $now = date('Y-m-d H:i:s');
        $this->db->where('id_pengembalian', (int)$id);
        return $this->db->update($this->table, ['status_pengembalian' => 'disetujui', 'tgl_pengembalian' => $now]);
    }
}
