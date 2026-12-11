<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AUDIORA – Recherche</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:#0a0a0f; --surface:#13131a; --border:#1e1e2e;
            --accent:#7c6aff; --accent2:#ff6ac1;
            --text:#e8e8f0; --muted:#6b6b85;
            --success:#4ecca3; --warning:#f5a623; --danger:#ff5270;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:var(--bg); color:var(--text); font-family:'Inter',sans-serif; min-height:100vh; }

        /* ── Navbar ── */
        .navbar {
            display:flex; align-items:center; justify-content:space-between;
            padding:1.2rem 2rem; border-bottom:1px solid var(--border); background:var(--surface);
        }
        .logo {
            font-family:'Syne',sans-serif; font-size:1.5rem; font-weight:800;
            background:linear-gradient(135deg,var(--accent),var(--accent2));
            -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
        }
        .nav-links { display:flex; gap:.8rem; align-items:center; }
        .nav-links a {
            color:var(--muted); text-decoration:none; font-size:.9rem;
            padding:.5rem 1rem; border-radius:8px; transition:all .2s;
        }
        .nav-links a:hover { color:var(--text); background:var(--border); }
        .nav-links .active { color:var(--accent); }

        /* ── Main ── */
        .main { padding:2rem; max-width:960px; margin:0 auto; }

        /* ── Search bar ── */
        .search-wrap {
            background:var(--surface); border:1px solid var(--border);
            border-radius:16px; padding:1.5rem; margin-bottom:1.5rem;
        }
        .search-title { font-family:'Syne',sans-serif; font-size:1.2rem; font-weight:700; margin-bottom:1rem; }
        .search-form { display:flex; gap:.6rem; }
        .search-input {
            flex:1; padding:.85rem 1.1rem;
            background:var(--bg); border:1px solid var(--border);
            border-radius:10px; color:var(--text);
            font-family:'Inter',sans-serif; font-size:.95rem; outline:none; transition:border-color .2s;
        }
        .search-input:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(124,106,255,.15); }
        .search-input::placeholder { color:var(--muted); }
        .btn-search {
            padding:.85rem 1.8rem;
            background:linear-gradient(135deg,var(--accent),var(--accent2));
            color:#fff; border:none; border-radius:10px;
            font-size:.95rem; font-weight:500; cursor:pointer;
            font-family:'Inter',sans-serif; transition:opacity .2s; white-space:nowrap;
        }
        .btn-search:hover { opacity:.88; }

        /* ── Mode badge ── */
        .mode-badge {
            display:inline-flex; align-items:center; gap:6px;
            padding:4px 12px; border-radius:20px; font-size:.78rem;
            font-weight:500; margin-bottom:1rem;
        }
        .mode-tfidf { background:rgba(124,106,255,.15); color:var(--accent); border:1px solid rgba(124,106,255,.3); }
        .mode-deezer { background:rgba(245,166,35,.12); color:var(--warning); border:1px solid rgba(245,166,35,.3); }
        .dot { width:7px; height:7px; border-radius:50%; background:currentColor; animation:pulse 2s infinite; }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.4} }

        /* ── Alerts ── */
        .alert { padding:.7rem 1rem; border-radius:10px; font-size:.85rem; margin-bottom:1rem; }
        .alert-warning { background:rgba(245,166,35,.1); border:1px solid rgba(245,166,35,.3); color:var(--warning); }
        .alert-error   { background:rgba(255,82,112,.1); border:1px solid rgba(255,82,112,.3); color:var(--danger); }

        /* ── Stats row ── */
        .stats-row { display:grid; grid-template-columns:repeat(3,1fr); gap:.6rem; margin-bottom:1.2rem; }
        .stat-mini { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:.7rem; text-align:center; }
        .stat-mini .val { font-size:1.4rem; font-weight:500; color:var(--accent); }
        .stat-mini .lbl { font-size:.72rem; color:var(--muted); margin-top:2px; }

        /* ── Meta ── */
        .results-meta { display:flex; align-items:center; justify-content:space-between; margin-bottom:1rem; font-size:.85rem; color:var(--muted); }
        .results-meta strong { color:var(--text); }

        /* ── Track card ── */
        .track-card {
            background:var(--surface); border:1px solid var(--border);
            border-radius:14px; padding:1rem 1.2rem;
            display:flex; align-items:center; gap:1rem;
            margin-bottom:.6rem; transition:all .2s;
            animation:fadeUp .3s ease both;
        }
        .track-card:hover { border-color:var(--accent); transform:translateX(3px); }
        @keyframes fadeUp { from{opacity:0;transform:translateY(8px)} to{opacity:1;transform:translateY(0)} }

        .rank { width:24px; text-align:center; font-size:.8rem; color:var(--muted); flex-shrink:0; font-weight:500; }
        .rank.top { color:var(--accent); }

        .cover { width:52px; height:52px; border-radius:8px; object-fit:cover; flex-shrink:0; background:var(--border); }
        .cover-placeholder {
            width:52px; height:52px; border-radius:8px; flex-shrink:0;
            background:linear-gradient(135deg,var(--accent),var(--accent2));
            display:flex; align-items:center; justify-content:center; font-size:1.4rem;
        }

        .track-info { flex:1; min-width:0; }
        .track-titre   { font-weight:500; font-size:.95rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .track-artiste { font-size:.82rem; color:var(--muted); margin-top:2px; }
        .track-album   { font-size:.76rem; color:var(--muted); margin-top:2px; font-style:italic; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

        .track-actions { display:flex; flex-direction:column; align-items:flex-end; gap:5px; flex-shrink:0; }

        .score-pill {
            display:inline-block; padding:2px 9px; border-radius:20px; font-size:.72rem; font-weight:500;
            background:rgba(124,106,255,.12); color:var(--accent); border:1px solid rgba(124,106,255,.25);
        }
        .duration { font-size:.76rem; color:var(--muted); }

        .btn-like, .btn-preview {
            padding:4px 10px; border-radius:7px; font-size:.76rem; cursor:pointer;
            font-family:'Inter',sans-serif; transition:all .2s; border:1px solid var(--border);
            background:transparent; color:var(--muted);
        }
        .btn-like:hover { border-color:var(--accent2); color:var(--accent2); background:rgba(255,106,193,.08); }
        .btn-preview:hover { border-color:var(--accent); color:var(--accent); }
        .btn-like.liked { color:var(--accent2); border-color:var(--accent2); background:rgba(255,106,193,.1); }

        /* ── Empty ── */
        .empty-state { text-align:center; padding:4rem 2rem; color:var(--muted); }
        .empty-icon { font-size:2.5rem; margin-bottom:.8rem; }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="logo">AUDIORA</div>
    <div class="nav-links">
        <a href="index.php?page=dashboard">Dashboard</a>
        <a href="index.php?page=search" class="active">Recherche</a>
        <a href="index.php?page=likes">Mes likes</a>
        <a href="index.php?page=logout">Déconnexion</a>
    </div>
</nav>

<div class="main">

    <!-- Barre de recherche -->
    <div class="search-wrap">
        <div class="search-title">🎵 Recherche musicale</div>
        <form class="search-form" method="GET" action="index.php">
            <input type="hidden" name="page" value="search">
            <input
                class="search-input"
                type="text"
                name="q"
                placeholder="Artiste, titre, album... ex: daft punk, rock, bohemian rhapsody"
                value="<?= htmlspecialchars($query ?? '') ?>"
                autofocus>
            <button type="submit" class="btn-search">Rechercher</button>
        </form>
    </div>

    <?php if (!empty($search_result)): ?>
        <?php
            $mode    = $search_result['mode']    ?? 'unknown';
            $results = $search_result['results'] ?? [];
            $query   = $search_result['query']   ?? '';
        ?>

        <!-- Mode badge -->
        <?php if ($mode === 'tfidf'): ?>
            <div class="mode-badge mode-tfidf">
                <span class="dot"></span> TF-IDF actif — résultats triés par pertinence
            </div>
        <?php elseif ($mode === 'deezer_only'): ?>
            <div class="mode-badge mode-deezer">
                <span class="dot"></span> Ordre Deezer (Python indisponible)
            </div>
        <?php endif; ?>

        <!-- Warning / erreur -->
        <?php if (!empty($search_result['warning'])): ?>
            <div class="alert alert-warning">⚠ <?= htmlspecialchars($search_result['warning']) ?></div>
        <?php endif; ?>
        <?php if (!empty($search_result['error'])): ?>
            <div class="alert alert-error">✗ <?= htmlspecialchars($search_result['error']) ?></div>
        <?php endif; ?>

        <!-- Stats (mode TF-IDF seulement) -->
        <?php if ($mode === 'tfidf'): ?>
        <div class="stats-row">
            <div class="stat-mini">
                <div class="val"><?= $search_result['total_matches'] ?? 0 ?></div>
                <div class="lbl">Résultats Deezer</div>
            </div>
            <div class="stat-mini">
                <div class="val"><?= count($results) ?></div>
                <div class="lbl">Scorés TF-IDF</div>
            </div>
            <div class="stat-mini">
                <div class="val"><?= !empty($results[0]['tfidf_score']) ? $results[0]['tfidf_score'] : '–' ?></div>
                <div class="lbl">Meilleur score</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Méta -->
        <div class="results-meta">
            <span>Résultats pour <strong>"<?= htmlspecialchars($query) ?>"</strong></span>
            <span><?= count($results) ?> piste(s)</span>
        </div>

        <!-- Liste des tracks -->
        <?php if (!empty($results)): ?>
            <?php foreach ($results as $i => $track):
                // Compatibilité format Deezer (API) et format table (likes/playlist_songs)
                $titre      = $track['title']  ?? $track['titre']   ?? 'Titre inconnu';
                $artiste    = $track['artist'] ?? $track['artiste'] ?? '';
                if (is_array($artiste)) $artiste = $artiste['name'] ?? '';
                $album_data = $track['album']  ?? [];
                $album_nom  = is_array($album_data) ? ($album_data['title'] ?? '') : '';
                $cover      = is_array($album_data) ? ($album_data['cover_medium'] ?? '') : ($track['cover_url'] ?? '');
                $preview    = $track['preview'] ?? $track['preview_url'] ?? '';
                $deezer_id  = $track['id']     ?? null;
                $duree      = $track['duration'] ?? null;
                $score      = $track['tfidf_score'] ?? null;
                $liked      = isLiked($cnx, $_SESSION['user_id'], $deezer_id);
            ?>
            <div class="track-card" style="animation-delay: <?= $i * 0.04 ?>s">

                <div class="rank <?= $i < 3 ? 'top' : '' ?>"><?= $i + 1 ?></div>

                <?php if ($cover): ?>
                    <img class="cover" src="<?= htmlspecialchars($cover) ?>" alt="cover">
                <?php else: ?>
                    <div class="cover-placeholder">🎵</div>
                <?php endif; ?>

                <div class="track-info">
                    <div class="track-titre"><?= htmlspecialchars($titre) ?></div>
                    <div class="track-artiste"><?= htmlspecialchars($artiste) ?></div>
                    <?php if ($album_nom): ?>
                        <div class="track-album"><?= htmlspecialchars($album_nom) ?></div>
                    <?php endif; ?>
                </div>

                <div class="track-actions">
                    <?php if ($score !== null && $score > 0): ?>
                        <span class="score-pill">score <?= $score ?></span>
                    <?php endif; ?>
                    <?php if ($duree): ?>
                        <span class="duration"><?= floor($duree/60) ?>:<?= str_pad($duree%60,2,'0',STR_PAD_LEFT) ?></span>
                    <?php endif; ?>
                    <?php if ($preview): ?>
                        <button class="btn-preview" onclick="togglePreview('<?= htmlspecialchars($preview) ?>', this)">▶ Preview</button>
                    <?php endif; ?>
                    <?php if ($deezer_id): ?>
                        <button
                            class="btn-like <?= $liked ? 'liked' : '' ?>"
                            onclick="toggleLike(this, <?= (int)$deezer_id ?>, '<?= htmlspecialchars(addslashes($titre)) ?>', '<?= htmlspecialchars(addslashes($artiste)) ?>', '<?= htmlspecialchars(addslashes($cover)) ?>', '<?= htmlspecialchars(addslashes($preview)) ?>')">
                            <?= $liked ? '♥ Liké' : '♡ Liker' ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>

        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">🎵</div>
                <p>Aucune piste trouvée pour <strong>"<?= htmlspecialchars($query) ?>"</strong></p>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">🎧</div>
            <p>Tape un artiste, un titre ou un album pour commencer.</p>
        </div>
    <?php endif; ?>

</div>

<script>
// ── Lecteur preview 30s ──────────────────────────────────────────────────────
let currentAudio = null;
let currentBtn   = null;

function togglePreview(url, btn) {
    if (currentAudio && currentBtn) {
        currentAudio.pause();
        currentBtn.textContent = '▶ Preview';
    }
    if (currentAudio && currentAudio._url === url) {
        currentAudio = null; currentBtn = null;
        return;
    }
    currentAudio = new Audio(url);
    currentAudio._url = url;
    currentAudio.play();
    btn.textContent = '⏸ Stop';
    currentBtn = btn;
    currentAudio.onended = () => { btn.textContent = '▶ Preview'; currentAudio = null; currentBtn = null; };
}

// ── Like via AJAX ────────────────────────────────────────────────────────────
function toggleLike(btn, deezerId, titre, artiste, coverUrl, previewUrl) {
    const liked = btn.classList.contains('liked');
    const action = liked ? 'unlike' : 'like';

    fetch('index.php?page=ajax_like', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            action, deezer_id: deezerId,
            titre, artiste, cover_url: coverUrl, preview_url: previewUrl
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'liked' || data.status === 'already_liked') {
            btn.classList.add('liked');
            btn.textContent = '♥ Liké';
        } else {
            btn.classList.remove('liked');
            btn.textContent = '♡ Liker';
        }
    })
    .catch(() => { btn.textContent = '⚠ Erreur'; });
}
</script>
</body>
</html>
