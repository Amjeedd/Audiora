<?php
class ProfileController
{
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function handle(): void
    {
        if (!isLoggedIn()) { header('Location: index.php?page=login'); exit(); }
        $userId = (int)$_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST'
            && isset($_GET['action']) && $_GET['action'] === 'delete_photo') {
            $this->deletePhoto($userId); return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
            $this->saveProfile($userId); return;
        }
        $this->showForm($userId);
    }

    private function showForm(int $userId): void
    {
        $user    = $this->getUser($userId);
        $profile = $this->getProfile($userId);
        $photos  = $this->getPhotos($userId);
        $errors  = [];
        $success = isset($_SESSION['profile_success']) && $_SESSION['profile_success'];
        unset($_SESSION['profile_success']);

        $stmt = $this->pdo->prepare("
            SELECT deezer_id,
                   titre      AS title,
                   artiste    AS artist,
                   ecoutee_at AS played_at
            FROM listening_history
            WHERE user_id = :u
            ORDER BY ecoutee_at DESC
            LIMIT 20
        ");
        $stmt->execute([':u' => $userId]);
        $historyTracks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        require 'view/profile.php';
    }

    private function saveProfile(int $userId): void
    {
        if (!$this->checkCsrf()) { $this->redirectWithError('Erreur de sécurité.'); return; }

        $errors = [];
        $nom    = trim($_POST['nom']    ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email  = trim($_POST['email']  ?? '');

        if (!$nom)   $errors[] = 'Le prénom est obligatoire.';
        if (!$prenom) $errors[] = 'Le nom est obligatoire.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide.';

        if (empty($errors)) {
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = :e AND id != :u");
            $stmt->execute([':e' => $email, ':u' => $userId]);
            if ($stmt->fetch()) $errors[] = 'Cet email est déjà utilisé.';
        }

        $newPwd = $_POST['new_password']     ?? '';
        $curPwd = $_POST['current_password'] ?? '';
        $conPwd = $_POST['confirm_password'] ?? '';

        if ($newPwd !== '') {
            if (strlen($newPwd) < 6) $errors[] = 'Mot de passe trop court (6 car. min).';
            if ($newPwd !== $conPwd) $errors[] = 'Les mots de passe ne correspondent pas.';
            if (empty($errors)) {
                $stmt = $this->pdo->prepare("SELECT password FROM users WHERE id = :u");
                $stmt->execute([':u' => $userId]);
                $hash = $stmt->fetchColumn();
                if (!$hash || !password_verify($curPwd, $hash)) $errors[] = 'Mot de passe actuel incorrect.';
            }
        }

        if (!empty($errors)) {
            $user    = $this->getUser($userId);
            $profile = $this->getProfile($userId);
            $photos  = $this->getPhotos($userId);
            $success = false;
            $stmt = $this->pdo->prepare("
                SELECT deezer_id,
                       titre      AS title,
                       artiste    AS artist,
                       ecoutee_at AS played_at
                FROM listening_history
                WHERE user_id = :u
                ORDER BY ecoutee_at DESC
                LIMIT 20
            ");
            $stmt->execute([':u' => $userId]);
            $historyTracks = $stmt->fetchAll(PDO::FETCH_ASSOC);
            require 'view/profile.php'; return;
        }

        if ($newPwd !== '') {
            $stmt = $this->pdo->prepare("UPDATE users SET nom=:n,prenom=:p,email=:e,password=:pw WHERE id=:u");
            $stmt->execute([':n'=>$nom,':p'=>$prenom,':e'=>$email,':pw'=>password_hash($newPwd,PASSWORD_DEFAULT),':u'=>$userId]);
        } else {
            $stmt = $this->pdo->prepare("UPDATE users SET nom=:n,prenom=:p,email=:e WHERE id=:u");
            $stmt->execute([':n'=>$nom,':p'=>$prenom,':e'=>$email,':u'=>$userId]);
        }

        $avatarPath = null;

        if (($_POST['remove_avatar'] ?? '0') === '1') {
            $this->deleteOldAvatar($userId);
            $avatarPath = '';
        } elseif (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK && $_FILES['avatar']['size'] > 0) {
            $avatarPath = $this->uploadAvatar($userId);
        }

        if (isset($_FILES['photos']) && is_array($_FILES['photos']['tmp_name'])
            && !empty($_FILES['photos']['tmp_name'][0]) && $_FILES['photos']['error'][0] === UPLOAD_ERR_OK) {
            $this->uploadPhotos($userId);
        }

        $data = [
            'telephone'         => trim($_POST['telephone']         ?? ''),
            'ville'             => trim($_POST['ville']             ?? ''),
            'site_web'          => trim($_POST['site_web']          ?? ''),
            'bio'               => mb_substr(trim($_POST['bio']     ?? ''), 0, 160),
            'music_preferences' => trim($_POST['music_preferences'] ?? ''),
            'mood'              => trim($_POST['mood']              ?? ''),
            'artiste_favori'    => trim($_POST['artiste_favori']    ?? ''),
            'playlist_favorite' => trim($_POST['playlist_favorite'] ?? ''),
        ];

        $this->upsertProfile($userId, $data, $avatarPath);
        $_SESSION['profile_success'] = true;
        header('Location: index.php?page=profile');
        exit();
    }

    private function uploadAvatar(int $userId): ?string
    {
        $file  = $_FILES['avatar'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        $exts    = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'];

        if (!in_array($mime, $allowed, true)) return null;
        if ($file['size'] > 5 * 1024 * 1024) return null;

        $this->deleteOldAvatar($userId);

        $dir = 'uploads/avatars/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $name = 'avatar_' . $userId . '_' . time() . '.' . $exts[$mime];
        $dest = $dir . $name;

        return move_uploaded_file($file['tmp_name'], $dest) ? $dest : null;
    }

    private function deleteOldAvatar(int $userId): void
    {
        $stmt = $this->pdo->prepare("SELECT avatar_path FROM user_profiles WHERE user_id = :u");
        $stmt->execute([':u' => $userId]);
        $old = $stmt->fetchColumn();
        if ($old && is_string($old) && $old !== '' && file_exists($old)) unlink($old);
    }

    private function uploadPhotos(int $userId): void
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM user_photos WHERE user_id = :u");
        $stmt->execute([':u' => $userId]);
        $count = (int)$stmt->fetchColumn();

        $dir = 'uploads/photos/' . $userId . '/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $finfo   = finfo_open(FILEINFO_MIME_TYPE);
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        $exts    = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'];

        foreach ($_FILES['photos']['tmp_name'] as $i => $tmp) {
            if ($count >= 6) break;
            if (!$tmp || $_FILES['photos']['error'][$i] !== UPLOAD_ERR_OK) continue;
            if ($_FILES['photos']['size'][$i] > 8 * 1024 * 1024) continue;
            $mime = finfo_file($finfo, $tmp);
            if (!in_array($mime, $allowed, true)) continue;
            $name = 'photo_' . $userId . '_' . time() . '_' . $i . '.' . $exts[$mime];
            $dest = $dir . $name;
            if (move_uploaded_file($tmp, $dest)) {
                $ins = $this->pdo->prepare("INSERT INTO user_photos (user_id, path, created_at) VALUES (:u,:p,NOW())");
                $ins->execute([':u' => $userId, ':p' => $dest]);
                $count++;
            }
        }
        finfo_close($finfo);
    }

    private function deletePhoto(int $userId): void
    {
        header('Content-Type: application/json');
        if (!$this->checkCsrf()) { echo json_encode(['ok'=>false,'error'=>'Erreur CSRF.']); exit(); }
        $photoId = (int)($_POST['photo_id'] ?? 0);
        if (!$photoId) { echo json_encode(['ok'=>false,'error'=>'ID invalide.']); exit(); }
        $stmt = $this->pdo->prepare("SELECT path FROM user_photos WHERE id=:id AND user_id=:u");
        $stmt->execute([':id'=>$photoId,':u'=>$userId]);
        $path = $stmt->fetchColumn();
        if (!$path) { echo json_encode(['ok'=>false,'error'=>'Photo introuvable.']); exit(); }
        if (is_string($path) && $path !== '' && file_exists($path)) unlink($path);
        $this->pdo->prepare("DELETE FROM user_photos WHERE id=:id AND user_id=:u")->execute([':id'=>$photoId,':u'=>$userId]);
        echo json_encode(['ok'=>true]); exit();
    }

    private function upsertProfile(int $userId, array $data, ?string $avatarPath): void
    {
        $stmt = $this->pdo->prepare("SELECT user_id FROM user_profiles WHERE user_id=:u");
        $stmt->execute([':u'=>$userId]);
        $exists = $stmt->fetchColumn();

        $fields = ['telephone','ville','site_web','bio','music_preferences','mood','artiste_favori','playlist_favorite'];
        if ($avatarPath !== null) { $data['avatar_path'] = $avatarPath; $fields[] = 'avatar_path'; }

        $params = [];
        foreach ($fields as $f) $params[":$f"] = $data[$f] ?? '';
        $params[':u'] = $userId;

        if ($exists) {
            $sets = implode(', ', array_map(fn($f)=>"$f=:$f", $fields));
            $this->pdo->prepare("UPDATE user_profiles SET $sets, updated_at=NOW() WHERE user_id=:u")->execute($params);
        } else {
            $cols = implode(',', $fields) . ',user_id';
            $phs  = implode(',', array_map(fn($f)=>":$f", $fields)) . ',:u';
            $this->pdo->prepare("INSERT INTO user_profiles ($cols) VALUES ($phs)")->execute($params);
        }
    }

    private function getUser(int $userId): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id=:u");
        $stmt->execute([':u'=>$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    private function getProfile(int $userId): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM user_profiles WHERE user_id=:u");
        $stmt->execute([':u'=>$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    private function getPhotos(int $userId): array
    {
        $stmt = $this->pdo->prepare("SELECT id,path FROM user_photos WHERE user_id=:u ORDER BY created_at ASC LIMIT 6");
        $stmt->execute([':u'=>$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function checkCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? '';
        return isset($_SESSION['csrf_token']) && is_string($token) && $token !== ''
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    private function redirectWithError(string $msg): void
    {
        $_SESSION['profile_error'] = $msg;
        header('Location: index.php?page=profile');
        exit();
    }
}
