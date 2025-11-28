<?php

require_once '../../includes/auth.php';
require_once '../../config/database.php';

requireRole('admin');

$db = new Database();
$conn = $db->getConnection();

// Get statistics
$stats = [];

// Total users
$stmt = $conn->query("SELECT COUNT(*) as count FROM users");
$stats['users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total students
$stmt = $conn->query("SELECT COUNT(*) as count FROM students");
$stats['students'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total courses
$stmt = $conn->query("SELECT COUNT(*) as count FROM courses");
$stats['courses'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total sessions
$stmt = $conn->query("SELECT COUNT(*) as count FROM sessions");
$stats['sessions'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Recent sessions
$stmt = $conn->query("
    SELECT s.*, c.name as course_name, c.code as course_code
    FROM sessions s
    JOIN courses c ON s.course_id = c.id
    ORDER BY s.session_date DESC, s.session_time DESC
    LIMIT 10
");
$recentSessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent users
$stmt = $conn->query("
    SELECT username, email, role, created_at
    FROM users
    ORDER BY created_at DESC
    LIMIT 5
");
$recentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="container dashboard">
    <div class="dashboard-header">
        <h1>👨‍💼 Tableau de Bord Administrateur</h1>
        <p>Bienvenue, <?= htmlspecialchars($_SESSION['username']) ?>!</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>👥 Utilisateurs</h3>
            <div class="stat-value"><?= $stats['users'] ?></div>
            <a href="manage_users.php" class="btn btn-secondary" style="margin-top: 1rem; display: inline-block;">Gérer</a>
        </div>
        
        <div class="stat-card">
            <h3>🎓 Étudiants</h3>
            <div class="stat-value"><?= $stats['students'] ?></div>
        </div>
        
        <div class="stat-card">
            <h3>📚 Cours</h3>
            <div class="stat-value"><?= $stats['courses'] ?></div>
            <a href="manage_courses.php" class="btn btn-secondary" style="margin-top: 1rem; display: inline-block;">Gérer</a>
        </div>
        
        <div class="stat-card">
            <h3>📅 Sessions</h3>
            <div class="stat-value"><?= $stats['sessions'] ?></div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem;">
        <!-- Recent Sessions -->
        <div class="table-container">
            <h2 style="margin-bottom: 1rem; color: var(--color-darkest);">📅 Sessions Récentes</h2>
            <table>
                <thead>
                    <tr>
                        <th>Cours</th>
                        <th>Date</th>
                        <th>Heure</th>
                        <th>Sujet</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentSessions as $session): ?>
                    <tr>
                        <td><?= htmlspecialchars($session['course_code']) ?></td>
                        <td><?= date('d/m/Y', strtotime($session['session_date'])) ?></td>
                        <td><?= date('H:i', strtotime($session['session_time'])) ?></td>
                        <td><?= htmlspecialchars($session['subject']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Recent Users -->
        <div class="table-container">
            <h2 style="margin-bottom: 1rem; color: var(--color-darkest);">👤 Utilisateurs Récents</h2>
            <table>
                <thead>
                    <tr>
                        <th>Nom d'utilisateur</th>
                        <th>Rôle</th>
                        <th>Date création</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentUsers as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td><span style="text-transform: capitalize;"><?= htmlspecialchars($user['role']) ?></span></td>
                        <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top: 2rem; display: flex; gap: 1rem; flex-wrap: wrap;">
        <a href="manage_users.php" class="btn btn-primary">👥 Gérer les utilisateurs</a>
        <a href="manage_students.php" class="btn btn-primary">🎓 Gérer les étudiants</a>
        <a href="manage_courses.php" class="btn btn-primary">📚 Gérer les cours</a>
        <a href="reports.php" class="btn btn-secondary">📊 Rapports</a>
        <a href="review_justifications.php" class="btn btn-secondary">📄 Justifications</a>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>