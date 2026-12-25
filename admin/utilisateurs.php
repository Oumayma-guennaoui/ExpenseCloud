<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
$admin = exigerAdmin($pdo);

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $erreur = 'Token CSRF invalide.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $nom = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? '';
        $roles = ['employe', 'responsable', 'directeur', 'admin'];

        if ($id <= 0 || $nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, $roles, true)) {
            $erreur = 'Données invalides.';
        } elseif ($id === (int)$admin['id'] && $role !== 'admin') {
            $erreur = 'Vous ne pouvez pas retirer votre propre rôle admin.';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, email = ?, role = ? WHERE id = ?");
                $stmt->execute([$nom, $email, $role, $id]);
                $message = 'Utilisateur mis à jour. Le nouveau rôle s\'applique immédiatement, sans reconnexion.';
            } catch (PDOException $e) {
                $erreur = 'Cet email est déjà utilisé.';
            }
        }
    }
}

$utilisateurs = $pdo->query("SELECT id, nom, email, role, created_at FROM utilisateurs ORDER BY nom")->fetchAll();
$titre = 'Gestion des utilisateurs';
require_once '../includes/header.php';
?>
<div class="container mt-4">
  <h1 class="mb-4">Gestion des utilisateurs</h1>
  <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
  <?php if ($erreur): ?><div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>
  <div class="table-responsive">
  <table class="table table-striped align-middle">
    <thead><tr><th>ID</th><th>Nom</th><th>Email</th><th>Rôle</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($utilisateurs as $u): ?>
      <tr>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
          <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <td><?= (int)$u['id'] ?></td>
          <td><input class="form-control" name="nom" value="<?= htmlspecialchars($u['nom']) ?>" required></td>
          <td><input class="form-control" type="email" name="email" value="<?= htmlspecialchars($u['email']) ?>" required></td>
          <td>
            <select class="form-select" name="role">
              <?php foreach (['employe','responsable','directeur','admin'] as $r): ?>
                <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><button class="btn btn-success" type="submit">Enregistrer</button></td>
        </form>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php if (!$utilisateurs): ?><p class="text-muted">Aucun utilisateur pour le moment.</p><?php endif; ?>
</div>
<?php require_once '../includes/footer.php'; ?>