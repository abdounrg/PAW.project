<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';

requireRole('student');

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$message = '';
$message_type = '';

// Get student info
$user_stmt = $conn->prepare('SELECT username, email FROM users WHERE id = ?');
$user_stmt->execute([$user_id]);
$user_row = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Find student record
$student = null;
if ($user_row) {
    $stmt = $conn->prepare("SELECT id, student_id, first_name, last_name FROM students WHERE student_id = :username LIMIT 1");
    $stmt->execute([':username' => $user_row['username']]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student && !empty($user_row['email'])) {
        $stmt = $conn->prepare("SELECT id, student_id, first_name, last_name FROM students WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $user_row['email']]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

if (!$student) {
    require_once '../../includes/header.php';
    echo "<div class='container' style='margin: 2rem 0;'><div class='alert alert-error'>Profil étudiant non trouvé.</div></div>";
    require_once '../../includes/footer.php';
    exit();
}

$student_id = $student['id'];

// Handle file upload for justification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_justification') {
    $session_id = (int)($_POST['session_id'] ?? 0);
    
    if ($session_id > 0 && isset($_FILES['justification_file'])) {
        $file = $_FILES['justification_file'];
        
        // Validate file
        $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $message = 'Erreur lors du téléchargement: ' . $file['error'];
            $message_type = 'error';
        } elseif (!in_array($file_ext, $allowed_extensions)) {
            $message = 'Format de fichier non autorisé. Formats acceptés: ' . implode(', ', $allowed_extensions);
            $message_type = 'error';
        } elseif ($file['size'] > $max_size) {
            $message = 'Le fichier est trop volumineux (max 5MB).';
            $message_type = 'error';
        } else {
            // Create upload path
            $uploads_dir = __DIR__ . '/../../uploads/justifications';
            if (!is_dir($uploads_dir)) {
                mkdir($uploads_dir, 0755, true);
            }
            
            // Generate unique filename
            $filename = 'justification_' . $student_id . '_' . $session_id . '_' . time() . '.' . $file_ext;
            $filepath = $uploads_dir . '/' . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Check if justification already exists for this student-session
                $check = $conn->prepare('SELECT id FROM justifications WHERE student_id = :sid AND session_id = :sessid');
                $check->execute([':sid' => $student_id, ':sessid' => $session_id]);
                
                if ($check->fetch()) {
                    // Update existing
                    $upd = $conn->prepare('UPDATE justifications SET file_path = :file_path, uploaded_at = NOW() WHERE student_id = :sid AND session_id = :sessid');
                    $upd->execute([':file_path' => 'uploads/justifications/' . $filename, ':sid' => $student_id, ':sessid' => $session_id]);
                } else {
                    // Insert new
                    $ins = $conn->prepare('INSERT INTO justifications (student_id, session_id, file_path) VALUES (:sid, :sessid, :file_path)');
                    $ins->execute([':sid' => $student_id, ':sessid' => $session_id, ':file_path' => 'uploads/justifications/' . $filename]);
                }
                
                $message = 'Justification ajoutée avec succès!';
                $message_type = 'success';
            } else {
                $message = 'Erreur lors de la sauvegarde du fichier.';
                $message_type = 'error';
            }
        }
    }
}

// Handle justification deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['justification_id'])) {
    $justification_id = (int)$_GET['justification_id'];
    
    // Verify ownership
    $check = $conn->prepare('SELECT file_path FROM justifications WHERE id = :id AND student_id = :sid');
    $check->execute([':id' => $justification_id, ':sid' => $student_id]);
    $just = $check->fetch(PDO::FETCH_ASSOC);
    
    if ($just) {
        // Delete file
        $file_path = __DIR__ . '/../../' . $just['file_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        
        // Delete record
        $del = $conn->prepare('DELETE FROM justifications WHERE id = :id');
        $del->execute([':id' => $justification_id]);
        
        $message = 'Justification supprimée avec succès!';
        $message_type = 'success';
    }
}

// Get student's absent sessions (presence = 0 or NULL and no justification yet)
$sessions_stmt = $conn->prepare("
    SELECT DISTINCT s.id, s.session_date, s.session_time, s.subject, 
           c.code, c.name,
           a.presence, a.participation,
           j.id as justification_id, j.file_path
    FROM sessions s
    JOIN courses c ON s.course_id = c.id
    LEFT JOIN attendance a ON a.session_id = s.id AND a.student_id = :sid
    LEFT JOIN justifications j ON j.session_id = s.id AND j.student_id = :sid
    WHERE (a.presence = 0 OR a.presence IS NULL)
    ORDER BY s.session_date DESC, s.session_time DESC
");
$sessions_stmt->execute([':sid' => $student_id]);
$absent_sessions = $sessions_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all justifications for this student
$justifications_stmt = $conn->prepare("
    SELECT j.*, s.session_date, s.session_time, s.subject,
           c.code, c.name
    FROM justifications j
    JOIN sessions s ON j.session_id = s.id
    JOIN courses c ON s.course_id = c.id
    WHERE j.student_id = :sid
    ORDER BY j.uploaded_at DESC
");
$justifications_stmt->execute([':sid' => $student_id]);
$justifications = $justifications_stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../../includes/header.php';
?>

<div class="container dashboard">
    <div class="dashboard-header">
        <h1>📄 Justifications d'Absence</h1>
        <p><?= htmlspecialchars($student['first_name']) ?> <?= htmlspecialchars($student['last_name']) ?></p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $message_type ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <!-- Add Justification Form -->
    <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow); margin-bottom: 2rem;">
        <h2 style="color: var(--color-darkest); margin-bottom: 1rem;">➕ Ajouter une Justification</h2>
        
        <?php if (empty($absent_sessions)): ?>
            <p style="color: var(--color-dark);">Aucune absence à justifier.</p>
        <?php else: ?>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_justification">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                    <div>
                        <label for="session_id">Séance *</label>
                        <select name="session_id" id="session_id" required>
                            <option value="">-- Choisir une séance --</option>
                            <?php foreach ($absent_sessions as $s): ?>
                                <?php if (is_null($s['justification_id'])): // Only show sessions without justification ?>
                                <option value="<?= $s['id'] ?>">
                                    <?= htmlspecialchars($s['code']) ?> - <?= htmlspecialchars($s['subject'] ?: 'Sans sujet') ?>
                                    (<?= date('d/m/Y', strtotime($s['session_date'])) ?>)
                                </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="justification_file">Fichier (PDF, DOC, JPG, PNG - Max 5MB) *</label>
                        <input type="file" name="justification_file" id="justification_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success">📤 Télécharger Justification</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Justifications List -->
    <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow);">
        <h2 style="color: var(--color-darkest); margin-bottom: 1rem;">📋 Mes Justifications (<?= count($justifications) ?>)</h2>
        
        <?php if (empty($justifications)): ?>
            <p style="text-align: center; color: var(--color-dark); padding: 2rem;">Aucune justification soumise.</p>
        <?php else: ?>
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: var(--color-dark); color: var(--text-light);">
                        <th style="padding: 1rem; text-align: left;">Cours</th>
                        <th style="padding: 1rem; text-align: left;">Séance</th>
                        <th style="padding: 1rem; text-align: left;">Date Absence</th>
                        <th style="padding: 1rem; text-align: left;">Fichier</th>
                        <th style="padding: 1rem; text-align: left;">Envoyé le</th>
                        <th style="padding: 1rem; text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($justifications as $j): ?>
                    <tr style="border-bottom: 1px solid var(--color-light);">
                        <td style="padding: 1rem;"><?= htmlspecialchars($j['code']) ?></td>
                        <td style="padding: 1rem;"><?= htmlspecialchars($j['subject'] ?: 'Sans sujet') ?></td>
                        <td style="padding: 1rem;"><?= date('d/m/Y H:i', strtotime($j['session_date'] . ' ' . $j['session_time'])) ?></td>
                        <td style="padding: 1rem;">
                            <a href="<?= htmlspecialchars($j['file_path']) ?>" download style="color: var(--color-dark); text-decoration: underline;">
                                📥 Télécharger
                            </a>
                        </td>
                        <td style="padding: 1rem;"><?= date('d/m/Y H:i', strtotime($j['uploaded_at'])) ?></td>
                        <td style="padding: 1rem; text-align: center;">
                            <a href="justifications.php?action=delete&justification_id=<?= $j['id'] ?>" class="btn btn-danger" onclick="return confirm('Supprimer cette justification?')" style="padding: 0.5rem 1rem; font-size: 0.9rem;">🗑️ Supprimer</a>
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

<?php require_once '../../includes/footer.php'; ?>
