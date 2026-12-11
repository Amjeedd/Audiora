<?php
if (!isLoggedIn()) { header("Location: index.php?page=login"); exit(); }
$query   = trim($_GET['q']       ?? '');
$genre   = trim($_GET['genre']   ?? '');
$annee   = trim($_GET['annee']   ?? '');
$artiste = trim($_GET['artiste'] ?? '');
$index   = max(0, (int)($_GET['index'] ?? 0));

// OPTION A — Détection intelligente
$detectedYear  = '';
$detectedGenre = '';
$knownGenres   = ['pop','rap','hip-hop','rock','electronic','jazz','soul','r&b','reggae','metal','funk','classical','rai','rnb','electro','trap','drill','afrobeat'];

if ($query !== '') {
    if (preg_match('/\b(19[5-9]\d|20[0-2]\d)\b/', $query, $m)) $detectedYear = $m[1];
    $ql = strtolower($query);
    foreach ($knownGenres as $g) {
        if (strpos($ql, $g) !== false) { $detectedGenre = $g; break; }
    }
}

// OPTION B — Filtres visuels (priorité sur détection)
$yearFilter   = $annee   !== '' ? $annee   : $detectedYear;
$genreFilter  = $genre   !== '' ? $genre   : $detectedGenre;
$artistFilter = $artiste !== '' ? $artiste : '';

// Nettoyer la query principale
$cleanQuery = $query;
if ($detectedYear  !== '') $cleanQuery = trim(str_replace($detectedYear, '', $cleanQuery));
if ($detectedGenre !== '') $cleanQuery = trim(str_ireplace($detectedGenre, '', $cleanQuery));
$cleanQuery = trim($cleanQuery);

// Si l'artiste n'est pas défini via filtre visuel, utiliser cleanQuery comme artiste
if ($artistFilter === '' && $cleanQuery !== '' && $detectedYear !== '') {
    $artistFilter = $cleanQuery;
}
// Construction requête Deezer
$deezerResults = [];
$deezerTotal   = 0;
$searchQuery   = ''; // toujours défini

if ($query !== '' || $artistFilter !== '' || $genreFilter !== '') {    // Construire la requête de base
    $parts = [];
    if ($artistFilter !== '') $parts[] = $artistFilter;
    if ($cleanQuery !== '') $parts[] = $cleanQuery;
    elseif ($query !== '' && $artistFilter === '') $parts[] = $query;
    if ($genreFilter !== '') $parts[] = $genreFilter;
    if (empty($parts) && $genreFilter !== '') $parts[] = $genreFilter;
    $searchQuery = implode(' ', array_filter($parts));

    // Appel API Deezer
    $limit = $yearFilter !== '' ? 100 : 28;
    $ch = curl_init("https://api.deezer.com/search?q=" . urlencode($searchQuery) . "&index=$index&limit=$limit&output=json");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8]);
    $raw = curl_exec($ch); curl_close($ch);

    if ($raw) {
        $d = json_decode($raw, true);
        $deezerResults = $d['data'] ?? [];
        $deezerTotal   = $d['total'] ?? 0;

        // Filtrer par artiste côté PHP
        if ($artistFilter !== '' && !empty($deezerResults)) {
            $filterTerm = strtolower($artistFilter);
            $deezerResults = array_values(array_filter($deezerResults, function($song) use ($filterTerm) {
                return strpos(strtolower($song['artist']['name'] ?? ''), $filterTerm) !== false
                    || strpos(strtolower($song['title'] ?? ''), $filterTerm) !== false;
            }));
        }

        $deezerTotal = count($deezerResults);
    }
}

require_once __DIR__ . '/../config/database.php';
$cnx = getConnection();
$stmt = $cnx->prepare("SELECT titre, artiste, cover_url, COUNT(*) as nb_ecoutes FROM listening_history GROUP BY titre, artiste, cover_url ORDER BY nb_ecoutes DESC LIMIT 8");
$stmt->execute();
$topLocal = $stmt->fetchAll(PDO::FETCH_ASSOC);

$genres = ['Pop','Hip-Hop','Rock','Electronic','Jazz','Soul','R&B','Reggae','Metal','Funk','Classical','Rai'];
$hasFilters = ($query !== '' || $genre !== '' || $annee !== '' || $artiste !== '');
$hasResults = !empty($deezerResults);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AUDIORA – Catalogue</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="view/css/dashboard.css">
    <link rel="stylesheet" href="view/css/profile.css">
</head>
<body>

<nav class="navbar">
    <div class="nav-logo"><span class="logo-icon"></span>AUDIORA</div>
    <div class="nav-links">
        <a href="index.php?page=dashboard" class="nav-link">Dashboard</a>
        <a href="index.php?page=catalog" class="nav-link active">Catalogue</a>
        <a href="index.php?page=logout" class="btn-logout">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Déconnexion
        </a>
    </div>
    <button class="nav-burger" id="navBurger"><span></span><span></span><span></span></button>
</nav>

<div class="layout">

<aside class="sidebar">
    <div class="sidebar-section">
        <span class="sidebar-label">Navigation</span>
        <a href="index.php?page=dashboard" class="sidebar-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
            Dashboard
        </a>
        <a href="index.php?page=catalog" class="sidebar-link active">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
            Catalogue
        </a>
        <a href="index.php?page=playlist" class="sidebar-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/></svg>
            Mes Playlists
        </a>
        <a href="index.php?page=likes" class="sidebar-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            Mes Favoris
        </a>
    </div>
    <div class="sidebar-section">
        <span class="sidebar-label">Compte</span>
        <a href="index.php?page=profile" class="sidebar-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Profil
        </a>
        <a href="index.php?page=logout" class="sidebar-link danger">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Déconnexion
        </a>
    </div>
    <div class="sidebar-user">
        <div class="sidebar-avatar"><?= mb_strtoupper(mb_substr($_SESSION['user_nom'] ?? 'U', 0, 1)) ?></div>
        <div class="sidebar-user-info">
            <span class="sidebar-user-name"><?= htmlspecialchars($_SESSION['user_nom'] ?? '') ?></span>
            <span class="sidebar-user-role">Utilisateur</span>
        </div>
    </div>
</aside>

<main class="main-content">

    <!-- EN-TÊTE -->
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem">
        <div>
            <h1 style="font-family:'Syne',sans-serif;font-size:1.75rem;font-weight:800;color:#f1f1f5;margin:0">Catalogue musical</h1>
            <p style="font-size:.85rem;color:#9898b0;margin:.3rem 0 0">Tapez "eminem 2015", "rap tunisien", filtrez par artiste ou année</p>
        </div>
        <?php if ($hasFilters): ?>
        <a href="index.php?page=catalog" style="display:flex;align-items:center;gap:.4rem;padding:.5rem 1rem;border-radius:8px;border:1px solid rgba(240,64,96,.3);color:#f04060;font-size:.83rem;background:rgba(240,64,96,.08);text-decoration:none">✕ Effacer filtres</a>
        <?php endif; ?>
    </div>

    <!-- RECHERCHE + FILTRES -->
    <section class="section">
        <form method="GET" action="index.php" id="catalogForm">
            <input type="hidden" name="page" value="catalog">
            <input type="hidden" name="genre" value="<?= htmlspecialchars($genre) ?>">
            <input type="hidden" name="annee" id="hiddenAnnee" value="<?= htmlspecialchars($annee) ?>">
            <input type="hidden" name="artiste" id="hiddenArtiste" value="<?= htmlspecialchars($artiste) ?>">

            <!-- Barre principale -->
            <div class="search-container" style="margin-bottom:.75rem">
                <div class="search-box">
                    <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" name="q" class="search-input"
                           placeholder='Ex: "eminem 2015", "rap tunisien", "slim shady"...'
                           value="<?= htmlspecialchars($query) ?>" autocomplete="off" id="catalogSearch">
                    <button type="submit" class="search-btn">Rechercher</button>
                </div>
            </div>

            <!-- OPTION B — Filtres visuels -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                <div>
                    <label style="font-size:.72rem;color:#9898b0;font-weight:600;text-transform:uppercase;letter-spacing:.08em;display:block;margin-bottom:.35rem">🎤 Artiste</label>
                    <input type="text" id="filterArtiste" placeholder="Ex: Eminem, Drake, Adele..."
                           value="<?= htmlspecialchars($artiste) ?>"
                           style="width:100%;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:.55rem .875rem;color:#fff;font-size:.85rem;outline:none;font-family:inherit"
                           oninput="document.getElementById('hiddenArtiste').value=this.value">
                </div>
                <div>
                    <label style="font-size:.72rem;color:#9898b0;font-weight:600;text-transform:uppercase;letter-spacing:.08em;display:block;margin-bottom:.35rem">📅 Année</label>
                    <input type="number" id="filterAnnee" placeholder="Ex: 2015, 2020, 1999..."
                           min="1950" max="2025" value="<?= htmlspecialchars($annee) ?>"
                           style="width:100%;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:.55rem .875rem;color:#fff;font-size:.85rem;outline:none;font-family:inherit"
                           oninput="document.getElementById('hiddenAnnee').value=this.value">
                </div>
            </div>

            <!-- OPTION A — Indicateurs détection auto -->
            <?php if ($detectedYear !== '' || $detectedGenre !== ''): ?>
            <div style="margin-top:.6rem;display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
                <span style="font-size:.72rem;color:#9898b0">🤖 Détecté :</span>
                <?php if ($detectedYear !== ''): ?>
                <span style="background:rgba(59,130,246,.15);color:#93c5fd;border:1px solid rgba(59,130,246,.25);border-radius:20px;padding:.2rem .65rem;font-size:.72rem;font-weight:600">📅 <?= htmlspecialchars($detectedYear) ?></span>
                <?php endif; ?>
                <?php if ($detectedGenre !== ''): ?>
                <span style="background:rgba(124,58,237,.15);color:#a78bfa;border:1px solid rgba(124,58,237,.25);border-radius:20px;padding:.2rem .65rem;font-size:.72rem;font-weight:600">🎵 <?= htmlspecialchars($detectedGenre) ?></span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </form>
    </section>

    <!-- FILTRES GENRE -->
    <section class="section" style="gap:.75rem">
        <div class="section-head">
            <h2 class="section-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                Genre
            </h2>
            <?php if ($genre !== ''): ?>
            <a href="index.php?page=catalog<?= $query?'&q='.urlencode($query):'' ?><?= $annee?'&annee='.urlencode($annee):'' ?><?= $artiste?'&artiste='.urlencode($artiste):'' ?>" class="see-all">✕ Effacer</a>
            <?php endif; ?>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:.5rem">
            <?php foreach ($genres as $g): ?>
            <a href="index.php?page=catalog&genre=<?= urlencode($g) ?><?= $query?'&q='.urlencode($query):'' ?><?= $annee?'&annee='.urlencode($annee):'' ?><?= $artiste?'&artiste='.urlencode($artiste):'' ?>"
               class="genre-tag <?= $genre===$g?'purple':'gray' ?>"
               style="cursor:pointer;padding:.35rem .85rem;font-size:.75rem;text-decoration:none;border:1px solid <?= $genre===$g?'rgba(124,58,237,.4)':'rgba(255,255,255,.08)' ?>">
                <?= htmlspecialchars($g) ?>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- RÉSULTATS -->
    <?php if ($hasResults || $hasFilters): ?>
    <section class="section">
        <div class="section-head">
            <h2 class="section-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                Résultats
                <?php if ($artistFilter): ?> · 🎤 <?= htmlspecialchars($artistFilter) ?><?php endif; ?>
                <?php if ($yearFilter): ?> · 📅 <?= htmlspecialchars($yearFilter) ?><?php endif; ?>
                <?php if ($genreFilter): ?> · 🎵 <?= htmlspecialchars($genreFilter) ?><?php endif; ?>
                <?php if ($deezerTotal > 0): ?>
                <span class="results-count"><?= number_format($deezerTotal) ?> titres</span>
                <?php endif; ?>
            </h2>
        </div>

        <?php if (!empty($deezerResults)): ?>
        <div class="reco-grid">
            <?php foreach ($deezerResults as $song): ?>
            <div class="reco-card deezer-card"
                 data-preview="<?= htmlspecialchars($song['preview'] ?? '') ?>"
                 data-deezer-id="<?= htmlspecialchars($song['id']) ?>"
                 data-titre="<?= htmlspecialchars($song['title']) ?>"
                 data-artiste="<?= htmlspecialchars($song['artist']['name'] ?? '') ?>"
                 data-cover="<?= htmlspecialchars($song['album']['cover_medium'] ?? '') ?>">

                <div class="reco-cover">
                    <?php if (!empty($song['album']['cover_medium'])): ?>
                        <img src="<?= htmlspecialchars($song['album']['cover_medium']) ?>" alt="<?= htmlspecialchars($song['title']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="reco-cover-placeholder">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                        </div>
                    <?php endif; ?>
                    <div class="reco-cover-actions">
                        <button class="reco-play-btn deezer-play"
                                data-preview="<?= htmlspecialchars($song['preview'] ?? '') ?>"
                                aria-label="Écouter">
                            <svg class="icon-play"  width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                            <svg class="icon-pause" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" style="display:none"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
                        </button>
                        <button class="btn-like-song"
                                data-deezer-id="<?= htmlspecialchars($song['id']) ?>"
                                data-titre="<?= htmlspecialchars($song['title']) ?>"
                                data-artiste="<?= htmlspecialchars($song['artist']['name'] ?? '') ?>"
                                data-cover="<?= htmlspecialchars($song['album']['cover_medium'] ?? '') ?>"
                                data-preview="<?= htmlspecialchars($song['preview'] ?? '') ?>"
                                style="width:32px;height:32px;border-radius:50%;background:rgba(240,64,96,.15);border:1px solid rgba(240,64,96,.3);color:#f04060;display:flex;align-items:center;justify-content:center;cursor:pointer"
                                aria-label="Aimer">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                        </button>
                        <button class="reco-add-btn"
                                data-deezer-id="<?= htmlspecialchars($song['id']) ?>"
                                data-titre="<?= htmlspecialchars($song['title']) ?>"
                                data-artiste="<?= htmlspecialchars($song['artist']['name'] ?? '') ?>"
                                data-cover="<?= htmlspecialchars($song['album']['cover_medium'] ?? '') ?>"
                                data-preview="<?= htmlspecialchars($song['preview'] ?? '') ?>"
                                aria-label="Playlist">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        </button>
                    </div>
                </div>

                <div class="reco-info">
                    <span class="reco-title" title="<?= htmlspecialchars($song['title']) ?>"><?= htmlspecialchars($song['title']) ?></span>
                    <span class="reco-artist"><?= htmlspecialchars($song['artist']['name'] ?? '') ?></span>
                    <?php if (!empty($song['album']['title'])): ?>
                    <span class="reco-album"><?= htmlspecialchars($song['album']['title']) ?></span>
                    <?php endif; ?>
                    <div class="audio-bar" style="display:none">
                        <div class="audio-progress"><div class="audio-progress-fill"></div></div>
                        <span class="audio-time">0:00</span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination (seulement si pas de filtre année) -->
        <?php if ($yearFilter === ''): ?>
        <div style="display:flex;justify-content:center;gap:.75rem;margin-top:.5rem">
            <?php if ($index > 0): ?>
            <a href="index.php?page=catalog&q=<?= urlencode($query) ?>&genre=<?= urlencode($genre) ?>&annee=<?= urlencode($annee) ?>&artiste=<?= urlencode($artiste) ?>&index=<?= max(0,$index-28) ?>" class="load-more-btn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                Précédent
            </a>
            <?php endif; ?>
            <?php if ($index + 28 < $deezerTotal): ?>
            <a href="index.php?page=catalog&q=<?= urlencode($query) ?>&genre=<?= urlencode($genre) ?>&annee=<?= urlencode($annee) ?>&artiste=<?= urlencode($artiste) ?>&index=<?= $index+28 ?>" class="load-more-btn">
                Suivant
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="empty-state">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <p>Aucun résultat — essayez d'autres mots-clés ou une autre année</p>
        </div>
        <?php endif; ?>
    </section>

    <?php else: ?>

    <!-- TOP ÉCOUTES (page vide) -->
    <?php if (!empty($topLocal)): ?>
    <section class="section">
        <div class="section-head">
            <h2 class="section-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                Top écoutes AUDIORA
            </h2>
        </div>
        <div class="reco-grid">
            <?php foreach ($topLocal as $i => $song): ?>
            <div class="reco-card" style="position:relative">
                <div class="reco-cover">
                    <?php if (!empty($song['cover_url'])): ?>
                        <img src="<?= htmlspecialchars($song['cover_url']) ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <div class="reco-cover-placeholder">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                        </div>
                    <?php endif; ?>
                    <div style="position:absolute;top:.5rem;left:.5rem;background:rgba(124,58,237,.9);color:#fff;font-family:'Syne',sans-serif;font-weight:800;font-size:.7rem;width:22px;height:22px;border-radius:50%;display:flex;align-items:center;justify-content:center"><?= $i+1 ?></div>
                </div>
                <div class="reco-info">
                    <span class="reco-title"><?= htmlspecialchars($song['titre']) ?></span>
                    <span class="reco-artist"><?= htmlspecialchars($song['artiste']) ?></span>
                    <span style="font-size:.68rem;color:#9898b0">🎵 <?= $song['nb_ecoutes'] ?> écoute<?= $song['nb_ecoutes']>1?'s':'' ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <div class="empty-state" style="padding:2rem">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" style="opacity:.3"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
        <p>Tapez un artiste, titre ou année — ex: <strong style="color:#a78bfa">eminem 2015</strong></p>
    </div>

    <?php endif; ?>

</main>
</div>

<!-- MODAL PLAYLIST -->
<div id="playlistModal" style="display:none;position:fixed;inset:0;z-index:1000;align-items:center;justify-content:center;">
    <div id="playlistModalBg" style="position:absolute;inset:0;background:rgba(0,0,0,.7);backdrop-filter:blur(4px)"></div>
    <div style="position:relative;z-index:1;background:#0d0a1c;border:1px solid rgba(255,255,255,.1);border-radius:16px;padding:1.5rem;width:340px;max-width:90vw">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
            <h3 style="margin:0;font-size:1rem;color:#fff">Ajouter à une playlist</h3>
            <button id="playlistModalClose" style="background:none;border:none;color:#888;cursor:pointer;font-size:1.25rem">✕</button>
        </div>
        <div id="modalSongInfo" style="display:flex;gap:.75rem;align-items:center;margin-bottom:1.25rem;padding:.75rem;background:rgba(255,255,255,.05);border-radius:10px">
            <img id="modalCover" src="" alt="" style="width:44px;height:44px;border-radius:8px;object-fit:cover">
            <div>
                <div id="modalTitle" style="font-size:.875rem;font-weight:600;color:#fff"></div>
                <div id="modalArtist" style="font-size:.75rem;color:#888"></div>
            </div>
        </div>
        <div id="playlistList" style="display:flex;flex-direction:column;gap:.5rem;max-height:200px;overflow-y:auto;margin-bottom:1rem">
            <div style="color:#888;font-size:.875rem;text-align:center;padding:1rem">Chargement...</div>
        </div>
        <div style="border-top:1px solid rgba(255,255,255,.07);padding-top:1rem">
            <div style="display:flex;gap:.5rem">
                <input id="newPlaylistName" type="text" placeholder="Nouvelle playlist..." maxlength="60"
                    style="flex:1;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:.5rem .75rem;color:#fff;font-size:.875rem;outline:none">
                <button id="btnCreatePlaylist" style="background:#8a48e5;border:none;border-radius:8px;padding:.5rem 1rem;color:#fff;font-size:.875rem;cursor:pointer">+ Créer</button>
            </div>
        </div>
        <div id="playlistFeedback" style="margin-top:.75rem;font-size:.8rem;text-align:center;min-height:1.2em"></div>
    </div>
</div>


<script src="view/js/deeze_player.js"></script>
<script>
(function(){
    // ── Modal Playlist ──
    var modal        = document.getElementById('playlistModal');
    var modalBg      = document.getElementById('playlistModalBg');
    var modalClose   = document.getElementById('playlistModalClose');
    var playlistList = document.getElementById('playlistList');
    var feedback     = document.getElementById('playlistFeedback');
    var newName      = document.getElementById('newPlaylistName');
    var btnCreate    = document.getElementById('btnCreatePlaylist');
    var currentSong  = {};

    document.querySelectorAll('.reco-add-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            currentSong = {
                deezer_id  : btn.dataset.deezerId,
                titre      : btn.dataset.titre,
                artiste    : btn.dataset.artiste,
                cover_url  : btn.dataset.cover,
                preview_url: btn.dataset.preview
            };
            document.getElementById('modalTitle').textContent  = currentSong.titre;
            document.getElementById('modalArtist').textContent = currentSong.artiste;
            document.getElementById('modalCover').src          = currentSong.cover_url;
            feedback.textContent = '';
            modal.style.display = 'flex';
            chargerPlaylists();
        });
    });

    modalClose.addEventListener('click', fermerModal);
    modalBg.addEventListener('click', fermerModal);
    function fermerModal() { modal.style.display = 'none'; }

    function chargerPlaylists() {
        playlistList.innerHTML = '<div style="color:#888;font-size:.875rem;text-align:center;padding:1rem">Chargement...</div>';
        fetch('index.php?action=playlist_get')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success || data.playlists.length === 0) {
                    playlistList.innerHTML = '<div style="color:#888;font-size:.875rem;text-align:center;padding:1rem">Aucune playlist</div>';
                    return;
                }
                playlistList.innerHTML = '';
                data.playlists.forEach(function(pl) {
                    var btn = document.createElement('button');
                    btn.textContent = pl.nom + ' (' + pl.nb_titres + ' titres)';
                    btn.style.cssText = 'width:100%;text-align:left;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:.6rem .875rem;color:#fff;font-size:.875rem;cursor:pointer';
                    btn.addEventListener('click', function() { ajouterTitre(pl.id, btn); });
                    playlistList.appendChild(btn);
                });
            })
            .catch(function() {
                playlistList.innerHTML = '<div style="color:#f04060;font-size:.875rem;text-align:center;padding:1rem">Erreur</div>';
            });
    }

    function ajouterTitre(playlistId, btn) {
        btn.disabled = true;
        btn.style.opacity = '.5';
        fetch('index.php', {
            method: 'POST',
            body: new URLSearchParams({
                action      : 'playlist_add_song',
                playlist_id : playlistId,
                deezer_id   : currentSong.deezer_id,
                titre       : currentSong.titre,
                artiste     : currentSong.artiste,
                cover_url   : currentSong.cover_url,
                preview_url : currentSong.preview_url
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            feedback.style.color = data.success ? '#0fd4c8' : '#f04060';
            feedback.textContent = data.message;
            if (data.success) {
                btn.textContent = '✓ ' + btn.textContent;
                btn.style.background = 'rgba(15,212,200,.15)';
                btn.style.borderColor = 'rgba(15,212,200,.3)';
            } else {
                btn.disabled = false;
                btn.style.opacity = '1';
            }
        })
        .catch(function() {
            feedback.style.color = '#f04060';
            feedback.textContent = 'Erreur réseau';
            btn.disabled = false;
            btn.style.opacity = '1';
        });
    }

    btnCreate.addEventListener('click', function() {
        var nom = newName.value.trim();
        if (!nom) { feedback.style.color='#f04060'; feedback.textContent='Entrez un nom'; return; }
        btnCreate.disabled = true;
        fetch('index.php', { method: 'POST', body: new URLSearchParams({ action: 'playlist_create', nom: nom }) })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    newName.value = '';
                    feedback.style.color = '#0fd4c8';
                    feedback.textContent = 'Playlist créée !';
                    chargerPlaylists();
                } else {
                    feedback.style.color = '#f04060';
                    feedback.textContent = data.message;
                }
                btnCreate.disabled = false;
            })
            .catch(function() {
                feedback.style.color = '#f04060';
                feedback.textContent = 'Erreur réseau';
                btnCreate.disabled = false;
            });
    });

    document.addEventListener('keydown', function(e) { if (e.key === 'Escape') fermerModal(); });
    // ── Charger les likes existants au chargement ──
fetch('index.php?action=like_get_ids')
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (!data.success) return;
        var likedIds = data.liked_ids;
        document.querySelectorAll('.btn-like-song').forEach(function(btn) {
            if (likedIds.indexOf(btn.dataset.deezerId) !== -1) {
                btn.style.background = 'rgba(240,64,96,.9)';
                btn.querySelector('svg').setAttribute('fill', '#fff');
                btn.querySelector('svg').setAttribute('stroke', 'none');
            }
        });
    })
    .catch(function() {});
// ── Boutons Like ──
document.addEventListener('click', function(e) {
    var btn = e.target.closest('.btn-like-song');
    if (!btn) return;
    e.stopPropagation();
    fetch('index.php', {
        method: 'POST',
        body: new URLSearchParams({
            action      : 'like_toggle',
            deezer_id   : btn.dataset.deezerId,
            titre       : btn.dataset.titre,
            artiste     : btn.dataset.artiste,
            cover_url   : btn.dataset.cover,
            preview_url : btn.dataset.preview
        })
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            if (data.liked) {
                btn.style.background = 'rgba(240,64,96,.9)';
                btn.querySelector('svg').setAttribute('fill', '#fff');
                btn.querySelector('svg').setAttribute('stroke', 'none');
            } else {
                btn.style.background = 'rgba(240,64,96,.15)';
                btn.querySelector('svg').setAttribute('fill', 'none');
                btn.querySelector('svg').setAttribute('stroke', '#f04060');
            }
        }
    });
});
    // ── Filtres — soumettre avec Entrée ──
    document.getElementById('filterArtiste').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') document.getElementById('catalogForm').submit();
    });
    document.getElementById('filterAnnee').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') document.getElementById('catalogForm').submit();
    });
})();
</script>

</body>
</html>
