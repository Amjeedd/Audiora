<?php
if (!isLoggedIn()) {
    header("Location: index.php?page=login");
    exit();
}

$mesLikes = $mesLikes ?? [];
$initials = mb_strtoupper(mb_substr($_SESSION['user_nom'] ?? 'U', 0, 1));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AUDIORA – Mes Favoris</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="view/css/dashboard.css">
    <link rel="stylesheet" href="view/css/profile.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="nav-logo"><span class="logo-icon"></span>AUDIORA</div>
    <div class="nav-links">
        <a href="index.php?page=dashboard" class="nav-link">Dashboard</a>
        <a href="index.php?page=logout" class="btn-logout">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Déconnexion
        </a>
    </div>
    <button class="nav-burger" id="navBurger"><span></span><span></span><span></span></button>
</nav>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-section">
            <span class="sidebar-label">Navigation</span>
            <a href="index.php?page=dashboard" class="sidebar-link">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                Dashboard
            </a>
            <a href="index.php?page=catalog" class="sidebar-link">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                Catalogue
            </a>
            <a href="index.php?page=playlist" class="sidebar-link">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/></svg>
                Mes Playlists
            </a>
            <a href="index.php?page=likes" class="sidebar-link active">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="#f04060"/></svg>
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
            <div class="sidebar-avatar"><?= htmlspecialchars($initials) ?></div>
            <div class="sidebar-user-info">
                <span class="sidebar-user-name"><?= htmlspecialchars($_SESSION['user_nom'] ?? '') ?></span>
                <span class="sidebar-user-role">Utilisateur</span>
            </div>
        </div>
    </aside>

    <!-- MAIN -->
    <main class="main-content">

        <!-- PAGE HEADER -->
        <div class="profile-page-head">
            <div>
                <h1 class="profile-page-title">❤️ Mes Favoris</h1>
                <p class="profile-page-sub">
                    <?= count($mesLikes) ?> titre<?= count($mesLikes) > 1 ? 's' : '' ?> aimé<?= count($mesLikes) > 1 ? 's' : '' ?>
                </p>
            </div>
            <a href="index.php?page=catalog" class="btn-ghost">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                Découvrir plus
            </a>
        </div>

        <!-- FEEDBACK -->
        <div id="likesFeedback" style="display:none;margin-bottom:1rem"></div>

        <?php if (empty($mesLikes)): ?>
        <!-- ÉTAT VIDE -->
        <div class="pf-card">
            <div class="empty-state" style="padding:3rem 1rem">
                <svg width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" style="opacity:.25">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                </svg>
                <p style="color:#888;margin-top:.75rem">Vous n'avez pas encore de titres favoris.</p>
                <p style="color:#555;font-size:.85rem">Cliquez sur ❤️ sur n'importe quelle carte pour ajouter un titre.</p>
                <a href="index.php?page=catalog" style="margin-top:1rem;display:inline-flex;align-items:center;gap:.4rem;background:#8a48e5;color:#fff;border:none;border-radius:50px;padding:.6rem 1.5rem;font-size:.85rem;font-weight:600;text-decoration:none">
                    🎵 Explorer le catalogue
                </a>
            </div>
        </div>

        <?php else: ?>

        <!-- GRILLE DES FAVORIS -->
        <div class="reco-grid">
            <?php foreach ($mesLikes as $song): ?>
            <div class="reco-card" id="like-card-<?= htmlspecialchars($song['deezer_id']) ?>">
                <div class="reco-cover" style="position:relative">
                    <?php if (!empty($song['cover_url'])): ?>
                        <img src="<?= htmlspecialchars($song['cover_url']) ?>"
                             alt="<?= htmlspecialchars($song['titre']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="reco-cover-placeholder">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                        </div>
                    <?php endif; ?>

                    <div class="reco-cover-actions">
                        <!-- Bouton play -->
                        <?php if (!empty($song['preview_url'])): ?>
                        
                        <?php endif; ?>

                        <!-- Bouton unlike -->
                        <button class="btn-unlike"
                                data-deezer-id="<?= htmlspecialchars($song['deezer_id']) ?>"
                                data-titre="<?= htmlspecialchars($song['titre']) ?>"
                                style="width:32px;height:32px;border-radius:50%;background:rgba(240,64,96,.9);border:none;color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 4px 12px rgba(240,64,96,.4)"
                                aria-label="Retirer des favoris">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Wrap pour deezer-card (play audio) -->
                    <div class="deezer-card"
                         style="display:none"
                         data-preview="<?= htmlspecialchars($song['preview_url'] ?? '') ?>">
                    </div>
                </div>

                <div class="reco-info">
                    <span class="reco-title" title="<?= htmlspecialchars($song['titre']) ?>">
                        <?= htmlspecialchars($song['titre']) ?>
                    </span>
                    <span class="reco-artist"><?= htmlspecialchars($song['artiste']) ?></span>
                    <span style="font-size:.68rem;color:#555;margin-top:.2rem">
                        ❤️ <?= date('d/m/Y', strtotime($song['liked_at'])) ?>
                    </span>
                    <div class="audio-bar" style="display:none">
                        <div class="audio-progress"><div class="audio-progress-fill"></div></div>
                        <span class="audio-time">0:00</span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php endif; ?>

    </main>
</div>

<script src="view/js/dashboard.js"></script>
<script src="view/js/deeze_player.js"></script>

<script>
(function () {

    function showFeedback(msg, ok) {
        var el = document.getElementById('likesFeedback');
        el.style.cssText = 'display:block;padding:.75rem 1rem;border-radius:10px;font-size:.875rem;margin-bottom:1rem;' +
            (ok ? 'background:rgba(15,212,200,.12);color:#0fd4c8;border:1px solid rgba(15,212,200,.25)'
                : 'background:rgba(240,64,96,.12);color:#f04060;border:1px solid rgba(240,64,96,.25)');
        el.textContent = msg;
        setTimeout(function () { el.style.display = 'none'; }, 3000);
    }

    /* ── Unlike depuis la page favoris ── */
    document.querySelectorAll('.btn-unlike').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var deezerId = btn.dataset.deezerId;
            var titre    = btn.dataset.titre;
            btn.disabled = true;

            var body = new URLSearchParams({ action: 'like_delete', deezer_id: deezerId });
            fetch('index.php', { method: 'POST', body: body })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.success) {
                        var card = document.getElementById('like-card-' + deezerId);
                        if (card) {
                            card.style.transition = 'opacity .3s, transform .3s';
                            card.style.opacity = '0';
                            card.style.transform = 'scale(.95)';
                            setTimeout(function () { card.remove(); }, 300);
                        }
                        showFeedback('"' + titre + '" retiré des favoris', true);
                    } else {
                        showFeedback(data.message || 'Erreur', false);
                        btn.disabled = false;
                    }
                })
                .catch(function () {
                    showFeedback('Erreur réseau', false);
                    btn.disabled = false;
                });
        });
    });

})();
</script>

</body>
</html>
