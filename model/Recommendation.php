<?php

class Recommendation {
    private $cnx;

    public function __construct($cnx) {
        $this->cnx = $cnx;
    }

    /* ══════════════════════════════════════════
       COLLECTER LES GRAINES (seeds)
    ══════════════════════════════════════════ */
    public function collectSeeds($user_id) {

        // Top 2 artistes les plus écoutés
        $stmt = $this->cnx->prepare("
            SELECT artiste, COUNT(*) as cnt
            FROM listening_history
            WHERE user_id = ?
            GROUP BY artiste
            ORDER BY cnt DESC
            LIMIT 2
        ");
        $stmt->execute([$user_id]);
        $topArtistes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Artiste favori + genres préférés depuis le profil
        $stmt = $this->cnx->prepare("
            SELECT artiste_favori, music_preferences
            FROM user_profiles
            WHERE user_id = ?
        ");
        $stmt->execute([$user_id]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);

        $artisteFavori = $profile['artiste_favori'] ?? '';
        $genres        = [];

        if (!empty($profile['music_preferences'])) {
            $genres = array_filter(array_map('trim', explode(',', $profile['music_preferences'])));
            $genres = array_values($genres);
        }

        return [
            'artiste_favori' => $artisteFavori,
            'top1'           => $topArtistes[0]['artiste'] ?? '',
            'top2'           => $topArtistes[1]['artiste'] ?? '',
            'genres'         => $genres,
        ];
    }

    /* ══════════════════════════════════════════
       APPEL API DEEZER
    ══════════════════════════════════════════ */
    public function searchDeezer($query, $limit = 5) {
        if (empty($query)) return [];

        $url = "https://api.deezer.com/search?q=" . urlencode($query)
             . "&limit=" . $limit . "&output=json";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 6,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);

        if (!$raw) return [];

        $decoded = json_decode($raw, true);
        return $decoded['data'] ?? [];
    }

    /* ══════════════════════════════════════════
       VÉRIFIER SI DÉJÀ ÉCOUTÉ
    ══════════════════════════════════════════ */
    public function alreadyListened($user_id, $deezer_id) {
        $stmt = $this->cnx->prepare("
            SELECT id FROM listening_history
            WHERE user_id = ? AND deezer_id = ?
            LIMIT 1
        ");
        $stmt->execute([$user_id, $deezer_id]);
        return $stmt->fetch() ? true : false;
    }

    /* ══════════════════════════════════════════
       FORMATER UN TRACK DEEZER
    ══════════════════════════════════════════ */
    private function formatTrack($track, $source) {
        return [
            'id'          => $track['id'],
            'title'       => $track['title']                      ?? '',
            'artist'      => $track['artist']['name']             ?? '',
            'cover_url'   => $track['album']['cover_medium']      ?? '',
            'preview_url' => $track['preview']                    ?? '',
            'album'       => $track['album']['title']             ?? '',
            'source'      => $source,
        ];
    }

    /* ══════════════════════════════════════════
       ALGORITHME BFS PRINCIPAL
       Distribution :
         - artiste_favori → 3 titres (si existe)
         - top1 écouté    → 3 titres
         - top2 écouté    → 1 titre
         - genre hasard   → 2 titres
       Total = 8 (ou moins si données manquantes)
    ══════════════════════════════════════════ */
    public function getBFS($user_id, $limit = 8) {
        // ── Vérification user_id ─────────────────────────────────────
    $user_id = (int)$user_id;
    if ($user_id <= 0) return [];

    $check = $this->cnx->prepare("SELECT id FROM users WHERE id = ?");
    $check->execute([$user_id]);
    if (!$check->fetch()) return [];
    // ─────────────────────────────────────────────────────────────

    $seeds   = $this->collectSeeds($user_id);
    $results = [];
        $seeds   = $this->collectSeeds($user_id);
        $results = [];
        $seen    = []; // éviter les doublons

        /* ── File BFS ── */
        $queue = [];

        // Priorité 1 — artiste favori (3 titres)
        if (!empty($seeds['artiste_favori'])) {
            $queue[] = ['query' => $seeds['artiste_favori'], 'nb' => 3, 'source' => 'favori'];
        }

        // Priorité 2 — top 1 écouté (3 titres)
        if (!empty($seeds['top1'])) {
            $queue[] = ['query' => $seeds['top1'], 'nb' => 3, 'source' => 'top1'];
        }

        // Priorité 3 — top 2 écouté (1 titre)
        if (!empty($seeds['top2'])) {
            $queue[] = ['query' => $seeds['top2'], 'nb' => 1, 'source' => 'top2'];
        }

        // Priorité 4 — genres aléatoires (2 titres au total)
        if (!empty($seeds['genres'])) {
            // Mélanger les genres pour l'aléatoire
            shuffle($seeds['genres']);
            foreach (array_slice($seeds['genres'], 0, 2) as $genre) {
                $queue[] = ['query' => $genre, 'nb' => 1, 'source' => 'genre'];
            }
        }

        /* ── Parcours BFS — traiter chaque nœud ── */
        foreach ($queue as $node) {
            if (count($results) >= $limit) break;

            $tracks = $this->searchDeezer($node['query'], $node['nb'] + 5);
            $added  = 0;

            foreach ($tracks as $track) {
                if ($added >= $node['nb']) break;
                if (count($results) >= $limit) break;

                $id = (string)$track['id'];

                // Éviter les doublons et les titres déjà écoutés
                if (isset($seen[$id])) continue;
                if ($this->alreadyListened($user_id, $id)) continue;

                $seen[$id]  = true;
                $results[]  = $this->formatTrack($track, $node['source']);
                $added++;
            }
        }

        /* ── Fallback si résultats insuffisants ── */
        if (count($results) < $limit) {
            $fallback = $this->getFallback($limit - count($results), $seen, $user_id);
            $results  = array_merge($results, $fallback);
        }

        return $results;
    }

    /* ══════════════════════════════════════════
       FALLBACK — Titres populaires si pas assez
    ══════════════════════════════════════════ */
    private function getFallback($nb, $seen = [], $user_id = 0) {
        $tracks  = $this->searchDeezer('top hits 2024', $nb + 10);
        $results = [];

        foreach ($tracks as $track) {
            if (count($results) >= $nb) break;
            $id = (string)$track['id'];
            if (isset($seen[$id])) continue;
            if ($user_id && $this->alreadyListened($user_id, $id)) continue;
            $results[] = $this->formatTrack($track, 'trending');
        }

        return $results;
    }
}