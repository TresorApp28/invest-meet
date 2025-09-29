<?php
session_start();
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    // Récupérer l'ID du porteur
    $porteur_id = $_SESSION['porteur_id'];
    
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
    
    // Déterminer le statut
    $statut = isset($_POST['publier']) ? 'en_attente' : 'brouillon';
    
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
            // Générer un slug unique
            $slug = generateSlug($titre);
            $base_slug = $slug;
            $counter = 1;
            
            // Vérifier l'unicité du slug
            $query = "SELECT id FROM projets WHERE slug = :slug";
            $stmt = $db->prepare($query);
            
            do {
                $stmt->bindParam(':slug', $slug);
                $stmt->execute();
                if ($stmt->rowCount() > 0) {
                    $slug = $base_slug . '-' . $counter;
                    $counter++;
                }
            } while ($stmt->rowCount() > 0);
            
            // Gérer l'upload de l'image principale
            $image_principale = null;
            if (isset($_FILES['image_principale']) && $_FILES['image_principale']['error'] === 0) {
                $upload_result = handleImageUpload($_FILES['image_principale'], 'projects');
                if ($upload_result['success']) {
                    $image_principale = $upload_result['filename'];
                } else {
                    $errors[] = $upload_result['error'];
                }
            }
            
            // Gérer l'upload des documents
            $documents = [];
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
            
            if (empty($errors)) {
                $db->beginTransaction();
                
                // Insérer le projet
                $query = "INSERT INTO projets (
                    porteur_id, titre, slug, description_courte, description_longue,
                    montant_recherche, categorie_id, image_principale, ville, pays,
                    duree_projet_mois, stade_projet, business_plan, marche_cible,
                    avantage_competitif, equipe_description, statut, date_publication
                ) VALUES (
                    :porteur_id, :titre, :slug, :description_courte, :description_longue,
                    :montant_recherche, :categorie_id, :image_principale, :ville, :pays,
                    :duree_projet_mois, :stade_projet, :business_plan, :marche_cible,
                    :avantage_competitif, :equipe_description, :statut, 
                    CASE WHEN :statut = 'en_attente' THEN NOW() ELSE NULL END
                )";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':porteur_id', $porteur_id);
                $stmt->bindParam(':titre', $titre);
                $stmt->bindParam(':slug', $slug);
                $stmt->bindParam(':description_courte', $description_courte);
                $stmt->bindParam(':description_longue', $description_longue);
                $stmt->bindParam(':montant_recherche', $montant_recherche);
                $stmt->bindParam(':categorie_id', $categorie_id);
                $stmt->bindParam(':image_principale', $image_principale);
                $stmt->bindParam(':ville', $ville);
                $stmt->bindParam(':pays', $pays);
                $stmt->bindParam(':duree_projet_mois', $duree_projet_mois);
                $stmt->bindParam(':stade_projet', $stade_projet);
                $stmt->bindParam(':business_plan', $business_plan);
                $stmt->bindParam(':marche_cible', $marche_cible);
                $stmt->bindParam(':avantage_competitif', $avantage_competitif);
                $stmt->bindParam(':equipe_description', $equipe_description);
                $stmt->bindParam(':statut', $statut);
                
                if ($stmt->execute()) {
                    $projet_id = $db->lastInsertId();
                    
                    // Sauvegarder les documents en JSON
                    if (!empty($documents)) {
                        $documents_json = json_encode($documents);
                        $update_query = "UPDATE projets SET documents = :documents WHERE id = :id";
                        $update_stmt = $db->prepare($update_query);
                        $update_stmt->bindParam(':documents', $documents_json);
                        $update_stmt->bindParam(':id', $projet_id);
                        $update_stmt->execute();
                    }
                    
                    $db->commit();
                    
                    // Message de succès
                    if ($statut === 'en_attente') {
                        $_SESSION['flash_message'] = "Projet soumis avec succès ! Il sera examiné par notre équipe.";
                        $_SESSION['flash_type'] = 'success';
                    } else {
                        $_SESSION['flash_message'] = "Projet sauvegardé en brouillon.";
                        $_SESSION['flash_type'] = 'info';
                    }
                    
                    header('Location: ../../pages/porteur/mes_projets.php');
                    exit;
                    
                } else {
                    throw new Exception("Erreur lors de l'insertion du projet");
                }
            }
            
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = "Erreur lors de la création du projet : " . $e->getMessage();
            error_log("Project creation error: " . $e->getMessage());
        }
    }
    
    // Si erreurs, sauvegarder et rediriger
    if (!empty($errors)) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_data'] = $_POST;
        header('Location: ../../pages/porteur/publier_projet.php');
        exit;
    }
} else {
    header('Location: ../../pages/porteur/publier_projet.php');
    exit;
}

// Fonction pour gérer l'upload d'image
function handleImageUpload($file, $folder) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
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

// Fonction pour gérer l'upload de documents
function handleDocumentUpload($file, $folder) {
    $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain'];
    $max_size = 10 * 1024 * 1024; // 10MB
    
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