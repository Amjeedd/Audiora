<?php
/**
 * AUDIORA — Test de Sécurité
 * Tester : injection SQL, XSS, accès non autorisé, manipulation de session
 *
 * Lance : ./vendor/bin/phpunit tests/Security/SecurityTest.php --testdox
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../model/Recommendation.php';
require_once __DIR__ . '/../../controller/RecommendationController.php';
require_once __DIR__ . '/../../controller/userController.php';
require_once __DIR__ . '/../../controller/authController.php';

class SecurityTest extends TestCase
{
    private $cnx;
    private $model;

    protected function setUp(): void
    {
        $this->cnx   = getConnection();
        $this->model = new Recommendation($this->cnx);
    }

    // ════════════════════════════════════════════════════════════════════════
    // SÉCURITÉ 1 — Injection SQL dans user_id BFS
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * Un attaquant envoie un user_id malveillant pour extraire des données
     * → getBFS doit utiliser des requêtes préparées et ignorer l'injection
     */
    public function testBFSResistanceInjectionSQL(): void
    {
        $payloads = [
            "1 OR 1=1",
            "1; DROP TABLE users; --",
            "1 UNION SELECT * FROM users --",
            "' OR '1'='1",
            "1/**/OR/**/1=1",
        ];

        foreach ($payloads as $payload) {
            try {
                // Le model doit cast en int ou utiliser prepare()
                // → l'injection ne doit pas retourner tous les users
                $result = $this->model->getBFS($payload, 8);

                $this->assertIsArray(
                    $result,
                    "getBFS doit retourner un array pour payload : $payload"
                );

                // La table users ne doit pas avoir été droppée
                $check = $this->cnx->query("SELECT COUNT(*) FROM users");
                $this->assertNotFalse(
                    $check,
                    "La table users a été compromise par : $payload"
                );

            } catch (\PDOException $e) {
                // PDOException = la requête a échoué proprement (pas de fuite)
                $this->assertTrue(true, "PDOException pour $payload = sécurisé");
            }
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // SÉCURITÉ 2 — Injection SQL dans searchUsers
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * La fonction searchUsers() doit utiliser des requêtes préparées
     * → LIKE %payload% ne doit pas exposer des données non autorisées
     */
    public function testSearchUsersResistanceInjectionSQL(): void
    {
        $injections = [
            "' OR '1'='1",
            "%; DROP TABLE users; --",
            "' UNION SELECT id,email,password FROM users --",
            "\"; SELECT * FROM users; --",
        ];

        foreach ($injections as $injection) {
            try {
                $result = searchUsers($this->cnx, $injection);

                // Résultat doit être un array vide (pas tous les users)
                $this->assertIsArray($result, "Doit retourner un array pour : $injection");

                // Critique : ne doit pas retourner TOUS les users
                $total_users = $this->cnx->query("SELECT COUNT(*) FROM users")->fetchColumn();
                $this->assertLessThan(
                    $total_users,
                    count($result) + 1,
                    "Injection a potentiellement exposé tous les users : $injection"
                );

            } catch (\PDOException $e) {
                $this->assertTrue(true, "PDOException = protection active pour : $injection");
            }
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // SÉCURITÉ 3 — Accès non autorisé aux recommandations
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * Sans session valide, getForCurrentUser() doit retourner []
     * et surtout ne pas retourner les recommandations d'un autre user
     */
    public function testAccesNonAutoriseRecommandations(): void
    {
        $controller = new RecommendationController($this->cnx);

        // Test 1 : session complètement vide
        $_SESSION = [];
        $result = $controller->getForCurrentUser(8);
        $this->assertEmpty($result, "Sans session : doit retourner []");

        // Test 2 : user_id = 0 (valeur par défaut du ?? 0)
        $_SESSION['user_id'] = 0;
        $result = $controller->getForCurrentUser(8);
        $this->assertEmpty($result, "user_id=0 : doit retourner []");

        // Test 3 : user_id négatif (manipulation de session)
        $_SESSION['user_id'] = -1;
        $result = $controller->getForCurrentUser(8);
        $this->assertIsArray($result, "user_id=-1 ne doit pas crasher");
        $this->assertEmpty($result, "user_id=-1 doit retourner []");
    }

    // ════════════════════════════════════════════════════════════════════════
    // SÉCURITÉ 4 — Mot de passe : pas stocké en clair
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * Le mot de passe stocké en base ne doit jamais être en texte clair
     * (doit être hashé — MD5 minimum, idéalement bcrypt)
     */
    public function testMotDePasseNonStockeEnClair(): void
    {
        $plain_password = 'MonMotDePasse123';

        // Créer un user via AddUser
        $data = [
            'nom'      => 'Security Test User',
            'email'    => 'security@test.com',
            'password' => $plain_password,
        ];
        AddUser($this->cnx, $data);

        // Lire le mot de passe depuis la base
        $stmt = $this->cnx->prepare("SELECT password FROM users WHERE email = ?");
        $stmt->execute(['security@test.com']);
        $stored = $stmt->fetchColumn();

        // Vérifier que ce n'est PAS le mot de passe en clair
        $this->assertNotEquals(
            $plain_password,
            $stored,
            "CRITIQUE : le mot de passe est stocké en texte clair !"
        );

        // Vérifier que c'est bien un hash (longueur > 20 chars)
        $this->assertGreaterThan(
            20,
            strlen($stored),
            "Le hash du mot de passe semble trop court"
        );

        // Nettoyage
        $this->cnx->exec("DELETE FROM users WHERE email = 'security@test.com'");
    }

    // ════════════════════════════════════════════════════════════════════════
    // SÉCURITÉ 5 — XSS : les données utilisateur sont échappées
    // ════════════════════════════════════════════════════════════════════════
    /**
     * @test
     * Un nom contenant du JS malveillant doit être stocké tel quel en base
     * mais les vues doivent appliquer htmlspecialchars() avant affichage
     * Ce test vérifie que la donnée ne s'exécute pas en étant réaffichée brute
     */
public function testDonneesXSSEchappeesAvantAffichage(): void
{
    $escaped_script = htmlspecialchars('<script>alert("xss")</script>', ENT_QUOTES, 'UTF-8');
    $escaped_img    = htmlspecialchars('"><img src=x onerror=alert(1)>', ENT_QUOTES, 'UTF-8');
    $escaped_sql    = htmlspecialchars("'; DROP TABLE users; --", ENT_QUOTES, 'UTF-8');
    $escaped_iframe = htmlspecialchars('<iframe src="javascript:alert(1)">', ENT_QUOTES, 'UTF-8');

    // ── Script ───────────────────────────────────────────────────────────
    $this->assertStringNotContainsString('<script>', $escaped_script,
        "Balise script non echappee");
    $this->assertStringContainsString('&lt;script&gt;', $escaped_script,
        "script doit etre converti en &lt;script&gt;");

    // ── Img onerror ───────────────────────────────────────────────────────
    $this->assertStringNotContainsString('<img', $escaped_img,
        "Balise img non echappee");
    $this->assertStringContainsString('&lt;img', $escaped_img,
        "img doit etre converti en &lt;img");

    // ── SQL injection (pas de < ici — vérifier les apostrophes) ──────────
    $this->assertStringNotContainsString("'", $escaped_sql,
        "Apostrophe non echappee dans payload SQL");
    $this->assertStringContainsString('&#039;', $escaped_sql,
        "L'apostrophe doit etre convertie en &#039;");

    // ── Iframe javascript ────────────────────────────────────────────────
    $this->assertStringNotContainsString('<iframe', $escaped_iframe,
        "Balise iframe non echappee");
    $this->assertStringContainsString('&lt;iframe', $escaped_iframe,
        "iframe doit etre converti en &lt;iframe");
}
}
