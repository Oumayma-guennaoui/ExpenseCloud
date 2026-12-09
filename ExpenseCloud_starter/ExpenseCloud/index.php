<?php
include 'includes/header.php';

if (!file_exists(__DIR__ . '/config/db.php')) {
    echo '<div class="alert alert-warning">Copiez <code>config/db.example.php</code> vers <code>config/db.php</code>.</div>';
} else {
    require 'config/db.php';
    $nb = $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    echo '<div class="alert alert-success">Connexion à la base réussie : ' . $nb . ' catégories trouvées.</div>';
}

include 'includes/footer.php';
