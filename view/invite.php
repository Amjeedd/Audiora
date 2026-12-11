<?php
/**
 * Audiora - Guest Experience Page
 * guest.php
 * Espace Invité Intelligent - Exploration des genres musicaux
 */



// Recherche Deezer pour les visiteurs
$guestQuery   = trim($_GET['q'] ?? '');
$guestResults = [];
$guestTotal   = 0;

if ($guestQuery !== '') {
    $apiUrl = "https://api.deezer.com/search?q=" . urlencode($guestQuery) . "&limit=12&output=json";
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8]);
    $raw = curl_exec($ch);
    curl_close($ch);
    if ($raw) {
        $decoded      = json_decode($raw, true);
        $guestResults = $decoded['data']  ?? [];
        $guestTotal   = $decoded['total'] ?? 0;
    }
}

$genres = [
    ['id' => 'pop',       'label' => 'Pop',          'icon' => '🎤', 'color' => '#f472b6'],
    ['id' => 'rock',      'label' => 'Rock',          'icon' => '🎸', 'color' => '#fb923c'],
    ['id' => 'rap',       'label' => 'Rap / Hip-Hop', 'icon' => '🎙️', 'color' => '#facc15'],
    ['id' => 'jazz',      'label' => 'Jazz',          'icon' => '🎷', 'color' => '#34d399'],
    ['id' => 'electro',   'label' => 'Électro',       'icon' => '⚡', 'color' => '#22d3ee'],
    ['id' => 'classical', 'label' => 'Classique',     'icon' => '🎻', 'color' => '#a78bfa'],
    ['id' => 'rnb',       'label' => 'R&B / Soul',    'icon' => '🎵', 'color' => '#f87171'],
    ['id' => 'metal',     'label' => 'Metal',         'icon' => '🤘', 'color' => '#94a3b8'],
    ['id' => 'reggae',    'label' => 'Reggae',        'icon' => '🌿', 'color' => '#4ade80'],
    ['id' => 'latin',     'label' => 'Latino',        'icon' => '💃', 'color' => '#fd8a57'],
    ['id' => 'blues',     'label' => 'Blues',         'icon' => '🎹', 'color' => '#60a5fa'],
    ['id' => 'indie',     'label' => 'Indie',         'icon' => '🌙', 'color' => '#e879f9'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audiora — Votre univers musical</title>
    <link rel="stylesheet" href="/Audiora/view/css/invite.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Space+Mono:ital@0;1&display=swap" rel="stylesheet">
    <style>
        /* ── Recherche invité ── */
        .guest-search-section {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 24px 48px;
        }

        .guest-search-title {
            text-align: center;
            margin-bottom: 24px;
        }

        .guest-search-title h2 {
            font-size: 1.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--violet-light), var(--neon-cyan));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: .4rem;
        }

        .guest-search-title p {
            font-family: var(--font-mono);
            font-size: .75rem;
            color: var(--text-muted);
            letter-spacing: .05em;
        }

        .guest-search-box {
            display: flex;
            gap: .75rem;
            background: var(--bg-card);
            border: 1px solid var(--border-soft);
            border-radius: 50px;
            padding: 8px 8px 8px 24px;
            transition: border-color .3s, box-shadow .3s;
            margin-bottom: 2rem;
        }

        .guest-search-box:focus-within {
            border-color: var(--border-active);
            box-shadow: 0 0 20px rgba(124,58,237,.3);
        }

        .guest-search-box input {
            flex: 1;
            background: transparent;
            border: none;
            outline: none;
            color: var(--text-primary);
            font-family: var(--font-display);
            font-size: .9rem;
        }

        .guest-search-box input::placeholder {
            color: var(--text-muted);
        }

        .guest-search-btn {
            background: linear-gradient(135deg, var(--violet), #9d5cff);
            border: none;
            border-radius: 50px;
            padding: 10px 24px;
            color: #fff;
            font-family: var(--font-display);
            font-size: .85rem;
            font-weight: 700;
            cursor: pointer;
            transition: all .3s;
        }

        .guest-search-btn:hover {
            box-shadow: 0 0 20px rgba(124,58,237,.5);
            transform: scale(1.03);
        }

        /* Grille résultats */
        .guest-results-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 1rem;
        }

        .guest-song-card {
            background: var(--bg-card);
            border: 1px solid var(--border-soft);
            border-radius: var(--radius-card);
            overflow: hidden;
            transition: transform .25s, border-color .25s;
            position: relative;
        }

        .guest-song-card:hover {
            transform: translateY(-4px);
            border-color: var(--border-active);
        }

        .guest-song-cover {
            aspect-ratio: 1;
            position: relative;
            overflow: hidden;
            background: var(--bg-surface);
        }

        .guest-song-cover img {
            width: 100%; height: 100%;
            object-fit: cover;
            display: block;
        }

        .guest-song-cover-placeholder {
            width: 100%; height: 100%;
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem;
            color: var(--text-muted);
        }

        /* Overlay lock — bloque le play */
        .guest-lock-overlay {
            position: absolute;
            inset: 0;
            background: rgba(7,7,16,.75);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            opacity: 0;
            transition: opacity .25s;
            backdrop-filter: blur(2px);
        }

        .guest-song-card:hover .guest-lock-overlay {
            opacity: 1;
        }

        .guest-lock-icon {
            font-size: 1.5rem;
        }

        .guest-lock-btn {
            background: linear-gradient(135deg, var(--violet), #9d5cff);
            border: none;
            border-radius: 50px;
            padding: 7px 16px;
            color: #fff;
            font-family: var(--font-display);
            font-size: .72rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: box-shadow .2s;
        }

        .guest-lock-btn:hover {
            box-shadow: 0 0 16px rgba(124,58,237,.6);
        }

        .guest-song-info {
            padding: .75rem .875rem;
        }

        .guest-song-title {
            font-size: .83rem;
            font-weight: 700;
            color: var(--text-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: block;
        }

        .guest-song-artist {
            font-size: .72rem;
            color: var(--text-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: block;
            margin-top: .15rem;
        }

        .guest-song-album {
            font-size: .65rem;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: block;
            margin-top: .1rem;
        }

        /* Badge résultats */
        .guest-results-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: .5rem;
        }

        .guest-results-label {
            font-family: var(--font-mono);
            font-size: .75rem;
            color: var(--text-secondary);
        }

        .guest-results-count {
            font-family: var(--font-mono);
            font-size: .7rem;
            color: var(--violet-light);
            background: var(--violet-soft);
            border: 1px solid var(--border-active);
            padding: .2rem .65rem;
            border-radius: 20px;
        }

        /* Banner connexion */
        .guest-connect-banner {
            margin-top: 2rem;
            padding: 1.25rem 1.5rem;
            background: linear-gradient(135deg, rgba(124,58,237,.15), rgba(232,121,249,.08));
            border: 1px solid var(--border-active);
            border-radius: var(--radius-card);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .guest-connect-banner p {
            font-size: .9rem;
            color: var(--text-secondary);
        }

        .guest-connect-banner strong {
            color: var(--text-primary);
        }

        .guest-connect-actions {
            display: flex;
            gap: .75rem;
            flex-shrink: 0;
        }
    </style>
</head>
<body>

    <div class="bg-particles" id="bgParticles"></div>
    <div class="noise-overlay"></div>

    <header class="site-header">
        <div class="logo">
            <span class="logo-icon">◈</span>
            <span class="logo-text">Audiora</span>
        </div>
        <nav class="header-nav">
            <a href="index.php?page=login"    class="nav-link">Connexion</a>
            <a href="index.php?page=register" class="nav-link nav-cta">S'inscrire</a>
        </nav>
    </header>

    <main class="main-content">

        <!-- Hero -->
        <section class="hero-section">
            <div class="hero-badge">✦ Espace Invité</div>
            <h1 class="hero-title">
                <span class="title-line">Quel est votre</span>
                <span class="title-line highlight">univers sonore ?</span>
            </h1>
            <p class="hero-subtitle">
                Sélectionnez les genres qui font vibrer votre âme.<br>
                Audiora construira votre expérience sur mesure.
            </p>
            <div class="selection-counter" id="selectionCounter">
                <span class="counter-dot"></span>
                <span id="counterText">Aucun genre sélectionné</span>
            </div>
        </section>

        <!-- ══ RECHERCHE MUSICALE INVITÉ ══ -->
        <section class="guest-search-section">
            <div class="guest-search-title">
                <h2>🎵 Explorez la musique</h2>
                <p>Recherchez un artiste ou un titre — connectez-vous pour écouter</p>
            </div>
                <form method="GET" action="index.php" id="guestSearchForm">
                    <input type="hidden" name="page" value="invite">
                    <div class="guest-search-box">
                    <input type="text" name="q"
                           placeholder="Eminem, Drake, titre, album..."
                           value="<?= htmlspecialchars($guestQuery) ?>"
                           autocomplete="off" id="guestSearchInput">
                    <button type="submit" class="guest-search-btn">Rechercher</button>
                </div>
            </form>

            <?php if ($guestQuery !== ''): ?>

            <div class="guest-results-header">
                <span class="guest-results-label">
                    Résultats pour « <?= htmlspecialchars($guestQuery) ?> »
                </span>
                <?php if ($guestTotal > 0): ?>
                <span class="guest-results-count"><?= number_format($guestTotal) ?> titres</span>
                <?php endif; ?>
            </div>

            <?php if (!empty($guestResults)): ?>
            <div class="guest-results-grid">
                <?php foreach ($guestResults as $song): ?>
                <div class="guest-song-card">
                    <div class="guest-song-cover">
                        <?php if (!empty($song['album']['cover_medium'])): ?>
                            <img src="<?= htmlspecialchars($song['album']['cover_medium']) ?>"
                                 alt="<?= htmlspecialchars($song['title']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="guest-song-cover-placeholder">🎵</div>
                        <?php endif; ?>

                        <!-- Overlay lock au hover -->
                        <div class="guest-lock-overlay">
                            <span class="guest-lock-icon">🔒</span>
                            <a href="index.php?page=login" class="guest-lock-btn">
                                Se connecter pour écouter
                            </a>
                        </div>
                    </div>
                    <div class="guest-song-info">
                        <span class="guest-song-title" title="<?= htmlspecialchars($song['title']) ?>">
                            <?= htmlspecialchars($song['title']) ?>
                        </span>
                        <span class="guest-song-artist">
                            <?= htmlspecialchars($song['artist']['name'] ?? '') ?>
                        </span>
                        <?php if (!empty($song['album']['title'])): ?>
                        <span class="guest-song-album">
                            <?= htmlspecialchars($song['album']['title']) ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Banner connexion -->
            <div class="guest-connect-banner">
                <p>🎧 <strong>Vous aimez ce que vous voyez ?</strong> Connectez-vous pour écouter les extraits et créer vos playlists.</p>
                <div class="guest-connect-actions">
                    <a href="index.php?page=login"    class="btn-action btn-login">Se connecter</a>
                    <a href="index.php?page=register" class="btn-action btn-register">S'inscrire gratuitement</a>
                </div>
            </div>

            <?php else: ?>
            <div style="text-align:center;padding:2rem;color:var(--text-muted);font-family:var(--font-mono);font-size:.8rem">
                Aucun résultat pour « <?= htmlspecialchars($guestQuery) ?> »
            </div>
            <?php endif; ?>

            <?php endif; ?>
        </section>

        <!-- Genres -->
        <section class="genres-section">
            <div class="genres-grid" id="genresGrid">
                <?php foreach ($genres as $genre): ?>
                <label
                    class="genre-card"
                    for="genre-<?= htmlspecialchars($genre['id']) ?>"
                    data-color="<?= htmlspecialchars($genre['color']) ?>"
                    data-id="<?= htmlspecialchars($genre['id']) ?>">
                    <input type="checkbox" id="genre-<?= htmlspecialchars($genre['id']) ?>"
                           name="genres[]" value="<?= htmlspecialchars($genre['id']) ?>"
                           class="genre-checkbox">
                    <div class="card-glow"></div>
                    <div class="card-inner">
                        <span class="card-icon"><?= $genre['icon'] ?></span>
                        <span class="card-label"><?= htmlspecialchars($genre['label']) ?></span>
                        <span class="card-check">✓</span>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>

            <div class="error-message" id="errorMessage" aria-live="polite">
                <span class="error-icon">⚠</span>
                Veuillez sélectionner au moins un genre musical pour continuer.
            </div>

            <div class="action-zone">
                <button class="btn-terminer" id="btnTerminer" type="button">
                    <span class="btn-text">Terminer</span>
                    <span class="btn-icon">→</span>
                    <div class="btn-pulse"></div>
                </button>
                <p class="action-hint">Sélectionnez vos genres, puis cliquez sur Terminer</p>
            </div>
        </section>

        <!-- Section résultat -->
        <section class="result-section" id="resultSection" aria-hidden="true">
            <div class="result-card">
                <div class="result-wave">
                    <div class="wave-bar"></div><div class="wave-bar"></div>
                    <div class="wave-bar"></div><div class="wave-bar"></div>
                    <div class="wave-bar"></div><div class="wave-bar"></div>
                    <div class="wave-bar"></div>
                </div>
                <div class="result-content">
                    <div class="result-badge">✦ Profil détecté</div>
                    <h2 class="result-title">Votre univers musical est prêt</h2>
                    <div class="selected-genres-preview" id="selectedGenresPreview"></div>
                    <p class="result-message">
                        Connectez-vous ou créez un compte pour accéder à votre<br>
                        <strong>expérience musicale personnalisée</strong>
                    </p>
                    <div class="result-actions">
                        <a href="index.php?page=login"    class="btn-action btn-login">Se connecter</a>
                        <a href="index.php?page=register" class="btn-action btn-register">Créer un compte</a>
                    </div>
                    <p class="result-note">
                        Vos préférences seront sauvegardées automatiquement après inscription.
                    </p>
                </div>
            </div>
        </section>

    </main>

    <footer class="site-footer">
        <p>© <?= date('Y') ?> Audiora — Tous droits réservés</p>
    </footer>

    <script src="/Audiora/view/js/invite.js"></script>
</body>
</html>
