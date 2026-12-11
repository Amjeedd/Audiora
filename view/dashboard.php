    <?php

    if (!isLoggedIn()) {
        header("Location: index.php?page=login");
        exit();
    }
    if (isAdmin()) {
        header("Location: index.php?page=admin");
        exit();
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>AUDIORA – Dashboard</title>
        <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="view/css/dashboard.css">
        <link rel="stylesheet" href="view/css/profile.css">
    </head>
    <body>


        <nav class="navbar">
            <div class="nav-logo">
                <span class="logo-icon"></span>
                AUDIORA
            </div>
            <div class="nav-links">
                <a href="index.php?page=dashboard" class="nav-link active">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                    Dashboard
                </a>
              
                <a href="index.php?page=logout" class="btn-logout">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Déconnexion
                </a>
            </div>
            <button class="nav-burger" id="navBurger" aria-label="Menu">
                <span></span><span></span><span></span>
            </button>
        </nav>


        <div class="nav-drawer" id="navDrawer">
            <a href="index.php?page=dashboard" class="nav-link">Dashboard</a>
            <a href="index.php?page=users" class="nav-link">Utilisateurs</a>
            <a href="index.php?page=logout" class="nav-link">Déconnexion</a>
        </div>

        <div class="layout">

            
            <aside class="sidebar">
                <div class="sidebar-section">
                    <span class="sidebar-label">Navigation</span>
                    <a href="index.php?page=dashboard" class="sidebar-link active">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                        Dashboard
                    </a>
                    <a href="index.php?page=catalog" class="sidebar-link">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                        Catalogue
                    </a>
                    <a href="index.php?page=playlist" class="sidebar-link">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                        Mes Playlists
                    </a>
                    <a href="index.php?page=likes" class="sidebar-link">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                        </svg>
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

                
                <section class="welcome-section">
                    <div class="welcome-card">
                        <div class="welcome-glow"></div>
                        <div class="welcome-body">
                            <div class="welcome-text">
                                <p class="welcome-sub">Connecté en tant que</p>
                                <h1 class="welcome-name">
                                    Bienvenue, <?= htmlspecialchars($_SESSION['user_nom'] ?? 'Utilisateur') ?> 👋
                                </h1>
                                <p class="welcome-desc">Votre espace musical est prêt. Découvrez vos recommandations et statistiques du jour.</p>
                            </div>
                            <div class="welcome-badge">
                                <span class="pulse"></span>
                                Live
                            </div>
                        </div>
                        <div class="welcome-waveform">
                            <?php for ($i = 0; $i < 28; $i++): ?>
                            <span class="wave-bar" style="--i:<?= $i ?>"></span>
                            <?php endfor; ?>
                        </div>
                    </div>
                </section>

            
                <section class="section">
                    <div class="search-container">
                        <form method="GET" action="index.php" class="search-form">
                            <input type="hidden" name="page" value="dashboard">
                            <div class="search-box">
                                <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="8"/>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                </svg>
                                <input
                                    type="text"
                                    name="q"
                                    class="search-input"
                                    placeholder="Rechercher une musique, artiste..."
                                    value="<?= htmlspecialchars($_GET['q'] ?? '') ?>"
                                    autocomplete="off"
                                >
                                <button type="submit" class="search-btn">Rechercher</button>
                            </div>
                        </form>
                    </div>
                </section>

                <?php
                $deezerResults = [];
                $deezerTotal   = 0;
                $deezerQuery   = trim($_GET['q'] ?? '');
                $deezerIndex   = max(0, (int)($_GET['index'] ?? 0));

                if ($deezerQuery !== '') {
                    $apiUrl = "https://api.deezer.com/search?q=" . urlencode($deezerQuery)
                            . "&index=" . $deezerIndex . "&limit=25&output=json";
                    $ch = curl_init($apiUrl);
                    curl_setopt_array($ch, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_TIMEOUT        => 8,
                    ]);
                    $raw = curl_exec($ch);
                    curl_close($ch);
                    if ($raw) {
                        $decoded       = json_decode($raw, true);
                        $deezerResults = $decoded['data']  ?? [];
                        $deezerTotal   = $decoded['total'] ?? 0;
                    }
                }
                ?>

                <?php if ($deezerQuery !== ''): ?>
                <section class="section">
                    <div class="section-head">
                        <h2 class="section-title">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            </svg>
                            Résultats pour « <?= htmlspecialchars($deezerQuery) ?> »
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
                                    <img src="<?= htmlspecialchars($song['album']['cover_medium']) ?>"
                                        alt="<?= htmlspecialchars($song['title']) ?>"
                                        loading="lazy">
                                <?php else: ?>
                                    <div class="reco-cover-placeholder">
                                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                            <path d="M9 18V5l12-2v13"/>
                                            <circle cx="6" cy="18" r="3"/>
                                            <circle cx="18" cy="16" r="3"/>
                                        </svg>
                                    </div>
                                <?php endif; ?>

                                <div class="reco-cover-actions">
                                    
                                    <button class="reco-play-btn deezer-play"
                                            data-preview="<?= htmlspecialchars($song['preview'] ?? '') ?>"
                                            aria-label="Écouter l'extrait">
                                        <svg class="icon-play" width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                                            <polygon points="5 3 19 12 5 21 5 3"/>
                                        </svg>
                                        <svg class="icon-pause" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" style="display:none">
                                            <rect x="6" y="4" width="4" height="16"/>
                                            <rect x="14" y="4" width="4" height="16"/>
                                        </svg>
                                    </button>
                                  
                                        <button class="btn-like-song"
                                                data-deezer-id="<?= htmlspecialchars($song['id']) ?>"
                                                data-titre="<?= htmlspecialchars($song['title']) ?>"
                                                data-artiste="<?= htmlspecialchars($song['artist']['name'] ?? '') ?>"
                                                data-cover="<?= htmlspecialchars($song['album']['cover_medium'] ?? '') ?>"
                                                data-preview="<?= htmlspecialchars($song['preview'] ?? '') ?>"
                                                style="width:32px;height:32px;border-radius:50%;background:rgba(240,64,96,.15);border:1px solid rgba(240,64,96,.3);color:#f04060;display:flex;align-items:center;justify-content:center;cursor:pointer"
                                                aria-label="Aimer ce titre">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                                            </svg>
                                        </button>

                                    <button class="reco-add-btn"
                                            aria-label="Ajouter à une playlist"
                                            data-deezer-id="<?= htmlspecialchars($song['id']) ?>"
                                            data-titre="<?= htmlspecialchars($song['title']) ?>"
                                            data-artiste="<?= htmlspecialchars($song['artist']['name'] ?? '') ?>"
                                            data-cover="<?= htmlspecialchars($song['album']['cover_medium'] ?? '') ?>"
                                            data-preview="<?= htmlspecialchars($song['preview'] ?? '') ?>">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                            <line x1="12" y1="5" x2="12" y2="19"/>
                                            <line x1="5" y1="12" x2="19" y2="12"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="reco-info">
                                <span class="reco-title" title="<?= htmlspecialchars($song['title']) ?>">
                                    <?= htmlspecialchars($song['title']) ?>
                                </span>
                                <span class="reco-artist">
                                    <?= htmlspecialchars($song['artist']['name'] ?? '') ?>
                                </span>
                                <?php if (!empty($song['album']['title'])): ?>
                                <span class="reco-album">
                                    <?= htmlspecialchars($song['album']['title']) ?>
                                </span>
                                <?php endif; ?>
                                <div class="audio-bar" style="display:none">
                                    <div class="audio-progress">
                                        <div class="audio-progress-fill"></div>
                                    </div>
                                    <span class="audio-time">0:00</span>
                                </div>
                            </div>

                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php
                        $nextIndex = $deezerIndex + 25;
                        $hasMore   = ($nextIndex < $deezerTotal);
                    ?>
                    <?php if ($hasMore): ?>
                    <div style="text-align:center; margin-top:2rem">
                        <a href="index.php?page=dashboard&q=<?= urlencode($deezerQuery) ?>&index=<?= $nextIndex ?>"
                        class="load-more-btn">
                            Charger plus
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="6 9 12 15 18 9"/>
                            </svg>
                        </a>
                    </div>
                    <?php endif; ?>

                    <?php else: ?>
                    <div class="empty-state">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <circle cx="11" cy="11" r="8"/>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <p>Aucun résultat pour « <?= htmlspecialchars($deezerQuery) ?> »</p>
                    </div>
                    <?php endif; ?>
                </section>
                <?php endif; ?>
              

                <!-- ── STATISTIQUES GLOBALES ── -->
                <section class="section">
                    <div class="section-head">
                        <h2 class="section-title">Vue d'ensemble</h2>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon-wrap purple">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </div>
                            <div class="stat-body">
                                <span class="stat-value"><?= $totalUsers ?? '—' ?></span>
                                <span class="stat-label">Utilisateurs</span>
                            </div>
                            <div class="stat-trend up">+12%</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon-wrap green">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
                            </div>
                            <div class="stat-body">
                                <span class="stat-value live-dot">Live</span>
                                <span class="stat-label">Statut</span>
                            </div>
                            <div class="stat-trend up">Actif</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon-wrap blue">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                            </div>
                            <div class="stat-body">
                                <span class="stat-value"><?= $totalSongs ?? '—' ?></span>
                                <span class="stat-label">Musiques</span>
                            </div>
                            <div class="stat-trend up">+5</div>
                        </div>
                    </div>
                </section>

                <!-- ── RECOMMANDATIONS ── -->
<section class="section">
    <div class="section-head">
        <h2 class="section-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            Recommandations du jour
        </h2>
        <a href="index.php?page=catalog" class="see-all">Voir tout →</a>
    </div>
    <div class="reco-grid">
        <?php if (!empty($recommendations)):
            foreach ($recommendations as $song):
        ?>
        <div class="reco-card deezer-card"
             data-preview="<?= htmlspecialchars($song['preview_url'] ?? '') ?>"
             data-deezer-id="<?= htmlspecialchars($song['id']) ?>"
             data-titre="<?= htmlspecialchars($song['title']) ?>"
             data-artiste="<?= htmlspecialchars($song['artist']) ?>"
             data-cover="<?= htmlspecialchars($song['cover_url'] ?? '') ?>">
            <div class="reco-cover">
                <?php if (!empty($song['cover_url'])): ?>
                    <img src="<?= htmlspecialchars($song['cover_url']) ?>"
                         alt="<?= htmlspecialchars($song['title']) ?>" loading="lazy">
                <?php else: ?>
                    <div class="reco-cover-placeholder">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                    </div>
                <?php endif; ?>
                <div class="reco-cover-actions">
                    <button class="reco-play-btn deezer-play"
                            data-preview="<?= htmlspecialchars($song['preview_url'] ?? '') ?>"
                            aria-label="Écouter">
                        <svg class="icon-play" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                        <svg class="icon-pause" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" style="display:none"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
                    </button>
                    <button class="btn-like-song"
                            data-deezer-id="<?= htmlspecialchars($song['id']) ?>"
                            data-titre="<?= htmlspecialchars($song['title']) ?>"
                            data-artiste="<?= htmlspecialchars($song['artist']) ?>"
                            data-cover="<?= htmlspecialchars($song['cover_url'] ?? '') ?>"
                            data-preview="<?= htmlspecialchars($song['preview_url'] ?? '') ?>"
                            style="width:32px;height:32px;border-radius:50%;background:rgba(240,64,96,.15);border:1px solid rgba(240,64,96,.3);color:#f04060;display:flex;align-items:center;justify-content:center;cursor:pointer"
                            aria-label="Aimer">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    </button>
                    <button class="reco-add-btn"
                            data-deezer-id="<?= htmlspecialchars($song['id']) ?>"
                            data-titre="<?= htmlspecialchars($song['title']) ?>"
                            data-artiste="<?= htmlspecialchars($song['artist']) ?>"
                            data-cover="<?= htmlspecialchars($song['cover_url'] ?? '') ?>"
                            data-preview="<?= htmlspecialchars($song['preview_url'] ?? '') ?>"
                            aria-label="Ajouter à une playlist">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    </button>
                </div>
            </div>
            <div class="reco-info">
                <span class="reco-title"><?= htmlspecialchars($song['title']) ?></span>
                <span class="reco-artist"><?= htmlspecialchars($song['artist']) ?></span>
                <?php if (!empty($song['source'])): ?>
                <span class="genre-tag gray" style="font-size:.6rem">
                    <?php
                        $labels = [
                            'favori'   => '⭐ Favori',
                            'top1'     => '🔥 Top écouté',
                            'top2'     => '🎵 Souvent écouté',
                            'genre'    => '🎸 Votre genre',
                            'trending' => '📈 Tendance',
                        ];
                        echo $labels[$song['source']] ?? $song['source'];
                    ?>
                </span>
                <?php endif; ?>
                <div class="audio-bar" style="display:none">
                    <div class="audio-progress"><div class="audio-progress-fill"></div></div>
                    <span class="audio-time">0:00</span>
                </div>
            </div>
        </div>
        <?php endforeach; else: ?>
        <div class="empty-state" style="grid-column:1/-1">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
            <p>Complétez votre profil pour recevoir des recommandations personnalisées</p>
        </div>
        <?php endif; ?>
    </div>
</section>
                <!-- ── HISTORIQUE + STATS PERSO ── -->
                <div class="two-col">
                    <section class="section panel">
                        <div class="section-head">
                            <h2 class="section-title">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                Derniers titres
                            </h2>
                            <a href="index.php?page=profile#history" class="see-all">Tout voir →</a>
                        </div>
                        <div class="history-list">
                            <?php if (!empty($historyTracks)):
                                foreach ($historyTracks as $i => $h): ?>
                           <div class="history-item">
                                <span class="history-num"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
                                <div class="history-icon">
                                    <?php if (!empty($h['cover_url'])): ?>
                                        <img src="<?= htmlspecialchars($h['cover_url']) ?>"
                                            style="width:36px;height:36px;border-radius:6px;object-fit:cover">
                                    <?php else: ?>
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                                    <?php endif; ?>
                                </div>
                                <div class="history-info">
                                                                <span class="history-title"><?= htmlspecialchars($h['title']) ?></span>
                                    <span class="history-artist"><?= htmlspecialchars($h['artist']) ?></span>
                                </div>
                                <span class="history-time">
                                    <?php
                                        if (!empty($h['played_at'])) {
                                            $diff = time() - strtotime($h['played_at']);
                                            if ($diff < 3600)      echo intdiv($diff, 60) . ' min';
                                            elseif ($diff < 86400) echo intdiv($diff, 3600) . 'h';
                                            else                   echo date('d/m', strtotime($h['played_at']));
                                        }
                                    ?>
                                </span>
                            </div>
                            <?php endforeach; else: ?>
                            <div class="empty-state">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                <p>Aucun historique</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section class="section panel">
                        <div class="section-head">
                            <h2 class="section-title">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                                Mes statistiques
                            </h2>
                        </div>
                        <div class="personal-stats-wrap">
                            <div class="big-count">
                                <span class="big-count-num"><?= $userStats['plays'] ?? 0 ?></span>
                                <span class="big-count-label">écoutes totales</span>
                            </div>
                            <p class="bars-label">Top genres</p>
                            <?php if (!empty($userStats['genres'])):
                                $maxG = max(array_column($userStats['genres'], 'cnt')) ?: 1;
                                foreach ($userStats['genres'] as $row):
                                    $pct = round($row['cnt'] / $maxG * 100);
                            ?>
                            <div class="bar-row">
                                <span class="bar-name"><?= htmlspecialchars($row['genre']) ?></span>
                                <div class="bar-track">
                                    <div class="bar-fill purple" data-width="<?= $pct ?>"></div>
                                </div>
                                <span class="bar-count"><?= $row['cnt'] ?></span>
                            </div>
                            <?php endforeach; else: ?>
                            <p class="muted-text">Pas encore de données.</p>
                            <?php endif; ?>
                            <p class="bars-label" style="margin-top:1.25rem">Top artistes</p>
                            <?php if (!empty($userStats['artists'])):
                                $maxA = max(array_column($userStats['artists'], 'cnt')) ?: 1;
                                foreach ($userStats['artists'] as $row):
                                    $pct = round($row['cnt'] / $maxA * 100);
                            ?>
                            <div class="bar-row">
                                <span class="bar-name"><?= htmlspecialchars($row['artist']) ?></span>
                                <div class="bar-track">
                                    <div class="bar-fill blue" data-width="<?= $pct ?>"></div>
                                </div>
                                <span class="bar-count"><?= $row['cnt'] ?></span>
                            </div>
                            <?php endforeach; else: ?>
                            <p class="muted-text">Pas encore de données.</p>
                            <?php endif; ?>
                        </div>
                    </section>
                </div>

                <!-- ── ACTIONS RAPIDES ── -->
                <section class="section">
                    <div class="section-head">
                        <h2 class="section-title">Actions rapides</h2>
                    </div>
                    <div class="actions-grid">
                        <a href="index.php?page=catalog" class="action-card">
                            <div class="action-icon purple">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            </div>
                            <span class="action-label">Rechercher</span>
                            <span class="action-sub">Explorer le catalogue</span>
                            <svg class="action-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                        <a href="index.php?page=playlist" class="action-card">
                            <div class="action-icon blue">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                            </div>
                            <span class="action-label">Playlists</span>
                            <span class="action-sub">Gérer mes listes</span>
                            <svg class="action-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                        <a href="index.php?page=users" class="action-card">
                            <div class="action-icon teal">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </div>
                            <span class="action-label">Utilisateurs</span>
                            <span class="action-sub">Voir la communauté</span>
                            <svg class="action-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                        <a href="index.php?page=logout" class="action-card danger">
                            <div class="action-icon red">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            </div>
                            <span class="action-label">Déconnexion</span>
                            <span class="action-sub">Quitter la session</span>
                            <svg class="action-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                    </div>
                </section>

            </main>
        </div>

        <!-- ══════════════════════════════════════════
             MODAL — AJOUTER À UNE PLAYLIST
        ══════════════════════════════════════════ -->
        <div id="playlistModal" style="display:none;position:fixed;inset:0;z-index:1000;align-items:center;justify-content:center;">
            <!-- Fond sombre -->
            <div id="playlistModalBg" style="position:absolute;inset:0;background:rgba(0,0,0,.7);backdrop-filter:blur(4px)"></div>
            <!-- Boîte -->
            <div style="position:relative;z-index:1;background:#0d0a1c;border:1px solid rgba(255,255,255,.1);border-radius:16px;padding:1.5rem;width:340px;max-width:90vw">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
                    <h3 style="margin:0;font-size:1rem;color:#fff">Ajouter à une playlist</h3>
                    <button id="playlistModalClose" style="background:none;border:none;color:#888;cursor:pointer;font-size:1.25rem;line-height:1">✕</button>
                </div>

                <!-- Titre du morceau sélectionné -->
                <div id="modalSongInfo" style="display:flex;gap:.75rem;align-items:center;margin-bottom:1.25rem;padding:.75rem;background:rgba(255,255,255,.05);border-radius:10px">
                    <img id="modalCover" src="" alt="" style="width:44px;height:44px;border-radius:8px;object-fit:cover">
                    <div>
                        <div id="modalTitle" style="font-size:.875rem;font-weight:600;color:#fff"></div>
                        <div id="modalArtist" style="font-size:.75rem;color:#888"></div>
                    </div>
                </div>

                <!-- Liste des playlists -->
                <div id="playlistList" style="display:flex;flex-direction:column;gap:.5rem;max-height:200px;overflow-y:auto;margin-bottom:1rem">
                    <div style="color:#888;font-size:.875rem;text-align:center;padding:1rem">Chargement...</div>
                </div>

                <!-- Créer une nouvelle playlist -->
                <div style="border-top:1px solid rgba(255,255,255,.07);padding-top:1rem">
                    <div style="display:flex;gap:.5rem">
                        <input id="newPlaylistName" type="text" placeholder="Nouvelle playlist..." maxlength="60"
                            style="flex:1;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:.5rem .75rem;color:#fff;font-size:.875rem;outline:none">
                        <button id="btnCreatePlaylist"
                            style="background:#8a48e5;border:none;border-radius:8px;padding:.5rem 1rem;color:#fff;font-size:.875rem;cursor:pointer;white-space:nowrap">
                            + Créer
                        </button>
                    </div>
                </div>

                <!-- Message feedback -->
                <div id="playlistFeedback" style="margin-top:.75rem;font-size:.8rem;text-align:center;min-height:1.2em"></div>
            </div>
        </div>

        <script src="view/js/dashboard.js"></script>
        <script src="view/js/deeze_player.js"></script>

      
    </body>
    </html>
