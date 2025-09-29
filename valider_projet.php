<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin_check.php';

if (!isset($_GET['id']) || !isset($_GET['action'])) {
    header('Location: ../../pages/admin/projets.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

$projet_id = $_GET['id'];
$action = $_GET['action'];
$admin_id = $_SESSION['user_id'];

// Vérifier que le projet existe
$query = "SELECT p.*, pt.user_id as porteur_user_id, u.prenom, u.nom, u.email 
          FROM projets p 
          JOIN porteurs pt ON p.porteur_id = pt.id 
          JOIN users u ON pt.user_id = u.id 
          WHERE p.id = :projet_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':projet_id', $projet_id);
$stmt->execute();

$projet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$projet) {
    $_SESSION['flash_message'] = "Projet non trouvé.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ../../pages/admin/projets.php');
    exit;
}

try {
    $db->beginTransaction();

    $nouveau_statut = '';
    $message_succes = '';
    $message_notification = '';

    switch ($action) {
        case 'valider':
            $nouveau_statut = 'publié';
            $message_succes = "Projet validé et publié avec succès !";
            $message_notification = "Félicitations ! Votre projet \"{$projet['titre']}\" a été validé et est maintenant visible par les investisseurs.";
            break;

        case 'rejeter':
            $nouveau_statut = 'rejete';
            $message_succes = "Projet rejeté avec succès.";
            $message_notification = "Votre projet \"{$projet['titre']}\" n'a pas été retenu. Vous pouvez le modifier et le soumettre à nouveau.";
            break;

        case 'desactiver':
            $nouveau_statut = 'brouillon';
            $message_succes = "Projet désactivé avec succès.";
            $message_notification = "Votre projet \"{$projet['titre']}\" a été désactivé et n'est plus visible par les investisseurs.";
            break;

        default:
            throw new Exception("Action non reconnue");
    }

    // Mettre à jour le statut du projet
    $query_update = "UPDATE projets SET 
                    statut = :statut, 
                    validateur_id = :validateur_id,
                    date_validation = NOW(),
                    updated_at = NOW()
                    WHERE id = :projet_id";
    
    $stmt_update = $db->prepare($query_update);
    $stmt_update->bindParam(':statut', $nouveau_statut);
    $stmt_update->bindParam(':validateur_id', $admin_id);
    $stmt_update->bindParam(':projet_id', $projet_id);
    $stmt_update->execute();

    // Créer une notification pour le porteur
    $query_notif = "INSERT INTO notifications (user_id, type, titre, message, lien) 
                    VALUES (:user_id, 'projet', 'Statut de votre projet', :message, 
                            '../porteur/voir_projet.php?id={$projet_id}')";
    $stmt_notif = $db->prepare($query_notif);
    $stmt_notif->bindParam(':user_id', $projet['porteur_user_id']);
    $stmt_notif->bindParam(':message', $message_notification);
    $stmt_notif->execute();

    $db->commit();

    $_SESSION['flash_message'] = $message_succes;
    $_SESSION['flash_type'] = 'success';

} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['flash_message'] = "Erreur lors de la validation : " . $e->getMessage();
    $_SESSION['flash_type'] = 'error';
    error_log("Project validation error: " . $e->getMessage());
}

header('Location: ../../pages/admin/projets.php');
exit;
?>