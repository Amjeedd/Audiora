<?php
/**
 * AUDIORA — SearchController.php
 * Compatible avec : DeezerService.php · table likes · table playlist_songs
 *
 * Flux complet :
 *   1. PHP appelle DeezerService::search($query)   → tracks Deezer fraîches
 *   2. PHP passe ces tracks en JSON à Python stdin
 *   3. Python calcule TF-IDF et retourne JSON trié
 *   4. PHP affiche les résultats avec scores
 *
 * Python ne touche PAS la base de données.
 */

require_once __DIR__ . '/../model/DeezerService.php';

// ─── Config ────────────────────────────────────────────────────────────────────
define('PYTHON_BIN',   'python');    // 'python3' sur Linux/Mac
define('TFIDF_SCRIPT', __DIR__ . '/../python/tfidf_engine.py');


// ─── Recherche principale ───────────────────────────────────────────────────────
function handleSearch($query) {
    $query = trim($query);

    if (empty($query)) {
        return [
            'query'         => '',
            'results'       => [],
            'total_matches' => 0,
            'mode'          => 'none'
        ];
    }

    // Étape 1 : appel Deezer (ton DeezerService existant)
    $tracks = DeezerService::search($query);

    if (empty($tracks)) {
        return [
            'query'         => $query,
            'results'       => [],
            'total_matches' => 0,
            'mode'          => 'deezer_empty',
            'message'       => 'Aucun résultat Deezer pour cette recherche.'
        ];
    }

    // Étape 2 : vérifier si Python + script sont disponibles
    $python_ok = isPythonAvailable();
    $script_ok = file_exists(TFIDF_SCRIPT);

    if ($python_ok && $script_ok) {
        // Mode TF-IDF Python
        return searchWithTFIDF($query, $tracks);
    } else {
        // Fallback : retourner l'ordre Deezer tel quel
        return [
            'query'         => $query,
            'results'       => $tracks,
            'total_matches' => count($tracks),
            'mode'          => 'deezer_only',
            'warning'       => 'Python indisponible — ordre Deezer utilisé.'
        ];
    }
}


// ─── Appel Python TF-IDF ───────────────────────────────────────────────────────
function searchWithTFIDF($query, $tracks) {
   $tmpFile = tempnam(sys_get_temp_dir(), 'tracks_');

file_put_contents(
    $tmpFile,
    json_encode($tracks, JSON_UNESCAPED_UNICODE)
);

$query_safe  = escapeshellarg($query);
$script_safe = escapeshellarg(TFIDF_SCRIPT);
$file_safe   = escapeshellarg($tmpFile);

$command = PYTHON_BIN . ' '
         . $script_safe . ' '
         . $query_safe . ' '
         . $file_safe;

    $output = shell_exec($command);

    // Réponse vide
    if (empty(trim($output))) {
        return [
            'query'         => $query,
            'results'       => $tracks,   // fallback ordre Deezer
            'total_matches' => count($tracks),
            'mode'          => 'deezer_only',
            'warning'       => 'Python n\'a pas répondu — ordre Deezer utilisé.'
        ];
    }

    $data = json_decode($output, true);

    // JSON invalide
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [
            'query'         => $query,
            'results'       => $tracks,
            'total_matches' => count($tracks),
            'mode'          => 'deezer_only',
            'warning'       => 'Réponse Python invalide — ordre Deezer utilisé.'
        ];
    }

    // Erreur retournée par Python
    if (!empty($data['error'])) {
        return [
            'query'         => $query,
            'results'       => $tracks,
            'total_matches' => count($tracks),
            'mode'          => 'deezer_only',
            'warning'       => $data['error']
        ];
    }

    $data['mode'] = 'tfidf';
    return $data;
}


// ─── Vérifier disponibilité Python ─────────────────────────────────────────────
function isPythonAvailable() {
    $out = shell_exec(PYTHON_BIN . ' --version 2>&1');
    return !empty($out) && stripos($out, 'python') !== false;
}


// ─── Ajouter un like (compatible avec ta table likes) ──────────────────────────
// Colonnes : id, user_id, deezer_id, titre, artiste, cover_url, preview_url, liked_at
function addLike($cnx, $user_id, $track) {
    // Gérer les deux formats Deezer : objet complet ou tableau simplifié
    $deezer_id   = $track['id']    ?? null;
    $titre       = $track['title'] ?? $track['titre']   ?? '';
    $artiste_raw = $track['artist'] ?? $track['artiste'] ?? '';
    $artiste     = is_array($artiste_raw) ? ($artiste_raw['name'] ?? '') : $artiste_raw;
    $cover_url   = is_array($track['album'] ?? null)
                   ? ($track['album']['cover_medium'] ?? '')
                   : ($track['cover_url'] ?? '');
    $preview_url = $track['preview'] ?? $track['preview_url'] ?? '';

    // Vérifier si ce like existe déjà
    $check = $cnx->prepare("SELECT id FROM likes WHERE user_id = ? AND deezer_id = ?");
    $check->execute([$user_id, $deezer_id]);
    if ($check->fetch()) {
        return ['status' => 'already_liked'];
    }

    $stmt = $cnx->prepare(
        "INSERT INTO likes (user_id, deezer_id, titre, artiste, cover_url, preview_url)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$user_id, $deezer_id, $titre, $artiste, $cover_url, $preview_url]);
    return ['status' => 'liked', 'id' => $cnx->lastInsertId()];
}


// ─── Ajouter à une playlist (compatible avec ta table playlist_songs) ──────────
// Colonnes : id, playlist_id, deezer_id, titre, artiste, cover_url, preview_url, added_at
function addToPlaylist($cnx, $playlist_id, $track) {
    $deezer_id   = $track['id']    ?? null;
    $titre       = $track['title'] ?? $track['titre']   ?? '';
    $artiste_raw = $track['artist'] ?? $track['artiste'] ?? '';
    $artiste     = is_array($artiste_raw) ? ($artiste_raw['name'] ?? '') : $artiste_raw;
    $cover_url   = is_array($track['album'] ?? null)
                   ? ($track['album']['cover_medium'] ?? '')
                   : ($track['cover_url'] ?? '');
    $preview_url = $track['preview'] ?? $track['preview_url'] ?? '';

    // Éviter les doublons dans la playlist
    $check = $cnx->prepare(
        "SELECT id FROM playlist_songs WHERE playlist_id = ? AND deezer_id = ?"
    );
    $check->execute([$playlist_id, $deezer_id]);
    if ($check->fetch()) {
        return ['status' => 'already_in_playlist'];
    }

    $stmt = $cnx->prepare(
        "INSERT INTO playlist_songs (playlist_id, deezer_id, titre, artiste, cover_url, preview_url)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$playlist_id, $deezer_id, $titre, $artiste, $cover_url, $preview_url]);
    return ['status' => 'added', 'id' => $cnx->lastInsertId()];
}


// ─── Vérifier si une musique est likée ─────────────────────────────────────────
function isLiked($cnx, $user_id, $deezer_id) {
    $stmt = $cnx->prepare("SELECT id FROM likes WHERE user_id = ? AND deezer_id = ?");
    $stmt->execute([$user_id, $deezer_id]);
    return $stmt->fetch() !== false;
}
