<?php

class Like {
    private $cnx;

    public function __construct($cnx) {
        $this->cnx = $cnx;
    }

    /* ─── Toggle like (like/unlike) ─── */
    public function toggle($user_id, $deezer_id, $titre, $artiste, $cover_url, $preview_url) {
        // Vérifier si déjà liké
        $check = $this->cnx->prepare("
            SELECT id FROM likes WHERE user_id = ? AND deezer_id = ?
        ");
        $check->execute([$user_id, $deezer_id]);

        if ($check->fetch()) {
            // Déjà liké → unlike
            $stmt = $this->cnx->prepare("
                DELETE FROM likes WHERE user_id = ? AND deezer_id = ?
            ");
            $stmt->execute([$user_id, $deezer_id]);
            return ['success' => true, 'liked' => false, 'message' => 'Titre retiré des favoris'];
        } else {
            // Pas encore liké → like
            $stmt = $this->cnx->prepare("
                INSERT INTO likes (user_id, deezer_id, titre, artiste, cover_url, preview_url)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user_id, $deezer_id, $titre, $artiste, $cover_url, $preview_url]);
            return ['success' => true, 'liked' => true, 'message' => 'Titre ajouté aux favoris'];
        }
    }

    /* ─── Vérifier si un titre est liké ─── */
    public function isLiked($user_id, $deezer_id) {
        $stmt = $this->cnx->prepare("
            SELECT id FROM likes WHERE user_id = ? AND deezer_id = ?
        ");
        $stmt->execute([$user_id, $deezer_id]);
        return $stmt->fetch() ? true : false;
    }

    /* ─── Récupérer tous les likes d'un user ─── */
    public function getByUser($user_id) {
        $stmt = $this->cnx->prepare("
            SELECT * FROM likes
            WHERE user_id = ?
            ORDER BY liked_at DESC
        ");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ─── Récupérer les deezer_id likés par un user (pour affichage boutons) ─── */
    public function getLikedIds($user_id) {
        $stmt = $this->cnx->prepare("
            SELECT deezer_id FROM likes WHERE user_id = ?
        ");
        $stmt->execute([$user_id]);
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'deezer_id');
    }

    /* ─── Supprimer un like ─── */
    public function delete($user_id, $deezer_id) {
        $stmt = $this->cnx->prepare("
            DELETE FROM likes WHERE user_id = ? AND deezer_id = ?
        ");
        $stmt->execute([$user_id, $deezer_id]);
        return ['success' => true, 'message' => 'Titre retiré des favoris'];
    }

    /* ─── Compter les likes d'un titre (global) ─── */
    public function countForSong($deezer_id) {
        $stmt = $this->cnx->prepare("
            SELECT COUNT(*) FROM likes WHERE deezer_id = ?
        ");
        $stmt->execute([$deezer_id]);
        return (int)$stmt->fetchColumn();
    }
}
