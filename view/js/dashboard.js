    /* AUDIORA — dashboard.js */

    /* ── Barre de progression animée ── */
    function animateBars() {
        document.querySelectorAll('.bar-fill[data-width]').forEach(el => {
            const target = el.dataset.width;
            requestAnimationFrame(() => {
                el.style.width = target + '%';
            });
        });
    }

    /* ── Intersection Observer pour déclencher les barres au scroll ── */
    const statsPanel = document.querySelector('.personal-stats-wrap');
    if (statsPanel) {
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateBars();
                    observer.disconnect();
                }
            });
        }, { threshold: 0.2 });
        observer.observe(statsPanel);
    }
    // Focus animation
    document.querySelectorAll('.search-input').forEach(input => {
        input.addEventListener('focus', () => {
            input.parentElement.classList.add('active');
        });

        input.addEventListener('blur', () => {
            input.parentElement.classList.remove('active');
        });
    });
    /* ── Burger mobile ── */
    const burger = document.getElementById('navBurger');
    const drawer = document.getElementById('navDrawer');
    if (burger && drawer) {
        burger.addEventListener('click', () => {
            drawer.classList.toggle('open');
            const spans = burger.querySelectorAll('span');
            burger.classList.toggle('active');
        });
        document.addEventListener('click', e => {
            if (!burger.contains(e.target) && !drawer.contains(e.target)) {
                drawer.classList.remove('open');
            }
        });
    }

    /* ── Hover glow sur stat-cards ── */
    document.querySelectorAll('.stat-card').forEach(card => {
        card.addEventListener('mousemove', e => {
            const rect = card.getBoundingClientRect();
            const x = ((e.clientX - rect.left) / rect.width)  * 100;
            const y = ((e.clientY - rect.top)  / rect.height) * 100;
            card.style.setProperty('--mx', x + '%');
            card.style.setProperty('--my', y + '%');
        });
    });

    /* ── Enregistrer une écoute (AJAX) ── */
    function recordPlay(songId) {
        if (!songId) return;
        fetch('index.php?page=api_play', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'song_id=' + encodeURIComponent(songId)
        }).catch(() => {});
    }

    /* ── Staggered fade-in des sections au chargement ── */
    document.querySelectorAll('.section, .welcome-section').forEach((el, i) => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(16px)';
        el.style.transition = 'opacity 0.45s ease, transform 0.45s ease';
        el.style.transitionDelay = (i * 0.07) + 's';
        setTimeout(() => {
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        }, 50);
    });document.querySelectorAll('.btn-like-song').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            var body = new URLSearchParams({
                action      : 'like_toggle',
                deezer_id   : btn.dataset.deezerId,
                titre       : btn.dataset.titre,
                artiste     : btn.dataset.artiste,
                cover_url   : btn.dataset.cover,
                preview_url : btn.dataset.preview
            });
            fetch('index.php', { method: 'POST', body: body })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        // Changer visuellement le bouton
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
    });
  (function () {
            var modal       = document.getElementById('playlistModal');
            var modalBg     = document.getElementById('playlistModalBg');
            var modalClose  = document.getElementById('playlistModalClose');
            var playlistList= document.getElementById('playlistList');
            var feedback    = document.getElementById('playlistFeedback');
            var newName     = document.getElementById('newPlaylistName');
            var btnCreate   = document.getElementById('btnCreatePlaylist');

            // Données du morceau en cours
            var currentSong = {};

            /* ── Ouvrir le modal ── */
            document.querySelectorAll('.reco-add-btn').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    currentSong = {
                        deezer_id  : btn.dataset.deezerId,
                        titre      : btn.dataset.titre,
                        artiste    : btn.dataset.artiste,
                        cover_url  : btn.dataset.cover,
                        preview_url: btn.dataset.preview
                    };
                    // Remplir l'aperçu du morceau
                    document.getElementById('modalTitle').textContent  = currentSong.titre;
                    document.getElementById('modalArtist').textContent = currentSong.artiste;
                    document.getElementById('modalCover').src          = currentSong.cover_url;
                    feedback.textContent = '';
                    modal.style.display = 'flex';
                    chargerPlaylists();
                });
            });

            /* ── Fermer le modal ── */
            modalClose.addEventListener('click', fermerModal);
            modalBg.addEventListener('click', fermerModal);
            function fermerModal() { modal.style.display = 'none'; }

            /* ── Charger les playlists de l'user ── */
            function chargerPlaylists() {
                playlistList.innerHTML = '<div style="color:#888;font-size:.875rem;text-align:center;padding:1rem">Chargement...</div>';
                fetch('index.php?action=playlist_get')
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (!data.success || data.playlists.length === 0) {
                            playlistList.innerHTML = '<div style="color:#888;font-size:.875rem;text-align:center;padding:1rem">Aucune playlist — créez-en une ci-dessous</div>';
                            return;
                        }
                        playlistList.innerHTML = '';
                        data.playlists.forEach(function (pl) {
                            var btn = document.createElement('button');
                            btn.textContent = pl.nom + ' (' + pl.nb_titres + ' titres)';
                            btn.style.cssText = 'width:100%;text-align:left;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:.6rem .875rem;color:#fff;font-size:.875rem;cursor:pointer';
                            btn.addEventListener('click', function () { ajouterTitre(pl.id, btn); });
                            playlistList.appendChild(btn);
                        });
                    })
                    .catch(function () {
                        playlistList.innerHTML = '<div style="color:#f04060;font-size:.875rem;text-align:center;padding:1rem">Erreur de chargement</div>';
                    });
            }

            /* ── Ajouter le titre à une playlist ── */
            function ajouterTitre(playlistId, btn) {
                btn.disabled = true;
                btn.style.opacity = '.5';
                var body = new URLSearchParams({
                    action      : 'playlist_add_song',
                    playlist_id : playlistId,
                    deezer_id   : currentSong.deezer_id,
                    titre       : currentSong.titre,
                    artiste     : currentSong.artiste,
                    cover_url   : currentSong.cover_url,
                    preview_url : currentSong.preview_url
                });
                fetch('index.php', { method: 'POST', body: body })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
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
                    .catch(function () {
                        feedback.style.color = '#f04060';
                        feedback.textContent = 'Erreur réseau';
                        btn.disabled = false;
                        btn.style.opacity = '1';
                    });
            }

            /* ── Créer une nouvelle playlist ── */
            btnCreate.addEventListener('click', function () {
                var nom = newName.value.trim();
                if (!nom) { feedback.style.color='#f04060'; feedback.textContent='Entrez un nom'; return; }
                btnCreate.disabled = true;
                var body = new URLSearchParams({ action: 'playlist_create', nom: nom });
                fetch('index.php', { method: 'POST', body: body })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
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
                    .catch(function () {
                        feedback.style.color = '#f04060';
                        feedback.textContent = 'Erreur réseau';
                        btnCreate.disabled = false;
                    });
            });

            /* ── Fermer avec Échap ── */
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') fermerModal();
            });
        })();