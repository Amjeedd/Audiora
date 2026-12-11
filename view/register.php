<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AUDIORA – Inscription</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/AUDIORA/view/css/register.css">
</head>
<body>
    <div class="card">
        <div class="logo">AUDIORA</div>
        <div class="card-title">Inscription</div>
        <div class="card-sub">Rejoignez la communauté 🎶</div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="index.php?page=register">
            <div class="form-group">
                <label for="nom">Nom complet</label>
                <input type="text" id="nom" name="nom" placeholder="lbeji " required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="lbeji@exemple.com" required>
            </div>
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required minlength="4">
            </div>
            <button type="submit" class="btn-submit">Créer mon compte</button>
        </form>

        <div class="card-footer">
            Déjà un compte ? <a href="index.php?page=login">Se connecter</a>
        </div>
        <a href="index.php?page=home" class="back-link">← Retour à l'accueil</a>
    </div>
</body>
</html>
