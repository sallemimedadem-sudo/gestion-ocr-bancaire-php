<?php
require_once __DIR__ . '/config/config.php';

$user = require_role('Administrateur');
$activePage = 'dashboard';
$pageTitle = 'Dashboard Admin — Gestion Bancaire OCR';
$pdo = db();

$nbUsers = (int)$pdo->query('SELECT COUNT(*) FROM user')->fetchColumn();
$nbReleves = (int)$pdo->query('SELECT COUNT(*) FROM releve_compte_ocr')->fetchColumn();
$nbAnalyses = (int)$pdo->query('SELECT COUNT(*) FROM mouvement_releve_ocr')->fetchColumn();
$nbNotifNonLues = (int)$pdo->query("SELECT COUNT(*) FROM notification WHERE etat = 'non_lue'")->fetchColumn();

$parMois = [];
foreach ($pdo->query("SELECT DATE_FORMAT(date_creation, '%Y-%m') AS mois, COUNT(*) AS n FROM releve_compte_ocr GROUP BY mois ORDER BY mois") as $row) {
    $parMois[$row['mois']] = (int)$row['n'];
}

$parStatut = [];
foreach ($pdo->query('SELECT statut, COUNT(*) AS n FROM releve_compte_ocr GROUP BY statut') as $row) {
    $parStatut[$row['statut']] = (int)$row['n'];
}

$derniers = $pdo->query(
    'SELECT r.nom_fichier, r.banque, r.statut, r.date_creation, u.prenom, u.nom
     FROM releve_compte_ocr r JOIN user u ON u.id_user = r.id_user
     ORDER BY r.date_creation DESC LIMIT 5'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>
  <div class="page-head"><h1>Tableau de bord</h1><p style="color:var(--text-muted);">Vue d'ensemble de la plateforme.</p></div>
  <div class="stat-cards">
    <a href="gestion-utilisateurs.php" style="text-decoration:none;color:inherit;"><div class="stat-card"><div class="stat-icon bg-blue"><i class="fa-solid fa-users"></i></div><div><div class="stat-value"><?= $nbUsers ?></div><div class="stat-label">Utilisateurs</div></div></div></a>
    <a href="historique.php" style="text-decoration:none;color:inherit;"><div class="stat-card"><div class="stat-icon bg-green"><i class="fa-solid fa-file-invoice"></i></div><div><div class="stat-value"><?= $nbReleves ?></div><div class="stat-label">Relevés importés</div></div></div></a>
    <div class="stat-card"><div class="stat-icon bg-amber"><i class="fa-solid fa-magnifying-glass-chart"></i></div><div><div class="stat-value"><?= $nbAnalyses ?></div><div class="stat-label">Mouvements analysés</div></div></div>
    <a href="journal-audit.php" style="text-decoration:none;color:inherit;"><div class="stat-card"><div class="stat-icon bg-red"><i class="fa-solid fa-bell"></i></div><div><div class="stat-value"><?= $nbNotifNonLues ?></div><div class="stat-label">Notifications non lues</div></div></div></a>
  </div>
  <div class="chart-grid">
    <div class="panel"><h3>Relevés par mois</h3><canvas id="chartMois"></canvas></div>
    <div class="panel"><h3>Répartition par statut</h3><canvas id="chartStatut"></canvas></div>
  </div>
  <div class="panel">
    <h3>Derniers relevés importés</h3>
    <div class="table-responsive"><table>
      <thead><tr><th>Fichier</th><th>Utilisateur</th><th>Banque</th><th>Statut</th><th>Date</th></tr></thead>
      <tbody><?php if ($derniers): foreach ($derniers as $r): ?>
        <tr><td><?= e($r['nom_fichier']) ?></td><td><?= e($r['prenom'] . ' ' . $r['nom']) ?></td><td><?= e($r['banque'] ?: '—') ?></td>
          <td><span class="badge-statut statut-<?= e($r['statut']) ?>"><?= e($r['statut']) ?></span></td>
          <td><?= date('d/m/Y', strtotime($r['date_creation'])) ?></td></tr>
      <?php endforeach; else: ?>
        <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:20px;">Aucun relevé.</td></tr>
      <?php endif; ?></tbody>
    </table></div>
  </div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartMois'), {
  type: 'line',
  data: { labels: <?= json_encode(array_keys($parMois)) ?>, datasets: [{ label: 'Relevés', data: <?= json_encode(array_values($parMois)) ?>, borderColor: '#2B5C8A', backgroundColor: 'rgba(43,92,138,0.1)', tension: .35, fill: true }] },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
new Chart(document.getElementById('chartStatut'), {
  type: 'doughnut',
  data: { labels: <?= json_encode(array_keys($parStatut)) ?>, datasets: [{ data: <?= json_encode(array_values($parStatut)) ?>, backgroundColor: ['#7A7F76','#2B5C8A','#1F7A5C','#B23A2E'] }] }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
