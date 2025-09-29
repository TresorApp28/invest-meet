<?php
session_start();
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Nettoyer les données
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);

    // Validation des données
    $errors = [];

    if (empty($email) || empty($password)) {
        $errors[] = "L'email et le mot de passe sont obligatoires";
    }

    if (empty($errors)) {
        $database = new Database();
        $db = $database->getConnection();

        try {
            // Récupérer l'utilisateur avec toutes les informations
            $query = "SELECT u.*, 
                             p.id as porteur_id, i.id as investisseur_id,
                             a.niveau_acces as admin_level
                      FROM users u 
                      LEFT JOIN porteurs p ON u.id = p.user_id 
                      LEFT JOIN investisseurs i ON u.id = i.user_id
                      LEFT JOIN administrateurs a ON u.id = a.user_id
                      WHERE u.email = :email AND u.actif = 1";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();

            if ($stmt->rowCount() === 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                // Vérifier le mot de passe
                if (password_verify($password, $user['password'])) {
                    // Mettre à jour la session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_type'] = $user['type'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_nom'] = $user['nom'];
                    $_SESSION['user_prenom'] = $user['prenom'];
                    $_SESSION['login_time'] = time();
                    $_SESSION['login_ip'] = $_SERVER['REMOTE_ADDR'];
                    $_SESSION['login_ua'] = $_SERVER['HTTP_USER_AGENT'];

                    // Stocker des informations spécifiques selon le type
                    if ($user['type'] === 'porteur' && $user['porteur_id']) {
                        $_SESSION['porteur_id'] = $user['porteur_id'];
                    } elseif ($user['type'] === 'investisseur' && $user['investisseur_id']) {
                        $_SESSION['investisseur_id'] = $user['investisseur_id'];
                    } elseif ($user['type'] === 'admin') {
                        $_SESSION['admin_level'] = $user['admin_level'];
                        $_SESSION['admin_permissions'] = ['all']; // À adapter selon ta structure
                    }

                    // Cookie "Se souvenir de moi"
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        $expiry = time() + (30 * 24 * 60 * 60); // 30 jours
                        
                        setcookie('remember_me', $token, $expiry, '/');
                        // Stocker le token en base de données (à implémenter)
                    }

                    // Mettre à jour la dernière connexion
                    $update_query = "UPDATE users SET updated_at = NOW() WHERE id = :id";
                    $update_stmt = $db->prepare($update_query);
                    $update_stmt->bindParam(':id', $user['id']);
                    $update_stmt->execute();

                    // Rediriger vers la page appropriée
                    $redirect_url = '../../pages/index.php';
                    
                    switch ($user['type']) {
                        case 'porteur':
                            $redirect_url = '../../pages/porteur/dashboard.php';
                            break;
                        case 'investisseur':
                            $redirect_url = '../../pages/investisseur/dashboard.php';
                            break;
                        case 'admin':
                            $redirect_url = '../../pages/admin/dashboard.php';
                            break;
                    }

                    // Vérifier s'il y a une URL de redirection prévue
                    if (isset($_SESSION['redirect_url'])) {
                        $redirect_url = $_SESSION['redirect_url'];
                        unset($_SESSION['redirect_url']);
                    }

                    header('Location: ' . $redirect_url);
                    exit;

                } else {
                    $errors[] = "Email ou mot de passe incorrect";
                }
            } else {
                $errors[] = "Email ou mot de passe incorrect";
            }
        } catch (PDOException $e) {
            $errors[] = "Erreur lors de la connexion : " . $e->getMessage();
            error_log("Login error: " . $e->getMessage());
        }
    }

    // Si erreurs, rediriger vers la page de login
    if (!empty($errors)) {
        $_SESSION['login_errors'] = $errors;
        header('Location: ../../pages/auth/login.php?error=invalid&email=' . urlencode($email));
        exit;
    }
} else {
    // Si la méthode n'est pas POST, rediriger
    header('Location: ../../pages/auth/login.php');
    exit;
}
?>