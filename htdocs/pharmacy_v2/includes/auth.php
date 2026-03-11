<?php
if (!session_id()) session_start();

function require_role(array $allowed_roles) {
    if (!isset($_SESSION['role'])) {
        header('Location: login.php');
        exit;
    }
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        header('Location: unauthorized.php');
        exit;
    }
}

function current_user() {
    if (isset($_SESSION['username'])) {
        return [
            'username' => $_SESSION['username'],
            'full_name' => $_SESSION['full_name'] ?? '',
            'role' => $_SESSION['role'] ?? ''
        ];
    }
    return null;
}
