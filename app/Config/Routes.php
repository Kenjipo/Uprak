<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// CORS Preflight Handler untuk semua OPTIONS request
$routes->options('(:any)', function() {
    $response = service('response');

    // Set CORS headers for preflight
    $response->setHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
    $response->setHeader('Access-Control-Allow-Headers', 'X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method, Authorization');
    $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS, PUT, DELETE, PATCH');
    $response->setHeader('Access-Control-Allow-Credentials', 'true');
    $response->setStatusCode(200);
    return $response;
});

// Default route
$routes->get('/', 'Home::index');

// Auth routes
$routes->post('auth/login', 'Auth::login');
$routes->post('auth/logout', 'Auth::logout');
$routes->get('auth/logout', 'Auth::logout'); // Support GET juga untuk fallback
$routes->get('auth/check', 'Auth::checkAuth');
$routes->get('auth/users', 'Auth::getAllUsers');
$routes->get('debug/session', function() {
return session()->get();
});

// Register
$routes->get('auth/register', 'Auth::registerForm');   // tampilkan halaman form
$routes->post('auth/register', 'Auth::register');      // proses data register

// Books routes - RESTful
$routes->get('books', 'Books::index');
$routes->get('books/(:num)', 'Books::show/$1');
$routes->post('books', 'Books::create');
$routes->put('books/(:num)', 'Books::update/$1');
$routes->delete('books/(:num)', 'Books::delete/$1');

// Users route
$routes->get('users', 'Books::users');

// Peminjaman routes - RESTful
$routes->get('peminjaman', 'Loan::index');
$routes->get('peminjaman/(:num)', 'Loan::show/$1');
$routes->post('peminjaman', 'Loan::create');
$routes->put('peminjaman/(:num)', 'Loan::update/$1');
$routes->delete('peminjaman/(:num)', 'Loan::delete/$1');

// Atau pakai resource routes (lebih simple)
// $routes->resource('books');
// $routes->resource('loans');

// Testing routes
$routes->get('test', function() {
    return "Test route berhasil!";
});

$routes->get('test/db', function() {
    $db = \Config\Database::connect();
    try {
        $books = $db->query('SELECT COUNT(*) as count FROM books')->getRow();
        $users = $db->query('SELECT COUNT(*) as count FROM users')->getRow();
        return "Database OK - Books: {$books->count}, Users: {$users->count}";
    } catch (\Exception $e) {
        return "Database Error: " . $e->getMessage();
    }
});

$routes->get('test/books', function() {
    $model = new \App\Models\BookModel();
    $books = $model->findAll();
    return json_encode(['status' => 'success', 'data' => $books]);
});

$routes->get('test/users', function() {
    $model = new \App\Models\UserModel();
    $users = $model->findAll();
    return json_encode(['status' => 'success', 'data' => $users]);
});

$routes->get('test/json', function() {
    $response = service('response');
    return $response->setJSON([
        'status' => 'success',
        'message' => 'Test API berhasil!'
    ]);
});

$routes->post('test/cors', function() {
    $response = service('response');
    return $response->setJSON([
        'status' => 'success',
        'message' => 'CORS test berhasil!',
        'method' => 'POST'
    ]);
});

$routes->get('test/books-public', function() {
    $model = new \App\Models\BookModel();
    $books = $model->findAll();
    $response = service('response');
    return $response->setJSON([
        'status' => 'success',
        'data' => $books,
        'message' => 'Books loaded without auth'
    ]);
});