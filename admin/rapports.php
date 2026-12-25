<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
$admin = exigerAdmin($pdo);

$annee = (int)($_GET['annee'] ?? date('Y'));
$mois = (int)($_GET['mois'] ?? 0);
$categorieId = (int)($_GET['categorie_id'] ?? 0);

$where = "d.statut = 'validee' AND YEAR(d.date_depense) = ?";
$params = [$annee];
if ($mois >= 1 && $mois <= 12) {
    $where .= " AND MONTH(d.date_depense) = ?";
    $params[] = $mois;
}
if ($categorieId > 0) {
    $where .= " AND d.categorie_id = ?";
    $params[] = $categorieId;
}

$stmt = $pdo->prepare("SELECT COALESCE(SUM(d.montant),0) FROM depenses d WHERE $where");
$stmt->execute($params);
$total = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT MONTH(d.date_depense) AS mois, SUM(d.montant) AS total
    FROM depenses d WHERE d.statut='validee' AND YEAR(d.date_depense)=?
    GROUP BY MONTH(d.date_depense) ORDER BY mois");
$stmt->execute([$annee]);
$parMois = array_fill(1, 12, 0);
foreach ($stmt->fetchAll() as $r) { $parMois[(int)$r['mois']] = (float)$r['total']; }

$parAnnee = $pdo->query("SELECT YEAR(date_depense) AS annee, SUM(montant) AS total
    FROM depenses WHERE statut='validee' GROUP BY YEAR(date_depense) ORDER BY annee")->fetchAll();

$stmt = $pdo->prepare("SELECT c.nom, SUM(d.montant) AS total
    FROM depenses d JOIN categories c ON c.id = d.categorie_id
    WHERE $where GROUP BY c.id, c.nom ORDER BY total DESC");
$stmt->execute($params);
$parCategorie = $stmt->fetchAll();

$categories = $pdo->query("SELECT id, nom FROM categories ORDER BY nom")->fetchAll();
$nomsMois = ['Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];
$titre = 'Rapports';
require_once '../includes/header.php';
?>
<div class="container mt-4">
  <h1 class="mb-4">Rapports des dépenses validées</h1>

  <form method="get" class="row g-2 mb-4">
    <div class="col-md-3">
      <label class="form-label">Année</label>
      <input type="number" name="annee" class="form-control" value="<?= $annee ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Mois</label>
      <select name="mois" class="form-select">
        <option value="0">Tous les mois</option>
        <?php foreach ($nomsMois as $i => $nom): ?>
          <option value="<?= $i+1 ?>" <?= $mois === $i+1 ? 'selected' : '' ?>><?= $nom ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Catégorie</label>
      <select name="categorie_id" class="form-select">
        <option value="0">Toutes les catégories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $categorieId === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex align-items-end">
      <button class="btn btn-success w-100" type="submit">Filtrer</button>
    </div>
  </form>

  <div class="alert alert-success fs-5">Total filtré : <strong><?= number_format($total, 2, ',', ' ') ?> DH</strong></div>

  <div class="row">
    <div class="col-md-7"><h2 class="h5">Par mois (<?= $annee ?>)</h2><canvas id="chartMois"></canvas></div>
    <div class="col-md-5"><h2 class="h5">Par catégorie</h2><canvas id="chartCat"></canvas></div>
  </div>

  <h2 class="h5 mt-5">Par année</h2>
  <table class="table table-striped">
    <thead><tr><th>Année</th><th>Total validé</th></tr></thead>
    <tbody>
    <?php foreach ($parAnnee as $r): ?>
      <tr><td><?= (int)$r['annee'] ?></td><td><?= number_format((float)$r['total'], 2, ',', ' ') ?> DH</td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <h2 class="h5 mt-4">Par catégorie</h2>
  <table class="table table-striped">
    <thead><tr><th>Catégorie</th><th>Total validé</th></tr></thead>
    <tbody>
    <?php foreach ($parCategorie as $r): ?>
      <tr><td><?= htmlspecialchars($r['nom']) ?></td><td><?= number_format((float)$r['total'], 2, ',', ' ') ?> DH</td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('chartMois'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($nomsMois) ?>,
    datasets: [{ label: 'Dépenses validées (DH)', data: <?= json_encode(array_values($parMois)) ?>, backgroundColor: '#198754' }]
  }
});
new Chart(document.getElementById('chartCat'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode(array_column($parCategorie, 'nom')) ?>,
    datasets: [{ data: <?= json_encode(array_map('floatval', array_column($parCategorie, 'total'))) ?> }]
  }
});
</script>
<?php require_once '../includes/footer.php'; ?>