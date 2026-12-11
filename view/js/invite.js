/**
 * Audiora — guest.js
 * Logique interactive de l'Espace Invité Intelligent
 */

(function () {
    'use strict';

    /* ================================================
       CONFIG
    ================================================ */
    const STORAGE_KEY = 'audiora_guest_genres';

    /* ================================================
       RÉFÉRENCES DOM
    ================================================ */
    const genresGrid       = document.getElementById('genresGrid');
    const genreCards       = document.querySelectorAll('.genre-card');
    const genreCheckboxes  = document.querySelectorAll('.genre-checkbox');
    const counterText      = document.getElementById('counterText');
    const selectionCounter = document.querySelector('.selection-counter');
    const errorMessage     = document.getElementById('errorMessage');
    const btnTerminer      = document.getElementById('btnTerminer');
    const resultSection    = document.getElementById('resultSection');
    const selectedGenresPreview = document.getElementById('selectedGenresPreview');

    /* ================================================
       ÉTAT
    ================================================ */
    let selectedGenres = [];

    /* ================================================
       PARTICULES DE FOND
    ================================================ */
    function initParticles() {
        const container = document.getElementById('bgParticles');
        if (!container) return;

        const colors = ['#7c3aed', '#9d5cff', '#e879f9', '#22d3ee', '#a78bfa'];
        const count  = 18;

        for (let i = 0; i < count; i++) {
            const dot  = document.createElement('div');
            const size = Math.random() * 6 + 2;
            const x    = Math.random() * 100;
            const dur  = Math.random() * 15 + 10;
            const del  = Math.random() * 10;

            dot.classList.add('particle');
            Object.assign(dot.style, {
                width:           size + 'px',
                height:          size + 'px',
                left:            x + '%',
                bottom:          '-10px',
                background:      colors[Math.floor(Math.random() * colors.length)],
                animationDuration:  dur + 's',
                animationDelay:     del + 's',
                filter: `blur(${Math.random() > 0.5 ? 1 : 0}px)`,
            });

            container.appendChild(dot);
        }
    }

    /* ================================================
       APPLIQUER COULEUR ACCENT À CHAQUE CARTE
    ================================================ */
    function initCardColors() {
        genreCards.forEach(card => {
            const color = card.dataset.color;
            if (color) {
                card.style.setProperty('--card-accent', color);
            }
        });
    }

    /* ================================================
       METTRE À JOUR LE COMPTEUR
    ================================================ */
    function updateCounter() {
        const n = selectedGenres.length;

        if (n === 0) {
            counterText.textContent = 'Aucun genre sélectionné';
            selectionCounter.classList.remove('has-selection');
        } else if (n === 1) {
            counterText.textContent = '1 genre sélectionné';
            selectionCounter.classList.add('has-selection');
        } else {
            counterText.textContent = `${n} genres sélectionnés`;
            selectionCounter.classList.add('has-selection');
        }
    }

    /* ================================================
       MASQUER LE MESSAGE D'ERREUR
    ================================================ */
    function hideError() {
        errorMessage.classList.remove('visible');
    }

    /* ================================================
       AFFICHER LE MESSAGE D'ERREUR
    ================================================ */
    function showError() {
        errorMessage.classList.remove('visible');
        // Force reflow pour relancer animation CSS
        void errorMessage.offsetWidth;
        errorMessage.classList.add('visible');

        // Vibration légère sur mobile
        if (navigator.vibrate) {
            navigator.vibrate([80, 40, 80]);
        }

        // Scroll vers l'erreur
        errorMessage.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    /* ================================================
       GÉRER LE CLICK SUR UNE CARTE
    ================================================ */
    function handleCardClick(card) {
        const checkbox = card.querySelector('.genre-checkbox');
        const genreId  = card.dataset.id;

        // Toggle l'état
        const isSelected = !checkbox.checked;
        checkbox.checked = isSelected;
        card.classList.toggle('selected', isSelected);

        // Mettre à jour le tableau selectedGenres
        if (isSelected) {
            if (!selectedGenres.includes(genreId)) {
                selectedGenres.push(genreId);
            }
        } else {
            selectedGenres = selectedGenres.filter(g => g !== genreId);
        }

        // Sauvegarder dans localStorage
        saveToLocalStorage();

        // Mise à jour UI
        updateCounter();

        // Masquer erreur si présente
        if (selectedGenres.length > 0) {
            hideError();
        }

        // Effet visuel de click
        animateCardClick(card, isSelected);
    }

    /* ================================================
       ANIMATION CLICK CARTE
    ================================================ */
    function animateCardClick(card, selected) {
        const icon = card.querySelector('.card-icon');
        if (!icon) return;

        if (selected) {
            icon.style.transition = 'transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), filter 0.3s ease';
            icon.style.transform  = 'scale(1.4)';
            setTimeout(() => {
                icon.style.transform = 'scale(1.2)';
            }, 250);
        }
    }

    /* ================================================
       SAUVEGARDER DANS LOCALSTORAGE
    ================================================ */
    function saveToLocalStorage() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(selectedGenres));
        } catch (e) {
            // localStorage non disponible (mode privé, etc.)
            console.warn('[Audiora] localStorage non disponible :', e.message);
        }
    }

    /* ================================================
       RESTAURER DEPUIS LOCALSTORAGE
    ================================================ */
    function restoreFromLocalStorage() {
        try {
            const saved = localStorage.getItem(STORAGE_KEY);
            if (!saved) return;

            const genres = JSON.parse(saved);
            if (!Array.isArray(genres) || genres.length === 0) return;

            genres.forEach(genreId => {
                const card     = document.querySelector(`.genre-card[data-id="${genreId}"]`);
                const checkbox = document.getElementById(`genre-${genreId}`);

                if (card && checkbox) {
                    checkbox.checked = true;
                    card.classList.add('selected');
                    selectedGenres.push(genreId);
                }
            });

            updateCounter();
        } catch (e) {
            console.warn('[Audiora] Erreur lecture localStorage :', e.message);
        }
    }

    /* ================================================
       CONSTRUIRE LES PILLS DE GENRES
    ================================================ */
    function buildGenrePills() {
        selectedGenresPreview.innerHTML = '';

        selectedGenres.forEach((genreId, index) => {
            const card    = document.querySelector(`.genre-card[data-id="${genreId}"]`);
            const label   = card ? card.querySelector('.card-label').textContent : genreId;
            const icon    = card ? card.querySelector('.card-icon').textContent : '';
            const color   = card ? card.dataset.color : '#7c3aed';

            const pill = document.createElement('span');
            pill.className = 'genre-pill';
            pill.textContent = icon + ' ' + label;
            pill.style.color          = color;
            pill.style.borderColor    = color;
            pill.style.background     = hexToRgba(color, 0.1);
            pill.style.animationDelay = (index * 0.06) + 's';

            selectedGenresPreview.appendChild(pill);
        });
    }

    /* ================================================
       HELPER : HEX VERS RGBA
    ================================================ */
    function hexToRgba(hex, alpha) {
        const r = parseInt(hex.slice(1, 3), 16);
        const g = parseInt(hex.slice(3, 5), 16);
        const b = parseInt(hex.slice(5, 7), 16);
        return `rgba(${r}, ${g}, ${b}, ${alpha})`;
    }

    /* ================================================
       AFFICHER LA SECTION RÉSULTAT
    ================================================ */
    function showResultSection() {
        buildGenrePills();

        resultSection.setAttribute('aria-hidden', 'false');
        resultSection.classList.add('visible');

        // Scroll fluide vers la section résultat
        setTimeout(() => {
            resultSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 100);
    }

    /* ================================================
       GÉRER LE CLIC "TERMINER"
    ================================================ */
    function handleTerminer() {
        if (selectedGenres.length === 0) {
            showError();
            return;
        }

        hideError();

        // Désactiver le bouton et ajouter feedback
        btnTerminer.disabled = true;
        btnTerminer.querySelector('.btn-text').textContent = 'Parfait !';
        btnTerminer.querySelector('.btn-icon').textContent = '✓';
        btnTerminer.style.background = 'linear-gradient(135deg, #059669, #10b981)';
        btnTerminer.style.boxShadow  = '0 4px 20px rgba(16, 185, 129, 0.5)';

        // Afficher le résultat après un court délai
        setTimeout(showResultSection, 300);
    }

    /* ================================================
       GÉRER L'ENTRÉE CLAVIER SUR LES CARTES
    ================================================ */
    function handleCardKeydown(event, card) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            handleCardClick(card);
        }
    }

    /* ================================================
       AJOUTER L'EFFET HOVER MAGNÉTIQUE (subtil)
    ================================================ */
    function addMagneticEffect() {
        genreCards.forEach(card => {
            card.addEventListener('mousemove', function (e) {
                const rect    = card.getBoundingClientRect();
                const centerX = rect.left + rect.width  / 2;
                const centerY = rect.top  + rect.height / 2;
                const dx = (e.clientX - centerX) / rect.width;
                const dy = (e.clientY - centerY) / rect.height;

                const inner = card.querySelector('.card-inner');
                if (inner) {
                    inner.style.transform = `perspective(300px) rotateY(${dx * 8}deg) rotateX(${-dy * 8}deg)`;
                }
            });

            card.addEventListener('mouseleave', function () {
                const inner = card.querySelector('.card-inner');
                if (inner) {
                    inner.style.transform = '';
                    inner.style.transition = 'transform 0.4s ease';
                    setTimeout(() => { inner.style.transition = ''; }, 400);
                }
            });
        });
    }

    /* ================================================
       INIT : ATTACHER LES ÉVÉNEMENTS
    ================================================ */
    function init() {
        // Fond animé
        initParticles();

        // Couleurs des cartes
        initCardColors();

        // Restaurer les genres depuis localStorage
        restoreFromLocalStorage();

        // Événements sur les cartes
        genreCards.forEach(card => {
            // Accessibilité : rendre les cartes focusables
            card.setAttribute('tabindex', '0');
            card.setAttribute('role', 'checkbox');
            card.setAttribute('aria-checked', 'false');

            card.addEventListener('click', function () {
                handleCardClick(this);
                const checked = this.querySelector('.genre-checkbox').checked;
                this.setAttribute('aria-checked', checked.toString());
            });

            card.addEventListener('keydown', function (e) {
                handleCardKeydown(e, this);
            });
        });

        // Bouton Terminer
        btnTerminer.addEventListener('click', handleTerminer);

        // Effet magnétique (desktop seulement)
        if (window.matchMedia('(hover: hover)').matches) {
            addMagneticEffect();
        }
    }

    /* ================================================
       DÉMARRAGE
    ================================================ */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
