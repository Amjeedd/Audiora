<?php

require_once __DIR__ . '/../model/Playlist.php';

// Récupérer toutes les playlists avec filtre optionnel
function adminGetAllPlaylists($cnx, $search = '') {
    $playlist = new Playlist($cnx);
    return $playlist->getAllForAdmin($search);
}

// Supprimer une playlist (admin)
function adminDeletePlaylist($cnx, $playlist_id) {
    $playlist = new Playlist($cnx);
    $result   = $playlist->deleteAsAdmin($playlist_id);
    echo json_encode($result);
    exit();
}

// Récupérer les titres d'une playlist (admin)
function adminGetPlaylistSongs($cnx, $playlist_id) {
    $playlist = new Playlist($cnx);
    $songs    = $playlist->getSongsAsAdmin($playlist_id);
    echo json_encode(['success' => true, 'songs' => $songs]);
    exit();
}

// ─── Router AJAX Admin Playlist ───────────────────────────────────────────
function handleAdminPlaylistAjax($cnx) {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    switch ($action) {
        case 'admin_playlist_delete':
            adminDeletePlaylist($cnx, $_POST['playlist_id'] ?? 0);
            break;

        case 'admin_playlist_songs':
            adminGetPlaylistSongs($cnx, $_GET['playlist_id'] ?? 0);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Action inconnue']);
            exit();
    }
}
