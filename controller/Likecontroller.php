<?php

require_once __DIR__ . '/../model/Like.php';

// Toggle like/unlike
function toggleLike($cnx, $user_id, $data) {
    $deezer_id  = trim($data['deezer_id']   ?? '');
    $titre      = trim($data['titre']        ?? '');
    $artiste    = trim($data['artiste']      ?? '');
    $cover_url  = trim($data['cover_url']    ?? '');
    $preview_url= trim($data['preview_url']  ?? '');

    if (!$deezer_id || !$titre) {
        echo json_encode(['success' => false, 'message' => 'Données manquantes']);
        exit();
    }

    $like   = new Like($cnx);
    $result = $like->toggle($user_id, $deezer_id, $titre, $artiste, $cover_url, $preview_url);
    echo json_encode($result);
    exit();
}

// Récupérer tous les likes d'un user
function getMyLikes($cnx, $user_id) {
    $like = new Like($cnx);
    return $like->getByUser($user_id);
}

// Récupérer les IDs likés (pour colorier les boutons)
function getMyLikedIds($cnx, $user_id) {
    $like = new Like($cnx);
    $ids  = $like->getLikedIds($user_id);
    echo json_encode(['success' => true, 'liked_ids' => $ids]);
    exit();
}

// Supprimer un like
function deleteLike($cnx, $user_id, $deezer_id) {
    $like   = new Like($cnx);
    $result = $like->delete($user_id, $deezer_id);
    echo json_encode($result);
    exit();
}

// ─── Router AJAX ───────────────────────────────────────────────────────────
function handleLikeAjax($cnx, $user_id) {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    switch ($action) {
        case 'like_toggle':
            toggleLike($cnx, $user_id, $_POST);
            break;

        case 'like_get_ids':
            getMyLikedIds($cnx, $user_id);
            break;

        case 'like_delete':
            deleteLike($cnx, $user_id, $_POST['deezer_id'] ?? '');
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Action inconnue']);
            exit();
    }
}
