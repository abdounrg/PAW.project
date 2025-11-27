<?php

require_once '../../includes/auth.php';
require_once '../../config/database.php';

requireRole('admin');

$db = new Database();
$conn = $db->getConnection();

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_course':
                $code = $_POST['code'];
                $name = $_POST['name'];
                $professorId = $_POST['professor_id'];
                
                try {
                    $stmt = $conn->prepare("INSERT INTO courses (code, name, professor_id) VALUES (?, ?, ?)");
                    $stmt->execute([$code, $name, $professorId]);
                    $message = "Cours ajouté avec succès!";
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = "Erreur: " . $e->getMessage();
                    $messageType = 'error';
                }
                break;
                
            case 'add_group':
                $courseId = $_POST['course_id'];
                $groupName = $_POST['group_name'];
                
                try {
                    $stmt = $conn->prepare("INSERT INTO groups (course_id, group_name) VALUES (?, ?)");
                    $stmt->execute([$courseId, $groupName]);
                    $message = "Groupe ajouté avec succès!";
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = "Erreur: " . $e->getMessage();
                    $messageType = 'error';
                }
                break;
                
            case 'delete_course':
                $courseId = $_POST['course_id'];
                try {
                    $stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
                    $stmt->execute([$courseId]);
                    $message = "Cours supprimé avec succès!";
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = "Erreur: " . $e->getMessage();
                    $messageType = 'error';
                }
                break;
        }
    }
}

// Get all professors
$stmt = $conn->query("SELECT id, username FROM users WHERE role = 'professor' ORDER BY username");
$professors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all courses with professor info and group count
$stmt = $conn->query("
    SELECT c.*, u.username as professor_name, COUNT(g.id) as group_count
    FROM courses c
    LEFT JOIN users u ON c.professor_id = u.id
    LEFT JOIN groups g ON c.id = g.course_id
    GROUP BY c.id
    ORDER BY c.created_at DESC
");
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all groups
$stmt = $conn->query("
    SELECT g.*, c.name as course_name, c.code as course_code
    FROM groups g
    JOIN courses c ON g.course_id = c.id
    ORDER BY c.code, g.group_name
");
$groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="container dashboard">
    <div class="dashboard-header">
        <h1>📚 Gestion des Cours</h1>
        <p>Gérer tous les cours et groupes</p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
        <!-- Add Course Form -->
        <div class="table-container">
            <h2 style="margin-bottom: 1rem; color: var(--color-darkest);">➕ Ajouter un cours</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_course">
                <div class="form-group">
                    <label>Code du cours</label>
                    <input type="text" name="code" class="form-control" placeholder="Ex: CS101" required>
                </div>
                <div class="form-group">
                    <label>Nom du cours</label>
                    <input type="text" name="name" class="form-control" placeholder="Ex: Introduction to CS" required>
                </div>
                <div class="form-group">
                    <label>Professeur</label>
                    <select name="professor_id" class="form-control" required>
                        <option value="">Sélectionner un professeur</option>
                        <?php foreach ($professors as $prof): ?>
                        <option value="<?= $prof['id'] ?>"><?= htmlspecialchars($prof['username']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Ajouter le cours</button>
            </form>
        </div>

        <!-- Add Group Form -->
        <div class="table-container">
            <h2 style="margin-bottom: 1rem; color: var(--color-darkest);">➕ Ajouter un groupe</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_group">
                <div class="form-group">
                    <label>Cours</label>
                    <select name="course_id" class="form-control" required>
                        <option value="">Sélectionner un cours</option>
                        <?php foreach ($courses as $course): ?>
                        <option value="<?= $course['id'] ?>"><?= htmlspecialchars($course['code']) ?> - <?= htmlspecialchars($course['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nom du groupe</label>
                    <input type="text" name="group_name" class="form-control" placeholder="Ex: Group A" required>
                </div>
                <button type="submit" class="btn btn-primary">Ajouter le groupe</button>
            </form>
        </div>
    </div>

    <!-- Courses List -->
    <div class="table-container" style="margin-bottom: 2rem;">
        <h2 style="margin-bottom: 1rem; color: var(--color-darkest);">📋 Liste des cours</h2>
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Nom du cours</th>
                    <th>Professeur</th>
                    <th>Groupes</th>
                    <th>Date création</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($courses as $course): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($course['code']) ?></strong></td>
                    <td><?= htmlspecialchars($course['name']) ?></td>
                    <td><?= htmlspecialchars($course['professor_name'] ?? 'Non assigné') ?></td>
                    <td><?= $course['group_count'] ?> groupe(s)</td>
                    <td><?= date('d/m/Y', strtotime($course['created_at'])) ?></td>
                    <td>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr ? Cela supprimera aussi les groupes et sessions.');">
                            <input type="hidden" name="action" value="delete_course">
                            <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                            <button type="submit" class="btn btn-danger" style="padding: 0.5rem 1rem; font-size: 0.9rem;">Supprimer</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Groups List -->
    <div class="table-container">
        <h2 style="margin-bottom: 1rem; color: var(--color-darkest);">👥 Liste des groupes</h2>
        <table>
            <thead>
                <tr>
                    <th>Cours</th>
                    <th>Nom du groupe</th>
                    <th>Date création</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($groups as $group): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($group['course_code']) ?></strong></td>
                    <td><?= htmlspecialchars($group['group_name']) ?></td>
                    <td><?= date('d/m/Y', strtotime($group['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top: 2rem;">
        <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>