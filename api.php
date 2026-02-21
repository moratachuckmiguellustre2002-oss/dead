<?php
// Simple PHP API server para sa DIGIBARANGAY
// Save as: api.php sa website folder
// Run: php -S localhost:8000 api.php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Simple in-memory database (use file for persistence)
$dbFile = __DIR__ . '/users.json';

function getUsers() {
    global $dbFile;
    if (!file_exists($dbFile)) return [];
    return json_decode(file_get_contents($dbFile), true) ?? [];
}

function saveUsers($users) {
    global $dbFile;
    file_put_contents($dbFile, json_encode($users, JSON_PRETTY_PRINT));
}

function generateToken($userId) {
    return bin2hex(random_bytes(32));
}

$request = $_SERVER['REQUEST_URI'];
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// Get all users endpoint
if ($request === '/api/users' && $method === 'GET') {
    $users = getUsers();
    $response = [];
    foreach ($users as $user) {
        $userData = $user;
        unset($userData['password']);
        $response[] = $userData;
    }
    echo json_encode($response);
    exit;
}

// Register endpoint
if ($request === '/api/register' && $method === 'POST') {
    $required = ['username', 'email', 'password', 'password_confirmation', 'fullname', 'age', 'address'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            http_response_code(422);
            echo json_encode(['message' => "Missing field: $field"]);
            exit;
        }
    }

    if ($input['password'] !== $input['password_confirmation']) {
        http_response_code(422);
        echo json_encode(['message' => 'Passwords do not match']);
        exit;
    }

    if (strlen($input['password']) < 6) {
        http_response_code(422);
        echo json_encode(['message' => 'Password must be at least 6 characters']);
        exit;
    }

    $users = getUsers();
    foreach ($users as $user) {
        if ($user['email'] === $input['email']) {
            http_response_code(422);
            echo json_encode(['message' => 'Email already registered']);
            exit;
        }
    }

    $newUser = [
        'id' => count($users) + 1,
        'username' => $input['username'],
        'email' => $input['email'],
        'password' => password_hash($input['password'], PASSWORD_DEFAULT),
        'fullname' => $input['fullname'],
        'contact' => $input['contact'] ?? null,
        'age' => $input['age'],
        'address' => $input['address'],
        'role' => 'resident',
        'token' => generateToken(count($users) + 1)
    ];

    $users[] = $newUser;
    saveUsers($users);

    $response = $newUser;
    unset($response['password']);
    echo json_encode(['message' => 'User registered successfully', 'user' => $response, 'token' => $newUser['token']]);
    exit;
}

// Login endpoint
if ($request === '/api/login' && $method === 'POST') {
    if (empty($input['email']) || empty($input['password'])) {
        http_response_code(422);
        echo json_encode(['message' => 'Email/username and password required']);
        exit;
    }

    $users = getUsers();
    $user = null;
    $loginInput = $input['email']; // Can be username or email
    
    foreach ($users as $u) {
        // Check both email and username
        if ($u['email'] === $loginInput || $u['username'] === $loginInput) {
            $user = $u;
            break;
        }
    }

    if (!$user || !password_verify($input['password'], $user['password'])) {
        http_response_code(401);
        echo json_encode(['message' => 'Invalid credentials']);
        exit;
    }

    $response = $user;
    unset($response['password']);
    echo json_encode(['message' => 'Login successful', 'user' => $response, 'token' => $user['token']]);
    exit;
}

// Default
http_response_code(404);
echo json_encode(['message' => 'Endpoint not found']);
