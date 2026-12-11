<?php

function getConnection() {
    $host = 'localhost';
    $dbname = 'audiora';
    $user = 'root';
    $pass = '';

    try {
        $cnx = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
        $cnx->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $cnx;
    } catch (PDOException $e) {
        die("Erreur de connexion : " . $e->getMessage());
    }
}
