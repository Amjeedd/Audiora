/* ═══════════════════════════════════════════
   Player audio Deezer — 30 sec preview
   FIX : bascule icône play/pause + stopCurrent
   + Enregistrement écoutes listening_history
═══════════════════════════════════════════ */

(function () {
    let currentAudio   = null;
    let currentCard    = null;
    let currentBtn     = null;
    let currentBar     = null;
    let currentFill    = null;
    let currentTimeEl  = null;
    let rafId          = null;

    function formatTime(sec) {
        const m = Math.floor(sec / 60);
        const s = Math.floor(sec % 60);
        return m + ':' + String(s).padStart(2, '0');
    }

    /* ── Bascule les icônes ▶ / ⏸ d'un bouton ── */
    function setPlayingState(btn, isPlaying) {
        if (!btn) return;
        const iconPlay  = btn.querySelector('.icon-play');
        const iconPause = btn.querySelector('.icon-pause');
        if (iconPlay)  iconPlay.style.display  = isPlaying ? 'none'  : '';
        if (iconPause) iconPause.style.display = isPlaying ? ''      : 'none';
    }

    function stopCurrent() {
        if (currentAudio) {
            currentAudio.pause();
            currentAudio = null;
        }
        cancelAnimationFrame(rafId);
        if (currentCard)   currentCard.classList.remove('playing');
        if (currentBar)    currentBar.style.display = 'none';
        if (currentFill)   currentFill.style.width  = '0%';
        if (currentTimeEl) currentTimeEl.textContent = '0:00';

        setPlayingState(currentBtn, false);

        currentCard = currentBtn = currentBar = currentFill = currentTimeEl = null;
    }

    function updateProgress() {
        if (!currentAudio) return;
        const pct = (currentAudio.currentTime / (currentAudio.duration || 30)) * 100;
        if (currentFill)   currentFill.style.width = pct + '%';
        if (currentTimeEl) currentTimeEl.textContent = formatTime(currentAudio.currentTime);
        rafId = requestAnimationFrame(updateProgress);
    }

    /* ══════════════════════════════════════════
       ENREGISTRER L'ÉCOUTE DANS listening_history
       Appelé une seule fois par lecture
    ══════════════════════════════════════════ */
    function recordListen(card, btn) {
        // Lire les données directement sur la carte
        const deezerId = card ? card.dataset.deezerId : '';
        const titre    = card ? card.dataset.titre    : '';
        const artiste  = card ? card.dataset.artiste  : '';
        const coverUrl = card ? (card.dataset.cover   || '') : '';

        // Si on n'a pas les données nécessaires on arrête silencieusement
        if (!deezerId || !titre) return;

        const body = new URLSearchParams({
            action    : 'listen_record',
            deezer_id : deezerId,
            titre     : titre,
            artiste   : artiste,
            cover_url : coverUrl
        });

        // Envoi en arrière-plan — silencieux, ne bloque pas la lecture
        fetch('index.php', { method: 'POST', body: body })
            .catch(function () { /* silence */ });
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.deezer-play');
        if (!btn) return;

        e.stopPropagation();

        const card    = btn.closest('.deezer-card');
        const preview = btn.dataset.preview || card?.dataset.preview || '';
        const bar     = card?.querySelector('.audio-bar');
        const fill    = card?.querySelector('.audio-progress-fill');
        const timeEl  = card?.querySelector('.audio-time');

        /* ── Clic sur la carte déjà en lecture → pause/reprise ── */
        if (currentCard === card && currentAudio) {
            if (currentAudio.paused) {
                currentAudio.play();
                currentCard.classList.add('playing');
                setPlayingState(currentBtn, true);
                updateProgress();
            } else {
                currentAudio.pause();
                currentCard.classList.remove('playing');
                setPlayingState(currentBtn, false);
                cancelAnimationFrame(rafId);
            }
            return;
        }

        /* ── Stoppe la lecture précédente ── */
        stopCurrent();

        if (!preview) {
            if (typeof showToast === 'function')
                showToast('Aucun extrait disponible pour ce titre.', 'error');
            return;
        }

        /* ── Nouvelle lecture ── */
        const audio = new Audio(preview);
        audio.volume = 0.8;

        currentAudio   = audio;
        currentCard    = card;
        currentBtn     = btn;
        currentBar     = bar;
        currentFill    = fill;
        currentTimeEl  = timeEl;

        card.classList.add('playing');
        if (bar) bar.style.display = 'flex';

        setPlayingState(btn, true);

        audio.play().then(() => {
            updateProgress();
            // ── ENREGISTREMENT : déclenché une fois que l'audio joue vraiment ──
            recordListen(card, btn);
        }).catch(() => {
            if (typeof showToast === 'function')
                showToast('Impossible de lire cet extrait.', 'error');
            stopCurrent();
        });

        audio.addEventListener('ended', () => {
            stopCurrent();
        });

        /* ── Clic sur la barre → seek ── */
        if (bar) {
            bar.querySelector('.audio-progress')?.addEventListener('click', function (ev) {
                if (!currentAudio) return;
                const rect  = this.getBoundingClientRect();
                const ratio = (ev.clientX - rect.left) / rect.width;
                currentAudio.currentTime = ratio * (currentAudio.duration || 30);
            });
        }
    });

    /* ── Raccourci Espace → pause/reprise ── */
    document.addEventListener('keydown', function (e) {
        if (e.code === 'Space' && currentAudio && e.target.tagName !== 'INPUT') {
            e.preventDefault();
            if (currentAudio.paused) {
                currentAudio.play();
                currentCard?.classList.add('playing');
                setPlayingState(currentBtn, true);
                updateProgress();
            } else {
                currentAudio.pause();
                currentCard?.classList.remove('playing');
                setPlayingState(currentBtn, false);
                cancelAnimationFrame(rafId);
            }
        }
    });

})();
