<?php

class Playlist {
    private $cnx;

    public function __construct($cnx) {
        $this->cnx = $cnx;
    }

    public function getByUser($user_id) {
        $stmt = $this->cnx->prepare("
            SELECT p.*, COUNT(ps.id) as nb_titres
            FROM playlists p
            LEFT JOIN playlist_songs ps ON ps.playlist_id = p.id
            WHERE p.user_id = ?
            GROUP BY p.id
            ORDER BY p.created_at DESC
        ");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($user_id, $nom) {
        $stmt = $this->cnx->prepare("INSERT INTO playlists (user_id, nom) VALUES (?, ?)");
        $stmt->execute([$user_id, $nom]);
        return $this->cnx->lastInsertId();
    }

    public function addSong($playlist_id, $deezer_id, $titre, $artiste, $cover_url, $preview_url) {
        $check = $this->cnx->prepare("SELECT id FROM playlist_songs WHERE playlist_id = ? AND deezer_id = ?");
        $check->execute([$playlist_id, $deezer_id]);
        if ($check->fetch()) return ['success' => false, 'message' => 'Ce titre est déjà dans cette playlist'];
        $stmt = $this->cnx->prepare("INSERT INTO playlist_songs (playlist_id, deezer_id, titre, artiste, cover_url, preview_url) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$playlist_id, $deezer_id, $titre, $artiste, $cover_url, $preview_url]);
        return ['success' => true, 'message' => 'Titre ajouté avec succès'];
    }

    public function removeSong($playlist_id, $deezer_id, $user_id) {
        $check = $this->cnx->prepare("SELECT id FROM playlists WHERE id = ? AND user_id = ?");
        $check->execute([$playlist_id, $user_id]);
        if (!$check->fetch()) return ['success' => false, 'message' => 'Accès refusé'];
        $stmt = $this->cnx->prepare("DELETE FROM playlist_songs WHERE playlist_id = ? AND deezer_id = ?");
        $stmt->execute([$playlist_id, $deezer_id]);
        return ['success' => true, 'message' => 'Titre supprimé'];
    }

    public function delete($playlist_id, $user_id) {
        $stmt = $this->cnx->prepare("DELETE FROM playlists WHERE id = ? AND user_id = ?");
        $stmt->execute([$playlist_id, $user_id]);
        return ['success' => true, 'message' => 'Playlist supprimée'];
    }

    public function getSongs($playlist_id, $user_id) {
        $check = $this->cnx->prepare("SELECT id FROM playlists WHERE id = ? AND user_id = ?");
        $check->execute([$playlist_id, $user_id]);
        if (!$check->fetch()) return ['success' => false, 'message' => 'Accès refusé'];
        $stmt = $this->cnx->prepare("SELECT * FROM playlist_songs WHERE playlist_id = ? ORDER BY added_at DESC");
        $stmt->execute([$playlist_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ═══ MÉTHODES ADMIN ═══ */

    public function getAllForAdmin($search = '') {
        if ($search !== '') {
            $stmt = $this->cnx->prepare("
                SELECT p.id, p.nom, p.created_at,
                       u.id AS user_id, u.nom AS user_nom, u.email,
                       COUNT(ps.id) AS nb_titres
                FROM playlists p
                JOIN users u ON u.id = p.user_id
                LEFT JOIN playlist_songs ps ON ps.playlist_id = p.id
                WHERE p.nom LIKE ? OR u.nom LIKE ? OR u.email LIKE ?
                GROUP BY p.id
                ORDER BY p.created_at DESC
            ");
            $like = '%' . $search . '%';
            $stmt->execute([$like, $like, $like]);
        } else {
            $stmt = $this->cnx->prepare("
                SELECT p.id, p.nom, p.created_at,
                       u.id AS user_id, u.nom AS user_nom, u.email,
                       COUNT(ps.id) AS nb_titres
                FROM playlists p
                JOIN users u ON u.id = p.user_id
                LEFT JOIN playlist_songs ps ON ps.playlist_id = p.id
                GROUP BY p.id
                ORDER BY p.created_at DESC
            ");
            $stmt->execute();
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deleteAsAdmin($playlist_id) {
        $stmt = $this->cnx->prepare("DELETE FROM playlists WHERE id = ?");
        $stmt->execute([$playlist_id]);
        return ['success' => true, 'message' => 'Playlist supprimée'];
    }

    public function getSongsAsAdmin($playlist_id) {
        $stmt = $this->cnx->prepare("SELECT * FROM playlist_songs WHERE playlist_id = ? ORDER BY added_at DESC");
        $stmt->execute([$playlist_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
