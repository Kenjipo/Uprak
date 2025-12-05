<?php
namespace App\Controllers;

use App\Models\BookModel;
use App\Models\UserModel;
use CodeIgniter\API\ResponseTrait;

class Books extends BaseController
{
    use ResponseTrait;

    public function __construct()
    {
        helper(['form', 'url']);
        
        // Tambahkan header untuk CORS
        header('Access-Control-Allow-Origin: http://localhost:3000'); // Ganti dengan origin frontend
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        // Handle preflight request
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            header('HTTP/1.1 200 OK');
            exit();
        }
    }
    
    public function index()
    {
        $session = \Config\Services::session();
        
        // Debug: Cek session
        log_message('debug', 'Session logged_in: ' . ($session->get('logged_in') ? 'true' : 'false'));
        log_message('debug', 'Session user_id: ' . $session->get('user_id'));
        
        if (!$session->get('logged_in')) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Harus login terlebih dahulu'
            ], 401);
        }

        $model = new BookModel();
        $books = $model->getBooks();
        
        // Debug: Cek data dari database
        log_message('debug', 'Books count: ' . count($books));
        
        return $this->respond([
            'status' => 'success',
            'data' => $books
        ]);
    }
    
    public function show($id = null)
    {
        $model = new BookModel();
        $book = $model->find($id);

        if ($book) {
            return $this->respond([
                'status' => 'success',
                'data' => $book
            ]);
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Buku tidak ditemukan'
        ], 404);
    }
    
    public function create()
    {
        $session = \Config\Services::session();
        if (!$session->get('logged_in')) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Harus login terlebih dahulu'
            ], 401);
        }

        $model = new BookModel();
        $data = [
            'judul_buku' => $this->request->getVar('judul_buku'),
            'penerbit' => $this->request->getVar('penerbit'),
            'tahun_terbit' => $this->request->getVar('tahun_terbit'),
            'created_by' => $session->get('user_id')
        ];

        if ($model->save($data)) {
            return $this->respond([
                'status' => 'success',
                'message' => 'Buku berhasil ditambahkan',
                'data' => $data
            ]);
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Gagal menambahkan buku'
        ], 400);
    }
    
    public function update($id = null)
    {
        $session = \Config\Services::session();

        if (!$session->get('logged_in')) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Harus login terlebih dahulu'
            ], 401);
        }

        $model = new BookModel();
        $data = [
            'judul_buku' => $this->request->getVar('judul_buku'),
            'penerbit' => $this->request->getVar('penerbit'),
            'tahun_terbit' => $this->request->getVar('tahun_terbit')
        ];

        if ($model->update($id, $data)) {
            return $this->respond([
                'status' => 'success',
                'message' => 'Buku berhasil diupdate'
            ]);
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Gagal mengupdate buku'
        ], 400);
    }

    public function delete($id = null)
    {
        $session = \Config\Services::session();

        if (!$session->get('logged_in')) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Harus login terlebih dahulu'
            ], 401);
        }

        $model = new BookModel();
        if ($model->delete($id)) {
            return $this->respond([
                'status' => 'success',
                'message' => 'Buku berhasil dihapus'
            ]);
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Gagal menghapus buku'
        ], 400);
    }

    public function users()
    {
        $session = \Config\Services::session();

        if (!$session->get('logged_in')) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Harus login terlebih dahulu'
            ], 401);
        }

        $userModel = new UserModel();
        $users = $userModel->getAllUsers();

        return $this->respond([
            'status' => 'success',
            'data' => $users
        ]);
    }
}