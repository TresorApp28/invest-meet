<?php
session_start();
require_once '../../config/database.php';

if (!isset($_GET['projet_id'])) {
    header('Location: ../../pages/investisseur/projets.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

$projet_id = $_GET['projet_id'];
$investisseur_id = $_SESSION['investisseur_id'];
$investisseur_user_id = $_SESSION['user_id'];

// Vérifier si le projet existe et récupérer le porteur
$query = "SELECT p.id, p.titre, pt.user_id as porteur_user_id, u.prenom, u.nom 
          FROM projets p 
          JOIN porteurs pt ON p.porteur_id = pt.id 
          JOIN users u ON pt.user_id = u.id 
          WHERE p.id = :projet_id AND p.statut = 'publié'";
$stmt = $db->prepare($query);
$stmt->bindParam(':projet_id', $projet_id);
$stmt->execute();

$projet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$projet) {
    $_SESSION['flash_message'] = "Projet non trouvé.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ../../pages/investisseur/projets.php');
    exit;
}

// Vérifier si déjà contacté
$query_check = "SELECT id FROM contacts_projets WHERE projet_id = :projet_id AND investisseur_id = :investisseur_id";
$stmt_check = $db->prepare($query_check);
$stmt_check->bindParam(':projet_id', $projet_id);
$stmt_check->bindParam(':investisseur_id', $investisseur_id);
$stmt_check->execute();

if ($stmt_check->rowCount() > 0) {
    $_SESSION['flash_message'] = "Vous avez déjà contacté ce porteur.";
    $_SESSION['flash_type'] = 'info';
    header('Location: ../../pages/investisseur/projet_detail.php?id=' . $projet_id);
    exit;
}

try {
    $db->beginTransaction();
    
    // Créer le contact
    $query_contact = "INSERT INTO contacts_projets (investisseur_id, projet_id, statut) 
                      VALUES (:investisseur_id, :projet_id, 'en_attente')";
    $stmt_contact = $db->prepare($query_contact);
    $stmt_contact->bindParam(':investisseur_id', $investisseur_id);
    $stmt_contact->bindParam(':projet_id', $projet_id);
    $stmt_contact->execute();
    
    // Envoyer un message automatique
    $sujet = "Intérêt pour votre projet : " . $projet['titre'];
    $contenu = "Bonjour " . $projet['prenom'] . ",\n\n" .
               "Je suis intéressé(e) par votre projet \"" . $projet['titre'] . "\" et je souhaiterais en discuter avec vous.\n\n" .
               "Pourriez-vous me recontacter afin que nous puissions échanger davantage ?\n\n" .
               "Cordialement,\n" .
               $_SESSION['user_prenom'] . " " . $_SESSION['user_nom'];
    
    $query_message = "INSERT INTO messages (expediteur_id, destinataire_id, projet_id, sujet, contenu) 
                      VALUES (:expediteur_id, :destinataire_id, :projet_id, :sujet, :contenu)";
    $stmt_message = $db->prepare($query_message);
    $stmt_message->bindParam(':expediteur_id', $investisseur_user_id);
    $stmt_message->bindParam(':destinataire_id', $projet['porteur_user_id']);
    $stmt_message->bindParam(':projet_id', $projet_id);
    $stmt_message->bindParam(':sujet', $sujet);
    $stmt_message->bindParam(':contenu', $contenu);
    $stmt_message->execute();
    
    // Créer une notification pour le porteur
    $query_notif = "INSERT INTO notifications (user_id, type, titre, message, lien) 
                    VALUES (:user_id, 'projet', 'Nouvel intérêt pour votre projet', 
                            'Un investisseur est intéressé par votre projet \"{$projet['titre']}\"', 
                            '../porteur/voir_projet.php?id={$projet_id}')";
    $stmt_notif = $db->prepare($query_notif);
    $stmt_notif->bindParam(':user_id', $projet['porteur_user_id']);
    $stmt_notif->execute();
    
    $db->commit();
    
    $_SESSION['flash_message'] = "Votre intérêt a été signalé au porteur ! Il vous contactera bientôt.";
    $_SESSION['flash_type'] = 'success';
    
} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['flash_message'] = "Erreur lors de l'envoi du message : " . $e->getMessage();
    $_SESSION['flash_type'] = 'error';
    error_log("Contact error: " . $e->getMessage());
}

header('Location: ../../pages/investisseur/projet_detail.php?id=' . $projet_id);
exit;
?>