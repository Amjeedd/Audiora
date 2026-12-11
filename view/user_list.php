<?php



if (!isLoggedIn() || !isAdmin()) {
    header("Location: index.php?page=dashboard");
    exit();
}

$cnx = getConnection();


$search = $_GET['search'] ?? '';
$users = [];

if (!empty($search)) {
    $users = searchUsers($cnx, $search);
} else {
    $users = getAllUsers($cnx);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AUDIORA – Utilisateurs</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/AUDIORA/view/css/user_list.css">
    <style>
        .role-badge { padding: 4px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: 500; }
        .role-admin { background: #fef2f2; color: #dc2626; }
        .role-user { background: #f0fdf4; color: #16a34a; }
        .btn-edit { background: #3b82f6; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 0.85rem; }
        .btn-edit:hover { background: #2563eb; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">AUDIORA</div>
        <div class="nav-links">
            <a href="index.php?page=admin">Admin</a>
            <a href="index.php?page=user_list">Utilisateurs</a>
            <a href="index.php?page=logout" class="btn-logout">Déconnexion</a>
        </div>
    </nav>

    <div class="main">
        <div class="page-header">
            <div class="page-title">
                Utilisateurs
                <span class="count-badge"><?= count($users) ?></span>
            </div>

            <form class="search-form" method="GET" action="index.php">
                <input type="hidden" name="page" value="user_list">
                <input
                    type="text"
                    name="search"
                    placeholder="Rechercher un nom..."
                    value="<?= htmlspecialchars($search ?? '') ?>">
                <button type="submit" class="btn-search">🔍 Chercher</button>
                <?php if (!empty($search)): ?>
                    <a href="index.php?page=user_list" class="btn-reset">✕ Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (!empty($search)): ?>
            <div class="search-info">
                Résultats pour <strong>"<?= htmlspecialchars($search) ?>"</strong> — <?= count($users) ?> trouvé(s)
            </div>
        <?php endif; ?>

        <div class="table-wrap">
            <?php if (count($users) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Utilisateur</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><span class="id-badge"><?= $user['id'] ?></span></td>
                        <td>
                            <div class="user-cell">
                                <div class="avatar"><?= strtoupper(substr($user['nom'], 0, 1)) ?></div>
                                <div>
                                    <div class="user-name"><?= htmlspecialchars($user['nom']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="email-cell"><?= htmlspecialchars($user['email']) ?></td>
                        <td>
                            <span class="role-badge <?= $user['role'] == 'admin' ? 'role-admin' : 'role-user' ?>">
                                <?= $user['role'] == 'admin' ? 'ADMIN' : 'USER' ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <a href="index.php?page=edit_user&id=<?= $user['id'] ?>" class="btn-edit">✏️ Modifier</a>
                                <a
                                    href="index.php?page=delete&id=<?= $user['id'] ?>"
                                    class="btn-delete"
                                    onclick="return confirm('Supprimer <?= htmlspecialchars($user['nom']) ?> ?')">
                                    🗑 Supprimer
                                </a>
                            <?php else: ?>
                                <span style="font-size:0.8rem; color: var(--muted);">Vous</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <div class="icon">🔍</div>
                <p>Aucun utilisateur trouvé<?= !empty($search) ? ' pour "' . htmlspecialchars($search) . '"' : '' ?>.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>