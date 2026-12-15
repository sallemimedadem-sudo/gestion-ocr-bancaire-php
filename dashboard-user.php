<?php
require_once __DIR__ . '/config/config.php';

$user = require_role(['Utilisateur', 'Client']);
$activePage = 'dashboard';
$pageTitle = 'Mon Dashboard — Gestion Bancaire OCR';
$pdo = db();

$stmt = $pdo->prepare('SELECT * FROM releve_compte_ocr WHERE id_user = ? ORDER BY date_creation DESC');
$stmt->execute([$user['id_user']]);
$mesReleves = $stmt->fetchAll();

$dernier = $mesReleves[0] ?? null;

$mvtStmt = $pdo->prepare(
    'SELECT m.montant_debit, m.montant_credit FROM mouvement_releve_ocr m
     JOIN releve_compte_ocr r ON r.id_relev = m.id_relev WHERE r.id_user = ?'
);
$mvtStmt->execute([$user['id_user']]);
$mesMouvements = $mvtStmt->fetchAll();
$nbAnalyses = count($mesMouvements);
$totalDebit = array_sum(array_column($mesMouvements, 'montant_debit'));
$totalCredit = array_sum(array_column($mesMouvements, 'montant_credit'));

$parMois = [];
foreach ($mesReleves as $r) {
    $m = substr($r['date_creation'], 0, 7);
    $parMois[$m] = ($parMois[$m] ?? 0) + 1;
}
ksort($parMois);

$notifStmt = $pdo->prepare('SELECT * FROM notification WHERE id_user = ? ORDER BY date_notification DESC LIMIT 5');
$notifStmt->execute([$user['id_user']]);
$notifs = $notifStmt->fetchAll();

$derniereConnexion = $user['derniere_connexion'] ? date('d/m/Y H:i', strtotime($user['derniere_connexion'])) : '—';

require __DIR__ . '/includes/header.php';
?>
  <div class="page-head" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:10px;">
    <div><h1>Bienvenue, <?= e($user['prenom']) ?> 👋</h1><p style="color:var(--text-muted);">Voici un résumé de votre activité.</p></div>
    <a href="importer.php" class="btn btn-primary"><i class="fa-solid fa-file-import"></i> Importer un relevé</a>
  </div>
  <div class="stat-cards">
    <div class="stat-card"><div class="stat-icon bg-blue"><i class="fa-solid fa-file-invoice"></i></div><div><div class="stat-value"><?= count($mesReleves) ?></div><div class="stat-label">Mes relevés</div></div></div>
    <div class="stat-card"><div class="stat-icon bg-green"><i class="fa-solid fa-magnifying-glass-chart"></i></div><div><div class="stat-value"><?= $nbAnalyses ?></div><div class="stat-label">Mouvements analysés</div></div></div>
    <div class="stat-card"><div class="stat-icon bg-amber"><i class="fa-solid fa-clock"></i></div><div><div class="stat-value" style="font-size:15px;"><?= e($dernier ? $dernier['nom_fichier'] : 'Aucun') ?></div><div class="stat-label">Dernier relevé importé</div></div></div>
    <div class="stat-card"><div class="stat-icon bg-blue"><i class="fa-solid fa-right-to-bracket"></i></div><div><div class="stat-value" style="font-size:15px;"><?= e($derniereConnexion) ?></div><div class="stat-label">Dernière connexion</div></div></div>
  </div>
  <div class="chart-grid">
    <div class="panel"><h3>Mes imports par mois</h3><canvas id="chartMois"></canvas></div>
    <div class="panel"><h3>Répartition débit / crédit</h3><canvas id="chartOps"></canvas></div>
  </div>
  <div class="panel">
    <h3>Notifications récentes</h3>
    <ul class="notif-list"><?php if ($notifs): foreach ($notifs as $n): ?>
      <li class="<?= $n['etat'] === 'non_lue' ? 'unread' : '' ?>"><i class="fa-solid fa-circle-info"></i>
        <div><div class="notif-title"><?= e($n['titre']) ?></div><div class="notif-msg"><?= e($n['message']) ?></div></div></li>
    <?php endforeach; else: ?>
      <li style="color:var(--text-muted);">Aucune notification.</li>
    <?php endif; ?></ul>
  </div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartMois'), {
  type: 'bar',
  data: { labels: <?= json_encode(array_keys($parMois)) ?>, datasets: [{ label: 'Relevés', data: <?= json_encode(array_values($parMois)) ?>, backgroundColor: '#2B5C8A', borderRadius: 6 }] },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
new Chart(document.getElementById('chartOps'), {
  type: 'doughnut',
  data: { labels: ['Débits','Crédits'], datasets: [{ data: [<?= (float)$totalDebit ?>, <?= (float)$totalCredit ?>], backgroundColor: ['#B23A2E','#1F7A5C'] }] }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
