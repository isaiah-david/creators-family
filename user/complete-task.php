<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if not logged in or not a user
if (!isLoggedIn() || $_SESSION['user_type'] !== 'user') {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Validate task ID
if (!isset($_GET['id'])) {
    redirect('tasks.php');
}

$task_id = intval($_GET['id']);

// Fetch task details
$stmt = $pdo->prepare("
    SELECT t.*, 
           c.platform, c.link, c.engagement_type, 
           u.full_name AS creator_name
    FROM tasks t
    JOIN content c ON t.content_id = c.id
    JOIN users u ON c.creator_id = u.id
    WHERE t.id = ? AND t.user_id = ?
");
$stmt->execute([$task_id, $user_id]);
$task = $stmt->fetch(PDO::FETCH_ASSOC);

// If task not found or not pending
if (!$task || $task['status'] !== 'pending') {
    redirect('tasks.php');
}

// Process form submission
$success_message = "";
$error_message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_FILES['proof']) || $_FILES['proof']['error'] !== 0) {
        $error_message = "Please upload a valid image as proof.";
    } else {
        $image = $_FILES['proof'];
        $ext = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png'];

        if (!in_array($ext, $allowed)) {
            $error_message = "Invalid file type. Only JPG, JPEG, PNG allowed.";
        } else {

            $new_filename = "proof_" . time() . "_" . rand(1000,9999) . "." . $ext;
            $upload_path = "../uploads/proofs/" . $new_filename;
            move_uploaded_file($image['tmp_name'], $upload_path);

            $update = $pdo->prepare("
                UPDATE tasks 
                SET status = 'submitted', proof_image = ?, submitted_at = NOW() 
                WHERE id = ? AND user_id = ?
            ");
            $update->execute([$new_filename, $task_id, $user_id]);

            $success_message = "Your task has been submitted successfully!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Task - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f5f7fc;
            font-family: 'Inter', sans-serif;
        }

        .task-container {
            max-width: 720px;
            margin: 60px auto;
        }

        .task-header {
            background: linear-gradient(135deg, #4361ee, #5a73ff);
            color: white;
            padding: 35px;
            border-radius: 18px 18px 0 0;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .task-card {
            background: white;
            padding: 30px;
            border-radius: 0 0 18px 18px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
        }

        .platform-pill {
            padding: 8px 18px;
            background: #f1f1f1;
            border-radius: 30px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }

        .reward-box {
            background: linear-gradient(135deg, #ff9a00, #ff6a00);
            padding: 10px 18px;
            border-radius: 30px;
            color: white;
            font-weight: bold;
            font-size: 0.95rem;
        }

        .upload-area {
            border: 2px dashed #c7c7c7;
            border-radius: 12px;
            text-align: center;
            padding: 30px;
            transition: 0.3s;
        }

        .upload-area:hover {
            border-color: #4361ee;
            background: #f0f4ff;
        }

        .btn-primary {
            background: #4361ee;
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
        }
    </style>
</head>

<body>

<div class="task-container">

    <!-- Header -->
    <div class="task-header">
        <h2 class="mb-1"><i class="fas fa-tasks"></i> Complete Task</h2>
        <p class="mb-0 opacity-75">Follow the instructions below to finish your assigned task</p>
    </div>

    <!-- Card -->
    <div class="task-card">

        <?php if ($success_message): ?>
            <div class="alert alert-success text-center">
                <i class="fas fa-check-circle fa-lg me-2"></i><?php echo $success_message; ?>
            </div>

            <a href="my-tasks.php" class="btn btn-primary w-100 mt-3">
                <i class="fas fa-list-check me-1"></i> View My Tasks
            </a>

        <?php else: ?>

            <?php if ($error_message): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-1"></i>
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="platform-pill">
                    <i class="fab fa-<?php echo $task['platform']; ?> fa-lg"></i>
                    <?php echo ucfirst($task['platform']); ?>
                </div>

                <div class="reward-box">
                    + <?php echo $task['points_earned']; ?>Fire Points
                </div>
            </div>

            <p><strong>Creator:</strong> <?php echo htmlspecialchars($task['creator_name']); ?></p>

            <p>
                <strong>Required Action:</strong>  
                <?php echo ucfirst($task['engagement_type']); ?>
            </p>

            <p>
                <strong>Content Link:</strong><br>
                <a href="<?php echo $task['link']; ?>" class="text-primary fw-semibold" target="_blank">
                    <?php echo $task['link']; ?>
                </a>
            </p>

            <hr class="my-4">

            <form method="POST" enctype="multipart/form-data">

                <label class="form-label fw-semibold mb-2">Upload Screenshot Proof</label>

                <div class="upload-area mb-3">
                    <i class="fas fa-cloud-upload-alt fa-3x text-secondary mb-2"></i>
                    <p class="mb-1">Drag & Drop or Click to Upload</p>
                    <p class="small text-muted">Accepted: JPG, JPEG, PNG</p>
                    <input type="file" name="proof" class="form-control mt-3" required>
                </div>

                <button class="btn btn-primary w-100">
                    <i class="fas fa-upload me-1"></i> Submit Task
                </button>

            </form>

        <?php endif; ?>

    </div>
</div>

</body>
</html>
