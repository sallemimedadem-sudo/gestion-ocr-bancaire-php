<?php
require_once __DIR__ . '/config/config.php';

$user = require_role('Administrateur');
$activePage = 'notif-history';
$pageTitle = "Historique des notifications — Gestion Bancaire OCR";
$pdo = db();

$sent = $pdo->query(
    "SELECT n.id_notification, n.titre, n.message, n.priorite, n.etat, n.date_notification, n.read_at,
            CONCAT(r.prenom, ' ', r.nom) AS receiver_nom, r.email AS receiver_email,
            CONCAT(s.prenom, ' ', s.nom) AS sender_nom
     FROM notification n
     JOIN user r ON r.id_user = n.id_user
     LEFT JOIN user s ON s.id_user = n.sender_id
     WHERE n.type = 'admin'
     ORDER BY n.date_notification DESC"
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>
  <div class="page-head" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:10px;">
    <div><h1>Historique des notifications envoyées</h1><p style="color:var(--text-muted);">Suivi des messages envoyés aux utilisateurs par l'administration.</p></div>
    <a href="envoyer-notification.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-paper-plane"></i> Nouvelle notification</a>
  </div>

  <div class="panel">
    <div class="table-responsive"><table>
      <thead><tr>
        <th>Destinataire</th>
        <th>Objet</th>
        <th>Priorité</th>
        <th>Envoyée le</th>
        <th>Lue le</th>
        <th>Statut</th>
      </tr></thead>
      <tbody>
        <?php if (!$sent): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">Aucune notification envoyée pour le moment.</td></tr>
        <?php endif; ?>
        <?php foreach ($sent as $n): ?>
          <tr>
            <td><?= e($n['receiver_nom']) ?><br><span style="color:var(--text-muted);font-size:12px;"><?= e($n['receiver_email']) ?></span></td>
            <td><?= e($n['titre']) ?></td>
            <td>
              <?php if ($n['priorite'] === 'importante'): ?>
                <span class="badge bg-red" style="color:#fff;padding:2px 8px;border-radius:8px;font-size:12px;"><i class="fa-solid fa-triangle-exclamation"></i> Importante</span>
              <?php else: ?>
                <span class="badge bg-gray" style="color:#fff;padding:2px 8px;border-radius:8px;font-size:12px;">Normale</span>
              <?php endif; ?>
            </td>
            <td><?= e(date('d/m/Y H:i', strtotime($n['date_notification']))) ?></td>
            <td><?= $n['read_at'] ? e(date('d/m/Y H:i', strtotime($n['read_at']))) : '—' ?></td>
            <td>
              <?php if ($n['etat'] === 'lue'): ?>
                <span style="color:#1F7A5C;"><i class="fa-solid fa-check-double"></i> Lue</span>
              <?php else: ?>
                <span style="color:#B9791C;"><i class="fa-solid fa-envelope"></i> Non lue</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
