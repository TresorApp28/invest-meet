<?php
require_once '../../includes/auth_check.php';
require_once '../../includes/admin_check.php';
requireAdmin();
include '../../config/database.php';
// Période pour les statistiques (30 derniers jours par défaut)
$periode = $_GET['periode'] ?? '30jours';
$date_debut = '';
$date_fin = date('Y-m-d');

switch ($periode) {
    case '7jours':
        $date_debut = date('Y-m-d', strtotime('-7 days'));
        break;
    case '30jours':
        $date_debut = date('Y-m-d', strtotime('-30 days'));
        break;
    case '90jours':
        $date_debut = date('Y-m-d', strtotime('-90 days'));
        break;
    case 'annee':
        $date_debut = date('Y-m-d', strtotime('-1 year'));
        break;
    default:
        $date_debut = date('Y-m-d', strtotime('-30 days'));
}

// Statistiques globales
$query_stats = "SELECT * FROM vue_statistiques_globales";
$stmt_stats = $db->prepare($query_stats);
$stmt_stats->execute();
$stats_globales = $stmt_stats->fetch(PDO::FETCH_ASSOC);

// Évolution des inscriptions
$query_evolution = "SELECT 
                    DATE(created_at) as date,
                    COUNT(*) as total,
                    COUNT(CASE WHEN type = 'porteur' THEN 1 END) as porteurs,
                    COUNT(CASE WHEN type = 'investisseur' THEN 1 END) as investisseurs
                    FROM users 
                    WHERE created_at >= :date_debut 
                    GROUP BY DATE(created_at) 
                    ORDER BY date ASC";
$stmt_evolution = $db->prepare($query_evolution);
$stmt_evolution->bindParam(':date_debut', $date_debut);
$stmt_evolution->execute();
$evolution_data = $stmt_evolution->fetchAll(PDO::FETCH_ASSOC);

// Projets par catégorie
$query_categories = "SELECT c.nom, COUNT(p.id) as nb_projets,
                            COUNT(CASE WHEN p.statut = 'publié' THEN 1 END) as publies,
                            COUNT(CASE WHEN p.statut = 'finance' THEN 1 END) as finances
                     FROM categories c 
                     LEFT JOIN projets p ON c.id = p.categorie_id 
                     GROUP BY c.id 
                     ORDER BY nb_projets DESC";
$stmt_categories = $db->prepare($query_categories);
$stmt_categories->execute();
$categories_stats = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

// Taux de conversion
$query_conversion = "SELECT 
                     COUNT(DISTINCT p.id) as total_projets_publies,
                     COUNT(DISTINCT cp.projet_id) as projets_contactes,
                     COUNT(DISTINCT CASE WHEN p.statut = 'finance' THEN p.id END) as projets_finances,
                     ROUND(COUNT(DISTINCT cp.projet_id) * 100.0 / COUNT(DISTINCT p.id), 2) as taux_contact,
                     ROUND(COUNT(DISTINCT CASE WHEN p.statut = 'finance' THEN p.id END) * 100.0 / COUNT(DISTINCT p.id), 2) as taux_financement
                     FROM projets p 
                     LEFT JOIN contacts_projets cp ON p.id = cp.projet_id 
                     WHERE p.statut IN ('publié', 'finance')";
$stmt_conversion = $db->prepare($query_conversion);
$stmt_conversion->execute();
$conversion_stats = $stmt_conversion->fetch(PDO::FETCH_ASSOC);

// Activité récente
$query_activite = "SELECT 
                   'projet' as type, titre as libelle, created_at 
                   FROM projets 
                   WHERE created_at >= :date_debut2
                   UNION ALL
                   SELECT 'message', CONCAT('Message de ', u.prenom), m.created_at 
                   FROM messages m 
                   JOIN users u ON m.expediteur_id = u.id 
                   WHERE m.created_at >= :date_debut3
                   UNION ALL
                   SELECT 'contact', 'Nouveau contact projet', cp.created_at 
                   FROM contacts_projets cp 
                   WHERE cp.created_at >= :date_debut4
                   ORDER BY created_at DESC 
                   LIMIT 20";
$stmt_activite = $db->prepare($query_activite);
$stmt_activite->bindParam(':date_debut2', $date_debut);
$stmt_activite->bindParam(':date_debut3', $date_debut);
$stmt_activite->bindParam(':date_debut4', $date_debut);
$stmt_activite->execute();
$activite_recente = $stmt_activite->fetchAll(PDO::FETCH_ASSOC);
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
    <?php include 'admin_sidebar.php'; ?>
    
    <main class="dashboard-main">
        <div class="dashboard-header">
            <h1>📈 Tableau de bord statistiques</h1>
            <p>Analyses et performances de la plateforme</p>
            
            <!-- Sélecteur de période -->
            <div class="period-selector">
                <form method="GET" class="period-form">
                    <label>Période :</label>
                    <select name="periode" onchange="this.form.submit()">
                        <option value="7jours" <?php echo $periode == '7jours' ? 'selected' : ''; ?>>7 derniers jours</option>
                        <option value="30jours" <?php echo $periode == '30jours' ? 'selected' : ''; ?>>30 derniers jours</option>
                        <option value="90jours" <?php echo $periode == '90jours' ? 'selected' : ''; ?>>90 derniers jours</option>
                        <option value="annee" <?php echo $periode == 'annee' ? 'selected' : ''; ?>>1 an</option>
                    </select>
                </form>
            </div>
        </div>

        <!-- Métriques principales -->
        <div class="stats-grid-large">
            <div class="stat-card-large">
                <div class="stat-icon">👥</div>
                <div class="stat-info">
                    <h3><?php echo $stats_globales['total_porteurs'] ?? 0; ?></h3>
                    <p>Porteurs inscrits</p>
                    <small>+<?php echo count(array_filter($evolution_data, function($e) { 
                        return $e['porteurs'] > 0; 
                    })); ?> cette période</small>
                </div>
            </div>
            <div class="stat-card-large">
                <div class="stat-icon">💼</div>
                <div class="stat-info">
                    <h3><?php echo $stats_globales['total_investisseurs'] ?? 0; ?></h3>
                    <p>Investisseurs inscrits</p>
                    <small>+<?php echo count(array_filter($evolution_data, function($e) { 
                        return $e['investisseurs'] > 0; 
                    })); ?> cette période</small>
                </div>
            </div>
            <div class="stat-card-large">
                <div class="stat-icon">🚀</div>
                <div class="stat-info">
                    <h3><?php echo $stats_globales['total_projets_actifs'] ?? 0; ?></h3>
                    <p>Projets actifs</p>
                    <small><?php echo $stats_globales['total_projets_finances'] ?? 0; ?> financés</small>
                </div>
            </div>
            <div class="stat-card-large">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats_globales['total_montant_collecte'] ?? 0, 0, ',', ' '); ?> €</h3>
                    <p>Montant collecté</p>
                    <small>sur <?php echo number_format($stats_globales['total_montant_recherche'] ?? 0, 0, ',', ' '); ?> € recherchés</small>
                </div>
            </div>
        </div>

        <div class="stats-sections">
            <!-- Taux de conversion -->
            <div class="stats-section">
                <h2>📊 Taux de conversion</h2>
                <div class="conversion-grid">
                    <div class="conversion-card">
                        <div class="conversion-value">
                            <?php echo $conversion_stats['taux_contact'] ?? 0; ?>%
                        </div>
                        <div class="conversion-label">
                            Taux de contact
                        </div>
                        <div class="conversion-detail">
                            <?php echo $conversion_stats['projets_contactes'] ?? 0; ?> / <?php echo $conversion_stats['total_projets_publies'] ?? 0; ?> projets
                        </div>
                    </div>
                    <div class="conversion-card">
                        <div class="conversion-value">
                            <?php echo $conversion_stats['taux_financement'] ?? 0; ?>%
                        </div>
                        <div class="conversion-label">
                            Taux de financement
                        </div>
                        <div class="conversion-detail">
                            <?php echo $conversion_stats['projets_finances'] ?? 0; ?> / <?php echo $conversion_stats['total_projets_publies'] ?? 0; ?> projets
                        </div>
                    </div>
                </div>
            </div>

            <!-- Projets par catégorie -->
            <div class="stats-section">
                <h2>📋 Répartition par catégorie</h2>
                <div class="categories-stats">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>Catégorie</th>
                                <th>Total projets</th>
                                <th>Publiés</th>
                                <th>Financés</th>
                                <th>Taux succès</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories_stats as $categorie): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($categorie['nom']); ?></strong></td>
                                    <td><?php echo $categorie['nb_projets']; ?></td>
                                    <td><?php echo $categorie['publies']; ?></td>
                                    <td><?php echo $categorie['finances']; ?></td>
                                    <td>
                                        <?php 
                                        $taux = $categorie['publies'] > 0 ? 
                                            round(($categorie['finances'] / $categorie['publies']) * 100, 1) : 0;
                                        echo $taux . '%';
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Graphique d'évolution (simplifié) -->
            <div class="stats-section">
                <h2>📈 Évolution des inscriptions</h2>
                <div class="evolution-chart">
                    <div class="chart-container">
                        <table class="evolution-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Porteurs</th>
                                    <th>Investisseurs</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($evolution_data, -10) as $data): ?>
                                    <tr>
                                        <td><?php echo formatDate($data['date'], 'd/m'); ?></td>
                                        <td><?php echo $data['total']; ?></td>
                                        <td><?php echo $data['porteurs']; ?></td>
                                        <td><?php echo $data['investisseurs']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Activité récente -->
            <div class="stats-section">
                <h2>🔔 Activité récente</h2>
                <div class="recent-activity">
                    <?php if (!empty($activite_recente)): ?>
                        <div class="activity-list">
                            <?php foreach ($activite_recente as $activite): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <?php 
                                        switch ($activite['type']) {
                                            case 'projet': echo '🚀'; break;
                                            case 'message': echo '💬'; break;
                                            case 'contact': echo '🤝'; break;
                                            default: echo '📝';
                                        }
                                        ?>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-text">
                                            <?php echo htmlspecialchars($activite['libelle']); ?>
                                        </div>
                                        <div class="activity-time">
                                            <?php echo formatDate($activite['created_at'], 'd/m/Y H:i'); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>Aucune activité récente.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Actions d'export -->
        <div class="export-actions">
            <h3>📤 Exporter les données</h3>
            <div class="export-buttons">
                <a href="../../actions/admin/generer_rapport.php?type=utilisateurs&periode=<?php echo $periode; ?>" 
                   class="btn btn-outline" target="_blank">
                   📊 Rapport utilisateurs (PDF)
                </a>
                <a href="../../actions/admin/generer_rapport.php?type=projets&periode=<?php echo $periode; ?>" 
                   class="btn btn-outline" target="_blank">
                   📋 Rapport projets (PDF)
                </a>
                <a href="../../actions/admin/generer_rapport.php?type=statistiques&periode=<?php echo $periode; ?>" 
                   class="btn btn-outline" target="_blank">
                   📈 Rapport complet (PDF)
                </a>
            </div>
        </div>
    </main>
</div>

<div class="footer-bottom">
            <p>&copy; 2024 Invest Meet. Tous droits réservés.</p>
        </div>