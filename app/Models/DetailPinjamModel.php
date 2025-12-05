<?php
namespace App\Models;

use CodeIgniter\Model;

class DetailPinjamModel extends Model
{
    protected $table = 'detail_pinjam';
    protected $primaryKey = 'id';
    protected $allowedFields = ['id_peminjaman', 'id_buku', 'jumlah_pinjam'];
    protected $useTimestamps = false;
    protected $returnType = 'array';
}