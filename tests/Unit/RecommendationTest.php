<?php
/**
 * AUDIORA — Tests Unitaires (4 tests)
 * Cible : RecommendationModel (BFS) + RecommendationController
 *
 * Lance : ./vendor/bin/phpunit tests/Unit/RecommendationTest.php --testdox
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../model/Recommendation.php';
require_once __DIR__ . '/../../controller/RecommendationController.php';

class RecommendationTest extends TestCase
{
    private $cnx;
    private $model;

    // ── Setup : connexion + données de test ──────────────────────────────────
    protected function setUp(): void
    {
        $this->cnx   = getConnection();
        $this->model = new Recommendation($this->cnx);

        // Créer 2 users de test
        $this->cnx->exec("
            INSERT IGNORE INTO users (id, nom, email, password)
            VALUES
              (9001, 'User BFS A', 'bfsa@test.com', MD5('test')),
              (9002, 'User BFS B', 'bfsb@test.com', MD5('test'))
        ");

        // Simuler des likes communs (relation BFS)
        // user 9001 et 9002 aiment tous les deux deezer_id 111
        $this->cnx->exec("
            INSERT IGNORE INTO likes (user_id, deezer_id, titre, artiste)
            VALUES
              (9001, 111, 'Shared Song',  'Artist X'),
              (9002, 111, 'Shared Song',  'Artist X'),
              (9002, 222, 'Only B Song',  'Artist Y'),
              (9002, 333, 'Only B Song2', 'Artist Z')
        ");
    }

    // ════════════════════════════════════════════════════════════════════════
    // TEST 1 — BFS retourne un tableau
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * getBFS() doit toujours retourner un tableau (jamais null/false)
     */
    public function testGetBFSRetourneToujursUnTableau(): void
    {
        $result = $this->model->getBFS(9001, 8);

        $this->assertIsArray(
            $result,
            "getBFS() doit retourner un array, pas null ou false"
        );
    }

    // ════════════════════════════════════════════════════════════════════════
    // TEST 2 — BFS respecte la limite
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * getBFS($id, $limit) ne doit jamais retourner plus de $limit éléments
     */
    public function testGetBFSRespecteLaLimite(): void
    {
        $limit  = 5;
        $result = $this->model->getBFS(9001, $limit);

        $this->assertLessThanOrEqual(
            $limit,
            count($result),
            "BFS a retourné " . count($result) . " éléments mais la limite est $limit"
        );
    }

    // ════════════════════════════════════════════════════════════════════════
    // TEST 3 — BFS ne recommande pas ce que l'user a déjà liké
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * Les musiques déjà likées par l'utilisateur ne doivent pas apparaître
     * dans ses recommandations BFS
     */
    public function testBFSNePasRecommanderDejaLike(): void
    {
        $result = $this->model->getBFS(9001, 8);

        // deezer_id 111 est déjà liké par user 9001 → ne doit pas revenir
        $deezer_ids = array_column($result, 'deezer_id');

        $this->assertNotContains(
            111,
            $deezer_ids,
            "BFS a recommandé deezer_id=111 alors que user 9001 l'a déjà liké"
        );
    }

    // ════════════════════════════════════════════════════════════════════════
    // TEST 4 — BFS user inexistant retourne tableau vide
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * Pour un user_id qui n'existe pas, getBFS() doit retourner []
     */
    public function testGetBFSUserInexistantRetourneTableauVide(): void
    {
        $result = $this->model->getBFS(999999, 8);

        $this->assertIsArray($result);
        $this->assertEmpty(
            $result,
            "BFS doit retourner [] pour un user_id inexistant"
        );
    }

    // ── Teardown : nettoyer les données de test ──────────────────────────────
    protected function tearDown(): void
    {
        $this->cnx->exec("DELETE FROM likes WHERE user_id IN (9001, 9002)");
        $this->cnx->exec("DELETE FROM users WHERE id IN (9001, 9002)");
    }
}
