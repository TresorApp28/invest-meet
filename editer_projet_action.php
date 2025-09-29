<?php
session_start();
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['projet_id'])) {
    header('Location: ../../pages/porteur/mes_projets.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

$projet_id = $_POST['projet_id'];
$porteur_id = $_SESSION['porteur_id'];

// Vérifier que le projet appartient au porteur
$query_check = "SELECT id, statut, image_principale, documents FROM projets WHERE id = :projet_id AND porteur_id = :porteur_id";
$stmt_check = $db->prepare($query_check);
$stmt_check->bindParam(':projet_id', $projet_id);
$stmt_check->bindParam(':porteur_id', $porteur_id);
$stmt_check->execute();

$projet_actuel = $stmt_check->fetch(PDO::FETCH_ASSOC);

if (!$projet_actuel) {
    $_SESSION['flash_message'] = "Projet non trouvé ou accès refusé.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ../../pages/porteur/mes_projets.php');
    exit;
}

// Nettoyer les données
$titre = trim($_POST['titre']);
$description_courte = trim($_POST['description_courte']);
$description_longue = trim($_POST['description_longue']);
$categorie_id = $_POST['categorie_id'];
$montant_recherche = $_POST['montant_recherche'];
$ville = trim($_POST['ville']);
$pays = trim($_POST['pays']);
$duree_projet_mois = $_POST['duree_projet_mois'];
$stade_projet = $_POST['stade_projet'];
$business_plan = trim($_POST['business_plan']);
$marche_cible = trim($_POST['marche_cible']);
$avantage_competitif = trim($_POST['avantage_competitif']);
$equipe_description = trim($_POST['equipe_description']);

// Déterminer le nouveau statut
$nouveau_statut = $projet_actuel['statut'];
if (isset($_POST['publier']) && $projet_actuel['statut'] === 'brouillon') {
    $nouveau_statut = 'en_attente';
}

// Validation
$errors = [];

if (empty($titre)) $errors[] = "Le titre est obligatoire";
if (empty($description_courte)) $errors[] = "La description courte est obligatoire";
if (empty($description_longue)) $errors[] = "La description détaillée est obligatoire";
if (empty($categorie_id)) $errors[] = "La catégorie est obligatoire";
if (empty($montant_recherche) || $montant_recherche < 1000) $errors[] = "Le montant recherché doit être d'au moins 1 000 €";
if (strlen($description_courte) > 300) $errors[] = "La description courte ne doit pas dépasser 300 caractères";

if (empty($errors)) {
    try {
        $db->beginTransaction();

        // Gérer l'image principale
        $image_principale = $projet_actuel['image_principale'];
        
        // Supprimer l'image si demandé
        if (isset($_POST['supprimer_image']) && $_POST['supprimer_image'] == '1' && $image_principale) {
            $file_path = '../../uploads/images/projects/' . $image_principale;
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            $image_principale = null;
        }
        
        // Upload nouvelle image
        if (isset($_FILES['image_principale']) && $_FILES['image_principale']['error'] === 0) {
            // Supprimer l'ancienne image si elle existe
            if ($image_principale) {
                $old_file_path = '../../uploads/images/projects/' . $image_principale;
                if (file_exists($old_file_path)) {
                    unlink($old_file_path);
                }
            }
            
            $upload_result = handleImageUpload($_FILES['image_principale'], 'projects');
            if ($upload_result['success']) {
                $image_principale = $upload_result['filename'];
            } else {
                $errors[] = $upload_result['error'];
            }
        }

        // Gérer les documents
        $documents = [];
        if (!empty($projet_actuel['documents'])) {
            $documents = json_decode($projet_actuel['documents'], true);
        }
        
        // Supprimer les documents demandés
        if (isset($_POST['supprimer_documents']) && is_array($_POST['supprimer_documents'])) {
            foreach ($_POST['supprimer_documents'] as $doc_to_delete) {
                $file_path = '../../uploads/documents/projets/' . $doc_to_delete;
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
                $documents = array_diff($documents, [$doc_to_delete]);
            }
            $documents = array_values($documents); // Réindexer
        }
        
        // Ajouter nouveaux documents
        if (isset($_FILES['documents']) && !empty($_FILES['documents']['name'][0])) {
            foreach ($_FILES['documents']['name'] as $key => $name) {
                if ($_FILES['documents']['error'][$key] === 0) {
                    $file = [
                        'name' => $name,
                        'type' => $_FILES['documents']['type'][$key],
                        'tmp_name' => $_FILES['documents']['tmp_name'][$key],
                        'error' => $_FILES['documents']['error'][$key],
                        'size' => $_FILES['documents']['size'][$key]
                    ];
                    
                    $upload_result = handleDocumentUpload($file, 'documents/projets');
                    if ($upload_result['success']) {
                        $documents[] = $upload_result['filename'];
                    } else {
                        $errors[] = $upload_result['error'];
                    }
                }
            }
        }
        
        $documents_json = !empty($documents) ? json_encode($documents) : null;

        if (empty($errors)) {
            // Mettre à jour le projet
            $query = "UPDATE projets SET 
                      titre = :titre,
                      description_courte = :description_courte,
                      description_longue = :description_longue,
                      categorie_id = :categorie_id,
                      montant_recherche = :montant_recherche,
                      image_principale = :image_principale,
                      ville = :ville,
                      pays = :pays,
                      duree_projet_mois = :duree_projet_mois,
                      stade_projet = :stade_projet,
                      business_plan = :business_plan,
                      marche_cible = :marche_cible,
                      avantage_competitif = :avantage_competitif,
                      equipe_description = :equipe_description,
                      documents = :documents,
                      statut = :statut,
                      date_publication = CASE WHEN :statut = 'en_attente' AND date_publication IS NULL THEN NOW() ELSE date_publication END,
                      updated_at = NOW()
                      WHERE id = :projet_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':titre', $titre);
            $stmt->bindParam(':description_courte', $description_courte);
            $stmt->bindParam(':description_longue', $description_longue);
            $stmt->bindParam(':categorie_id', $categorie_id);
            $stmt->bindParam(':montant_recherche', $montant_recherche);
            $stmt->bindParam(':image_principale', $image_principale);
            $stmt->bindParam(':ville', $ville);
            $stmt->bindParam(':pays', $pays);
            $stmt->bindParam(':duree_projet_mois', $duree_projet_mois);
            $stmt->bindParam(':stade_projet', $stade_projet);
            $stmt->bindParam(':business_plan', $business_plan);
            $stmt->bindParam(':marche_cible', $marche_cible);
            $stmt->bindParam(':avantage_competitif', $avantage_competitif);
            $stmt->bindParam(':equipe_description', $equipe_description);
            $stmt->bindParam(':documents', $documents_json);
            $stmt->bindParam(':statut', $nouveau_statut);
            $stmt->bindParam(':projet_id', $projet_id);
            
            if ($stmt->execute()) {
                $db->commit();
                
                // Message de succès
                if ($nouveau_statut === 'en_attente' && $projet_actuel['statut'] === 'brouillon') {
                    $_SESSION['flash_message'] = "Projet modifié et soumis avec succès ! Il sera examiné par notre équipe.";
                } else {
                    $_SESSION['flash_message'] = "Projet modifié avec succès !";
                }
                $_SESSION['flash_type'] = 'success';
                
                header('Location: ../../pages/porteur/mes_projets.php');
                exit;
                
            } else {
                throw new Exception("Erreur lors de la mise à jour du projet");
            }
        }
        
    } catch (Exception $e) {
        $db->rollBack();
        $errors[] = "Erreur lors de la modification du projet : " . $e->getMessage();
        error_log("Project edit error: " . $e->getMessage());
    }
}

// Si erreurs, sauvegarder et rediriger
if (!empty($errors)) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header('Location: ../../pages/porteur/editer_projet.php?id=' . $projet_id);
    exit;
}

// Fonctions d'upload (déjà définies dans publier_projet_action.php)
function handleImageUpload($file, $folder) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 5 * 1024 * 1024;
    
    if (!in_array($file['type'], $allowed_types)) {
        return ['success' => false, 'error' => 'Type de fichier non autorisé'];
    }
    
    if ($file['size'] > $max_size) {
        return ['success' => false, 'error' => 'Fichier trop volumineux (max 5MB)'];
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $extension;
    $upload_path = '../../uploads/images/' . $folder . '/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        return ['success' => true, 'filename' => $filename];
    } else {
        return ['success' => false, 'error' => 'Erreur lors du téléchargement'];
    }
}

function handleDocumentUpload($file, $folder) {
    $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain'];
    $max_size = 10 * 1024 * 1024;
    
    if (!in_array($file['type'], $allowed_types)) {
        return ['success' => false, 'error' => 'Type de document non autorisé'];
    }
    
    if ($file['size'] > $max_size) {
        return ['success' => false, 'error' => 'Document trop volumineux (max 10MB)'];
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9-_\.]/', '_', $file['name']);
    $upload_path = '../../uploads/' . $folder . '/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        return ['success' => true, 'filename' => $filename];
    } else {
        return ['success' => false, 'error' => 'Erreur lors du téléchargement du document'];
    }
}
?>