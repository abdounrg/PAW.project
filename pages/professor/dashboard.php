<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('professor');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

$user = getUserInfo();
$db = new Database();
$conn = $db->getConnection();

$professor_id = $user['id'];

// Fetch courses for this professor
$stmt = $conn->prepare('SELECT * FROM courses WHERE professor_id = :pid');
$stmt->execute([':pid' => $professor_id]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch recent sessions
$stmt2 = $conn->prepare('SELECT s.*, c.name AS course_name FROM sessions s JOIN courses c ON s.course_id = c.id WHERE c.professor_id = :pid ORDER BY s.session_date DESC, s.session_time DESC LIMIT 10');
$stmt2->execute([':pid' => $professor_id]);
$sessions = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="dashboard-header">
    <h1>📚 Tableau de bord - Professeur</h1>
    <p>Bienvenue, <strong><?= htmlspecialchars($user['username']) ?></strong>.</p>
    <div style="margin-top: 1rem; gap: 1rem; display: flex;">
        <a class="btn btn-primary" href="manage_sessions.php">Gérer les séances</a>
        <a class="btn btn-secondary" href="take_attendance.php">Prendre la présence</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <h3>📚 Mes cours</h3>
        <?php if (count($courses) === 0): ?>
            <p>Aucun cours attribué.</p>
        <?php else: ?>
            <ul style="list-style: none; padding: 0;">
            <?php foreach ($courses as $course): ?>
                <li style="padding: 0.5rem 0; color: var(--text-dark);">✓ <?= htmlspecialchars($course['code']) ?> - <?= htmlspecialchars($course['name']) ?></li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow);">
    <h2 style="color: var(--color-darkest); margin-bottom: 1rem;">📅 Sessions récentes</h2>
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
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($sessions as $s): ?>
                <tr>
                    <td><?= $s['id'] ?></td>
                    <td><?= htmlspecialchars($s['course_name']) ?></td>
                    <td><?= htmlspecialchars($s['session_date']) ?></td>
                    <td><?= htmlspecialchars($s['session_time']) ?></td>
                    <td><?= htmlspecialchars($s['subject']) ?></td>
                    <td>
                        <a href="manage_sessions.php?action=edit&id=<?= $s['id'] ?>">Modifier</a> |
                        <a href="manage_sessions.php?action=delete&id=<?= $s['id'] ?>" onclick="return confirm('Supprimer cette session ?')">Supprimer</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
