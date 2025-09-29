<?php
require_once '../../includes/auth_check.php';
requireUserType('porteur', '../../pages/index.php');

if (!isset($_GET['id'])) {
    header('Location: mes_projets.php');
    exit;
}

include '../../config/database.php';
$projet_id = $_GET['id'];
$porteur_id = $_SESSION['porteur_id'];

// Récupérer le projet
$query = "SELECT p.*, c.nom as categorie_nom,
                 COUNT(f.id) as total_favoris,
                 COUNT(cp.id) as total_contacts,
                 COUNT(vp.id) as total_vues
          FROM projets p 
          LEFT JOIN categories c ON p.categorie_id = c.id 
          LEFT JOIN favoris f ON p.id = f.projet_id 
          LEFT JOIN contacts_projets cp ON p.id = cp.projet_id 
          LEFT JOIN vues_projets vp ON p.id = vp.projet_id 
          WHERE p.id = :projet_id AND p.porteur_id = :porteur_id 
          GROUP BY p.id";

$stmt = $db->prepare($query);
$stmt->bindParam(':projet_id', $projet_id);
$stmt->bindParam(':porteur_id', $porteur_id);
$stmt->execute();

$projet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$projet) {
    header('Location: mes_projets.php');
    exit;
}

// Récupérer les investisseurs intéressés
$query_contacts = "SELECT u.prenom, u.nom, u.email, cp.created_at, cp.statut 
                   FROM contacts_projets cp 
                   JOIN investisseurs i ON cp.investisseur_id = i.id 
                   JOIN users u ON i.user_id = u.id 
                   WHERE cp.projet_id = :projet_id 
                   ORDER BY cp.created_at DESC";
$stmt_contacts = $db->prepare($query_contacts);
$stmt_contacts->bindParam(':projet_id', $projet_id);
$stmt_contacts->execute();
$contacts = $stmt_contacts->fetchAll(PDO::FETCH_ASSOC);
?>

<?php
// Vérifier si la session est démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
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
    <?php include '../../includes/porteur_sidebar.php'; ?>
    
    <main class="dashboard-main">
        <div class="project-detail-header">
            <div class="project-title-section">
                <h1><?php echo htmlspecialchars($projet['titre']); ?></h1>
                <div class="project-meta-large">
                    <span class="status-badge status-<?php echo $projet['statut']; ?>">
                        <?php echo getStatusLabel($projet['statut']); ?>
                    </span>
                    <span class="category-badge"><?php echo htmlspecialchars($projet['categorie_nom']); ?></span>
                    <span class="amount-badge">💰 <?php echo number_format($projet['montant_recherche'], 0, ',', ' '); ?> €</span>
                </div>
            </div>
            
            <div class="project-actions-header">
                <a href="editer_projet.php?id=<?php echo $projet['id']; ?>" class="btn btn-outline">✏️ Éditer</a>
                <?php if ($projet['statut'] === 'brouillon'): ?>
                    <a href="../../actions/projets/changer_statut_projet.php?id=<?php echo $projet['id']; ?>&statut=en_attente" 
                       class="btn btn-primary">📤 Publier</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👁️</div>
                <div class="stat-info">
                    <h3><?php echo $projet['total_vues']; ?></h3>
                    <p>Vues</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⭐</div>
                <div class="stat-info">
                    <h3><?php echo $projet['total_favoris']; ?></h3>
                    <p>Favoris</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🤝</div>
                <div class="stat-info">
                    <h3><?php echo $projet['total_contacts']; ?></h3>
                    <p>Contacts</p>
                </div>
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
                    <h2>📋 Description</h2>
                    <div class="section-content">
                        <p class="project-description-short"><?php echo htmlspecialchars($projet['description_courte']); ?></p>
                        <div class="project-description-long">
                            <?php echo nl2br(htmlspecialchars($projet['description_longue'])); ?>
                        </div>
                    </div>
                </section>

                <!-- Détails supplémentaires -->
                <?php if (!empty($projet['business_plan'])): ?>
                <section class="project-section">
                    <h2>📊 Business Plan</h2>
                    <div class="section-content">
                        <?php echo nl2br(htmlspecialchars($projet['business_plan'])); ?>
                    </div>
                </section>
                <?php endif; ?>

                <?php if (!empty($projet['marche_cible'])): ?>
                <section class="project-section">
                    <h2>🎯 Marché cible</h2>
                    <div class="section-content">
                        <?php echo nl2br(htmlspecialchars($projet['marche_cible'])); ?>
                    </div>
                </section>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="project-sidebar">
                <!-- Détails -->
                <div class="sidebar-card">
                    <h3>📊 Informations</h3>
                    <div class="project-details">
                        <div class="detail-item">
                            <strong>Statut :</strong>
                            <span class="status-badge status-<?php echo $projet['statut']; ?>">
                                <?php echo getStatusLabel($projet['statut']); ?>
                            </span>
                        </div>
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
                            <strong>Créé le :</strong>
                            <span><?php echo formatDate($projet['created_at']); ?></span>
                        </div>
                        <?php if ($projet['date_publication']): ?>
                        <div class="detail-item">
                            <strong>Publié le :</strong>
                            <span><?php echo formatDate($projet['date_publication']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Investisseurs intéressés -->
                <?php if (!empty($contacts)): ?>
                <div class="sidebar-card">
                    <h3>🤝 Investisseurs intéressés</h3>
                    <div class="contacts-list">
                        <?php foreach ($contacts as $contact): ?>
                            <div class="contact-item">
                                <div class="contact-info">
                                    <strong><?php echo htmlspecialchars($contact['prenom'] . ' ' . $contact['nom']); ?></strong>
                                    <small><?php echo htmlspecialchars($contact['email']); ?></small>
                                    <span class="contact-date"><?php echo formatDate($contact['created_at'], 'd/m/Y H:i'); ?></span>
                                </div>
                                <span class="status-badge status-<?php echo $contact['statut']; ?>">
                                    <?php echo $contact['statut']; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>