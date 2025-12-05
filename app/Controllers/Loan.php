<?php
namespace App\Controllers;

use App\Models\LoanModel;
use App\Models\BookModel;
use App\Models\UserModel;
use App\Models\DetailPinjamModel;
use CodeIgniter\API\ResponseTrait;

class Loan extends BaseController
{
    use ResponseTrait;

    public function __construct()
    {
        helper(['form', 'url']);

        // Tambahkan header untuk CORS
        header('Access-Control-Allow-Origin: http://localhost:3000');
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
        $model = new LoanModel();
        $loans = $model->getLoans();

        $detailModel = new DetailPinjamModel();
        $bookModel = new BookModel();

        $result = [];
        foreach ($loans as $loan) {
            $details = $detailModel->where('id_peminjaman', $loan['id'])->findAll();
            $books = [];
            $total_jumlah = 0;
            $status = 'Status tidak ditemukan';

            foreach ($details as $detail) {
                $book = $bookModel->find($detail['id_buku']);
                if ($book) {
                    $books[] = [
                        'judul_buku' => $book['judul_buku'],
                        'jumlah_pinjam' => $detail['jumlah_pinjam']
                    ];
                    $total_jumlah += $detail['jumlah_pinjam'];
                    if ($status === 'Status tidak ditemukan') {
                        $status = $detail['status'] ?? 'Status tidak ditemukan';
                    }
                }
            }

            $result[] = [
                'id' => $loan['id'],
                'books' => $books,
                'nama_user' => $loan['nama_user'] ?? 'User tidak ditemukan',
                'status' => $status,
                'tanggal_pinjam' => $loan['tanggal_pinjam'],
                'tanggal_kembali' => $loan['tanggal_kembali'],
                'total_jumlah_pinjam' => $total_jumlah,
                'created_at' => $loan['created_at']
            ];
        }

        return $this->respond([
            'status' => 'success',
            'data' => $result
        ]);
    }

    public function show($id = null)
    {
        $model = new LoanModel();
        $loan = $model->getLoan($id);

        if ($loan) {
            $detailModel = new DetailPinjamModel();
            $bookModel = new BookModel();

            $details = $detailModel->where('id_peminjaman', $loan['id'])->findAll();
            $books = [];
            $total_jumlah = 0;
            $status = 'Status tidak ditemukan';

            foreach ($details as $detail) {
                $book = $bookModel->find($detail['id_buku']);
                if ($book) {
                    $books[] = [
                        'judul_buku' => $book['judul_buku'],
                        'jumlah_pinjam' => $detail['jumlah_pinjam']
                    ];
                    $total_jumlah += $detail['jumlah_pinjam'];
                    if ($status === 'Status tidak ditemukan') {
                        $status = $detail['status'] ?? 'Status tidak ditemukan';
                    }
                }
            }

            $result = [
                'id' => $loan['id'],
                'books' => $books,
                'nama_user' => $loan['nama_user'] ?? 'User tidak ditemukan',
                'status' => $status,
                'tanggal_pinjam' => $loan['tanggal_pinjam'],
                'tanggal_kembali' => $loan['tanggal_kembali'],
                'total_jumlah_pinjam' => $total_jumlah,
                'created_at' => $loan['created_at']
            ];

            return $this->respond([
                'status' => 'success',
                'data' => $result
            ]);
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Data peminjaman tidak ditemukan'
        ], 404);
    }

    public function create()
    {
        $session = session();
        if (!$session->get('logged_in')) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Harus login terlebih dahulu'
            ], 401);
        }

        // Get JSON data
        $json = json_decode($this->request->getBody(), true);
        if (!$json) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Invalid JSON data'
            ], 400);
        }

        // Cari ID user berdasarkan username
        $userModel = new UserModel();
        $user = $userModel->where('username', $json['nama_user'])->first();
        if (!$user) {
            return $this->respond([
                'status' => 'error',
                'message' => 'User tidak ditemukan'
            ], 400);
        }

        // Get books array
        $books = $json['books'] ?? [];
        if (!$books || !is_array($books) || empty($books)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Harap pilih setidaknya satu buku'
            ], 400);
        }

        // Validate all books exist
        $bookModel = new BookModel();
        $validatedBooks = [];
        foreach ($books as $bookData) {
            $book = $bookModel->where('judul_buku', $bookData['nama_buku'])->first();
            if (!$book) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Buku "' . $bookData['nama_buku'] . '" tidak ditemukan'
                ], 400);
            }
            $validatedBooks[] = [
                'id' => $book['id'],
                'judul_buku' => $book['judul_buku'],
                'jumlah_pinjam' => $bookData['jumlah_pinjam']
            ];
        }

        $model = new LoanModel();
        $dataLoan = [
            'id_user' => $user['id'],
            'tanggal_pinjam' => $json['tanggal_pinjam'],
            'tanggal_kembali' => $json['tanggal_kembali'],
            'created_by' => $session->get('user_id')
        ];

        if ($model->save($dataLoan)) {
            $loanId = $model->getInsertID();

            $detailModel = new DetailPinjamModel();
            $allDetailsSaved = true;

            foreach ($validatedBooks as $book) {
                $dataDetail = [
                    'id_peminjaman' => $loanId,
                    'id_buku' => $book['id'],
                    'jumlah_pinjam' => $book['jumlah_pinjam'],
                    'status' => $json['status']
                ];

                if (!$detailModel->save($dataDetail)) {
                    $allDetailsSaved = false;
                    break;
                }
            }

            if ($allDetailsSaved) {
                return $this->respond([
                    'status' => 'success',
                    'message' => 'Data peminjaman berhasil ditambahkan',
                    'data' => $dataLoan
                ]);
            } else {
                // Jika ada detail yang gagal, hapus semua data terkait
                $detailModel->where('id_peminjaman', $loanId)->delete();
                $model->delete($loanId);
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Gagal menambahkan detail peminjaman'
                ], 400);
            }
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Gagal menambahkan data peminjaman'
        ], 400);
    }

    public function update($id = null)
    {
        $session = session();

        if (!$session->get('logged_in')) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Harus login terlebih dahulu'
            ], 401);
        }

        // Get JSON data
        $json = json_decode($this->request->getBody(), true);
        if (!$json) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Invalid JSON data'
            ], 400);
        }

        // Cari ID user berdasarkan username
        $userModel = new UserModel();
        $user = $userModel->where('username', $json['nama_user'])->first();
        if (!$user) {
            return $this->respond([
                'status' => 'error',
                'message' => 'User tidak ditemukan'
            ], 400);
        }

        // Get books array
        $books = $json['books'] ?? [];
        if (!$books || !is_array($books) || empty($books)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Harap pilih setidaknya satu buku'
            ], 400);
        }

        // Validate all books exist
        $bookModel = new BookModel();
        $validatedBooks = [];
        foreach ($books as $bookData) {
            $book = $bookModel->where('judul_buku', $bookData['nama_buku'])->first();
            if (!$book) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Buku "' . $bookData['nama_buku'] . '" tidak ditemukan'
                ], 400);
            }
            $validatedBooks[] = [
                'id' => $book['id'],
                'judul_buku' => $book['judul_buku'],
                'jumlah_pinjam' => $bookData['jumlah_pinjam']
            ];
        }

        $model = new LoanModel();
        $dataLoan = [
            'id_user' => $user['id'],
            'tanggal_pinjam' => $json['tanggal_pinjam'],
            'tanggal_kembali' => $json['tanggal_kembali']
        ];

        if ($model->update($id, $dataLoan)) {
            $detailModel = new DetailPinjamModel();

            // Delete old details
            $detailModel->where('id_peminjaman', $id)->delete();

            // Insert new details
            $allDetailsSaved = true;
            foreach ($validatedBooks as $book) {
                $dataDetail = [
                    'id_peminjaman' => $id,
                    'id_buku' => $book['id'],
                    'jumlah_pinjam' => $book['jumlah_pinjam'],
                    'status' => $json['status']
                ];

                if (!$detailModel->save($dataDetail)) {
                    $allDetailsSaved = false;
                    break;
                }
            }

            if ($allDetailsSaved) {
                return $this->respond([
                    'status' => 'success',
                    'message' => 'Data peminjaman berhasil diupdate'
                ]);
            } else {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Gagal mengupdate detail peminjaman'
                ], 400);
            }
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Gagal mengupdate data peminjaman'
        ], 400);
    }

    public function delete($id = null)
    {
        $session = session();

        if (!$session->get('logged_in')) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Harus login terlebih dahulu'
            ], 401);
        }

        $model = new LoanModel();
        $detailModel = new DetailPinjamModel();

        // Delete details first
        $detailModel->where('id_peminjaman', $id)->delete();

        if ($model->delete($id)) {
            return $this->respond([
                'status' => 'success',
                'message' => 'Data peminjaman berhasil dihapus'
            ]);
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Gagal menghapus data peminjaman'
        ], 400);
    }
}