<?php
session_start();
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $user_id = $_SESSION['user_id'];
    
    // Nettoyer les données
    $prenom = trim($_POST['prenom']);
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $bio = trim($_POST['bio']);
    $site_web = trim($_POST['site_web']);
    $linkedin = trim($_POST['linkedin']);
    
    // Validation
    $errors = [];
    
    if (empty($prenom) || empty($nom) || empty($email)) {
        $errors[] = "Les champs obligatoires doivent être remplis";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse email n'est pas valide";
    }
    
    // Vérifier si l'email existe déjà (sauf pour l'utilisateur actuel)
    $query_check = "SELECT id FROM users WHERE email = :email AND id != :user_id";
    $stmt_check = $db->prepare($query_check);
    $stmt_check->bindParam(':email', $email);
    $stmt_check->bindParam(':user_id', $user_id);
    $stmt_check->execute();
    
    if ($stmt_check->rowCount() > 0) {
        $errors[] = "Cette adresse email est déjà utilisée";
    }
    
    if (empty($errors)) {
        try {
            // Mettre à jour la table users
            $query = "UPDATE users SET 
                      prenom = :prenom, 
                      nom = :nom, 
                      email = :email, 
                      telephone = :telephone,
                      bio = :bio,
                      site_web = :site_web,
                      linkedin = :linkedin,
                      updated_at = NOW()
                      WHERE id = :user_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':prenom', $prenom);
            $stmt->bindParam(':nom', $nom);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':telephone', $telephone);
            $stmt->bindParam(':bio', $bio);
            $stmt->bindParam(':site_web', $site_web);
            $stmt->bindParam(':linkedin', $linkedin);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute()) {
                // Mettre à jour la session
                $_SESSION['user_prenom'] = $prenom;
                $_SESSION['user_nom'] = $nom;
                $_SESSION['user_email'] = $email;
                
                $_SESSION['flash_message'] = "Profil mis à jour avec succès !";
                $_SESSION['flash_type'] = 'success';
            } else {
                throw new Exception("Erreur lors de la mise à jour du profil");
            }
            
        } catch (Exception $e) {
            $errors[] = "Erreur lors de la mise à jour : " . $e->getMessage();
            error_log("Profile update error: " . $e->getMessage());
        }
    }
    
    // Si erreurs, sauvegarder et rediriger
    if (!empty($errors)) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_data'] = $_POST;
    }
    
    header('Location: ../../pages/porteur/profil.php');
    exit;
} else {
    header('Location: ../../pages/porteur/profil.php');
    exit;
}
?>