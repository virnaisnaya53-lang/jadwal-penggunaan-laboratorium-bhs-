<?php
// Simple auth helpers: ensure session and check role
function ensure_session(){
    if(session_status() !== PHP_SESSION_ACTIVE) session_start();
}

function is_admin(){
    ensure_session();
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function require_login(){
    ensure_session();
    if(!isset($_SESSION['user_id'])){
        header('Location: login.php');
        exit;
    }
}

function require_admin(){
    ensure_session();
    if(!is_admin()){
        // set flash and redirect to dashboard or login
        $_SESSION['flash_error'] = 'Akses ditolak: hanya admin yang dapat melakukan aksi ini.';
        // try redirect back to a safe page
        header('Location: /Projek_kik_tim_1/dashboard_guru.php');
        exit;
    }
}
