<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';

requireRole('professor');

$db = new Database();
$conn = $db->getConnection();
$professor_id = $_SESSION['user_id'];

$message = '';
$message_type = '';
$selected_session = $_GET['session'] ?? '';

// Handle form submission for marking attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_attendance') {
    // Get session ID from POST form data
    $session_id_post = (int)($_POST['session'] ?? 0);
    
    if ($session_id_post > 0) {
        $session_id = $session_id_post;
        
        // Verify session belongs to this professor's course
        $verify = $conn->prepare('SELECT s.id FROM sessions s JOIN courses c ON s.course_id = c.id WHERE s.id = :sid AND c.professor_id = :pid');
        $verify->execute([':sid' => $session_id, ':pid' => $professor_id]);
        
        if ($verify->fetch()) {
            // Get all attendance records from the form
            $attendance_data = $_POST['attendance'] ?? [];
            $participation_data = $_POST['participation'] ?? [];
            
            $saved_count = 0;
            foreach ($attendance_data as $student_id => $presence) {
                $student_id = (int)$student_id;
                $presence = (int)$presence;
                $participation = (int)($participation_data[$student_id] ?? 0);
                
                // Check if record exists
                $check = $conn->prepare('SELECT id FROM attendance WHERE student_id = :sid AND session_id = :sessid');
                $check->execute([':sid' => $student_id, ':sessid' => $session_id]);
                
                if ($check->fetch()) {
                    // Update
                    $upd = $conn->prepare('UPDATE attendance SET presence = :presence, participation = :participation WHERE student_id = :sid AND session_id = :sessid');
                    $upd->execute([
                        ':presence' => $presence,
                        ':participation' => $participation,
                        ':sid' => $student_id,
                        ':sessid' => $session_id
                    ]);
                } else {
                    // Insert
                    $ins = $conn->prepare('INSERT INTO attendance (student_id, session_id, presence, participation) VALUES (:sid, :sessid, :presence, :participation)');
                    $ins->execute([
                        ':sid' => $student_id,
                        ':sessid' => $session_id,
                        ':presence' => $presence,
                        ':participation' => $participation
                    ]);
                }
                $saved_count++;
            }
            
            $message = "Présences enregistrées avec succès! ($saved_count étudiant(s))";
            $message_type = 'success';
            // Keep the session selected after save
            $selected_session = $session_id;
        } else {
            $message = 'Accès refusé à cette session.';
            $message_type = 'error';
        }
    }
}

// Fetch professor's courses and sessions
$sessions_stmt = $conn->prepare('
    SELECT s.id, s.session_date, s.session_time, s.subject, c.code, c.name, c.id as course_id
    FROM sessions s
    JOIN courses c ON s.course_id = c.id
    WHERE c.professor_id = :pid
    ORDER BY s.session_date DESC, s.session_time DESC
');
$sessions_stmt->execute([':pid' => $professor_id]);
$sessions = $sessions_stmt->fetchAll(PDO::FETCH_ASSOC);

// If a session is selected, fetch students and their attendance for that session
$students = [];
$selected_session_info = null;

if (!empty($selected_session)) {
    $session_id = (int)$selected_session;
    
    // Get session info
    $sess_info = $conn->prepare('
        SELECT s.*, c.code, c.name, c.id as course_id
        FROM sessions s
        JOIN courses c ON s.course_id = c.id
        WHERE s.id = :id AND c.professor_id = :pid
    ');
    $sess_info->execute([':id' => $session_id, ':pid' => $professor_id]);
    $selected_session_info = $sess_info->fetch(PDO::FETCH_ASSOC);
    
    if ($selected_session_info) {
        // Get students in the course's groups
        $stud_stmt = $conn->prepare('
            SELECT DISTINCT s.id, s.student_id, s.first_name, s.last_name, g.group_name
            FROM students s
            JOIN groups g ON s.group_id = g.id
            WHERE g.course_id = :cid
            ORDER BY s.last_name ASC, s.first_name ASC
        ');
        $stud_stmt->execute([':cid' => $selected_session_info['course_id']]);
        $students = $stud_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get existing attendance records for this session
        $att_stmt = $conn->prepare('
            SELECT student_id, presence, participation
            FROM attendance
            WHERE session_id = :sid
        ');
        $att_stmt->execute([':sid' => $session_id]);
        $attendance_records = $att_stmt->fetchAll(PDO::FETCH_ASSOC);
        $attendance_map = [];
        foreach ($attendance_records as $att) {
            $attendance_map[$att['student_id']] = $att;
        }
        
        // Merge attendance data into students array
        foreach ($students as &$student) {
            $student['attendance'] = $attendance_map[$student['id']] ?? ['presence' => 0, 'participation' => 0];
        }
    }
}

require_once '../../includes/header.php';
?>

<div class="container dashboard">
    <div class="dashboard-header">
        <h1>✅ Prendre la Présence</h1>
        <p>Marquer les présences et participations des étudiants</p>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= $message_type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- Session Selection -->
    <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow); margin-bottom: 2rem;">
        <h2 style="color: var(--color-darkest); margin-bottom: 1rem;">📅 Sélectionner une Séance</h2>
        <form method="GET" action="take_attendance.php" style="display: flex; gap: 1rem;">
            <div style="flex: 1;">
                <label for="session">Séance</label>
                <select name="session" id="session" required onchange="this.form.submit()">
                    <option value="">-- Choisir une séance --</option>
                    <?php foreach ($sessions as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= $selected_session == $s['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['code']) ?> - <?= htmlspecialchars($s['subject'] ?: 'Sans sujet') ?> 
                            (<?= date('d/m/Y H:i', strtotime($s['session_date'] . ' ' . $s['session_time'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <!-- Attendance Form -->
    <?php if ($selected_session_info): ?>
    <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 5px 15px var(--shadow);">
        <h2 style="color: var(--color-darkest); margin-bottom: 0.5rem;">
            📋 <?= htmlspecialchars($selected_session_info['code']) ?> - <?= htmlspecialchars($selected_session_info['name']) ?>
        </h2>
        <p style="color: var(--color-dark); margin-bottom: 1.5rem;">
            <strong>Date:</strong> <?= date('d/m/Y', strtotime($selected_session_info['session_date'])) ?> 
            <strong>Heure:</strong> <?= date('H:i', strtotime($selected_session_info['session_time'])) ?>
            <strong>Sujet:</strong> <?= htmlspecialchars($selected_session_info['subject'] ?: '-') ?>
        </p>

        <?php if (empty($students)): ?>
            <p style="text-align: center; color: var(--color-dark); padding: 2rem;">Aucun étudiant inscrit dans ce cours.</p>
        <?php else: ?>
            <form method="POST" action="take_attendance.php">
                <input type="hidden" name="action" value="save_attendance">
                <input type="hidden" name="session" value="<?= htmlspecialchars($selected_session) ?>">
                
                <table style="width: 100%; margin-bottom: 1rem; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--color-dark); color: var(--text-light);">
                            <th style="padding: 1rem; text-align: left;">ID Étudiant</th>
                            <th style="padding: 1rem; text-align: left;">Nom</th>
                            <th style="padding: 1rem; text-align: left;">Prénom</th>
                            <th style="padding: 1rem; text-align: left;">Groupe</th>
                            <th style="padding: 1rem; text-align: center;">Présent</th>
                            <th style="padding: 1rem; text-align: center;">Participation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                        <tr style="border-bottom: 1px solid var(--color-light);">
                            <td style="padding: 1rem;"><?= htmlspecialchars($student['student_id']) ?></td>
                            <td style="padding: 1rem;"><?= htmlspecialchars($student['last_name']) ?></td>
                            <td style="padding: 1rem;"><?= htmlspecialchars($student['first_name']) ?></td>
                            <td style="padding: 1rem;"><?= htmlspecialchars($student['group_name']) ?></td>
                            <td style="padding: 1rem; text-align: center;">
                                <input type="checkbox" 
                                    name="attendance[<?= $student['id'] ?>]" 
                                    value="1"
                                    <?= $student['attendance']['presence'] == 1 ? 'checked' : '' ?>>
                            </td>
                            <td style="padding: 1rem; text-align: center;">
                                <input type="checkbox" 
                                    name="participation[<?= $student['id'] ?>]" 
                                    value="1"
                                    <?= $student['attendance']['participation'] == 1 ? 'checked' : '' ?>>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-success">💾 Enregistrer les Présences</button>
                    <a href="dashboard.php" class="btn btn-secondary">← Retour</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
