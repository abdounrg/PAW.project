<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';

requireRole('admin');

$db = new Database();
$conn = $db->getConnection();

// Get all justifications with student and session details
$justifications_stmt = $conn->query("
    SELECT 
        j.id, j.file_path, j.uploaded_at,
        s.student_id, s.first_name, s.last_name,
        sess.session_date, sess.session_time, sess.subject,
        c.code, c.name,
        a.presence
    FROM justifications j
    JOIN students s ON j.student_id = s.id
    JOIN sessions sess ON j.session_id = sess.id
    JOIN courses c ON sess.course_id = c.id
    LEFT JOIN attendance a ON a.student_id = s.id AND a.session_id = sess.id
    ORDER BY j.uploaded_at DESC
");
$justifications = $justifications_stmt->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="container dashboard">
    <div class="dashboard-header">
        <h1>📄 Révision des Justifications</h1>
        <p>Examiner les justifications d'absence soumises par les étudiants</p>
    </div>

    <!-- Justifications List -->
    <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow); overflow-x: auto;">
        <h2 style="margin-bottom: 1rem; color: var(--color-darkest);">📋 Justifications (<?= count($justifications) ?>)</h2>
        
        <?php if (empty($justifications)): ?>
            <p style="text-align: center; padding: 2rem; color: var(--color-dark);">Aucune justification soumise.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Étudiant</th>
                        <th>ID Étudiant</th>
                        <th>Cours</th>
                        <th>Séance</th>
                        <th>Date Absence</th>
                        <th>Présence</th>
                        <th>Fichier</th>
                        <th>Date Soumission</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($justifications as $j): ?>
                    <tr>
                        <td><?= htmlspecialchars($j['last_name']) ?> <?= htmlspecialchars($j['first_name']) ?></td>
                        <td><?= htmlspecialchars($j['student_id']) ?></td>
                        <td><?= htmlspecialchars($j['code']) ?> - <?= htmlspecialchars($j['name']) ?></td>
                        <td><?= htmlspecialchars($j['subject'] ?: 'Sans sujet') ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($j['session_date'] . ' ' . $j['session_time'])) ?></td>
                        <td>
                            <?php if ($j['presence'] == 1): ?>
                                <span style="color: #7D8B3F; font-weight: bold;">✓ Présent</span>
                            <?php elseif ($j['presence'] == 0): ?>
                                <span style="color: #9B4F4F; font-weight: bold;">✗ Absent</span>
                            <?php else: ?>
                                <span style="color: #8B6F47;">⏳ Non enregistré</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?= htmlspecialchars($j['file_path']) ?>" download target="_blank" style="color: var(--color-dark); text-decoration: underline;">
                                📥 Voir
                            </a>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($j['uploaded_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div style="margin-top: 2rem;">
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
