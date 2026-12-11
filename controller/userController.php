<?php

require_once __DIR__ . '/../model/User.php';

function AddUser($cnx, $data) {
    $stmt = $cnx->prepare("INSERT INTO users (nom, email, password, role) VALUES (?, ?, ?, 'user')");
    $stmt->execute([$data['nom'], $data['email'], md5($data['password'])]);
    return $stmt->rowCount() > 0; // retourne true si insertion réussie
}

function getAllUsers($cnx) {
    $stmt = $cnx->prepare("SELECT id, nom, email, role FROM users ORDER BY nom");
    $stmt->execute();
    return $stmt->fetchAll();
}


function searchUsers($cnx, $name) {
    $stmt = $cnx->prepare("SELECT * FROM users WHERE nom LIKE ?");
    $stmt->execute(['%' . $name . '%']);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function deleteUser($cnx, $id) {
    $stmt = $cnx->prepare("DELETE FROM users WHERE id = ?");
    return $stmt->execute([$id]);
}

// Mettre à jour un utilisateur
function updateUser($cnx, $data) {
    $id       = $data['id'];
    $nom      = $data['nom'];
    $email    = $data['email'];

    $stmt = $cnx->prepare("UPDATE users SET nom=?, email=?, role=? WHERE id=?");
    $stmt->execute([$data['nom'], $data['email'], $data['role'], $data['id']]);}
