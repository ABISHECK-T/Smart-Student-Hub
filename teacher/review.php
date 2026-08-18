<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_login(['teacher']);
$user = current_user();

$id = (int)($_GET['id'] ?? 0);

// Load activity only if belongs to teacher's department
$stmt = $mysqli->prepare('SELECT a.*, u.name AS student_name, u.department FROM activities a JOIN users u ON a.student_id = u.id WHERE a.id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$act = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$act || $act['department'] !== $user['department']) {
    http_response_code(404);
    die('Activity not found');
}

$errors = [];
$success = null;

if (is_post()) {
    $decision = $_POST['decision'] ?? '';
    $comment = sanitize_string($_POST['comment'] ?? '');
    if (!in_array($decision, ['approved','rejected'], true)) {
        $errors[] = 'Invalid decision.';
    }
    if (empty($errors)) {
        $stmt = $mysqli->prepare('UPDATE activities SET status = ?, reviewer_id = ?, review_comment = ? WHERE id = ?');
        $stmt->bind_param('sisi', $decision, $user['id'], $comment, $id);
        if ($stmt->execute()) {
            $success = 'Updated successfully.';
        } else {
            $errors[] = 'Update failed.';
        }
        $stmt->close();
    }
}

$title = 'Review Activity';
include __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-8">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Review Activity</h5>
        <p><strong>Student:</strong> <?php echo htmlspecialchars($act['student_name']); ?></p>
        <p><strong>Title:</strong> <?php echo htmlspecialchars($act['title']); ?></p>
        <p><strong>Description:</strong><br><?php echo nl2br(htmlspecialchars($act['description'])); ?></p>
        <?php if ($act['file_path']): ?>
          <p><a href="<?php echo htmlspecialchars($act['file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary">View Certificate</a></p>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?php echo $e; ?></li><?php endforeach; ?></ul>
          </div>
        <?php elseif ($success): ?>
          <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <form method="post">
          <div class="mb-3">
            <label class="form-label">Comment (optional)</label>
            <textarea name="comment" class="form-control" rows="3"></textarea>
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-success" name="decision" value="approved" type="submit">Approve</button>
            <button class="btn btn-danger" name="decision" value="rejected" type="submit">Reject</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>