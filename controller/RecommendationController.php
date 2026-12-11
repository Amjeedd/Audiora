<?php

require_once __DIR__ . '/../model/Recommendation.php';

class RecommendationController {
    private $cnx;
    private $model;

    public function __construct($cnx) {
        $this->cnx   = $cnx;
        $this->model = new Recommendation($cnx);
    }

    public function getForCurrentUser($limit = 8) {
        $user_id = $_SESSION['user_id'] ?? 0;

        if (!$user_id) return [];

        return $this->model->getBFS($user_id, $limit);
    }
}