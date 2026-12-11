<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controller/userController.php';
require_once __DIR__ . '/controller/authController.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$cnx  = getConnection();
$page = $_GET['page'] ?? 'home';

// ─── Tous les routers AJAX en premier ─────────────────────────────────────
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if (str_starts_with($action, 'playlist_') || $action === 'listen_record' || $action === 'listen_clear' || $action === 'listen_delete') {        if (!isLoggedIn()) { echo json_encode(['success' => false, 'message' => 'Non connecté']); exit(); }
    require_once __DIR__ . '/controller/PlaylistController.php';
    handlePlaylistAjax($cnx, $_SESSION['user_id']);
    exit();
}

if (str_starts_with($action, 'admin_playlist_')) {
    if (!isLoggedIn() || !isAdmin()) { echo json_encode(['success' => false, 'message' => 'Accès refusé']); exit(); }
    require_once __DIR__ . '/controller/AdminPlaylistController.php';
    handleAdminPlaylistAjax($cnx);
    exit();
}

if (str_starts_with($action, 'like_')) {
    if (!isLoggedIn()) { echo json_encode(['success' => false, 'message' => 'Non connecté']); exit(); }
    require_once __DIR__ . '/controller/LikeController.php';
    handleLikeAjax($cnx, $_SESSION['user_id']);
    exit();
}
// ──────────────────────────────────────────────────────────────────────────

if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = $_POST['email']    ?? '';
    $password = $_POST['password'] ?? '';
    $result   = login($cnx, $email, $password);
    if ($result === false) {
        $error = "Email ou mot de passe incorrect.";
        include __DIR__ . '/view/login.php';
        exit();
    }
}

if ($page === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = ['nom' => $_POST['nom'] ?? '', 'email' => $_POST['email'] ?? '', 'password' => $_POST['password'] ?? ''];
    $result = register($cnx, $data);
    if ($result) {
        $success = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
        include __DIR__ . '/view/login.php';
        exit();
    } else {
        $error = "Cet email est déjà utilisé.";
        include __DIR__ . '/view/register.php';
        exit();
    }
}

if ($page === 'edit_user' && $_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn() && isAdmin()) {
    $data = ['id' => $_POST['id'] ?? 0, 'nom' => $_POST['nom'] ?? '', 'email' => $_POST['email'] ?? '', 'role' => $_POST['role'] ?? 'user'];
    updateUser($cnx, $data);
    header('Location: index.php?page=user_list');
    exit();
}

if ($page === 'delete' && isset($_GET['id']) && isLoggedIn() && isAdmin()) {
    deleteUser($cnx, $_GET['id']);
    header('Location: index.php?page=user_list');
    exit();
}

if ($page === 'logout') { logout(); }

switch ($page) {
    case 'home':
        include __DIR__ . '/view/home.php';
        break;

    case 'dashboard':
        include __DIR__ . '/view/dashboard.php';
        break;

    case 'login':
        include __DIR__ . '/view/login.php';
        break;

    case 'register':
        include __DIR__ . '/view/register.php';
        break;

    case 'invite':
        include __DIR__ . '/view/invite.php';
        break;

    case 'admin':
        if (!isLoggedIn() || !isAdmin()) { header('Location: index.php?page=login'); exit(); }
        include __DIR__ . '/view/admin.php';
        break;

    case 'user_list':
        if (!isLoggedIn() || !isAdmin()) { header('Location: index.php?page=dashboard'); exit(); }
        $search = $_GET['search'] ?? '';
        $users  = $search ? searchUsers($cnx, $search) : getAllUsers($cnx);
        include __DIR__ . '/view/user_list.php';
        break;
    case 'search':
    if (!isLoggedIn()) { header('Location: index.php?page=login'); exit(); }
    require_once __DIR__ . '/controller/SearchController.php';
    $query         = trim($_GET['q'] ?? '');
    $search_result = !empty($query) ? handleSearch($query) : null;
    include __DIR__ . '/view/search.php';
    break;

// LIKE AJAX (appelé par le bouton ♡ en JavaScript)
case 'ajax_like':
    if (!isLoggedIn()) { echo json_encode(['error' => 'Non connecté']); exit(); }
    require_once __DIR__ . '/controller/SearchController.php';
    header('Content-Type: application/json');

    $action     = $_POST['action']      ?? '';
    $deezer_id  = $_POST['deezer_id']   ?? null;
    $titre      = $_POST['titre']       ?? '';
    $artiste    = $_POST['artiste']     ?? '';
    $cover_url  = $_POST['cover_url']   ?? '';
    $preview_url= $_POST['preview_url'] ?? '';

    if ($action === 'like' && $deezer_id) {
        $track = [
            'id'          => $deezer_id,
            'titre'       => $titre,
            'artiste'     => $artiste,
            'cover_url'   => $cover_url,
            'preview_url' => $preview_url
        ];
        $result = addLike($cnx, $_SESSION['user_id'], $track);
        echo json_encode($result);

    } elseif ($action === 'unlike' && $deezer_id) {
        $stmt = $cnx->prepare("DELETE FROM likes WHERE user_id = ? AND deezer_id = ?");
        $stmt->execute([$_SESSION['user_id'], $deezer_id]);
        echo json_encode(['status' => 'unliked']);

    } else {
        echo json_encode(['error' => 'Action invalide']);
    }
    exit();


    case 'profile':
        require_once __DIR__ . '/controller/ProfileController.php';
        (new ProfileController($cnx))->handle();
        break;

    case 'edit_user':
        if (!isLoggedIn() || !isAdmin()) { header('Location: index.php?page=dashboard'); exit(); }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { exit(); }
        $id   = $_GET['id'] ?? 0;
        $stmt = $cnx->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if (!$user) { header('Location: index.php?page=user_list'); exit(); }
        include __DIR__ . '/view/edit.php';
        break;

    case 'likes':
        if (!isLoggedIn()) { header('Location: index.php?page=login'); exit(); }
        require_once __DIR__ . '/controller/LikeController.php';
        $mesLikes = getMyLikes($cnx, $_SESSION['user_id']);
        include __DIR__ . '/view/likes.php';
        break;

    case 'catalog':
        if (!isLoggedIn()) { header('Location: index.php?page=login'); exit(); }
        include __DIR__ . '/view/catalog.php';
        break;

    case 'playlist':
        if (!isLoggedIn()) { header('Location: index.php?page=login'); exit(); }
        require_once __DIR__ . '/controller/PlaylistController.php';
        $mesPlaylists = getMyPlaylists($cnx, $_SESSION['user_id']);
        include __DIR__ . '/view/playlist.php';
        break;

    case 'admin_playlists':
        if (!isLoggedIn() || !isAdmin()) { header('Location: index.php?page=login'); exit(); }
        require_once __DIR__ . '/controller/AdminPlaylistController.php';
        $search = $_GET['search'] ?? '';
        $allPlaylists = adminGetAllPlaylists($cnx, $search);
        include __DIR__ . '/view/admin_playlist.php';
        break;
}
