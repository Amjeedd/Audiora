<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AUDIORA – Accueil</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="view/css/home.css">

</head>
<body>
<div class="page">

    <div class="hero">
        <div class="logo">AUDIORA</div>
        <div class="logo-line"></div>
        <div class="tagline">Votre espace musical personnel</div>
        <div class="wave-bars">
            <div class="bar"></div><div class="bar"></div><div class="bar"></div>
            <div class="bar"></div><div class="bar"></div><div class="bar"></div>
            <div class="bar"></div><div class="bar"></div><div class="bar"></div>
            <div class="bar"></div><div class="bar"></div>
        </div>
    </div>

    <div class="headline-wrap">
        <h2>
            Découvrez, écoutez et organisez votre musique.<br>
            <em>AUDIORA</em> réunit tout ce dont vous avez besoin<br>
            pour vivre la musique autrement.
        </h2>
        <p>
            Une plateforme complète connectée à Deezer — lecteur intégré,
            playlists illimitées, recommandations personnalisées et
            statistiques d'écoute, tout au même endroit.
        </p>
    </div>

    <div class="features-wrap">
        <div class="features-grid">

            <div class="feature-card">
                <div class="card-header">
                    <span class="card-icon">🎵</span>
                    <span class="card-badge">Deezer API</span>
                </div>
                <div class="card-title">Catalogue illimité</div>
                <div class="card-desc">Des millions de titres accessibles. Recherchez par artiste, album ou genre en temps réel.</div>
            </div>

            <div class="feature-card">
                <div class="card-header">
                    <span class="card-icon">▶️</span>
                    <span class="card-badge">30s preview</span>
                </div>
                <div class="card-title">Lecteur intégré</div>
                <div class="card-desc">Écoutez un extrait de chaque chanson directement dans l'app, sans quitter la page.</div>
            </div>

            <div class="feature-card">
                <div class="card-header">
                    <span class="card-icon">🎧</span>
                    <span class="card-badge">Vos goûts</span>
                </div>
                <div class="card-title">Recommandations</div>
                <div class="card-desc">Un dashboard qui apprend vos habitudes et vous suggère les meilleurs titres du moment.</div>
            </div>

            <div class="feature-card">
                <div class="card-header">
                    <span class="card-icon">📁</span>
                    <span class="card-badge">Illimitées</span>
                </div>
                <div class="card-title">Playlists</div>
                <div class="card-desc">Créez, modifiez et organisez vos playlists. Ajoutez ou retirez des titres en un clic.</div>
            </div>

            <div class="feature-card">
                <div class="card-header">
                    <span class="card-icon">📈</span>
                    <span class="card-badge">Statistiques</span>
                </div>
                <div class="card-title">Votre historique</div>
                <div class="card-desc">Genres préférés, artistes favoris, compteur d'écoutes — des stats visuelles claires.</div>
            </div>

            <div class="feature-card">
                <div class="card-header">
                    <span class="card-icon">🔐</span>
                    <span class="card-badge">Sécurisé</span>
                </div>
                <div class="card-title">Compte personnel</div>
                <div class="card-desc">Inscription gratuite, données protégées. Accès invité disponible sans créer de compte.</div>
            </div>

        </div>
    </div>

    <div class="strip-wrap">
        <div class="desc-strip">
            <div class="strip-text">
                <strong>Gratuit, sans publicité.</strong>
                AUDIORA est une plateforme indépendante conçue pour les amateurs
                de musique qui veulent un espace propre, rapide et vraiment personnel.
            </div>
            <span class="strip-badge">✦ 100 % libre</span>
        </div>
    </div>


    <div class="buttons">
        <a href="index.php?page=login"    class="btn btn-primary">Se connecter</a>
        <a href="index.php?page=register" class="btn btn-primary">S'inscrire</a>
        <a href="index.php?page=invite"   class="btn btn-guest">🎧 Continuer en tant qu'invité</a>
    </div>

    <div class="footer-note">AUDIORA &copy; <?= date('Y') ?></div>

</div>
</body>
</html>
