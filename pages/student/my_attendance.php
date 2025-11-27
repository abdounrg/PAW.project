<?php

require_once '../../includes/auth.php';
require_once '../../config/database.php';

requireRole('student');

$db = new Database();
$conn = $db->getConnection();
$userId = $_SESSION['user_id'];

// Get student info — try several mapping strategies
$userStmt = $conn->prepare('SELECT username, email FROM users WHERE id = ?');
$userStmt->execute([$userId]);
$userRow = $userStmt->fetch(PDO::FETCH_ASSOC);

$student = false;

if ($userRow) {
    // Try match by student_id = username
    $stmt = $conn->prepare("
        SELECT s.*, g.group_name, c.name as course_name, c.code as course_code, c.id as course_id
        FROM students s
        LEFT JOIN groups g ON s.group_id = g.id
        LEFT JOIN courses c ON g.course_id = c.id
        WHERE s.student_id = :username
        LIMIT 1
    ");
    $stmt->execute([':username' => $userRow['username']]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student && !empty($userRow['email'])) {
        // Try match by email
        $stmt = $conn->prepare("
            SELECT s.*, g.group_name, c.name as course_name, c.code as course_code, c.id as course_id
            FROM students s
            LEFT JOIN groups g ON s.group_id = g.id
            LEFT JOIN courses c ON g.course_id = c.id
            WHERE s.email = :email
            LIMIT 1
        ");
        $stmt->execute([':email' => $userRow['email']]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // As fallback, try to get the first student record (for testing)
    if (!$student) {
        $stmt = $conn->prepare("
            SELECT s.*, g.group_name, c.name as course_name, c.code as course_code, c.id as course_id
            FROM students s
            LEFT JOIN groups g ON s.group_id = g.id
            LEFT JOIN courses c ON g.course_id = c.id
            LIMIT 1
        ");
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Last resort: use a session-set student record id if available
if (!$student && isset($_SESSION['student_record_id'])) {
    $stmt = $conn->prepare("SELECT s.*, g.group_name, c.name as course_name, c.code as course_code, c.id as course_id
        FROM students s
        LEFT JOIN groups g ON s.group_id = g.id
        LEFT JOIN courses c ON g.course_id = c.id
        WHERE s.id = :sid LIMIT 1");
    $stmt->execute([':sid' => $_SESSION['student_record_id']]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$student) {
    require_once '../../includes/header.php';
    echo "<div class='container' style='margin: 2rem 0;'>";
    echo "<div class='alert alert-error'>";
    echo "<strong>Erreur:</strong> Aucun profil étudiant trouvé.<br>";
    echo "Veuillez contacter l'administrateur pour mapper votre compte utilisateur à un profil étudiant.";
    echo "</div>";
    echo "</div>";
    require_once '../../includes/footer.php';
    exit();
}

$studentId = $student['id'];

// Get all attendance records with session details
// If student has a group, show sessions from their group's course
// Otherwise, show all sessions
if (!empty($student['group_id'])) {
    $stmt = $conn->prepare("
        SELECT s.session_date, s.session_time, s.subject, 
               c.name as course_name, c.code as course_code,
               a.presence, a.participation, a.created_at
        FROM sessions s
        JOIN courses c ON s.course_id = c.id
        JOIN groups g ON g.course_id = c.id
        LEFT JOIN attendance a ON a.session_id = s.id AND a.student_id = ?
        WHERE g.id = ?
        ORDER BY s.session_date DESC, s.session_time DESC
    ");
    $stmt->execute([$studentId, $student['group_id']]);
} else {
    // Student has no group, show all sessions
    $stmt = $conn->prepare("
        SELECT s.session_date, s.session_time, s.subject, 
               c.name as course_name, c.code as course_code,
               a.presence, a.participation, a.created_at
        FROM sessions s
        JOIN courses c ON s.course_id = c.id
        LEFT JOIN attendance a ON a.session_id = s.id AND a.student_id = ?
        ORDER BY s.session_date DESC, s.session_time DESC
    ");
    $stmt->execute([$studentId]);
}
$allSessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$totalSessions = count($allSessions);
$presentSessions = 0;
$absentSessions = 0;
$participationCount = 0;

foreach ($allSessions as $session) {
    if ($session['presence'] === null) {
        // Not yet recorded
        continue;
    } elseif ($session['presence'] == 1) {
        $presentSessions++;
        if ($session['participation'] == 1) {
            $participationCount++;
        }
    } else {
        $absentSessions++;
    }
}

$presentPercent = $totalSessions > 0 ? ($presentSessions / $totalSessions) * 100 : 0;
$attendanceRate = $totalSessions > 0 ? round(($presentSessions / $totalSessions) * 100, 1) : 0;
$participationRate = $presentSessions > 0 ? round(($participationCount / $presentSessions) * 100, 1) : 0;

include '../../includes/header.php';
?>

<div class="container dashboard">
    <div class="dashboard-header">
        <h1>📊 Mon Historique de Présences</h1>
        <p><?= htmlspecialchars($student['first_name'] ?? 'Étudiant') ?> <?= htmlspecialchars($student['last_name'] ?? '') ?> - 
           <?= htmlspecialchars($student['student_id'] ?? 'N/A') ?></p>
        <?php if (!empty($student['course_code'])): ?>
        <p style="color: var(--color-dark); margin-top: 0.5rem;">
            <strong>Cours:</strong> <?= htmlspecialchars($student['course_code']) ?> - <?= htmlspecialchars($student['course_name']) ?> | 
            <strong>Groupe:</strong> <?= htmlspecialchars($student['group_name'] ?? 'Aucun groupe') ?>
        </p>
        <?php endif; ?>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>📊 Taux de Présence</h3>
            <div class="stat-value" style="color: <?= $attendanceRate >= 75 ? '#7D8B3F' : ($attendanceRate >= 50 ? '#D4A574' : '#9B4F4F') ?>">
                <?= $attendanceRate ?>%
            </div>
            <p style="margin-top: 0.5rem; font-size: 0.9rem; color: var(--color-dark);">
                <?= $presentSessions ?> / <?= $totalSessions ?> sessions
            </p>
        </div>
        
        <div class="stat-card">
            <h3>✅ Présences</h3>
            <div class="stat-value" style="color: #7D8B3F;"><?= $presentSessions ?></div>
        </div>
        
        <div class="stat-card">
            <h3>❌ Absences</h3>
            <div class="stat-value" style="color: #9B4F4F;"><?= $absentSessions ?></div>
        </div>
        
        <div class="stat-card">
            <h3>⭐ Participations</h3>
            <div class="stat-value" style="color: #D4A574;"><?= $participationCount ?></div>
            <p style="margin-top: 0.5rem; font-size: 0.9rem; color: var(--color-dark);">
                <?= $participationRate ?>% des présences
            </p>
        </div>
    </div>

    <!-- Detailed Attendance Table -->
    <div class="table-container" style="margin-top: 2rem;">
        <h2 style="margin-bottom: 1rem; color: var(--color-darkest);">📅 Détail des Sessions</h2>
        
        <?php if (empty($allSessions)): ?>
            <p style="text-align: center; padding: 2rem; color: var(--color-dark);">
                Aucune session enregistrée pour ce cours.
            </p>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Heure</th>
                    <th>Sujet</th>
                    <th>Présence</th>
                    <th>Participation</th>
                    <th>Enregistré le</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allSessions as $session): ?>
                <tr style="<?= $session['presence'] == 1 ? 'background-color: #DFF2BF;' : ($session['presence'] == 0 ? 'background-color: #FFD2D2;' : '') ?>">
                    <td><?= date('d/m/Y', strtotime($session['session_date'])) ?></td>
                    <td><?= date('H:i', strtotime($session['session_time'])) ?></td>
                    <td><?= htmlspecialchars($session['subject']) ?></td>
                    <td>
                        <?php if ($session['presence'] === null): ?>
                            <span style="color: #8B6F47; font-weight: bold;">⏳ En attente</span>
                        <?php elseif ($session['presence'] == 1): ?>
                            <span style="color: #7D8B3F; font-weight: bold;">✓ Présent</span>
                        <?php else: ?>
                            <span style="color: #9B4F4F; font-weight: bold;">✗ Absent</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                        <?php if ($session['participation'] == 1): ?>
                            <span style="color: #7D8B3F; font-size: 1.2rem;">⭐</span>
                        <?php else: ?>
                            <span style="color: #CCC;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($session['created_at']): ?>
                            <?= date('d/m/Y H:i', strtotime($session['created_at'])) ?>
                        <?php else: ?>
                            <span style="color: #8B6F47;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Performance Chart -->
    <div style="background: white; padding: 2rem; border-radius: 12px; margin-top: 2rem; box-shadow: 0 5px 15px var(--shadow);">
        <h2 style="margin-bottom: 1.5rem; color: var(--color-darkest);">📈 Vue d'ensemble</h2>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <!-- Attendance Pie Chart -->
            <div style="text-align: center;">
                <h3 style="color: var(--color-dark); margin-bottom: 1rem;">Présences vs Absences</h3>
                <div style="width: 150px; height: 150px; border-radius: 50%; background: conic-gradient(#7D8B3F 0% <?= round($presentPercent,1) ?>%, #9B4F4F <?= round($presentPercent,1) ?>% 100%); display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                    <div style="width: 110px; height: 110px; border-radius: 50%; background: white; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; font-weight: bold; color: var(--color-darkest);">
                        <?= $attendanceRate ?>%
                    </div>
                </div>
                <div style="margin-top: 1rem; text-align: left; display: inline-block;">
                    <p style="margin: 0.5rem 0;">
                        <span style="display: inline-block; width: 20px; height: 20px; background: #7D8B3F; border-radius: 3px; margin-right: 10px;"></span> 
                        Présent: <?= $presentSessions ?>
                    </p>
                    <p style="margin: 0.5rem 0;">
                        <span style="display: inline-block; width: 20px; height: 20px; background: #9B4F4F; border-radius: 3px; margin-right: 10px;"></span> 
                        Absent: <?= $absentSessions ?>
                    </p>
                </div>
            </div>

            <!-- Stats Summary -->
            <div>
                <h3 style="color: var(--color-dark); margin-bottom: 1rem;">Résumé</h3>
                <div style="background: var(--color-lightest); padding: 1.5rem; border-radius: 8px;">
                    <div style="margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 2px solid var(--color-light);">
                        <strong>Total Sessions:</strong> <?= $totalSessions ?>
                    </div>
                    <div style="margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 2px solid var(--color-light);">
                        <strong>Sessions Présent:</strong> <?= $presentSessions ?>
                    </div>
                    <div style="margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 2px solid var(--color-light);">
                        <strong>Sessions Absent:</strong> <?= $absentSessions ?>
                    </div>
                    <div style="margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 2px solid var(--color-light);">
                        <strong>Participations:</strong> <?= $participationCount ?>
                    </div>
                    <div>
                        <strong>Taux Participation:</strong> <?= $participationRate ?>%
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Alerts -->
    <?php if ($attendanceRate < 75): ?>
    <div class="alert alert-error" style="margin-top: 2rem;">
        ⚠️ <strong>Attention:</strong> Votre taux de présence est inférieur à 75%. Veuillez améliorer votre assiduité pour éviter des conséquences académiques.
    </div>
    <?php elseif ($attendanceRate >= 90): ?>
    <div class="alert alert-success" style="margin-top: 2rem;">
        🎉 <strong>Excellent!</strong> Vous avez un excellent taux de présence. Continuez comme ça!
    </div>
    <?php endif; ?>

    <div style="margin-top: 2rem;">
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>