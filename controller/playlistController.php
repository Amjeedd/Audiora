<?php

require_once __DIR__ . '/../model/Playlist.php';

function getMyPlaylists($cnx, $user_id) {
    $playlist = new Playlist($cnx);
    return $playlist->getByUser($user_id);
}

function createPlaylist($cnx, $user_id, $nom) {
    if (empty(trim($nom))) {
        echo json_encode(['success' => false, 'message' => 'Le nom est obligatoire']);
        exit();
    }
    $playlist = new Playlist($cnx);
    $id = $playlist->create($user_id, trim($nom));
    echo json_encode(['success' => true, 'playlist_id' => $id, 'message' => 'Playlist créée !']);
    exit();
}

function addSongToPlaylist($cnx, $user_id, $data) {
    
    $check = $cnx->prepare("SELECT id FROM playlists WHERE id = ? AND user_id = ?");
    $check->execute([$data['playlist_id'], $user_id]);
    if (!$check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Accès refusé']);
        exit();
    }

    $playlist = new Playlist($cnx);
    $result = $playlist->addSong(
        $data['playlist_id'],
        $data['deezer_id'],
        $data['titre'],
        $data['artiste'],
        $data['cover_url']   ?? '',
        $data['preview_url'] ?? ''
    );
    echo json_encode($result);
    exit();
}

function removeSongFromPlaylist($cnx, $user_id, $data) {
    $playlist = new Playlist($cnx);
    $result = $playlist->removeSong($data['playlist_id'], $data['deezer_id'], $user_id);
    echo json_encode($result);
    exit();
}

function deletePlaylist($cnx, $user_id, $playlist_id) {
    $playlist = new Playlist($cnx);
    $result = $playlist->delete($playlist_id, $user_id);
    echo json_encode($result);
    exit();
}


function getPlaylistSongs($cnx, $user_id, $playlist_id) {
    $playlist = new Playlist($cnx);
    $songs = $playlist->getSongs($playlist_id, $user_id);
    echo json_encode(['success' => true, 'songs' => $songs]);
    exit();
}


function recordListen($cnx, $user_id, $data) {
    $deezer_id = trim($data['deezer_id'] ?? '');
    $titre     = trim($data['titre']     ?? '');
    $artiste   = trim($data['artiste']   ?? '');
    $cover_url = trim($data['cover_url'] ?? '');

    if (!$deezer_id || !$titre) {
        echo json_encode(['success' => false, 'message' => 'Données manquantes']);
        exit();
    }

  
    $check = $cnx->prepare("
        SELECT id FROM listening_history
        WHERE user_id = ? AND deezer_id = ?
        AND ecoutee_at > DATE_SUB(NOW(), INTERVAL 30 SECOND)
    ");
    $check->execute([$user_id, $deezer_id]);
    if ($check->fetch()) {
        echo json_encode(['success' => true, 'message' => 'Déjà enregistré récemment']);
        exit();
    }

    $stmt = $cnx->prepare("
        INSERT INTO listening_history (user_id, deezer_id, titre, artiste, cover_url)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$user_id, $deezer_id, $titre, $artiste, $cover_url]);

    echo json_encode(['success' => true, 'message' => 'Écoute enregistrée']);
    exit();
}
// ────────────────────────────────────────────────────────────────────────────
function clearListenHistory($cnx, $user_id) {
    $stmt = $cnx->prepare("DELETE FROM listening_history WHERE user_id = ?");
    $stmt->execute([$user_id]);
    echo json_encode(['success' => true, 'message' => 'Historique effacé']);
    exit();
}function deleteListenEntry($cnx, $user_id, $deezer_id) {
    $stmt = $cnx->prepare("DELETE FROM listening_history WHERE user_id = ? AND deezer_id = ? LIMIT 1");
    $stmt->execute([$user_id, $deezer_id]);
    echo json_encode(['success' => true]);
    exit();
}

function handlePlaylistAjax($cnx, $user_id) {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    switch ($action) {
        case 'listen_delete':
            deleteListenEntry($cnx, $user_id, $_POST['deezer_id'] ?? '');
            break;
        case 'listen_clear':
            clearListenHistory($cnx, $user_id);
            break;
        case 'playlist_get':
            $playlists = getMyPlaylists($cnx, $user_id);
            echo json_encode(['success' => true, 'playlists' => $playlists]);
            exit();

        case 'playlist_create':
            createPlaylist($cnx, $user_id, $_POST['nom'] ?? '');
            break;

        case 'playlist_add_song':
            addSongToPlaylist($cnx, $user_id, $_POST);
            break;

        case 'playlist_remove_song':
            removeSongFromPlaylist($cnx, $user_id, $_POST);
            break;

        case 'playlist_delete':
            deletePlaylist($cnx, $user_id, $_POST['playlist_id'] ?? 0);
            break;

        case 'playlist_songs':
            getPlaylistSongs($cnx, $user_id, $_GET['playlist_id'] ?? 0);
            break;

        case 'listen_record':
            recordListen($cnx, $user_id, $_POST);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Action inconnue']);
            exit();
    }
}
