<?php
if (!isLoggedIn() || !isAdmin()) {
    header("Location: index.php?page=login");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>AUDIORA – Gestion Playlists</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/AUDIORA/view/css/admin.css">
    <link rel="stylesheet" href="view/css/dashboard.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="logo">AUDIORA 👑 ADMIN</div>
    <div class="nav-links">
        <a href="index.php?page=admin">Dashboard</a>
        <a href="index.php?page=user_list">Utilisateurs</a>
        <a href="index.php?page=logout">Déconnexion</a>
    </div>
</nav>

<div class="adm-shell">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-section">
            <span class="sidebar-label">Navigation</span>
            <a href="index.php?page=admin"            class="sidebar-link">Dashboard</a>
            <a href="index.php?page=catalog"          class="sidebar-link">Catalogue</a>
            <a href="index.php?page=admin_playlists"  class="sidebar-link active">Playlists</a>
            <a href="index.php?page=user_list"        class="sidebar-link">Utilisateurs</a>
        </div>
        <div class="sidebar-section">
            <span class="sidebar-label">Compte</span>
            <a href="index.php?page=profile" class="sidebar-link">Profil</a>
            <a href="index.php?page=logout"  class="sidebar-link danger">Déconnexion</a>
        </div>
        <div class="sidebar-user">
            <div class="sidebar-avatar">
                <?= mb_strtoupper(mb_substr($_SESSION['user_nom'] ?? 'A', 0, 1)) ?>
            </div>
            <div class="sidebar-user-info">
                <span class="sidebar-user-name"><?= htmlspecialchars($_SESSION['user_nom'] ?? '') ?></span>
                <span class="sidebar-user-role">Admin</span>
            </div>
        </div>
    </aside>

    <!-- MAIN -->
    <main class="adm-main">

        <!-- PAGE HEADER -->
        <div class="adm-page-header">
            <div>
                <h1>Gestion des Playlists</h1>
                <p><?= count($allPlaylists) ?> playlist<?= count($allPlaylists) > 1 ? 's' : '' ?> au total</p>
            </div>
            <span class="adm-badge-admin">⭐ Admin</span>
        </div>

        <!-- FEEDBACK -->
        <div id="adminFeedback" style="display:none;margin-bottom:1rem"></div>

        <!-- BARRE DE RECHERCHE -->
        <div class="adm-section" style="margin-bottom:1.5rem">
            <div class="adm-section-head">
                <h2 class="adm-section-title">
                    <span style="background:var(--adm-gold)"></span>
                    Rechercher une playlist
                </h2>
            </div>
            <div class="adm-section-body">
                <form method="GET" action="index.php" style="display:flex;gap:.75rem">
                    <input type="hidden" name="page" value="admin_playlists">
                    <div class="search-box" style="flex:1">
                        <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input type="text" name="search" class="search-input"
                               placeholder="Nom de playlist, utilisateur, email..."
                               value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                               autocomplete="off">
                        <button type="submit" class="search-btn">Rechercher</button>
                    </div>
                    <?php if (!empty($_GET['search'])): ?>
                    <a href="index.php?page=admin_playlists" class="adm-btn outline">✕ Effacer</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- TABLEAU PLAYLISTS -->
        <div class="adm-section">
            <div class="adm-section-head">
                <h2 class="adm-section-title">
                    <span style="background:var(--adm-purple2)"></span>
                    Toutes les playlists
                </h2>
            </div>
            <div class="adm-section-body" style="padding:0">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Playlist</th>
                            <th>Créateur</th>
                            <th>Email</th>
                            <th>Titres</th>
                            <th>Créée le</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="playlistTableBody">
                        <?php foreach ($allPlaylists as $pl): ?>
                        <tr id="pl-row-<?= $pl['id'] ?>">
                            <td>
                                <div style="display:flex;align-items:center;gap:.6rem">
                                    <div style="width:32px;height:32px;border-radius:8px;background:linear-gradient(135deg,#8a48e5,#0fd4c8);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                                            <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/>
                                            <line x1="3" y1="6" x2="3.01" y2="6"/>
                                        </svg>
                                    </div>
                                    <span style="font-weight:600;color:#fff"><?= htmlspecialchars($pl['nom']) ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="adm-user-cell">
                                    <div class="adm-avatar-sm"><?= mb_strtoupper(mb_substr($pl['user_nom'], 0, 1)) ?></div>
                                    <span class="adm-user-name"><?= htmlspecialchars($pl['user_nom']) ?></span>
                                </div>
                            </td>
                            <td class="adm-user-email"><?= htmlspecialchars($pl['email']) ?></td>
                            <td>
                                <span style="background:rgba(138,72,229,.15);color:#a060f0;border-radius:20px;padding:.2rem .65rem;font-size:.78rem;font-weight:600">
                                    <?= $pl['nb_titres'] ?> titre<?= $pl['nb_titres'] > 1 ? 's' : '' ?>
                                </span>
                            </td>
                            <td class="adm-time"><?= date('d/m/Y', strtotime($pl['created_at'])) ?></td>
                            <td>
                                <div style="display:flex;gap:.4rem">
                                    <!-- Voir les titres -->
                                    <button class="btn-view-songs adm-btn outline"
                                            data-id="<?= $pl['id'] ?>"
                                            style="padding:.3rem .7rem;font-size:.75rem;border-radius:6px">
                                        👁 Voir
                                    </button>
                                    <!-- Supprimer -->
                                    <button class="btn-admin-delete adm-btn danger"
                                            data-id="<?= $pl['id'] ?>"
                                            data-nom="<?= htmlspecialchars($pl['nom']) ?>"
                                            style="padding:.3rem .7rem;font-size:.75rem;border-radius:6px">
                                        🗑
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <!-- Ligne expandable pour les titres -->
                        <tr id="songs-row-<?= $pl['id'] ?>" style="display:none">
                            <td colspan="6" style="background:rgba(0,0,0,.2);padding:0">
                                <div id="songs-content-<?= $pl['id'] ?>" style="padding:1rem 1.4rem">
                                    Chargement...
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if (empty($allPlaylists)): ?>
                        <tr>
                            <td colspan="6">
                                <div class="adm-empty">
                                    <div class="adm-empty-icon">📋</div>
                                    Aucune playlist trouvée
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<script>
(function () {

    /* ── Feedback ── */
    function showFeedback(msg, ok) {
        var el = document.getElementById('adminFeedback');
        el.style.cssText = 'display:block;padding:.75rem 1rem;border-radius:10px;font-size:.875rem;margin-bottom:1rem;' +
            (ok ? 'background:rgba(15,212,200,.12);color:#0fd4c8;border:1px solid rgba(15,212,200,.25)'
                : 'background:rgba(240,64,96,.12);color:#f04060;border:1px solid rgba(240,64,96,.25)');
        el.textContent = msg;
        setTimeout(function () { el.style.display = 'none'; }, 3500);
    }

    /* ── Voir les titres ── */
    document.querySelectorAll('.btn-view-songs').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id      = btn.dataset.id;
            var row     = document.getElementById('songs-row-' + id);
            var content = document.getElementById('songs-content-' + id);

            if (row.style.display !== 'none') {
                row.style.display = 'none';
                btn.textContent = '👁 Voir';
                return;
            }

            row.style.display = 'table-row';
            btn.textContent = '▲ Fermer';

            if (row.dataset.loaded) return;
            row.dataset.loaded = '1';

            fetch('index.php?action=admin_playlist_songs&playlist_id=' + id)
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data.success || data.songs.length === 0) {
                        content.innerHTML = '<p style="color:#888;font-size:.85rem">Aucun titre dans cette playlist.</p>';
                        return;
                    }
                    var html = '<div style="display:flex;flex-direction:column;gap:.5rem">';
                    data.songs.forEach(function (s, i) {
                        html += '<div style="display:flex;align-items:center;gap:.75rem;padding:.4rem 0;border-bottom:1px solid rgba(255,255,255,.05)">';
                        html += '<span style="color:#555;font-size:.72rem;width:20px">' + (i+1) + '</span>';
                        if (s.cover_url) {
                            html += '<img src="' + esc(s.cover_url) + '" style="width:36px;height:36px;border-radius:6px;object-fit:cover">';
                        }
                        html += '<div style="flex:1"><div style="font-size:.85rem;font-weight:600;color:#fff">' + esc(s.titre) + '</div>';
                        html += '<div style="font-size:.75rem;color:#888">' + esc(s.artiste) + '</div></div>';
                        html += '</div>';
                    });
                    html += '</div>';
                    content.innerHTML = html;
                })
                .catch(function () {
                    content.innerHTML = '<p style="color:#f04060;font-size:.85rem">Erreur de chargement</p>';
                });
        });
    });

    /* ── Supprimer une playlist ── */
    document.querySelectorAll('.btn-admin-delete').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id  = btn.dataset.id;
            var nom = btn.dataset.nom;
            if (!confirm('Supprimer définitivement la playlist "' + nom + '" ?')) return;

            btn.disabled = true;
            var body = new URLSearchParams({ action: 'admin_playlist_delete', playlist_id: id });
            fetch('index.php', { method: 'POST', body: body })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.success) {
                        var row      = document.getElementById('pl-row-' + id);
                        var songsRow = document.getElementById('songs-row-' + id);
                        if (row)      { row.style.opacity = '0'; row.style.transition = 'opacity .3s'; setTimeout(function(){ row.remove(); }, 300); }
                        if (songsRow) songsRow.remove();
                        showFeedback('Playlist "' + nom + '" supprimée', true);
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

    /* ── Échapper HTML ── */
    function esc(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

})();
</script>

<script src="view/js/admin.js"></script>
</body>
</html>
