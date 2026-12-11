(function(){
'use strict';

/* Compteur animé pour les KPI */
function animateCount(el, target, duration) {
    var start = 0, step = target / (duration / 16);
    var timer = setInterval(function(){
        start += step;
        if (start >= target) { start = target; clearInterval(timer); }
        el.textContent = Math.round(start).toLocaleString('fr-FR');
    }, 16);
}

/* Barres de progression */
function animateBars() {
    document.querySelectorAll('[data-w]').forEach(function(bar){
        requestAnimationFrame(function(){
            bar.style.width = bar.getAttribute('data-w') + '%';
        });
    });
    document.querySelectorAll('.adm-chart-bar[data-h]').forEach(function(bar){
        requestAnimationFrame(function(){
            bar.style.height = bar.getAttribute('data-h') + 'px';
        });
    });
}

/* IntersectionObserver pour déclencher au scroll */
var observer = new IntersectionObserver(function(entries){
    entries.forEach(function(entry){
        if (!entry.isIntersecting) return;
        /* Compteurs KPI */
        entry.target.querySelectorAll('.adm-kpi-num[data-target]').forEach(function(num){
            animateCount(num, parseInt(num.getAttribute('data-target')) || 0, 900);
            num.removeAttribute('data-target');
        });
        observer.unobserve(entry.target);
    });
}, { threshold: 0.2 });

document.querySelectorAll('.adm-kpi-row').forEach(function(row){
    observer.observe(row);
});

/* Barres : déclencher après chargement */
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function(){ setTimeout(animateBars, 200); });
} else {
    setTimeout(animateBars, 200);
}

/* Sidebar : marquer le lien actif selon l'URL */
var page = new URLSearchParams(window.location.search).get('page') || 'admin';
document.querySelectorAll('.sidebar-link').forEach(function(a){
    a.classList.remove('active');
    var href = a.getAttribute('href') || '';
    if (href.includes('page=' + page)) a.classList.add('active');
});

})();