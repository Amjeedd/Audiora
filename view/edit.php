<?php
if (!isLoggedIn() || !isAdmin()) {
    header("Location: index.php?page=dashboard");
    exit();
}


$cnx = getConnection();
$id = $_GET['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'id'    => $_POST['id'] ?? 0,
        'nom'   => $_POST['nom'] ?? '',
        'email' => $_POST['email'] ?? '',
        'role'  => $_POST['role'] ?? 'user',
    ];
    updateUser($cnx, $data);
    header("Location: index.php?page=user_list");
    exit();
}

// Récupérer l'utilisateur
$stmt = $cnx->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: index.php?page=user_list");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier <?= htmlspecialchars($user['nom']) ?> – AUDIORA</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/AUDIORA/view/css/edit.css">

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

    <div class="main">
        <div style="text-align: center; margin-bottom: 2rem;">
            <div class="user-avatar"><?= strtoupper(substr($user['nom'], 0, 1)) ?></div>
            <h1>Modifier <?= htmlspecialchars($user['nom']) ?></h1>
            <p>ID: <strong><?= $user['id'] ?></strong> | <span style="color: <?= $user['role'] == 'admin' ? '#dc2626' : '#16a34a' ?>"><?= strtoupper($user['role']) ?></span></p>
        </div>

        <form method="POST">
            <input type="hidden" name="id" value="<?= $user['id'] ?>">

            <div class="form-group">
                <label for="nom">Nom complet</label>
                <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($user['nom']) ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
            </div>

            <div class="form-group">
                <label for="role">Rôle</label>
                <div class="role-info">
                    <select id="role" name="role" required>
                        <option value="user" <?= $user['role'] == 'user' ? 'selected' : '' ?>>👤 User (accès dashboard uniquement)</option>
                        <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>👑 Admin (accès complet)</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                <a href="index.php?page=user_list" class="btn btn-secondary">❌ Annuler</a>
                <button type="submit" class="btn btn-primary">💾 Sauvegarder les changements</button>
            </div>
        </form>
    </div>
</body>
</html>