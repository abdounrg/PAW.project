<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('student');
require_once __DIR__ . '/../../config/database.php';

$user = getUserInfo();
$db = new Database();
$conn = $db->getConnection();

// Fetch upcoming sessions
$stmt = $conn->prepare('SELECT s.*, c.name AS course_name, c.code AS course_code FROM sessions s JOIN courses c ON s.course_id = c.id ORDER BY s.session_date ASC, s.session_time ASC LIMIT 10');
$stmt->execute();
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-header">
    <h1>📚 Tableau de bord - Étudiant</h1>
    <p>Bienvenue, <strong><?= htmlspecialchars($user['username']) ?></strong>.</p>
    <div style="margin-top: 1rem; display: flex; gap: 1rem;">
        <a class="btn btn-secondary" href="my_attendance.php">Mes présences</a>
        <a class="btn btn-secondary" href="justifications.php">Justifications</a>
    </div>
</div>

<div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow);">
    <h2 style="color: var(--color-darkest); margin-bottom: 1rem;">📅 Sessions à venir</h2>
    <?php if (count($sessions) === 0): ?>
        <p>Aucune session trouvée.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cours</th>
                    <th>Date</th>
                    <th>Heure</th>
                    <th>Sujet</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($sessions as $s): ?>
                <tr>
                    <td><?= $s['id'] ?></td>
                    <td><?= htmlspecialchars($s['course_code']) ?> - <?= htmlspecialchars($s['course_name']) ?></td>
                    <td><?= htmlspecialchars($s['session_date']) ?></td>
                    <td><?= htmlspecialchars($s['session_time']) ?></td>
                    <td><?= htmlspecialchars($s['subject']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
