<?php
if (!isLoggedIn()) {
    header("Location: index.php?page=login");
    exit();
}

$mesPlaylists = $mesPlaylists ?? [];
$initials     = mb_strtoupper(mb_substr($_SESSION['user_nom'] ?? 'U', 0, 1));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AUDIORA – Mes Playlists</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="view/css/dashboard.css">
    <link rel="stylesheet" href="view/css/profile.css">
</head>
<body>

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
            <a href="index.php?page=playlist" class="sidebar-link active">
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
            <div class="sidebar-avatar"><?= htmlspecialchars($initials) ?></div>
            <div class="sidebar-user-info">
                <span class="sidebar-user-name"><?= htmlspecialchars($_SESSION['user_nom'] ?? '') ?></span>
                <span class="sidebar-user-role">Utilisateur</span>
            </div>
        </div>
    </aside>

    <main class="main-content">

        <div class="profile-page-head">
            <div>
                <h1 class="profile-page-title">Mes Playlists</h1>
                <p class="profile-page-sub">
                    <?= count($mesPlaylists) ?> playlist<?= count($mesPlaylists) > 1 ? 's' : '' ?> · Gérez vos collections musicales
                </p>
            </div>
            <a href="index.php?page=dashboard" class="btn-ghost">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                Retour
            </a>
        </div>

        <div id="globalFeedback" style="display:none;margin-bottom:1rem"></div>

        <!-- CRÉER UNE NOUVELLE PLAYLIST -->
        <div class="pf-card" style="margin-bottom:1.5rem">
            <span class="pf-section-label">Nouvelle playlist</span>
            <div style="display:flex;gap:.75rem;align-items:center;margin-top:.75rem">
                <input type="text" id="newPlaylistInput" placeholder="Nom de la playlist..." maxlength="60"
                    style="flex:1;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:.65rem 1rem;color:#fff;font-size:.9rem;outline:none;font-family:inherit">
                <button id="btnCreateNew"
                    style="background:#8a48e5;border:none;border-radius:10px;padding:.65rem 1.25rem;color:#fff;font-size:.9rem;font-weight:600;cursor:pointer;white-space:nowrap;font-family:inherit;display:flex;align-items:center;gap:.4rem">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Créer
                </button>
            </div>
        </div>

        <!-- LISTE DES PLAYLISTS -->
        <?php if (empty($mesPlaylists)): ?>
        <div class="pf-card">
            <div class="empty-state" style="padding:3rem 1rem">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" style="opacity:.3">
                    <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/>
                    <line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/>
                </svg>
                <p style="color:#888;margin-top:.75rem">Vous n'avez pas encore de playlist.</p>
                <p style="color:#555;font-size:.85rem">Créez-en une ci-dessus ou ajoutez des titres depuis le Dashboard.</p>
            </div>
        </div>
        <?php else: ?>

        <div id="playlistsContainer">
            <?php foreach ($mesPlaylists as $pl): ?>
            <div class="pf-card playlist-block" id="pl-<?= $pl['id'] ?>" style="margin-bottom:1.25rem">

                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem">
                    <div style="display:flex;align-items:center;gap:.875rem">
                        <div style="width:44px;height:44px;border-radius:10px;background:linear-gradient(135deg,#8a48e5,#0fd4c8);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                                <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/>
                                <line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/>
                            </svg>
                        </div>
                        <div>
                            <div style="font-weight:700;font-size:1rem;color:#fff"><?= htmlspecialchars($pl['nom']) ?></div>
                            <div style="font-size:.8rem;color:#888">
                                <?= $pl['nb_titres'] ?> titre<?= $pl['nb_titres'] > 1 ? 's' : '' ?>
                                · Créée le <?= date('d/m/Y', strtotime($pl['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                    <div style="display:flex;gap:.5rem;align-items:center">
                        <button class="btn-toggle-songs" data-id="<?= $pl['id'] ?>"
                                style="background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:.4rem .875rem;color:#ccc;font-size:.8rem;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:.4rem">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                            Voir les titres
                        </button>
                        <button class="btn-delete-playlist" data-id="<?= $pl['id'] ?>" data-nom="<?= htmlspecialchars($pl['nom']) ?>"
                                style="background:rgba(240,64,96,.1);border:1px solid rgba(240,64,96,.2);border-radius:8px;padding:.4rem .75rem;color:#f04060;font-size:.8rem;cursor:pointer;font-family:inherit">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                        </button>
                    </div>
                </div>

                <div class="songs-panel" id="songs-<?= $pl['id'] ?>" style="display:none;margin-top:1.25rem">
                    <div class="songs-loading" style="color:#888;font-size:.875rem;padding:.5rem 0">Chargement...</div>
                </div>

            </div>
            <?php endforeach; ?>
        </div>

        <?php endif; ?>

    </main>
</div>

<script>
(function () {

    function showFeedback(msg, ok) {
        var el = document.getElementById('globalFeedback');
        el.style.cssText = 'display:block;padding:.75rem 1rem;border-radius:10px;font-size:.875rem;margin-bottom:1rem;' +
            (ok ? 'background:rgba(15,212,200,.12);color:#0fd4c8;border:1px solid rgba(15,212,200,.25)'
                : 'background:rgba(240,64,96,.12);color:#f04060;border:1px solid rgba(240,64,96,.25)');
        el.textContent = msg;
        setTimeout(function () { el.style.display = 'none'; }, 3500);
    }

    /* ── Créer une playlist ── */
    document.getElementById('btnCreateNew').addEventListener('click', function () {
        var input = document.getElementById('newPlaylistInput');
        var nom   = input.value.trim();
        if (!nom) { showFeedback('Entrez un nom pour la playlist', false); return; }
        var btn = this;
        btn.disabled = true;
        fetch('index.php', { method: 'POST', body: new URLSearchParams({ action: 'playlist_create', nom: nom }) })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) {
                    showFeedback('Playlist "' + nom + '" créée !', true);
                    input.value = '';
                    setTimeout(function () { location.reload(); }, 1000);
                } else {
                    showFeedback(data.message || 'Erreur', false);
                    btn.disabled = false;
                }
            })
            .catch(function () { showFeedback('Erreur réseau', false); btn.disabled = false; });
    });

    document.getElementById('newPlaylistInput').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') document.getElementById('btnCreateNew').click();
    });

    /* ── Voir / masquer les titres ── */
    document.querySelectorAll('.btn-toggle-songs').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id    = btn.dataset.id;
            var panel = document.getElementById('songs-' + id);

            if (panel.style.display !== 'none') {
                panel.style.display = 'none';
                btn.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg> Voir les titres';
                return;
            }

            panel.style.display = 'block';
            btn.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="18 15 12 9 6 15"/></svg> Masquer';

            if (panel.dataset.loaded) return;
            panel.dataset.loaded = '1';

            fetch('index.php?action=playlist_songs&playlist_id=' + id)
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data.success || data.songs.length === 0) {
                        panel.innerHTML = '<p style="color:#888;font-size:.875rem;padding:.5rem 0">Aucun titre dans cette playlist.</p>';
                        return;
                    }
                    renderSongs(panel, data.songs, id);
                })
                .catch(function () {
                    panel.innerHTML = '<p style="color:#f04060;font-size:.875rem">Erreur de chargement</p>';
                });
        });
    });

    /* ── Afficher les titres ── */
    function renderSongs(panel, songs, playlistId) {
        panel.innerHTML = '';
        songs.forEach(function (s, i) {
            var row = document.createElement('div');
            row.id  = 'song-row-' + playlistId + '-' + s.deezer_id;
            row.style.cssText = 'display:flex;align-items:center;gap:.875rem;padding:.6rem 0;border-bottom:1px solid rgba(255,255,255,.05)';

            /* Numéro */
            var num = document.createElement('span');
            num.textContent   = String(i + 1).padStart(2, '0');
            num.style.cssText = 'color:#555;font-size:.75rem;width:20px;flex-shrink:0;text-align:right';

            /* Cover */
            var img = document.createElement('img');
            img.src           = s.cover_url || '';
            img.alt           = s.titre;
            img.style.cssText = 'width:40px;height:40px;border-radius:6px;object-fit:cover;background:#1a1a2e;flex-shrink:0';

            /* Infos */
            var info = document.createElement('div');
            info.style.cssText = 'flex:1;min-width:0';
            info.innerHTML = '<div style="font-size:.875rem;font-weight:600;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + escHtml(s.titre) + '</div>'
                + '<div style="font-size:.75rem;color:#888">' + escHtml(s.artiste) + '</div>';

            /* Bouton play/pause avec gestion audio propre */
            var playBtn = document.createElement('button');
            playBtn.style.cssText = 'background:rgba(138,72,229,.2);border:1px solid rgba(138,72,229,.3);border-radius:6px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;transition:background .2s';
            playBtn.title = 'Écouter l\'extrait';

            var iconPlay  = '<svg width="11" height="11" viewBox="0 0 24 24" fill="#a060f0"><polygon points="5 3 19 12 5 21 5 3"/></svg>';
            var iconPause = '<svg width="11" height="11" viewBox="0 0 24 24" fill="#a060f0"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>';
            playBtn.innerHTML = iconPlay;

            if (s.preview_url) {
                var audio = null;
                playBtn.addEventListener('click', function () {
                    /* Stopper tous les autres audios de la page */
                    document.querySelectorAll('.pl-audio-active').forEach(function(b) {
                        if (b !== playBtn) {
                            b.classList.remove('pl-audio-active');
                            b.innerHTML = iconPlay;
                            b.style.background = 'rgba(138,72,229,.2)';
                            if (b._audio) { b._audio.pause(); b._audio.currentTime = 0; }
                        }
                    });

                    if (!audio) { audio = new Audio(s.preview_url); playBtn._audio = audio; }

                    if (!audio.paused) {
                        audio.pause();
                        playBtn.innerHTML = iconPlay;
                        playBtn.style.background = 'rgba(138,72,229,.2)';
                        playBtn.classList.remove('pl-audio-active');
                    } else {
                        audio.play();
                        playBtn.innerHTML = iconPause;
                        playBtn.style.background = 'rgba(138,72,229,.4)';
                        playBtn.classList.add('pl-audio-active');
                        audio.onended = function () {
                            playBtn.innerHTML = iconPlay;
                            playBtn.style.background = 'rgba(138,72,229,.2)';
                            playBtn.classList.remove('pl-audio-active');
                        };
                    }
                });
            } else {
                playBtn.disabled = true;
                playBtn.style.opacity = '.3';
            }

            /* Bouton supprimer */
            var delBtn = document.createElement('button');
            delBtn.style.cssText = 'background:rgba(240,64,96,.1);border:1px solid rgba(240,64,96,.2);border-radius:6px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;color:#f04060';
            delBtn.innerHTML = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>';
            delBtn.title = 'Retirer de la playlist';
            delBtn.addEventListener('click', function () { supprimerTitre(playlistId, s.deezer_id, row); });

            row.appendChild(num);
            row.appendChild(img);
            row.appendChild(info);
            row.appendChild(playBtn);
            row.appendChild(delBtn);
            panel.appendChild(row);
        });
    }

    /* ── Supprimer un titre ── */
    function supprimerTitre(playlistId, deezerId, row) {
        row.style.opacity = '.4';
        fetch('index.php', {
            method: 'POST',
            body: new URLSearchParams({ action: 'playlist_remove_song', playlist_id: playlistId, deezer_id: deezerId })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                row.remove();
                showFeedback('Titre retiré de la playlist', true);
                var block = document.getElementById('pl-' + playlistId);
                if (block) {
                    var counter = block.querySelector('div[style*="font-size:.8rem"]');
                    if (counter) {
                        var match = counter.textContent.match(/(\d+) titre/);
                        if (match) {
                            var n = Math.max(0, parseInt(match[1]) - 1);
                            counter.textContent = counter.textContent.replace(/\d+ titre/, n + ' titre');
                        }
                    }
                }
            } else {
                row.style.opacity = '1';
                showFeedback(data.message || 'Erreur', false);
            }
        })
        .catch(function () { row.style.opacity = '1'; showFeedback('Erreur réseau', false); });
    }

    /* ── Supprimer une playlist ── */
    document.querySelectorAll('.btn-delete-playlist').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id  = btn.dataset.id;
            var nom = btn.dataset.nom;
            if (!confirm('Supprimer la playlist "' + nom + '" et tous ses titres ?')) return;
            btn.disabled = true;
            fetch('index.php', { method: 'POST', body: new URLSearchParams({ action: 'playlist_delete', playlist_id: id }) })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.success) {
                        var block = document.getElementById('pl-' + id);
                        if (block) { block.style.transition = 'opacity .3s'; block.style.opacity = '0'; setTimeout(function () { block.remove(); }, 300); }
                        showFeedback('Playlist "' + nom + '" supprimée', true);
                    } else {
                        showFeedback(data.message || 'Erreur', false);
                        btn.disabled = false;
                    }
                })
                .catch(function () { showFeedback('Erreur réseau', false); btn.disabled = false; });
        });
    });

    function escHtml(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

})();
</script>

<script src="view/js/dashboard.js"></script>

</body>
</html>