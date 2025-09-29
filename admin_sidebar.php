<?php
// Sidebar réutilisable pour les administrateurs
?>
<aside class="dashboard-sidebar">
    <div class="user-info">
        <div class="user-avatar admin">
            <?php echo strtoupper(substr($_SESSION['user_prenom'], 0, 1) . substr($_SESSION['user_nom'], 0, 1)); ?>
        </div>
        <h3><?php echo htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']); ?></h3>
        <p>Administrateur</p>
        <small><?php echo $_SESSION['admin_level'] ?? 'Super Admin'; ?></small>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            📊 Tableau de bord
        </a>
        <a href="utilisateurs.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'utilisateurs.php' ? 'active' : ''; ?>">
            👥 Utilisateurs
        </a>
        <a href="projets.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'projets.php' ? 'active' : ''; ?>">
            📋 Projets
        </a>
        <a href="statistiques.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'statistiques.php' ? 'active' : ''; ?>">
            📈 Statistiques
        </a>
        <a href="parametres.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'parametres.php' ? 'active' : ''; ?>">
            ⚙️ Paramètres
        </a>
        <a href="../commun/messagerie.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'messagerie.php' ? 'active' : ''; ?>">
            💬 Messagerie
        </a>
        <a href="../../actions/auth/logout.php" class="nav-item logout">
            🚪 Déconnexion
        </a>
    </nav>
</aside>