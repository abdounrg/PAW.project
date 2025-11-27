<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('professor');
require_once __DIR__ . '/../../config/database.php';

$user = getUserInfo();
$db = new Database();
$conn = $db->getConnection();
$professor_id = $user['id'];

// Fetch professor courses
$stmt = $conn->prepare('SELECT id, code, name FROM courses WHERE professor_id = :pid');
$stmt->execute([':pid' => $professor_id]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle POST actions (create / update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $course_id = (int)($_POST['course_id'] ?? 0);
        $session_date = $_POST['session_date'] ?? '';
        $session_time = $_POST['session_time'] ?? null;
        $subject = $_POST['subject'] ?? null;

        // Verify the course belongs to this professor
        $check = $conn->prepare('SELECT COUNT(*) FROM courses WHERE id = :cid AND professor_id = :pid');
        $check->execute([':cid' => $course_id, ':pid' => $professor_id]);
        if ($check->fetchColumn() > 0) {
            $ins = $conn->prepare('INSERT INTO sessions (course_id, session_date, session_time, subject) VALUES (:course_id, :session_date, :session_time, :subject)');
            $ins->execute([
                ':course_id' => $course_id,
                ':session_date' => $session_date,
                ':session_time' => $session_time,
                ':subject' => $subject
            ]);
            header('Location: manage_sessions.php');
            exit();
        } else {
            $error = 'Cours invalide ou non autorisé.';
        }
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $course_id = (int)($_POST['course_id'] ?? 0);
        $session_date = $_POST['session_date'] ?? '';
        $session_time = $_POST['session_time'] ?? null;
        $subject = $_POST['subject'] ?? null;

        // Verify session ownership via course
        $s = $conn->prepare('SELECT course_id FROM sessions WHERE id = :id');
        $s->execute([':id' => $id]);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $check = $conn->prepare('SELECT COUNT(*) FROM courses WHERE id = :cid AND professor_id = :pid');
            $check->execute([':cid' => $course_id, ':pid' => $professor_id]);
            if ($check->fetchColumn() > 0) {
                $upd = $conn->prepare('UPDATE sessions SET course_id = :course_id, session_date = :session_date, session_time = :session_time, subject = :subject WHERE id = :id');
                $upd->execute([
                    ':course_id' => $course_id,
                    ':session_date' => $session_date,
                    ':session_time' => $session_time,
                    ':subject' => $subject,
                    ':id' => $id
                ]);
                header('Location: manage_sessions.php');
                exit();
            } else {
                $error = 'Vous n\'êtes pas autorisé à modifier cette session.';
            }
        } else {
            $error = 'Session introuvable.';
        }
    }
}

// Handle delete via GET (simple flow)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $s = $conn->prepare('SELECT course_id FROM sessions WHERE id = :id');
    $s->execute([':id' => $id]);
    $row = $s->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $check = $conn->prepare('SELECT COUNT(*) FROM courses WHERE id = :cid AND professor_id = :pid');
        $check->execute([':cid' => $row['course_id'], ':pid' => $professor_id]);
        if ($check->fetchColumn() > 0) {
            $d = $conn->prepare('DELETE FROM sessions WHERE id = :id');
            $d->execute([':id' => $id]);
        }
    }
    header('Location: manage_sessions.php');
    exit();
}

// If editing, fetch session data
$editing = false;
$editSession = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $s = $conn->prepare('SELECT s.* FROM sessions s JOIN courses c ON s.course_id = c.id WHERE s.id = :id AND c.professor_id = :pid');
    $s->execute([':id' => $id, ':pid' => $professor_id]);
    $editSession = $s->fetch(PDO::FETCH_ASSOC);
    if ($editSession) {
        $editing = true;
    }
}

// Fetch all sessions for this professor
$stmt2 = $conn->prepare('SELECT s.*, c.name AS course_name, c.code AS course_code FROM sessions s JOIN courses c ON s.course_id = c.id WHERE c.professor_id = :pid ORDER BY s.session_date DESC, s.session_time DESC');
$stmt2->execute([':pid' => $professor_id]);
$sessions = $stmt2->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="dashboard-header">
    <h1>📅 Gérer les séances</h1>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-error" style="margin-bottom: 1rem;"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($editing && $editSession): ?>
    <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow); margin-bottom: 2rem;">
        <h2 style="color: var(--color-darkest); margin-bottom: 1rem;">Modifier la session #<?= $editSession['id'] ?></h2>
        <form method="post" action="manage_sessions.php">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= $editSession['id'] ?>">
            <label>Cours
                <select name="course_id">
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $c['id'] == $editSession['course_id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['code']) ?> - <?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Date <input type="date" name="session_date" value="<?= htmlspecialchars($editSession['session_date']) ?>"></label>
            <label>Heure <input type="time" name="session_time" value="<?= htmlspecialchars($editSession['session_time']) ?>"></label>
            <label>Sujet <input type="text" name="subject" value="<?= htmlspecialchars($editSession['subject']) ?>"></label>
            <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                <button type="submit" class="btn btn-success">Mettre à jour</button>
                <a href="manage_sessions.php" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
<?php else: ?>
    <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow); margin-bottom: 2rem;">
        <h2 style="color: var(--color-darkest); margin-bottom: 1rem;">Créer une nouvelle session</h2>
        <form method="post" action="manage_sessions.php">
            <input type="hidden" name="action" value="create">
            <label>Cours
                <select name="course_id" required>
                    <option value="">-- Choisir un cours --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['code']) ?> - <?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Date <input type="date" name="session_date" required></label>
            <label>Heure <input type="time" name="session_time"></label>
            <label>Sujet <input type="text" name="subject"></label>
            <button type="submit" class="btn btn-success">Créer</button>
        </form>
    </div>
<?php endif; ?>

<div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow);">
    <h2 style="color: var(--color-darkest); margin-bottom: 1rem;">📋 Liste des séances</h2>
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
                    <td><?= htmlspecialchars($s['course_code']) ?> - <?= htmlspecialchars($s['course_name']) ?></td>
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
