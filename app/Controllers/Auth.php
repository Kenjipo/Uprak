<?php
namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\API\ResponseTrait;

class Auth extends BaseController
{
    use ResponseTrait;
    
    public function login()
    {
        // Tambahkan header CORS di awal
        $response = service('response');
        $response->setHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
        $response->setHeader('Access-Control-Allow-Credentials', 'true');
        
        // Metode 1: Coba ambil dari JSON terlebih dahulu
        $json = $this->request->getJSON();
        if ($json) {
            $username = $json->username ?? null;
            $password = $json->password ?? null;
        } 
        // Metode 2: Jika bukan JSON, ambil dari POST biasa
        else {
            $username = $this->request->getPost('username');
            $password = $this->request->getPost('password');
        }

        // Debug: Log apa yang diterima
        log_message('debug', 'Login attempt for username: ' . $username);

        if (empty($username) || empty($password)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Username dan password harus diisi'
            ], 400);
        }

        $model = new UserModel();
        $user = $model->getUser($username);

        if ($user && password_verify($password, $user['password'])) {
            // Set session
            session()->set([
                'logged_in' => true,
                'user_id'   => $user['id'],
                'username'  => $user['username']
            ]);

            log_message('debug', 'Login successful for user ID: ' . $user['id']);

            return $this->respond([
                'status' => 'success',
                'message' => 'Login berhasil',
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username']
                ],
                'session_id' => session_id()
            ]);
        }

        log_message('debug', 'Login failed for username: ' . $username);
        
        return $this->respond([
            'status' => 'error',
            'message' => 'Username atau password salah'
        ], 401);
    }

    public function registerForm()
    {
        return view('auth/register');
    }

    public function register()
    {
        // Tambahkan header CORS
        $response = service('response');
        $response->setHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
        $response->setHeader('Access-Control-Allow-Credentials', 'true');
        
        $model = new UserModel();

        // Coba ambil dari JSON
        $json = $this->request->getJSON();
        if ($json) {
            $data = [
                'username' => $json->username ?? '',
                'email'    => $json->email ?? '',
                'password' => $json->password ?? '',
            ];
        } else {
            $data = [
                'username' => $this->request->getPost('username') ?? '',
                'email'    => $this->request->getPost('email') ?? '',
                'password' => $this->request->getPost('password') ?? '',
            ];
        }

        // Validasi
        if (empty($data['username']) || empty($data['password'])) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Username dan password harus diisi'
            ], 400);
        }

        // Cek jika username sudah ada
        $existingUser = $model->getUser($data['username']);
        if ($existingUser) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Username sudah digunakan'
            ], 400);
        }

        // Simpan user
        if ($model->insert($data)) {
            return $this->respond([
                'status' => 'success',
                'message' => 'Register berhasil! Silakan login.'
            ], 200);
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Gagal register'
        ], 400);
    }
    
    public function logout()
    {
        // Tambahkan header CORS
        $response = service('response');
        $response->setHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
        $response->setHeader('Access-Control-Allow-Credentials', 'true');
        
        session()->destroy();
        
        return $this->respond([
            'status' => 'success',
            'message' => 'Logout berhasil'
        ]);
    }
    
    public function checkAuth()
    {
        // Tambahkan header CORS
        $response = service('response');
        $response->setHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
        $response->setHeader('Access-Control-Allow-Credentials', 'true');
        
        if (session()->get('logged_in')) {
            return $this->respond([
                'status' => 'success',
                'logged_in' => true,
                'user' => [
                    'id' => session()->get('user_id'),
                    'username' => session()->get('username')
                ]
            ]);
        }

        return $this->respond([
            'status' => 'error',
            'message' => 'Not authenticated',
            'logged_in' => false
        ], 401);
    }

    public function getAllUsers()
    {
        // Tambahkan header CORS
        $response = service('response');
        $response->setHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
        $response->setHeader('Access-Control-Allow-Credentials', 'true');
        
        $model = new UserModel();
        $users = $model->getAllUsers();

        return $this->respond([
            'status' => 'success',
            'users' => $users
        ]);
    }
}