<?php
// Sidebar réutilisable pour les investisseurs
?>
<aside class="dashboard-sidebar">
    <div class="user-info">
        <div class="user-avatar">
            <?php echo strtoupper(substr($_SESSION['user_prenom'], 0, 1) . substr($_SESSION['user_nom'], 0, 1)); ?>
        </div>
        <h3><?php echo htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']); ?></h3>
        <p>Investisseur</p>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            📊 Tableau de bord
        </a>
        <a href="profil.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'profil.php' ? 'active' : ''; ?>">
            👤 Mon profil
        </a>
        <a href="projets.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'projets.php' ? 'active' : ''; ?>">
            🔍 Découvrir des projets
        </a>
        <a href="recherche.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'recherche.php' ? 'active' : ''; ?>">
            🎯 Recherche avancée
        </a>
        <a href="projets_favoris.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'projets_favoris.php' ? 'active' : ''; ?>">
            ⭐ Mes favoris
        </a>
        <a href="contacts.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'contacts.php' ? 'active' : ''; ?>">
            🤝 Mes contacts
        </a>
        <a href="../commun/messagerie.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'messagerie.php' ? 'active' : ''; ?>">
            💬 Messagerie
        </a>
        <a href="../../actions/auth/logout.php" class="nav-item logout">
            🚪 Déconnexion
        </a>
    </nav>
</aside>