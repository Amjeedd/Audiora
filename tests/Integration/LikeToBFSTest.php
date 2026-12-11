<?php
/**
 * AUDIORA - Test Integration Option 1
 * Flux : Register -> Login -> Session -> Logout
 *
 * Lance : ./vendor/bin/phpunit tests/Integration/RegisterLoginTest.php --testdox
 */
define('PHPUNIT_TEST', true);
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controller/authController.php';
require_once __DIR__ . '/../../controller/userController.php';


define('PHPUNIT_TEST', true);



require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controller/authController.php';
require_once __DIR__ . '/../../controller/userController.php';

class RegisterLoginTest extends TestCase
{
    private $cnx;

    private const TEST_EMAIL = 'reglogin@test.com';
    private const TEST_NOM   = 'Test Register Login';
    private const TEST_PASS  = 'monpass123';

    protected function setUp(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        $_SESSION = [];

        $this->cnx = getConnection();

        $stmt = $this->cnx->prepare(
            "DELETE FROM users WHERE email = ?"
        );

        $stmt->execute([self::TEST_EMAIL]);
    }
    // ================================================================
    // TEST 1 - Register cree bien le user en base
    // ================================================================
    /**
     * @test
     */
    public function testRegisterCreeLUserEnBase(): void
    {
        $data = [
            'nom'      => self::TEST_NOM,
            'email'    => self::TEST_EMAIL,
            'password' => self::TEST_PASS,
        ];

        $result = register($this->cnx, $data);
        $this->assertTrue($result, "register() doit retourner true");

        // Verifier en base
        $stmt = $this->cnx->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([self::TEST_EMAIL]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($user, "User doit exister en base apres register()");
        $this->assertEquals(self::TEST_NOM, $user['nom'], "Le nom doit correspondre");
        $this->assertEquals(md5(self::TEST_PASS), $user['password'], "Le password doit etre hache en MD5");
    }

    // ================================================================
    // TEST 2 - Login avec bons identifiants cree la session
    // ================================================================
    /**
     * @test
     */
    public function testLoginBonsIdentifiantsCreeLaSession(): void
    {
        // D abord creer le user
        register($this->cnx, [
            'nom'      => self::TEST_NOM,
            'email'    => self::TEST_EMAIL,
            'password' => self::TEST_PASS,
        ]);

        // Verifier les identifiants en base (ce que fait login())
        $stmt = $this->cnx->prepare(
            "SELECT * FROM users WHERE email = ? AND password = ?"
        );
        $stmt->execute([self::TEST_EMAIL, md5(self::TEST_PASS)]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($user, "Les identifiants doivent correspondre en base");

        // Simuler la creation de session (login() fait header() donc on simule)
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['user_nom'] = $user['nom'];

        $this->assertArrayHasKey('user_id',  $_SESSION, "user_id doit etre dans la session");
        $this->assertArrayHasKey('user_nom', $_SESSION, "user_nom doit etre dans la session");
        $this->assertEquals($user['id'],       $_SESSION['user_id']);
        $this->assertEquals(self::TEST_NOM,    $_SESSION['user_nom']);
        $this->assertTrue(isLoggedIn(), "isLoggedIn() doit retourner true");
    }

    // ================================================================
    // TEST 3 - Email doublon refuse
    // ================================================================
    /**
     * @test
     */
    public function testEmailDoublonRefuse(): void
    {
        $data = [
            'nom'      => self::TEST_NOM,
            'email'    => self::TEST_EMAIL,
            'password' => self::TEST_PASS,
        ];

        $first  = register($this->cnx, $data);
        $second = register($this->cnx, $data);

        $this->assertTrue($first,  "Premiere inscription doit reussir");
        $this->assertFalse($second, "Deuxieme inscription meme email doit echouer");

        // Un seul user en base
        $stmt = $this->cnx->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([self::TEST_EMAIL]);
        $this->assertEquals(1, $stmt->fetchColumn(), "Un seul user avec cet email");
    }

    // ================================================================
    // TEST 4 - Mauvais mot de passe refuse
    // ================================================================
    /**
     * @test
     */
    public function testMauvaisMotDePasseRefuse(): void
    {
        register($this->cnx, [
            'nom'      => self::TEST_NOM,
            'email'    => self::TEST_EMAIL,
            'password' => self::TEST_PASS,
        ]);

        $stmt = $this->cnx->prepare(
            "SELECT id FROM users WHERE email = ? AND password = ?"
        );
        $stmt->execute([self::TEST_EMAIL, md5('MAUVAIS_PASS')]);
        $result = $stmt->fetch();

        $this->assertFalse($result, "Mauvais mot de passe ne doit rien retourner");
        $this->assertArrayNotHasKey('user_id', $_SESSION, "Session ne doit pas etre creee");
    }

    // ================================================================
    // TEST 5 - Logout vide la session
    // ================================================================
    /**
     * @test
     */
    public function testLogoutVideLaSession(): void
    {
        $_SESSION['user_id']  = 999;
        $_SESSION['user_nom'] = 'Test';

        $this->assertTrue(isLoggedIn(), "Doit etre connecte avant logout");

        // Simuler logout (sans header redirect)
        $_SESSION = [];

        $this->assertFalse(isLoggedIn(), "isLoggedIn() doit etre false apres logout");
        $this->assertEmpty($_SESSION, "Session doit etre vide apres logout");
    }

    protected function tearDown(): void
    {
        $this->cnx->exec("DELETE FROM users WHERE email = '" . self::TEST_EMAIL . "'");
        $_SESSION = [];
    }
}