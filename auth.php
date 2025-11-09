<?php
// includes/auth.php
session_start();
require_once __DIR__ . '/db.php';

function login_user($user) {
    // store minimal info in session
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role']
    ];
}

function logout_user() {
    unset($_SESSION['user']);
    session_destroy();
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function require_login() {
    if (!current_user()) {
        header('Location: /timetable/index.php');
        exit;
    }
}

function require_role($role) {
    require_login();
    $u = current_user();
    if (!$u || $u['role'] !== $role) {
        http_response_code(403);
        echo "Access denied.";
        exit;
    }
}
