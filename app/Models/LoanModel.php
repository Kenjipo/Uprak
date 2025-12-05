<?php
namespace App\Models;

use CodeIgniter\Model;

class LoanModel extends Model
{
    protected $table = 'peminjaman';
    protected $primaryKey = 'id';
    protected $allowedFields = ['id_user', 'tanggal_pinjam', 'tanggal_kembali', 'created_by'];

    public function getLoans()
    {
        return $this->select('peminjaman.*, users.username as nama_user')
            ->join('users', 'users.id = peminjaman.id_user', 'left')
            ->orderBy('peminjaman.created_at', 'DESC')
            ->findAll();
    }

    public function getLoan($id)
    {
        return $this->select('peminjaman.*, users.username as nama_user')
            ->join('users', 'users.id = peminjaman.id_user', 'left')
            ->find($id);
    }
}