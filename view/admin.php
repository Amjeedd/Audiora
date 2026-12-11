<?php
    if (!isLoggedIn() || !isAdmin()) { header("Location: index.php?page=login"); exit(); }
    $cnx = getConnection();

    $stmt = $cnx->prepare("SELECT COUNT(*) as total FROM users"); $stmt->execute(); $totalUsers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $stmt = $cnx->prepare("SELECT COUNT(*) as total FROM users WHERE role='admin'"); $stmt->execute(); $totalAdmins = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $stmt = $cnx->prepare("SELECT COUNT(*) as total FROM playlists"); $stmt->execute(); $totalPlaylists = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $stmt = $cnx->prepare("SELECT COUNT(*) as total FROM listening_history"); $stmt->execute(); $totalEcoutes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $totalLikes = 0;
    try { $stmt = $cnx->prepare("SELECT COUNT(*) as total FROM likes"); $stmt->execute(); $totalLikes = $stmt->fetch(PDO::FETCH_ASSOC)['total']; } catch(Exception $e){}

    $moyenneEcoutes = $totalUsers > 0 ? round($totalEcoutes / $totalUsers, 1) : 0;

    $stmt = $cnx->prepare("SELECT COUNT(*) as total FROM users WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())"); $stmt->execute(); $newUsersThisMonth = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $stmt = $cnx->prepare("SELECT COUNT(*) as total FROM users WHERE MONTH(created_at)=MONTH(DATE_SUB(NOW(),INTERVAL 1 MONTH)) AND YEAR(created_at)=YEAR(DATE_SUB(NOW(),INTERVAL 1 MONTH))"); $stmt->execute(); $newUsersLastMonth = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $tauxCroissance = $newUsersLastMonth > 0 ? round((($newUsersThisMonth - $newUsersLastMonth) / $newUsersLastMonth) * 100) : ($newUsersThisMonth > 0 ? 100 : 0);

    $stmt = $cnx->prepare("SELECT COUNT(*) as total FROM listening_history WHERE DATE(ecoutee_at)=CURDATE()"); $stmt->execute(); $ecoutesAujourdhui = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt = $cnx->prepare("SELECT titre, artiste, COUNT(*) as nb_ecoutes FROM listening_history GROUP BY titre, artiste ORDER BY nb_ecoutes DESC LIMIT 5"); $stmt->execute(); $topSongs = $stmt->fetchAll(PDO::FETCH_ASSOC); $maxEcoutes = !empty($topSongs) ? $topSongs[0]['nb_ecoutes'] : 1;

    $stmt = $cnx->prepare("SELECT lh.titre, lh.artiste, lh.ecoutee_at, u.nom AS user_nom FROM listening_history lh JOIN users u ON u.id=lh.user_id ORDER BY lh.ecoutee_at DESC LIMIT 10"); $stmt->execute(); $recentListens = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Graphique inscriptions - CORRIGE avec YEAR+MONTH
    $stmt = $cnx->prepare("SELECT DATE_FORMAT(created_at,'%b %Y') AS mois_label, YEAR(created_at)*100+MONTH(created_at) AS mois_sort, COUNT(*) AS total FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY mois_label, mois_sort ORDER BY mois_sort ASC");
    $stmt->execute(); $chartData = $stmt->fetchAll(PDO::FETCH_ASSOC); $chartMax = !empty($chartData) ? max(array_column($chartData,'total')) : 1;

    // Graphique ecoutes 7 jours
    $stmt = $cnx->prepare("SELECT DATE_FORMAT(ecoutee_at,'%a') AS jour_label, DATE(ecoutee_at) AS jour_date, COUNT(*) AS total FROM listening_history WHERE ecoutee_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY jour_date, jour_label ORDER BY jour_date ASC");
    $stmt->execute(); $ecoutesChart = $stmt->fetchAll(PDO::FETCH_ASSOC); $ecoutesChartMax = !empty($ecoutesChart) ? max(array_column($ecoutesChart,'total')) : 1;

    // Top artistes pour pie chart
    $stmt = $cnx->prepare("SELECT artiste, COUNT(*) as cnt FROM listening_history GROUP BY artiste ORDER BY cnt DESC LIMIT 6"); $stmt->execute(); $topArtistes = $stmt->fetchAll(PDO::FETCH_ASSOC); $totalArtistes = array_sum(array_column($topArtistes,'cnt'));

    $stmt = $cnx->prepare("SELECT p.id, p.nom, p.created_at, u.nom AS user_nom, u.email, COUNT(ps.id) AS nb_titres FROM playlists p JOIN users u ON u.id=p.user_id LEFT JOIN playlist_songs ps ON ps.playlist_id=p.id GROUP BY p.id ORDER BY p.created_at DESC LIMIT 20"); $stmt->execute(); $allPlaylists = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $cnx->prepare("SELECT id, nom, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 10"); $stmt->execute(); $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $deezerResults=[]; $deezerTotal=0; $deezerQuery=trim($_GET['q']??''); $deezerIndex=max(0,(int)($_GET['index']??0));
    if($deezerQuery!==''){$ch=curl_init("https://api.deezer.com/search?q=".urlencode($deezerQuery)."&index=$deezerIndex&limit=25&output=json");curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8]);$raw=curl_exec($ch);curl_close($ch);if($raw){$d=json_decode($raw,true);$deezerResults=$d['data']??[];$deezerTotal=$d['total']??0;}}

    $pieColors=['#8a48e5','#0fd4c8','#e0b840','#f04060','#30d090','#a060f0'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><title>AUDIORA – Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
    .navbar { position: sticky !important; top: 0 !important; }
</style>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/AUDIORA/view/css/admin.css">
    <link rel="stylesheet" href="view/css/dashboard.css">
    <link rel="stylesheet" href="view/css/profile.css">
</head>
<body>
<nav class="navbar">
    <div class="logo">AUDIORA 👑 ADMIN</div>
    <div class="nav-links">
        <a href="index.php?page=admin">Dashboard</a>
        <a href="index.php?page=user_list">Utilisateurs</a>
        <a href="index.php?page=logout">Déconnexion</a>
    </div>
</nav>
<div class="adm-shell">
<aside class="sidebar">
    <div class="sidebar-section">
        <span class="sidebar-label">Navigation</span>
        <a href ="index.php?page=admin" class="sidebar-link active">Dashboard</a>
        <a href="index.php?page=catalog" class="sidebar-link">Catalogue</a>
        <a href="index.php?page=admin_playlists" class="sidebar-link">Playlists</a>
        <a href="index.php?page=user_list" class="sidebar-link">Utilisateurs</a>
    </div>
    <div class="sidebar-section">
        <span class="sidebar-label">Compte</span>
        <a href="index.php?page=profile" class="sidebar-link">Profil</a>
        <a href="index.php?page=logout" class="sidebar-link danger">Déconnexion</a>
    </div>
    <div class="sidebar-user">
        <div class="sidebar-avatar"><?= mb_strtoupper(mb_substr($_SESSION['user_nom']??'A',0,1)) ?></div>
        <div class="sidebar-user-info">
            <span class="sidebar-user-name"><?= htmlspecialchars($_SESSION['user_nom']??'') ?></span>
            <span class="sidebar-user-role">Admin</span>
        </div>
    </div>
</aside>
<main class="adm-main">

    <div class="adm-page-header">
        <div><h1>Tableau de bord</h1><p>Bienvenue <?= htmlspecialchars($_SESSION['user_nom']??'') ?> — <?= date('d/m/Y H:i') ?></p></div>
        <span class="adm-badge-admin">⭐ Admin</span>
    </div>

    <!-- KPI -->
    <div class="adm-kpi-row">
        <div class="adm-kpi purple" data-tip="Total inscrits"><span class="adm-kpi-icon">👥</span><span class="adm-kpi-num" data-target="<?= (int)$totalUsers ?>"><?= (int)$totalUsers ?></span><span class="adm-kpi-label">Utilisateurs</span></div>
        <div class="adm-kpi cyan" data-tip="Total écoutes"><span class="adm-kpi-icon">🎵</span><span class="adm-kpi-num" data-target="<?= (int)$totalEcoutes ?>"><?= (int)$totalEcoutes ?></span><span class="adm-kpi-label">Écoutes</span></div>
        <div class="adm-kpi green" data-tip="Playlists créées"><span class="adm-kpi-icon">📋</span><span class="adm-kpi-num" data-target="<?= (int)$totalPlaylists ?>"><?= (int)$totalPlaylists ?></span><span class="adm-kpi-label">Playlists</span></div>
        <div class="adm-kpi red" data-tip="Total likes"><span class="adm-kpi-icon">❤️</span><span class="adm-kpi-num" data-target="<?= (int)$totalLikes ?>"><?= (int)$totalLikes ?></span><span class="adm-kpi-label">Likes</span></div>
    </div>

    <!-- STATS AVANCÉES -->
    <div class="adm-grid-3" style="margin-bottom:1.5rem">
        <div class="adm-section" style="margin:0"><div class="adm-section-body" style="text-align:center;padding:1.5rem">
            <div style="font-size:2rem;font-weight:800;font-family:var(--adm-font);color:var(--adm-cyan)"><?= $moyenneEcoutes ?></div>
            <div style="font-size:.75rem;color:var(--adm-muted);margin-top:.3rem">Écoutes / utilisateur</div>
            <div style="font-size:.65rem;color:var(--adm-muted);margin-top:.5rem;padding:.2rem .6rem;background:rgba(15,212,200,.1);border-radius:20px;display:inline-block">moyenne globale</div>
        </div></div>
        <div class="adm-section" style="margin:0"><div class="adm-section-body" style="text-align:center;padding:1.5rem">
            <div style="font-size:2rem;font-weight:800;font-family:var(--adm-font);color:<?= $tauxCroissance>=0?'var(--adm-green)':'var(--adm-red)' ?>"><?= $tauxCroissance>=0?'+':'' ?><?= $tauxCroissance ?>%</div>
            <div style="font-size:.75rem;color:var(--adm-muted);margin-top:.3rem">Croissance utilisateurs</div>
            <div style="font-size:.65rem;color:var(--adm-muted);margin-top:.5rem;padding:.2rem .6rem;background:rgba(48,208,144,.1);border-radius:20px;display:inline-block"><?= $newUsersThisMonth ?> ce mois</div>
        </div></div>
        <div class="adm-section" style="margin:0"><div class="adm-section-body" style="text-align:center;padding:1.5rem">
            <div style="font-size:2rem;font-weight:800;font-family:var(--adm-font);color:var(--adm-gold)"><?= $ecoutesAujourdhui ?></div>
            <div style="font-size:.75rem;color:var(--adm-muted);margin-top:.3rem">Écoutes aujourd'hui</div>
            <div style="font-size:.65rem;color:var(--adm-muted);margin-top:.5rem;padding:.2rem .6rem;background:rgba(224,184,64,.1);border-radius:20px;display:inline-block">en temps réel</div>
        </div></div>
    </div>

    <!-- ACTIONS RAPIDES -->
    <div class="adm-section" style="margin-bottom:1.5rem">
        <div class="adm-section-head"><h2 class="adm-section-title"><span style="background:var(--adm-purple2)"></span>Actions rapides</h2></div>
        <div class="adm-section-body"><div class="adm-actions">
            <a href="index.php?page=user_list" class="adm-btn primary">👥 Gérer les utilisateurs</a>
            <a href="index.php?page=catalog" class="adm-btn outline">🎵 Voir le catalogue</a>
            <a href="index.php?page=admin_playlists" class="adm-btn gold">📋 Gérer les playlists</a>
        </div></div>
    </div>

    <!-- GRAPHIQUES 2 COLONNES -->
    <div class="adm-grid-2" style="margin-bottom:1.5rem">
        <!-- Inscriptions par mois CORRIGÉ -->
        <div class="adm-section" style="margin:0">
            <div class="adm-section-head"><h2 class="adm-section-title"><span style="background:var(--adm-green)"></span>Inscriptions — 6 mois</h2></div>
            <div class="adm-section-body">
                <?php if(!empty($chartData)): ?>
                <div class="adm-chart-bars" style="height:110px;align-items:flex-end;padding-top:.5rem">
                    <?php foreach($chartData as $col): $h=$chartMax>0?round(($col['total']/$chartMax)*80):4; $h=max($h,4); ?>
                    <div class="adm-chart-col">
                        <span class="adm-chart-val"><?= $col['total'] ?></span>
                        <div class="adm-chart-bar" data-h="<?= $h ?>" style="height:4px;background:linear-gradient(to top,var(--adm-green),#86efac);border-radius:4px 4px 0 0"></div>
                        <span class="adm-chart-label" style="font-size:.55rem"><?= htmlspecialchars($col['mois_label']) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?><div class="adm-empty"><div class="adm-empty-icon">📈</div>Pas encore de données</div><?php endif; ?>
            </div>
        </div>
        <!-- Écoutes 7 jours -->
        <div class="adm-section" style="margin:0">
            <div class="adm-section-head"><h2 class="adm-section-title"><span style="background:var(--adm-cyan)"></span>Écoutes — 7 jours</h2></div>
            <div class="adm-section-body">
                <?php if(!empty($ecoutesChart)): ?>
                <div class="adm-chart-bars" style="height:110px;align-items:flex-end;padding-top:.5rem">
                    <?php foreach($ecoutesChart as $col): $h=$ecoutesChartMax>0?round(($col['total']/$ecoutesChartMax)*80):4; $h=max($h,4); ?>
                    <div class="adm-chart-col">
                        <span class="adm-chart-val"><?= $col['total'] ?></span>
                        <div class="adm-chart-bar" data-h="<?= $h ?>" style="height:4px;background:linear-gradient(to top,var(--adm-cyan),#a5f3fc);border-radius:4px 4px 0 0"></div>
                        <span class="adm-chart-label"><?= htmlspecialchars($col['jour_label']) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?><div class="adm-empty"><div class="adm-empty-icon">🎵</div>Pas encore de données</div><?php endif; ?>
            </div>
        </div>
    </div>

    <!-- TOP TITRES + PIE CHART -->
    <div class="adm-grid-2" style="margin-bottom:1.5rem">
        <!-- Top 5 titres -->
        <div class="adm-section" style="margin:0">
            <div class="adm-section-head"><h2 class="adm-section-title"><span style="background:var(--adm-cyan)"></span>Top 5 titres</h2></div>
            <div class="adm-section-body">
                <?php if(!empty($topSongs)): foreach($topSongs as $i=>$song): $pct=round(($song['nb_ecoutes']/$maxEcoutes)*100); ?>
                <div class="adm-song-row">
                    <span class="adm-song-rank"><?= $i+1 ?></span>
                    <div class="adm-song-info"><div class="adm-song-title"><?= htmlspecialchars($song['titre']) ?></div><div class="adm-song-artist"><?= htmlspecialchars($song['artiste']) ?></div></div>
                    <div class="adm-song-bar-wrap"><div class="adm-song-bar-track"><div class="adm-song-bar-fill" data-w="<?= $pct ?>"></div></div><div class="adm-song-plays"><?= $song['nb_ecoutes'] ?> écoute<?= $song['nb_ecoutes']>1?'s':'' ?></div></div>
                </div>
                <?php endforeach; else: ?><div class="adm-empty"><div class="adm-empty-icon">🎵</div>Aucune écoute pour l'instant</div><?php endif; ?>
            </div>
        </div>
        <!-- Pie chart top artistes -->
        <div class="adm-section" style="margin:0">
            <div class="adm-section-head"><h2 class="adm-section-title"><span style="background:var(--adm-purple2)"></span>Top artistes écoutés</h2></div>
            <div class="adm-section-body">
                <?php if(!empty($topArtistes) && $totalArtistes>0):
                    $cx=70; $cy=70; $r=60; $startAngle=-90; $svgPaths=''; $legendItems='';
                    foreach($topArtistes as $idx=>$art){
                        $pct=$art['cnt']/$totalArtistes; $endAngle=$startAngle+($pct*360);
                        $x1=$cx+$r*cos(deg2rad($startAngle)); $y1=$cy+$r*sin(deg2rad($startAngle));
                        $x2=$cx+$r*cos(deg2rad($endAngle)); $y2=$cy+$r*sin(deg2rad($endAngle));
                        $largeArc=($pct>0.5)?1:0; $color=$pieColors[$idx%count($pieColors)];
                        $svgPaths.='<path d="M'.$cx.','.$cy.' L'.$x1.','.$y1.' A'.$r.','.$r.' 0 '.$largeArc.',1 '.$x2.','.$y2.' Z" fill="'.$color.'" opacity=".9" stroke="var(--adm-surface)" stroke-width="2"/>';
                        $startAngle=$endAngle;
                        $legendItems.='<div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.4rem"><div style="width:10px;height:10px;border-radius:50%;background:'.$color.';flex-shrink:0"></div><span style="font-size:.75rem;color:var(--adm-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:110px">'.htmlspecialchars(mb_substr($art['artiste'],0,14)).'</span><span style="font-size:.7rem;color:var(--adm-muted);margin-left:auto">'.round($pct*100).'%</span></div>';
                    }
                ?>
                <div style="display:flex;align-items:center;gap:1.5rem;flex-wrap:wrap">
                    <svg width="140" height="140" viewBox="0 0 140 140" style="flex-shrink:0">
                        <?= $svgPaths ?>
                        <circle cx="70" cy="70" r="28" fill="var(--adm-surface)"/>
                        <text x="70" y="74" text-anchor="middle" fill="var(--adm-text)" font-size="11" font-family="Syne" font-weight="700"><?= $totalArtistes ?></text>
                    </svg>
                    <div style="flex:1;min-width:120px"><?= $legendItems ?></div>
                </div>
                <?php else: ?><div class="adm-empty"><div class="adm-empty-icon">🎤</div>Pas encore de données</div><?php endif; ?>
            </div>
        </div>
    </div>

    <!-- DERNIERS UTILISATEURS -->
    <div class="adm-section" style="margin-bottom:1.5rem">
        <div class="adm-section-head"><h2 class="adm-section-title"><span style="background:var(--adm-purple2)"></span>Derniers utilisateurs inscrits</h2><a href="index.php?page=user_list" class="adm-see-all">Voir tous →</a></div>
        <div class="adm-section-body" style="padding:0">
            <table class="adm-table"><thead><tr><th>Utilisateur</th><th>Email</th><th>Rôle</th><th>Inscription</th></tr></thead><tbody>
            <?php foreach($users as $u): ?>
            <tr>
                <td><div class="adm-user-cell"><div class="adm-avatar-sm"><?= mb_strtoupper(mb_substr($u['nom'],0,1)) ?></div><span class="adm-user-name"><?= htmlspecialchars($u['nom']) ?></span></div></td>
                <td class="adm-user-email"><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="adm-role <?= $u['role']==='admin'?'admin':'user' ?>"><?= $u['role']==='admin'?'👑 Admin':'👤 User' ?></span></td>
                <td class="adm-time"><?= date('d/m/Y',strtotime($u['created_at'])) ?></td>
            </tr>
            <?php endforeach; if(empty($users)): ?><tr><td colspan="4"><div class="adm-empty"><div class="adm-empty-icon">👥</div>Aucun utilisateur trouvé</div></td></tr><?php endif; ?>
            </tbody></table>
        </div>
    </div>

    <!-- TOUTES LES PLAYLISTS -->
    <div class="adm-section" style="margin-bottom:1.5rem">
        <div class="adm-section-head"><h2 class="adm-section-title"><span style="background:var(--adm-gold)"></span>Toutes les playlists</h2><a href="index.php?page=admin_playlists" class="adm-see-all">Gérer toutes →</a></div>
        <div class="adm-section-body" style="padding:0">
            <table class="adm-table"><thead><tr><th>Playlist</th><th>Créateur</th><th>Email</th><th>Titres</th><th>Créée le</th></tr></thead><tbody>
            <?php foreach($allPlaylists as $pl): ?>
            <tr>
                <td><div style="display:flex;align-items:center;gap:.6rem"><div style="width:32px;height:32px;border-radius:8px;background:linear-gradient(135deg,#8a48e5,#0fd4c8);display:flex;align-items:center;justify-content:center;flex-shrink:0"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="3.01" y2="6"/></svg></div><span style="font-weight:600;color:#fff"><?= htmlspecialchars($pl['nom']) ?></span></div></td>
                <td><div class="adm-user-cell"><div class="adm-avatar-sm"><?= mb_strtoupper(mb_substr($pl['user_nom'],0,1)) ?></div><span class="adm-user-name"><?= htmlspecialchars($pl['user_nom']) ?></span></div></td>
                <td class="adm-user-email"><?= htmlspecialchars($pl['email']) ?></td>
                <td><span style="background:rgba(138,72,229,.15);color:#a060f0;border-radius:20px;padding:.2rem .65rem;font-size:.78rem;font-weight:600"><?= $pl['nb_titres'] ?> titre<?= $pl['nb_titres']>1?'s':'' ?></span></td>
                <td class="adm-time"><?= date('d/m/Y',strtotime($pl['created_at'])) ?></td>
            </tr>
            <?php endforeach; if(empty($allPlaylists)): ?><tr><td colspan="5"><div class="adm-empty"><div class="adm-empty-icon">📋</div>Aucune playlist créée pour l'instant</div></td></tr><?php endif; ?>
            </tbody></table>
        </div>
    </div>

    <!-- HISTORIQUE ÉCOUTES -->
    <div class="adm-section" style="margin-bottom:1.5rem">
        <div class="adm-section-head"><h2 class="adm-section-title"><span style="background:var(--adm-cyan)"></span>Écoutes récentes</h2></div>
        <div class="adm-section-body" style="padding:.5rem 1.4rem">
            <?php if(!empty($recentListens)): foreach($recentListens as $listen): ?>
            <div class="adm-hist-row">
                <div class="adm-hist-dot"></div>
                <div class="adm-hist-info"><div class="adm-hist-title"><?= htmlspecialchars($listen['titre']) ?></div><div class="adm-hist-sub"><?= htmlspecialchars($listen['artiste']) ?></div></div>
                <span class="adm-hist-user"><?= htmlspecialchars($listen['user_nom']) ?></span>
                <span class="adm-hist-time"><?php $diff=time()-strtotime($listen['ecoutee_at']); if($diff<3600) echo intdiv($diff,60).' min'; elseif($diff<86400) echo intdiv($diff,3600).'h'; else echo date('d/m',strtotime($listen['ecoutee_at'])); ?></span>
            </div>
            <?php endforeach; else: ?><div class="adm-empty"><div class="adm-empty-icon">🎵</div>Aucune écoute enregistrée</div><?php endif; ?>
        </div>
    </div>

    <!-- RECHERCHE DEEZER -->
    <div class="adm-section" style="margin-bottom:1.5rem">
        <div class="adm-section-head"><h2 class="adm-section-title"><span style="background:var(--adm-cyan)"></span>Recherche Deezer</h2></div>
        <div class="adm-section-body">
            <form method="GET" action="index.php" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:center">
                <input type="hidden" name="page" value="admin">
                <div class="search-box" style="flex:1;min-width:220px">
                    <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" name="q" class="search-input" placeholder="Rechercher une musique, artiste…" value="<?= htmlspecialchars($deezerQuery) ?>" autocomplete="off">
                    <button type="submit" class="search-btn">Rechercher</button>
                </div>
            </form>
        </div>
    </div>

    <?php if($deezerQuery!==''): ?>
    <div class="adm-section">
        <div class="adm-section-head"><h2 class="adm-section-title"><span style="background:var(--adm-purple2)"></span>Résultats pour « <?= htmlspecialchars($deezerQuery) ?> »<?php if($deezerTotal>0): ?>&nbsp;<small style="color:var(--adm-muted);font-size:.72rem;font-weight:400"><?= number_format($deezerTotal) ?> titres</small><?php endif; ?></h2></div>
        <div class="adm-section-body">
            <?php if(!empty($deezerResults)): ?>
            <div class="reco-grid">
                <?php foreach($deezerResults as $song): ?>
                <div class="reco-card deezer-card" data-preview="<?= htmlspecialchars($song['preview']??'') ?>">
                    <div class="reco-cover">
                        <?php if(!empty($song['album']['cover_medium'])): ?><img src="<?= htmlspecialchars($song['album']['cover_medium']) ?>" alt="" loading="lazy"><?php else: ?><div class="reco-cover-placeholder"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg></div><?php endif; ?>
                        <button class="reco-play-btn deezer-play" data-preview="<?= htmlspecialchars($song['preview']??'') ?>" aria-label="Écouter">
                            <svg class="icon-play" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                            <svg class="icon-pause" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" style="display:none"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
                        </button>
                    </div>
                    <div class="reco-info">
                        <span class="reco-title"><?= htmlspecialchars($song['title']) ?></span>
                        <span class="reco-artist"><?= htmlspecialchars($song['artist']['name']??'') ?></span>
                        <?php if(!empty($song['album']['title'])): ?><span class="reco-album"><?= htmlspecialchars($song['album']['title']) ?></span><?php endif; ?>
                        <div class="audio-bar" style="display:none"><div class="audio-progress"><div class="audio-progress-fill"></div></div><span class="audio-time">0:00</span></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php $nextIndex=$deezerIndex+25; $hasMore=($nextIndex<$deezerTotal); if($hasMore): ?>
            <div style="text-align:center;margin-top:1.5rem"><a href="index.php?page=admin&q=<?= urlencode($deezerQuery) ?>&index=<?= $nextIndex ?>" class="adm-btn outline">Charger plus <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg></a></div>
            <?php endif; ?>
            <?php else: ?><div class="adm-empty"><div class="adm-empty-icon">🔍</div>Aucun résultat pour « <?= htmlspecialchars($deezerQuery) ?> »</div><?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</main>
</div>
<script src="view/js/admin.js"></script>
<script src="view/js/deeze_player.js"></script>
<script>
(function(){
    function animateBars(){
        document.querySelectorAll('.adm-chart-bar[data-h]').forEach(function(bar){
            var h=parseInt(bar.getAttribute('data-h'));
            bar.style.height='4px';
            setTimeout(function(){ bar.style.transition='height 1s cubic-bezier(.4,0,.2,1)'; bar.style.height=h+'px'; },200);
        });
        document.querySelectorAll('.adm-song-bar-fill[data-w]').forEach(function(bar){
            bar.style.width='0';
            setTimeout(function(){ bar.style.width=bar.getAttribute('data-w')+'%'; },300);
        });
    }
    if(document.readyState==='loading'){ document.addEventListener('DOMContentLoaded',animateBars); } else { setTimeout(animateBars,100); }
})();
</script>
</body>
</html>
