<?php
if (!isLoggedIn()) {
    header("Location: index.php?page=login");
    exit();
}

$user    = $user ?? [];
$profile = $profile ?? [];
$photos  = $photos ?? [];
$errors  = $errors ?? [];
$success = $success ?? false;

$initials = mb_strtoupper(
    mb_substr($user['nom'] ?? '', 0, 1) .
    mb_substr($user['prenom'] ?? '', 0, 1)
) ?: 'U';

$genres_all = ['Pop','Hip-Hop','Electronic','Rock','Jazz','Soul','R&B','Classical','Reggae','Metal','Funk','Country'];
$prefs      = array_filter(explode(',', $profile['music_preferences'] ?? ''));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AUDIORA – Mon profil</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="view/css/dashboard.css">
    <link rel="stylesheet" href="view/css/profile.css">
</head>
<body>

    <!-- ═══ NAVBAR ═══ -->
    <nav class="navbar">
        <div class="nav-logo">
            <span class="logo-icon"></span>
            AUDIORA
        </div>
        <div class="nav-links">
            <a href="index.php?page=dashboard" class="nav-link">Dashboard</a>
            <a href="index.php?page=users"     class="nav-link">Utilisateurs</a>
            <a href="index.php?page=logout"    class="btn-logout">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Déconnexion
            </a>
        </div>
        <button class="nav-burger" id="navBurger">
            <span></span><span></span><span></span>
        </button>
    </nav>

    <!-- ═══ LAYOUT ═══ -->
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
                    Playlists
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
                <a href="index.php?page=profile" class="sidebar-link active">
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
                    <span class="sidebar-user-name"><?= htmlspecialchars(($user['nom'] ?? '') . ' ' . ($user['prenom'] ?? '')) ?></span>
                    <span class="sidebar-user-role">Utilisateur</span>
                </div>
            </div>
        </aside>

        <!-- MAIN -->
        <main class="main-content">

            <!-- Page header -->
            <div class="profile-page-head">
                <div>
                    <h1 class="profile-page-title">Mon profil</h1>
                    <p class="profile-page-sub">Personnalisez votre espace AUDIORA</p>
                </div>
                <a href="index.php?page=dashboard" class="btn-ghost">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    Retour
                </a>
            </div>

            <!-- ── Alertes ── -->
            <?php if ($success): ?>
            <div class="alert alert-success">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                Profil mis à jour avec succès !
            </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
            </div>
            <?php endif; ?>

            <!-- ═══════════════════════════════════
                 FORMULAIRE PRINCIPAL (enctype multipart)
                 ═══════════════════════════════════ -->
            <form method="POST"
                  action="index.php?page=profile"
                  enctype="multipart/form-data"
                  id="profileForm"
                  novalidate>

                <input type="hidden" name="action" value="update_profile">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

                <!-- ── PHOTO DE PROFIL ── -->
                <div class="pf-card">
                    <span class="pf-section-label">Photo de profil</span>

                    <div class="avatar-zone">
                        <div class="avatar-circle" id="avatarCircle"
                             onclick="document.getElementById('avatarInput').click()"
                             title="Cliquer pour changer">
                                <?php if (!empty($profile['avatar_path'])): ?>
                                <img id="avatarPreview"
                                     src="<?= htmlspecialchars($profile['avatar_path']) ?>?t=<?= time() ?>"
                                     alt="Avatar"
                                     class="avatar-img show">
                                <span class="avatar-initials" style="display:none"><?= htmlspecialchars($initials) ?></span>
                            <?php else: ?>
                                <img id="avatarPreview" src="" alt="" class="avatar-img">
                                <span class="avatar-initials" id="avatarInitials"><?= htmlspecialchars($initials) ?></span>
                            <?php endif; ?>
                            <div class="avatar-overlay">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                            </div>
                        </div>

                        <div class="avatar-meta">
                            <p class="avatar-meta-title">Photo principale</p>
                            <p class="avatar-meta-hint">JPG, PNG ou GIF · max 5 Mo · recommandé 400×400px</p>
                            <div class="avatar-btns">
                                <button type="button" class="btn-upload"
                                        onclick="document.getElementById('avatarInput').click()">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                    Choisir une photo
                                </button>
                                <button type="button" class="btn-danger-sm"
                                        id="removeAvatarBtn"
                                        onclick="removeAvatar()"
                                        <?= empty($profile['avatar_path']) ? 'style="display:none"' : '' ?>>
                                    Supprimer
                                </button>
                            </div>
                            <input type="file"
                                   name="avatar"
                                   id="avatarInput"
                                   accept="image/jpeg,image/png,image/gif,image/webp"
                                   style="display:none"
                                   onchange="previewAvatar(this)">
                            <input type="hidden" name="remove_avatar" id="removeAvatarFlag" value="0">
                        </div>
                    </div>
                </div>

                <!-- ── GALERIE DE PHOTOS ── -->
                <div class="pf-card">
                    <span class="pf-section-label">Galerie de photos</span>
                    <p class="pf-hint">Ajoutez jusqu'à 6 photos à votre profil public.</p>

                    <div class="photos-grid" id="photosGrid">
                        <?php foreach ($photos as $i => $photo): ?>
                        <div class="photo-thumb" id="photo-<?= $i ?>">
                            <img src="<?= htmlspecialchars($photo['path']) ?>" alt="Photo <?= $i + 1 ?>">
                            <button type="button" class="photo-del"
                                    onclick="deletePhoto(<?= $photo['id'] ?>, 'photo-<?= $i ?>')">
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            </button>
                        </div>
                        <?php endforeach; ?>

                        <?php if (count($photos) < 6): ?>
                        <label class="photo-add" for="photosInput">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            <span>Ajouter</span>
                        </label>
                        <?php endif; ?>
                    </div>

                    <input type="file"
                           name="photos[]"
                           id="photosInput"
                           accept="image/*"
                           multiple
                           style="display:none"
                           onchange="previewNewPhotos(this)">

                    <p class="photos-count" id="photosCount">
                        <?= count($photos) ?> / 6 photos
                    </p>

                    <div id="pendingPreviews" class="photos-grid" style="margin-top:.75rem"></div>
                </div>

                <!-- ── INFORMATIONS PERSONNELLES ── -->
                <div class="pf-card">
                    <span class="pf-section-label">Informations personnelles</span>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="f-nom">Prénom <span class="required">*</span></label>
                            <input type="text"
                                   id="f-nom"
                                   name="nom"
                                   value="<?= htmlspecialchars($user['nom'] ?? '') ?>"
                                   placeholder="Alex"
                                   required
                                   maxlength="100"
                                   oninput="updateInitialsFromForm()">
                        </div>

                        <div class="form-group">
                            <label for="f-prenom">Nom <span class="required">*</span></label>
                            <input type="text"
                                   id="f-prenom"
                                   name="prenom"
                                   value="<?= htmlspecialchars($user['prenom'] ?? '') ?>"
                                   placeholder="Martin"
                                   required
                                   maxlength="100"
                                   oninput="updateInitialsFromForm()">
                        </div>

                        <div class="form-group">
                            <label for="f-email">Email <span class="required">*</span></label>
                            <input type="email"
                                   id="f-email"
                                   name="email"
                                   value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                                   placeholder="alex@audiora.fr"
                                   required>
                        </div>

                        <div class="form-group">
                            <label for="f-tel">Téléphone</label>
                            <input type="tel"
                                   id="f-tel"
                                   name="telephone"
                                   value="<?= htmlspecialchars($profile['telephone'] ?? '') ?>"
                                   placeholder="+33 6 00 00 00 00">
                        </div>

                        <div class="form-group">
                            <label for="f-ville">Ville</label>
                            <input type="text"
                                   id="f-ville"
                                   name="ville"
                                   value="<?= htmlspecialchars($profile['ville'] ?? '') ?>"
                                   placeholder="Paris, France"
                                   maxlength="100">
                        </div>

                        <div class="form-group">
                            <label for="f-site">Site web</label>
                            <input type="url"
                                   id="f-site"
                                   name="site_web"
                                   value="<?= htmlspecialchars($profile['site_web'] ?? '') ?>"
                                   placeholder="https://monsite.fr">
                        </div>

                        <div class="form-group form-full">
                            <label for="f-bio">Bio</label>
                            <textarea id="f-bio"
                                      name="bio"
                                      maxlength="160"
                                      rows="3"
                                      placeholder="Quelques mots sur vous et vos goûts musicaux..."
                                      oninput="updateCharCount(this, 'bioCount', 160)"><?= htmlspecialchars($profile['bio'] ?? '') ?></textarea>
                            <div class="field-footer">
                                <span class="field-hint">Visible sur votre profil public</span>
                                <span class="char-count"><span id="bioCount"><?= mb_strlen($profile['bio'] ?? '') ?></span> / 160</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ── PRÉFÉRENCES MUSICALES ── -->
                <div class="pf-card">
                    <span class="pf-section-label">Préférences musicales</span>

                    <div class="form-group form-full" style="margin-bottom:1.25rem">
                        <label>Genres préférés</label>
                        <div class="genres-wrap" id="genresWrap">
                            <?php foreach ($genres_all as $g):
                                $active = in_array($g, $prefs) ? 'active' : '';
                            ?>
                            <span class="genre-pill <?= $active ?>"
                                  data-genre="<?= htmlspecialchars($g) ?>"
                                  onclick="toggleGenre(this)">
                                <?= htmlspecialchars($g) ?>
                            </span>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="music_preferences" id="prefsInput"
                               value="<?= htmlspecialchars($profile['music_preferences'] ?? '') ?>">
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="f-mood">Humeur musicale</label>
                            <select id="f-mood" name="mood">
                                <option value="">-- Choisir --</option>
                                <?php foreach (['Énergique','Relaxant','Mélancolique','Festif','Concentré','Romantique'] as $m): ?>
                                <option value="<?= htmlspecialchars($m) ?>"
                                    <?= ($profile['mood'] ?? '') === $m ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($m) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="f-artiste">Artiste favori</label>
                            <input type="text"
                                   id="f-artiste"
                                   name="artiste_favori"
                                   value="<?= htmlspecialchars($profile['artiste_favori'] ?? '') ?>"
                                   placeholder="Ex: Daft Punk"
                                   maxlength="100">
                        </div>

                        <div class="form-group form-full">
                            <label for="f-playlist">Playlist coup de cœur</label>
                            <input type="text"
                                   id="f-playlist"
                                   name="playlist_favorite"
                                   value="<?= htmlspecialchars($profile['playlist_favorite'] ?? '') ?>"
                                   placeholder="Nom de votre playlist préférée"
                                   maxlength="150">
                            <span class="field-hint">Sera visible sur votre profil public</span>
                        </div>
                    </div>
                </div>

                <!-- ── MOT DE PASSE ── -->
                <div class="pf-card">
                    <span class="pf-section-label">Sécurité</span>
                    <p class="pf-hint">Laissez vide pour conserver le mot de passe actuel.</p>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="f-pwd-cur">Mot de passe actuel</label>
                            <div class="input-password-wrap">
                                <input type="password"
                                       id="f-pwd-cur"
                                       name="current_password"
                                       autocomplete="current-password"
                                       placeholder="••••••••">
                                <button type="button" class="toggle-pwd" onclick="togglePassword('f-pwd-cur', this)">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-group"><!-- spacer --></div>

                        <div class="form-group">
                            <label for="f-pwd-new">Nouveau mot de passe</label>
                            <div class="input-password-wrap">
                                <input type="password"
                                       id="f-pwd-new"
                                       name="new_password"
                                       autocomplete="new-password"
                                       placeholder="6 caractères minimum"
                                       minlength="6"
                                       oninput="checkStrength(this)">
                                <button type="button" class="toggle-pwd" onclick="togglePassword('f-pwd-new', this)">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <div class="pwd-strength" id="pwdStrength" style="display:none">
                                <div class="pwd-bar"><div id="pwdFill"></div></div>
                                <span id="pwdLabel"></span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="f-pwd-conf">Confirmer le mot de passe</label>
                            <div class="input-password-wrap">
                                <input type="password"
                                       id="f-pwd-conf"
                                       name="confirm_password"
                                       autocomplete="new-password"
                                       placeholder="••••••••">
                                <button type="button" class="toggle-pwd" onclick="togglePassword('f-pwd-conf', this)">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
              <!-- ── HISTORIQUE D'ÉCOUTE ── -->
<div class="pf-card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.75rem">
    <span class="pf-section-label" style="margin-bottom:0">🎧 Historique d'écoute</span>
    <?php if (!empty($historyTracks)): ?>
    <button type="button" id="btnClearHistory"
        style="background:rgba(240,64,96,.1);border:1px solid rgba(240,64,96,.2);border-radius:8px;padding:.3rem .75rem;color:#f04060;font-size:.75rem;cursor:pointer;font-family:inherit">
        🗑 Effacer tout
    </button>
    <?php endif; ?>
</div>  

    <?php if (!empty($historyTracks)): ?>
        <div style="display:flex;flex-direction:column;gap:4px;">
            <?php foreach ($historyTracks as $i => $track): ?>
                
            <div style="display:flex;align-items:center;gap:.75rem;padding:.6rem .5rem;border-radius:8px;transition:background .2s;">
                <span style="font-family:'Syne',sans-serif;font-size:.68rem;font-weight:700;color:#5a5a72;min-width:22px;text-align:right;"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
                <div style="width:32px;height:32px;border-radius:7px;background:#1e1e28;display:flex;align-items:center;justify-content:center;color:#5a5a72;flex-shrink:0;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                </div>
                <div style="flex:1;overflow:hidden;">
                    <span style="font-size:.83rem;font-weight:600;color:#f1f1f5;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block;"><?= htmlspecialchars($track['title']) ?></span>
                    <span style="font-size:.72rem;color:#5a5a72;display:block;"><?= htmlspecialchars($track['artist']) ?></span>
                </div>
                <button type="button"
                    onclick="supprimerEcoute('<?= htmlspecialchars($track['deezer_id'] ?? '') ?>', this)"
                    style="background:rgba(240,64,96,.1);border:1px solid rgba(240,64,96,.2);border-radius:6px;width:26px;height:26px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#f04060;flex-shrink:0">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                </button>
                <span style="font-size:.7rem;color:#5a5a72;white-space:nowrap;">
                    <?php
                        $diff = time() - strtotime($track['played_at']);
                        if ($diff < 3600)      echo intdiv($diff, 60) . ' min';
                        elseif ($diff < 86400) echo intdiv($diff, 3600) . 'h';
                        else                   echo date('d/m', strtotime($track['played_at']));
                    ?>
                </span>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p style="color:#5a5a72;font-size:.85rem;">Aucune écoute pour le moment.</p>
    <?php endif; ?>
</div>
</div>

                <!-- ── ACTIONS ── -->
                <div class="pf-actions">
                    <a href="index.php?page=dashboard" class="btn-ghost">Annuler</a>
                    <button type="submit" class="btn-save" id="submitBtn">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Enregistrer le profil
                    </button>
                </div>

            </form>
        </main>
    </div>
    <script>
var btnClear = document.getElementById('btnClearHistory');
if (btnClear) {
    btnClear.addEventListener('click', function() {
        if (!confirm('Effacer tout votre historique d\'écoute ?')) return;
        btnClear.disabled = true;
        fetch('index.php', {
            method: 'POST',
            body: new URLSearchParams({ action: 'listen_clear' })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                location.reload();
            } else {
                alert('Erreur : ' + (data.message || 'inconnue'));
                btnClear.disabled = false;
            }
        })
        .catch(function() {
            alert('Erreur réseau');
            btnClear.disabled = false;
        });
    });
}function supprimerEcoute(deezerId, btn) {
    if (!deezerId) return;
var row = btn.parentElement;
    row.style.opacity = '.4';
    fetch('index.php', {
        method: 'POST',
        body: new URLSearchParams({ action: 'listen_delete', deezer_id: deezerId })
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            row.remove();
        } else {
            row.style.opacity = '1';
            alert('Erreur');
        }
    })
    .catch(function() { row.style.opacity = '1'; });
}
</script>

    <script src="view/js/profile.js"></script>
</body>
</html>
