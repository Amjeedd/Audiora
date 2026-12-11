<?php

class User {
    public $id;
    public $nom;
    public $email;
    public $password;

    public function __construct($id, $nom, $email, $password) {
        $this->id       = $id;
        $this->nom      = $nom;
        $this->email    = $email;
        $this->password = $password;
    }
}
