<?php
require_once '../../includes/auth_check.php';
requireUserType('investisseur', '../../pages/index.php');

if (!isset($_GET['id'])) {
    header('Location: projets.php');
    exit;
}

include '../../config/database.php';

$projet_id = $_GET['id'];
$investisseur_id = $_SESSION['investisseur_id'];

// Récupérer les détails du projet
$query = "SELECT p.*, u.prenom, u.nom, u.email, u.telephone, u.bio as porteur_bio,
                 c.nom as categorie_nom, pt.nom_entreprise, pt.experience,
                 COUNT(f.id) as total_favoris,
                 EXISTS(SELECT 1 FROM favoris f2 WHERE f2.projet_id = p.id AND f2.investisseur_id = :investisseur_id) as est_favori,
                 EXISTS(SELECT 1 FROM contacts_projets cp WHERE cp.projet_id = p.id AND cp.investisseur_id = :investisseur_id2) as deja_contacte
          FROM projets p 
          JOIN porteurs pt ON p.porteur_id = pt.id 
          JOIN users u ON pt.user_id = u.id 
          LEFT JOIN categories c ON p.categorie_id = c.id 
          LEFT JOIN favoris f ON p.id = f.projet_id 
          WHERE p.id = :projet_id AND p.statut = 'publié'
          GROUP BY p.id";

$stmt = $db->prepare($query);
$stmt->bindParam(':projet_id', $projet_id);
$stmt->bindParam(':investisseur_id', $investisseur_id);
$stmt->bindParam(':investisseur_id2', $investisseur_id);
$stmt->execute();

$projet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$projet) {
    header('Location: projets.php');
    exit;
}

// Enregistrer la vue
$query_vue = "INSERT INTO vues_projets (projet_id, investisseur_id) VALUES (:projet_id, :investisseur_id)";
$stmt_vue = $db->prepare($query_vue);
$stmt_vue->bindParam(':projet_id', $projet_id);
$stmt_vue->bindParam(':investisseur_id', $investisseur_id);
$stmt_vue->execute();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invest Meet - Plateforme de mise en relation</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <header class="login-header">
        <div class="logo-container">
            <img src="../../assets/images/logos/meet.jpg" alt="Invest Meet" class="logo-img">
            <h1 class="logo-text">INVEST MEET</h1>
        </div>
    </header>

<div class="dashboard-container">
    <?php include '../../includes/investisseur_sidebar.php'; ?>
    
    <main class="dashboard-main">
        <!-- En-tête du projet -->
        <div class="project-detail-header">
            <div class="project-title-section">
                <h1><?php echo htmlspecialchars($projet['titre']); ?></h1>
                <div class="project-meta-large">
                    <span class="category-badge"><?php echo htmlspecialchars($projet['categorie_nom']); ?></span>
                    <span class="amount-badge">💰 <?php echo number_format($projet['montant_recherche'], 0, ',', ' '); ?> € recherchés</span>
                    <span class="favorites-badge">⭐ <?php echo $projet['total_favoris']; ?> favoris</span>
                </div>
            </div>
            
            <div class="project-actions-header">
                <a href="../../actions/investisseur/ajouter_favori.php?projet_id=<?php echo $projet['id']; ?>&return=detail" 
                   class="btn <?php echo $projet['est_favori'] ? 'btn-primary' : 'btn-outline'; ?>">
                   <?php echo $projet['est_favori'] ? '★ Retirer des favoris' : '☆ Ajouter aux favoris'; ?>
                </a>
                
                <?php if (!$projet['deja_contacte']): ?>
                    <a href="../../actions/investisseur/contacter_porteur.php?projet_id=<?php echo $projet['id']; ?>" 
                       class="btn btn-primary">🤝 Contacter le porteur</a>
                <?php else: ?>
                    <span class="btn btn-success">✅ Déjà contacté</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="project-detail-content">
            <!-- Colonne principale -->
            <div class="project-main-content">
                <?php if ($projet['image_principale']): ?>
                    <div class="project-hero-image">
                        <img src="../../uploads/images/projects/<?php echo $projet['image_principale']; ?>" 
                             alt="<?php echo htmlspecialchars($projet['titre']); ?>">
                    </div>
                <?php endif; ?>

                <!-- Description -->
                <section class="project-section">
                    <h2>📋 Description du projet</h2>
                    <div class="section-content">
                        <p class="project-description-short"><?php echo htmlspecialchars($projet['description_courte']); ?></p>
                        <div class="project-description-long">
                            <?php echo nl2br(htmlspecialchars($projet['description_longue'])); ?>
                        </div>
                    </div>
                </section>

                <!-- Business Plan -->
                <?php if (!empty($projet['business_plan'])): ?>
                <section class="project-section">
                    <h2>📊 Business Plan</h2>
                    <div class="section-content">
                        <?php echo nl2br(htmlspecialchars($projet['business_plan'])); ?>
                    </div>
                </section>
                <?php endif; ?>

                <!-- Marché cible -->
                <?php if (!empty($projet['marche_cible'])): ?>
                <section class="project-section">
                    <h2>🎯 Marché cible</h2>
                    <div class="section-content">
                        <?php echo nl2br(htmlspecialchars($projet['marche_cible'])); ?>
                    </div>
                </section>
                <?php endif; ?>

                <!-- Avantage compétitif -->
                <?php if (!empty($projet['avantage_competitif'])): ?>
                <section class="project-section">
                    <h2>⚡ Avantage compétitif</h2>
                    <div class="section-content">
                        <?php echo nl2br(htmlspecialchars($projet['avantage_competitif'])); ?>
                    </div>
                </section>
                <?php endif; ?>

                <!-- Équipe -->
                <?php if (!empty($projet['equipe_description'])): ?>
                <section class="project-section">
                    <h2>👥 L'équipe</h2>
                    <div class="section-content">
                        <?php echo nl2br(htmlspecialchars($projet['equipe_description'])); ?>
                    </div>
                </section>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="project-sidebar">
                <!-- Porteur -->
                <div class="sidebar-card">
                    <h3>👤 Porteur du projet</h3>
                    <div class="porteur-info">
                        <h4><?php echo htmlspecialchars($projet['prenom'] . ' ' . $projet['nom']); ?></h4>
                        <?php if ($projet['nom_entreprise']): ?>
                            <p class="entreprise">🏢 <?php echo htmlspecialchars($projet['nom_entreprise']); ?></p>
                        <?php endif; ?>
                        <?php if ($projet['porteur_bio']): ?>
                            <p class="bio"><?php echo htmlspecialchars($projet['porteur_bio']); ?></p>
                        <?php endif; ?>
                        <?php if ($projet['experience']): ?>
                            <div class="experience">
                                <strong>Expérience :</strong>
                                <p><?php echo htmlspecialchars($projet['experience']); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Détails -->
                <div class="sidebar-card">
                    <h3>📊 Détails du projet</h3>
                    <div class="project-details">
                        <div class="detail-item">
                            <strong>Stade :</strong>
                            <span><?php echo getStadeLabel($projet['stade_projet']); ?></span>
                        </div>
                        <?php if ($projet['duree_projet_mois']): ?>
                        <div class="detail-item">
                            <strong>Durée :</strong>
                            <span><?php echo $projet['duree_projet_mois']; ?> mois</span>
                        </div>
                        <?php endif; ?>
                        <?php if ($projet['ville']): ?>
                        <div class="detail-item">
                            <strong>Localisation :</strong>
                            <span><?php echo htmlspecialchars($projet['ville']); ?>, <?php echo htmlspecialchars($projet['pays']); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="detail-item">
                            <strong>Publié le :</strong>
                            <span><?php echo formatDate($projet['date_publication']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="sidebar-card">
                    <h3>🤝 Intéressé ?</h3>
                    <div class="action-buttons">
                        <?php if (!$projet['deja_contacte']): ?>
                            <a href="../../actions/investisseur/contacter_porteur.php?projet_id=<?php echo $projet['id']; ?>" 
                               class="btn btn-primary btn-full">Contacter le porteur</a>
                        <?php else: ?>
                            <span class="btn btn-success btn-full">✅ Déjà contacté</span>
                        <?php endif; ?>
                        
                        <a href="../../actions/investisseur/ajouter_favori.php?projet_id=<?php echo $projet['id']; ?>&return=detail" 
                           class="btn <?php echo $projet['est_favori'] ? 'btn-primary' : 'btn-outline'; ?> btn-full">
                           <?php echo $projet['est_favori'] ? '★ Retirer des favoris' : '☆ Ajouter aux favoris'; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>