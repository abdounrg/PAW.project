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
            case 'add':
                $student_id = $_POST['student_id'];
                $first_name = $_POST['first_name'];
                $last_name = $_POST['last_name'];
                $email = $_POST['email'];
                $group_id = !empty($_POST['group_id']) ? (int)$_POST['group_id'] : null;
                
                try {
                    $stmt = $conn->prepare("
                        INSERT INTO students (student_id, first_name, last_name, email, group_id) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$student_id, $first_name, $last_name, $email, $group_id]);
                    $message = "Étudiant ajouté avec succès!";
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = "Erreur: " . $e->getMessage();
                    $messageType = 'error';
                }
                break;
                
            case 'edit':
                $student_record_id = (int)$_POST['student_record_id'];
                $student_id = $_POST['student_id'];
                $first_name = $_POST['first_name'];
                $last_name = $_POST['last_name'];
                $email = $_POST['email'];
                $group_id = !empty($_POST['group_id']) ? (int)$_POST['group_id'] : null;
                
                try {
                    $stmt = $conn->prepare("
                        UPDATE students 
                        SET student_id = ?, first_name = ?, last_name = ?, email = ?, group_id = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$student_id, $first_name, $last_name, $email, $group_id, $student_record_id]);
                    $message = "Étudiant modifié avec succès!";
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = "Erreur: " . $e->getMessage();
                    $messageType = 'error';
                }
                break;
                
            case 'delete':
                $student_record_id = (int)$_POST['student_record_id'];
                try {
                    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
                    $stmt->execute([$student_record_id]);
                    $message = "Étudiant supprimé avec succès!";
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = "Erreur: " . $e->getMessage();
                    $messageType = 'error';
                }
                break;
        }
    }
}

// Get all groups for dropdown
$groups_stmt = $conn->query("SELECT g.id, g.group_name, c.code, c.name FROM groups g JOIN courses c ON g.course_id = c.id ORDER BY c.code, g.group_name");
$groups = $groups_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all students
$students_stmt = $conn->query("
    SELECT s.*, g.group_name, c.code, c.name 
    FROM students s
    LEFT JOIN groups g ON s.group_id = g.id
    LEFT JOIN courses c ON g.course_id = c.id
    ORDER BY s.last_name ASC, s.first_name ASC
");
$students = $students_stmt->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="container dashboard">
    <div class="dashboard-header">
        <h1>🎓 Gestion des Étudiants</h1>
        <p>Ajouter, modifier et gérer les profils d'étudiants</p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <!-- Add Student Form -->
    <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow); margin-bottom: 2rem;">
        <h2 style="margin-bottom: 1rem; color: var(--color-darkest);">➕ Ajouter un étudiant</h2>
        <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <input type="hidden" name="action" value="add">
            
            <div>
                <label for="student_id">ID Étudiant *</label>
                <input type="text" id="student_id" name="student_id" placeholder="ex: STU001" required>
            </div>
            
            <div>
                <label for="first_name">Prénom *</label>
                <input type="text" id="first_name" name="first_name" required>
            </div>
            
            <div>
                <label for="last_name">Nom *</label>
                <input type="text" id="last_name" name="last_name" required>
            </div>
            
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="optional">
            </div>
            
            <div>
                <label for="group_id">Groupe (Cours)</label>
                <select id="group_id" name="group_id">
                    <option value="">-- Aucun groupe --</option>
                    <?php foreach ($groups as $g): ?>
                        <option value="<?= $g['id'] ?>">
                            <?= htmlspecialchars($g['code']) ?> - <?= htmlspecialchars($g['group_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div style="display: flex; align-items: flex-end;">
                <button type="submit" class="btn btn-success">➕ Ajouter</button>
            </div>
        </form>
    </div>

    <!-- Students List -->
    <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow); overflow-x: auto;">
        <h2 style="margin-bottom: 1rem; color: var(--color-darkest);">📋 Liste des étudiants (<?= count($students) ?>)</h2>
        
        <?php if (empty($students)): ?>
            <p style="text-align: center; padding: 2rem; color: var(--color-dark);">Aucun étudiant enregistré.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID Étudiant</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Email</th>
                        <th>Cours</th>
                        <th>Groupe</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['student_id']) ?></td>
                        <td><?= htmlspecialchars($s['last_name']) ?></td>
                        <td><?= htmlspecialchars($s['first_name']) ?></td>
                        <td><?= htmlspecialchars($s['email'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($s['code'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($s['group_name'] ?? 'Aucun') ?></td>
                        <td>
                            <button type="button" class="btn btn-secondary" onclick="editStudent(<?= htmlspecialchars(json_encode($s)) ?>)" style="padding: 0.5rem 1rem; font-size: 0.9rem;">Modifier</button>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="student_record_id" value="<?= $s['id'] ?>">
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Confirmer la suppression?')" style="padding: 0.5rem 1rem; font-size: 0.9rem;">Supprimer</button>
                            </form>
                        </td>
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

<!-- Edit Modal -->
<div id="editModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: white; padding: 2rem; border-radius: 12px; max-width: 500px; width: 90%;">
        <h2 style="color: var(--color-darkest); margin-bottom: 1rem;">✏️ Modifier l'étudiant</h2>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" id="editStudentId" name="student_record_id">
            
            <label>ID Étudiant</label>
            <input type="text" id="editStudentCode" name="student_id" required style="width: 100%; margin-bottom: 1rem;">
            
            <label>Prénom</label>
            <input type="text" id="editFirstName" name="first_name" required style="width: 100%; margin-bottom: 1rem;">
            
            <label>Nom</label>
            <input type="text" id="editLastName" name="last_name" required style="width: 100%; margin-bottom: 1rem;">
            
            <label>Email</label>
            <input type="email" id="editEmail" name="email" style="width: 100%; margin-bottom: 1rem;">
            
            <label>Groupe</label>
            <select id="editGroupId" name="group_id" style="width: 100%; margin-bottom: 1.5rem;">
                <option value="">-- Aucun groupe --</option>
                <?php foreach ($groups as $g): ?>
                    <option value="<?= $g['id'] ?>">
                        <?= htmlspecialchars($g['code']) ?> - <?= htmlspecialchars($g['group_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <div style="display: flex; gap: 1rem;">
                <button type="submit" class="btn btn-success">💾 Enregistrer</button>
                <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Annuler</button>
            </div>
        </form>
    </div>
</div>

<script>
function editStudent(student) {
    document.getElementById('editStudentId').value = student.id;
    document.getElementById('editStudentCode').value = student.student_id;
    document.getElementById('editFirstName').value = student.first_name;
    document.getElementById('editLastName').value = student.last_name;
    document.getElementById('editEmail').value = student.email || '';
    document.getElementById('editGroupId').value = student.group_id || '';
    document.getElementById('editModal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

// Close modal when clicking outside
document.getElementById('editModal').addEventListener('click', function(e) {
    if (e.target === this) closeEditModal();
});
</script>

<?php include '../../includes/footer.php'; ?>
