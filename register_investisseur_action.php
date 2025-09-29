<?php
session_start();
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Nettoyer les données
    $prenom = trim($_POST['prenom']);
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $type_investisseur = trim($_POST['type_investisseur']);
    $montant_min = !empty($_POST['montant_min']) ? (float)$_POST['montant_min'] : null;
    $montant_max = !empty($_POST['montant_max']) ? (float)$_POST['montant_max'] : null;
    $secteurs = isset($_POST['secteurs']) ? $_POST['secteurs'] : [];
    $experience = trim($_POST['experience']);

    // Validation des données
    $errors = [];

    // Vérifier que tous les champs requis sont remplis
    if (empty($prenom) || empty($nom) || empty($email) || empty($password) || empty($type_investisseur)) {
        $errors[] = "Tous les champs obligatoires doivent être remplis";
    }

    // Vérifier la validité de l'email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse email n'est pas valide";
    }

    // Vérifier la longueur du mot de passe
    if (strlen($password) < 6) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caractères";
    }

    // Vérifier la confirmation du mot de passe
    if ($password !== $confirm_password) {
        $errors[] = "Les mots de passe ne correspondent pas";
    }

    // Vérifier les montants
    if ($montant_min && $montant_max && $montant_min > $montant_max) {
        $errors[] = "Le montant minimum ne peut pas être supérieur au montant maximum";
    }

    // Préparer les secteurs en JSON
    $secteurs_json = !empty($secteurs) ? json_encode($secteurs) : null;

    // Si pas d'erreurs, procéder à l'inscription
    if (empty($errors)) {
        $database = new Database();
        $db = $database->getConnection();

        try {
            // Vérifier si l'email existe déjà
            $query = "SELECT id FROM users WHERE email = :email";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $errors[] = "Cette adresse email est déjà utilisée";
            } else {
                // Commencer la transaction
                $db->beginTransaction();

                // Hasher le mot de passe
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Insérer dans la table users
                $query = "INSERT INTO users (email, password, type, nom, prenom, telephone, created_at) 
                         VALUES (:email, :password, 'investisseur', :nom, :prenom, :telephone, NOW())";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':password', $hashed_password);
                $stmt->bindParam(':nom', $nom);
                $stmt->bindParam(':prenom', $prenom);
                $stmt->bindParam(':telephone', $telephone);
                $stmt->execute();

                $user_id = $db->lastInsertId();

                // Insérer dans la table investisseurs
                $query = "INSERT INTO investisseurs (user_id, type_investisseur, montant_min_investissement, 
                         montant_max_investissement, secteurs_interet, experience_investissement) 
                         VALUES (:user_id, :type, :montant_min, :montant_max, :secteurs, :experience)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':type', $type_investisseur);
                $stmt->bindParam(':montant_min', $montant_min);
                $stmt->bindParam(':montant_max', $montant_max);
                $stmt->bindParam(':secteurs', $secteurs_json);
                $stmt->bindParam(':experience', $experience);
                $stmt->execute();

                // Valider la transaction
                $db->commit();

                // Rediriger vers la page de connexion avec un message de succès
                $_SESSION['flash_message'] = "Compte investisseur créé avec succès !";
                $_SESSION['flash_type'] = 'success';
                header('Location: ../../pages/auth/login.php?success=registered&email=' . urlencode($email));
                exit;

            }
        } catch (PDOException $e) {
            // Annuler la transaction en cas d'erreur
            $db->rollBack();
            $errors[] = "Erreur lors de la création du compte : " . $e->getMessage();
            error_log("Investor registration error: " . $e->getMessage());
        }
    }

    // Si erreurs, les stocker en session et rediriger
    if (!empty($errors)) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_data'] = $_POST;
        header('Location: ../../pages/auth/register_investisseur.php');
        exit;
    }
} else {
    // Si la méthode n'est pas POST, rediriger
    header('Location: ../../pages/auth/register_investisseur.php');
    exit;
}
?>