<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';

requireRole('admin');

$db = new Database();
$conn = $db->getConnection();

// Get filter options
$filter_course = $_GET['course'] ?? '';
$filter_student = $_GET['student'] ?? '';

// Fetch all courses for dropdown
$courses_stmt = $conn->query("SELECT id, code, name FROM courses ORDER BY code");
$courses = $courses_stmt->fetchAll(PDO::FETCH_ASSOC);

// Build query based on filters
$query = "
    SELECT 
        s.id as student_id,
        s.student_id as student_code,
        s.first_name,
        s.last_name,
        c.code as course_code,
        c.name as course_name,
        COUNT(sess.id) as total_sessions,
        SUM(a.presence) as present_count,
        SUM(a.participation) as participation_count
    FROM students s
    LEFT JOIN groups g ON s.group_id = g.id
    LEFT JOIN courses c ON g.course_id = c.id
    LEFT JOIN sessions sess ON sess.course_id = c.id
    LEFT JOIN attendance a ON a.student_id = s.id AND a.session_id = sess.id
    WHERE 1=1
";

$params = [];

if (!empty($filter_course)) {
    $query .= " AND c.id = :course_id";
    $params[':course_id'] = (int)$filter_course;
}

if (!empty($filter_student)) {
    $query .= " AND (s.student_id LIKE :student OR s.first_name LIKE :student OR s.last_name LIKE :student)";
    $params[':student'] = '%' . $filter_student . '%';
}

$query .= " GROUP BY s.id, c.id ORDER BY s.last_name ASC, c.code ASC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics for each row
$processed_reports = [];
foreach ($reports as $row) {
    if ($row['total_sessions'] > 0) {
        $row['attendance_rate'] = round(($row['present_count'] / $row['total_sessions']) * 100, 1);
        $row['participation_rate'] = ($row['present_count'] > 0) ? round(($row['participation_count'] / $row['present_count']) * 100, 1) : 0;
    } else {
        $row['attendance_rate'] = 0;
        $row['participation_rate'] = 0;
    }
    $processed_reports[] = $row;
}

include '../../includes/header.php';
?>

<div class="container dashboard">
    <div class="dashboard-header">
        <h1>📊 Rapports de Présence</h1>
        <p>Rapports détaillés des présences et participations des étudiants</p>
    </div>

    <!-- Filters -->
    <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow); margin-bottom: 2rem;">
        <h2 style="color: var(--color-darkest); margin-bottom: 1rem;">🔍 Filtres</h2>
        <form method="GET" action="reports.php" style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
            <div>
                <label for="course">Cours</label>
                <select name="course" id="course">
                    <option value="">-- Tous les cours --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $filter_course == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['code']) ?> - <?= htmlspecialchars($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="student">Étudiant (ID, Nom, Prénom)</label>
                <input type="text" name="student" id="student" placeholder="Rechercher..." value="<?= htmlspecialchars($filter_student) ?>">
            </div>
            <div style="display: flex; align-items: flex-end;">
                <button type="submit" class="btn btn-primary">Filtrer</button>
                <a href="reports.php" class="btn btn-secondary" style="margin-left: 0.5rem;">Réinitialiser</a>
            </div>
        </form>
    </div>

    <!-- Reports Table -->
    <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow); overflow-x: auto;">
        <h2 style="color: var(--color-darkest); margin-bottom: 1rem;">📋 Résultats (<?= count($processed_reports) ?>)</h2>
        
        <?php if (empty($processed_reports)): ?>
            <p style="text-align: center; color: var(--color-dark); padding: 2rem;">Aucun résultat trouvé.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID Étudiant</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Cours</th>
                        <th>Sessions</th>
                        <th>Présences</th>
                        <th>Taux Présence</th>
                        <th>Participations</th>
                        <th>Taux Participation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($processed_reports as $report): ?>
                    <tr style="<?= $report['attendance_rate'] < 75 ? 'background-color: #FFE4E4;' : '' ?>">
                        <td><?= htmlspecialchars($report['student_code']) ?></td>
                        <td><?= htmlspecialchars($report['last_name']) ?></td>
                        <td><?= htmlspecialchars($report['first_name']) ?></td>
                        <td><?= htmlspecialchars($report['course_code']) ?> - <?= htmlspecialchars($report['course_name']) ?></td>
                        <td><?= $report['total_sessions'] ?></td>
                        <td><?= $report['present_count'] ?? 0 ?></td>
                        <td>
                            <span style="<?= $report['attendance_rate'] >= 75 ? 'color: #7D8B3F;' : 'color: #9B4F4F;' ?> font-weight: bold;">
                                <?= $report['attendance_rate'] ?>%
                            </span>
                        </td>
                        <td><?= $report['participation_count'] ?? 0 ?></td>
                        <td>
                            <span style="<?= $report['participation_rate'] >= 50 ? 'color: #7D8B3F;' : 'color: #D4A574;' ?> font-weight: bold;">
                                <?= $report['participation_rate'] ?>%
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Summary Stats -->
    <div style="margin-top: 2rem;">
        <div class="stats-grid">
            <div class="stat-card">
                <h3>📊 Statistiques Globales</h3>
                <?php 
                    $total_attendance = 0;
                    $total_sessions = 0;
                    $total_students = count(array_unique(array_column($processed_reports, 'student_id')));
                    
                    foreach ($processed_reports as $r) {
                        $total_attendance += $r['present_count'] ?? 0;
                        $total_sessions += $r['total_sessions'] ?? 0;
                    }
                    
                    $global_rate = $total_sessions > 0 ? round(($total_attendance / $total_sessions) * 100, 1) : 0;
                ?>
                <p><strong>Étudiants:</strong> <?= $total_students ?></p>
                <p><strong>Sessions totales:</strong> <?= $total_sessions ?></p>
                <p><strong>Taux global:</strong> <span style="color: #7D8B3F; font-weight: bold;"><?= $global_rate ?>%</span></p>
            </div>
        </div>
    </div>

    <div style="margin-top: 2rem;">
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
