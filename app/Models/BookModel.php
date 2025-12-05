<?php
namespace App\Models;

use CodeIgniter\Model;

class BookModel extends Model
{
    protected $table = 'books';
    protected $primaryKey = 'id';
    protected $allowedFields = ['judul_buku', 'penerbit', 'tahun_terbit', 'created_by'];
    protected $useTimestamps = false;
    protected $returnType = 'array';

    public function getBooks()
    {
        $db = \Config\Database::connect();

        // Cek koneksi
        try {
            $books = $this->findAll();
            log_message('debug', 'Query result: ' . json_encode($books));
            return $books;
        } catch (\Exception $e) {
            log_message('error', 'Database error: ' . $e->getMessage());
            return [];
        }
    }
}