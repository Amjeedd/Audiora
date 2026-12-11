/* AUDIORA — profile.js  VERSION CORRIGÉE */

function previewAvatar(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    if (file.size > 5 * 1024 * 1024) {
        showToast('Image trop lourde (max 5 Mo).', 'error');
        input.value = '';
        return;
    }
    const img      = document.getElementById('avatarPreview');
    const initials = document.querySelector('.avatar-initials');
    if (img) {
        img.src = URL.createObjectURL(file);
        img.classList.add('show');
        img.style.display = '';
    }
    if (initials) initials.style.display = 'none';
    const removeBtn = document.getElementById('removeAvatarBtn');
    if (removeBtn) removeBtn.style.display = 'inline-flex';
    const flag = document.getElementById('removeAvatarFlag');
    if (flag) flag.value = '0';
    // NE PAS reset input.value — le fichier doit rester pour l'envoi
}

function removeAvatar() {
    const img = document.getElementById('avatarPreview');
    if (img) { img.src = ''; img.classList.remove('show'); }
    const initials = document.querySelector('.avatar-initials');
    if (initials) initials.style.display = '';
    const removeBtn = document.getElementById('removeAvatarBtn');
    if (removeBtn) removeBtn.style.display = 'none';
    const input = document.getElementById('avatarInput');
    if (input) input.value = '';
    const flag = document.getElementById('removeAvatarFlag');
    if (flag) flag.value = '1';
}

function updateInitialsFromForm() {
    const nom    = (document.getElementById('f-nom')?.value    || '').trim();
    const prenom = (document.getElementById('f-prenom')?.value || '').trim();
    const ini    = ((nom[0] || '') + (prenom[0] || '')).toUpperCase() || 'U';
    const el  = document.getElementById('avatarInitials');
    const img = document.getElementById('avatarPreview');
    if (el && !(img && img.classList.contains('show'))) el.textContent = ini;
}

let pendingFiles = [];

function previewNewPhotos(input) {
    const existingCount = document.querySelectorAll('#photosGrid .photo-thumb').length;
    const maxAdd        = 6 - existingCount - pendingFiles.length;
    if (maxAdd <= 0) { showToast('Limite de 6 photos atteinte.', 'error'); input.value = ''; return; }
    Array.from(input.files).slice(0, maxAdd).forEach(f => pendingFiles.push(f));
    renderPendingPreviews();
    updatePhotosCount();
}

function renderPendingPreviews() {
    const wrap = document.getElementById('pendingPreviews');
    if (!wrap) return;
    wrap.innerHTML = '';
    pendingFiles.forEach((f, i) => {
        const div = document.createElement('div');
        div.className = 'photo-pending';
        const img = document.createElement('img');
        img.src = URL.createObjectURL(f); img.alt = '';
        const badge = document.createElement('span');
        badge.className = 'photo-pending-badge'; badge.textContent = 'Nouveau';
        const del = document.createElement('button');
        del.type = 'button'; del.className = 'photo-del'; del.style.opacity = '1';
        del.innerHTML = '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
        del.onclick = () => removePending(i);
        div.appendChild(img); div.appendChild(badge); div.appendChild(del);
        wrap.appendChild(div);
    });
}

function removePending(index) { pendingFiles.splice(index, 1); renderPendingPreviews(); updatePhotosCount(); }

function deletePhoto(photoId, elemId) {
    if (!confirm('Supprimer cette photo ?')) return;
    const token = document.querySelector('[name="csrf_token"]')?.value || '';
    fetch('index.php?page=profile&action=delete_photo', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'photo_id=' + encodeURIComponent(photoId) + '&csrf_token=' + encodeURIComponent(token),
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) { document.getElementById(elemId)?.remove(); updatePhotosCount(); showToast('Photo supprimée.'); }
        else showToast(data.error || 'Erreur.', 'error');
    })
    .catch(() => showToast('Erreur réseau.', 'error'));
}

function updatePhotosCount() {
    const total = document.querySelectorAll('#photosGrid .photo-thumb').length + pendingFiles.length;
    const el = document.getElementById('photosCount');
    if (el) el.textContent = total + ' / 6 photos';
}

function toggleGenre(el) {
    el.classList.toggle('active');
    const selected = Array.from(document.querySelectorAll('.genre-pill.active')).map(p => p.dataset.genre);
    const input = document.getElementById('prefsInput');
    if (input) input.value = selected.join(',');
}

function updateCharCount(el, countId, max) {
    const n = el.value.length;
    const counter = document.getElementById(countId);
    if (counter) { counter.textContent = n; counter.style.color = n >= max * 0.9 ? '#fca5a5' : ''; }
}

function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.style.color = input.type === 'text' ? 'var(--c-purple-light, #a78bfa)' : '';
}

function checkStrength(input) {
    const val = input.value;
    const wrap = document.getElementById('pwdStrength');
    const fill = document.getElementById('pwdFill');
    const label = document.getElementById('pwdLabel');
    if (!wrap) return;
    if (!val) { wrap.style.display = 'none'; return; }
    wrap.style.display = 'flex';
    let score = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const levels = [
        { pct: '25%', color: '#ef4444', text: 'Très faible' },
        { pct: '50%', color: '#f59e0b', text: 'Faible' },
        { pct: '75%', color: '#3b82f6', text: 'Correct' },
        { pct: '100%', color: '#22c55e', text: 'Fort' },
    ];
    const lv = levels[Math.max(0, score - 1)] || levels[0];
    if (fill)  { fill.style.width = lv.pct; fill.style.background = lv.color; }
    if (label) { label.textContent = lv.text; label.style.color = lv.color; }
}

document.getElementById('profileForm')?.addEventListener('submit', function(e) {
    const nom     = document.getElementById('f-nom')?.value.trim();
    const email   = document.getElementById('f-email')?.value.trim();
    const newPwd  = document.getElementById('f-pwd-new')?.value  || '';
    const confPwd = document.getElementById('f-pwd-conf')?.value || '';
    const msgs = [];
    if (!nom)   msgs.push('Le prénom est obligatoire.');
    if (!email) msgs.push("L'email est obligatoire.");
    if (newPwd && newPwd.length < 6)  msgs.push('Mot de passe trop court (6 car. min).');
    if (newPwd && newPwd !== confPwd) msgs.push('Les mots de passe ne correspondent pas.');
    if (msgs.length) { e.preventDefault(); showToast(msgs[0], 'error'); return; }
    const btn = document.getElementById('submitBtn');
    if (btn) { btn.disabled = true; btn.textContent = 'Enregistrement...'; }
});

function showToast(msg, type = 'success') {
    let toast = document.getElementById('profileToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'profileToast';
        Object.assign(toast.style, {
            position:'fixed', bottom:'1.5rem', left:'50%', transform:'translateX(-50%)',
            background:'var(--c-surface,#18181f)', border:'1px solid rgba(255,255,255,.1)',
            borderRadius:'10px', padding:'.75rem 1.25rem', fontSize:'.83rem',
            display:'flex', alignItems:'center', gap:'.6rem', zIndex:'9999',
            opacity:'0', transition:'opacity .3s', whiteSpace:'nowrap',
            color:'var(--c-text,#f1f1f5)',
        });
        document.body.appendChild(toast);
    }
    const dot = type === 'error' ? '#ef4444' : '#22c55e';
    toast.innerHTML = `<span style="width:8px;height:8px;border-radius:50%;background:${dot};flex-shrink:0;display:inline-block"></span>${msg}`;
    toast.style.borderColor = type === 'error' ? 'rgba(239,68,68,.3)' : 'rgba(255,255,255,.1)';
    toast.style.opacity = '1';
    clearTimeout(toast._t);
    toast._t = setTimeout(() => { toast.style.opacity = '0'; }, 3200);
}

document.addEventListener('DOMContentLoaded', () => {
    const bio = document.getElementById('f-bio');
    if (bio) updateCharCount(bio, 'bioCount', 160);
    updatePhotosCount();
    // Assurer l'affichage de l'avatar si déjà défini
    const avatarImg = document.getElementById('avatarPreview');
    if (avatarImg && avatarImg.src && !avatarImg.src.endsWith(window.location.pathname)) {
        avatarImg.classList.add('show');
        const initials = document.querySelector('.avatar-initials');
        if (initials) initials.style.display = 'none';
    }
    
});
