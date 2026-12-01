<?php
require_once __DIR__ . '/db.php';

function is_admin_logged_in(): bool {
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void {
    if (!is_admin_logged_in()) {
        redirect(SITE_URL . '/admin/login.php');
    }
}

function admin_username(): string {
    return $_SESSION['admin_username'] ?? 'admin';
}
