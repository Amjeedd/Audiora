<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controller/userController.php';

function login($cnx, $email, $password) {
    $hash = md5($password);
   $stmt = $cnx->prepare("SELECT * FROM users WHERE email=? AND password=?");
    $stmt->execute([$email, md5($password)]);
    $user = $stmt->fetch();
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_nom'] = $user['nom'];
        $_SESSION['role'] = $user['role'];
    
    if ($user['role'] === 'admin') {
        header("Location: index.php?page=admin");
    } else {
        header("Location: index.php?page=dashboard");
    }
    exit();
}
}


function register($cnx, $data) {
    
    $stmt = $cnx->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$data['email']]);
    if ($stmt->fetch()) {
        return false; // Email déjà utilisé 
    }

    return AddUser($cnx, $data);
}

// Déconnexion
function logout() {
   if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
   session_destroy();

if (!defined('PHPUNIT_TEST')) {
    header('Location: index.php?page=home');
    exit();
}
}
function isAdmin() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }

    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isLoggedIn() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }

    return isset($_SESSION['user_id']);
}