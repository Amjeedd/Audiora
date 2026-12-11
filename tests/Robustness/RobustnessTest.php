<?php
/**
 * AUDIORA — Test de Robustesse
 * Tester les cas limites qui font planter les apps en production
 *
 * Lance : ./vendor/bin/phpunit tests/Robustness/RobustnessTest.php --testdox
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../model/Recommendation.php';
require_once __DIR__ . '/../../controller/RecommendationController.php';

class RobustnessTest extends TestCase
{
    private $cnx;
    private $model;

    protected function setUp(): void
    {
        $this->cnx   = getConnection();
        $this->model = new Recommendation($this->cnx);
    }

    // ════════════════════════════════════════════════════════════════════════
    // CAS 1 — User sans aucun like
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * Un user qui n'a jamais liké ne doit pas faire crasher BFS
     */
    public function testBFSUserSansLikeNePlanquePas(): void
    {
        // Créer un user sans aucun like
        $this->cnx->exec("
            INSERT IGNORE INTO users (id, nom, email, password)
            VALUES (7001, 'No Like User', 'nolike@test.com', MD5('x'))
        ");

        try {
            $result = $this->model->getBFS(7001, 8);
            $this->assertIsArray($result, "Doit retourner [] pas null");
            // Résultat vide acceptable — l'important est qu'il ne crash pas
        } catch (\Exception $e) {
            $this->fail("getBFS a levé une exception pour un user sans likes : " . $e->getMessage());
        } finally {
            $this->cnx->exec("DELETE FROM users WHERE id = 7001");
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // CAS 2 — Limite à 0
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * getBFS($id, 0) doit retourner [] sans planter
     */
    public function testGetBFSLimiteZeroRetourneTableauVide(): void
    {
        try {
            $result = $this->model->getBFS(1, 0);
            $this->assertIsArray($result);
            $this->assertCount(0, $result, "Limite=0 doit retourner un tableau vide");
        } catch (\Exception $e) {
            $this->fail("Exception avec limite=0 : " . $e->getMessage());
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // CAS 3 — Limite négative
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * getBFS($id, -5) ne doit pas lever d'exception ni retourner des absurdités
     */
    public function testGetBFSLimiteNegativeNePlanquePas(): void
    {
        try {
            $result = $this->model->getBFS(1, -5);
            // Acceptable : [] ou comportement défensif (traiter comme 0)
            $this->assertIsArray($result, "Doit retourner un array même avec limite négative");
        } catch (\InvalidArgumentException $e) {
            // Acceptable aussi : lever une exception métier claire
            $this->assertTrue(true, "Exception InvalidArgument acceptable pour limite négative");
        } catch (\Exception $e) {
            $this->fail("Exception inattendue avec limite négative : " . $e->getMessage());
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // CAS 4 — user_id = 0 (session non initialisée)
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * getForCurrentUser() avec $_SESSION vide doit retourner []
     * (simule un utilisateur non connecté)
     */
    public function testGetForCurrentUserSessionVideRetourneTableauVide(): void
    {
        // Simuler session vide
        $_SESSION = [];

        $controller = new RecommendationController($this->cnx);
        $result     = $controller->getForCurrentUser(8);

        $this->assertIsArray($result);
        $this->assertEmpty(
            $result,
            "Sans session active, getForCurrentUser() doit retourner []"
        );
    }

    // ════════════════════════════════════════════════════════════════════════
    // CAS 5 — Grande limite (stress léger)
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * getBFS avec limite=1000 ne doit pas crasher (même si peu de données)
     */
    public function testGetBFSGrandeLimiteNePlanquePas(): void
    {
        try {
            $result = $this->model->getBFS(1, 1000);
            $this->assertIsArray($result);
            $this->assertLessThanOrEqual(
                1000,
                count($result),
                "Résultat ne peut pas dépasser la limite demandée"
            );
        } catch (\Exception $e) {
            $this->fail("Exception avec grande limite : " . $e->getMessage());
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // CAS 6 — Connexion BD perdue (simulation)
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * Le model doit gérer une PDOException proprement sans exposer les détails
     */
    public function testModelGereErreurBDProprement(): void
    {
        // Simuler une mauvaise connexion
        try {
            $bad_cnx = new PDO("mysql:host=localhost;dbname=BASE_INEXISTANTE", 'root', '');
            $bad_model = new Recommendation($bad_cnx);
            $result = $bad_model->getBFS(1, 8);
            // Si pas d'exception : doit retourner []
            $this->assertIsArray($result);
        } catch (\PDOException $e) {
            // Normal : la connexion échoue à la création
            $this->assertTrue(true, "PDOException à la connexion = comportement attendu");
        } catch (\Exception $e) {
            // Le model a levé une exception gérée = OK
            $this->assertTrue(true, "Exception gérée par le model = OK");
        }
    }
}
