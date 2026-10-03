<?php
session_start();
include "../config/db.php";
include "../config/lang_core.php";

if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'adopter') {
    header("Location: ../public/login.php");
    exit();
}

$requestID = isset($_GET['req_id']) ? intval($_GET['req_id']) : 0;
$userID = $_SESSION['user']['userID'];

$verifyQuery = $conn->prepare("
    SELECT ar.adoptionRequestID, p.name as petName, p.breed, 
           (SELECT filePath FROM petphoto pp WHERE pp.petID = p.petID LIMIT 1) as petImage
    FROM adoptionrequest ar
    JOIN pet p ON ar.petID = p.petID
    JOIN adopter a ON ar.adopterID = a.adopterID
    WHERE ar.adoptionRequestID = ? AND a.userID = ? AND ar.status = 'Adopted'
");
$verifyQuery->bind_param("ii", $requestID, $userID);
$verifyQuery->execute();
$requestData = $verifyQuery->get_result()->fetch_assoc();

if (!$requestData) {
    die("Error: Record not found.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rating = intval($_POST['rating']);
    $comments = $_POST['comments'];
    $createdAt = date('Y-m-d H:i:s');

    $insert = $conn->prepare("INSERT INTO feedback (adoptionRequestID, rating, comments, createdAt) VALUES (?, ?, ?, ?)");
    $insert->bind_param("iiss", $requestID, $rating, $comments, $createdAt);

    if ($insert->execute()) {
        header("Location: dashboard.php?tab=adoption_history&success=1");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $lang['share_story_title'] ?? 'Share Your Story' ?> - <?= htmlspecialchars($requestData['petName']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --glass-bg: rgba(255, 255, 255, 0.95);
        }

        body { 
            background: var(--primary-gradient);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-image: url("data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M20 22.5c1.38 0 2.5-1.12 2.5-2.5s-1.12-2.5-2.5-2.5-2.5 1.12-2.5 2.5 1.12 2.5 2.5 2.5zm5-5.5c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm-10 0c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm5 11c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4z' fill='%230d6efd' fill-opacity='0.05' fill-rule='evenodd'/%3E%3C/svg%3E");
            background-attachment: fixed;
        }

        .feedback-container {
            max-width: 550px;
            width: 100%;
            margin: auto;
            animation: fadeIn 0.6s ease-out;
        }

        .feedback-card {
            background: var(--glass-bg);
            border-radius: 30px;
            border: none;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            overflow: hidden;
        }

        .pet-header {
            background: #f8f9fa;
            padding: 30px;
            text-align: center;
            border-bottom: 1px solid #eee;
        }

        .pet-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }

        .star-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: center;
            gap: 10px;
        }
        .star-rating input { display: none; }
        .star-rating label {
            font-size: 3rem;
            color: #e9ecef;
            cursor: pointer;
            transition: all 0.2s ease-in-out;
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #ffc107;
            transform: scale(1.1);
            text-shadow: 0 0 10px rgba(255, 193, 7, 0.3);
        }

        .form-control {
            border-radius: 15px;
            padding: 15px;
            border: 2px solid #f1f3f5;
            transition: 0.3s;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: none;
            background: #fff;
        }

        .btn-submit {
            background: var(--primary-gradient);
            border: none;
            border-radius: 15px;
            padding: 15px;
            font-weight: 700;
            letter-spacing: 0.5px;
            transition: 0.3s;
            color: white;
        }
        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(118, 75, 162, 0.3);
            color: white;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<div class="position-absolute top-0 end-0 p-3">
    <div class="dropdown">
        <a href="#" class="btn btn-light bg-white bg-opacity-25 text-white border-0 dropdown-toggle rounded-pill px-3" data-bs-toggle="dropdown">
            <i class="bi bi-globe me-1"></i> <?= strtoupper($_SESSION['lang']) ?>
        </a>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
            <li><a class="dropdown-item" href="?req_id=<?= $requestID ?>&lang=en">English</a></li>
            <li><a class="dropdown-item" href="?req_id=<?= $requestID ?>&lang=ms">Bahasa Melayu</a></li>
            <li><a class="dropdown-item" href="?req_id=<?= $requestID ?>&lang=zh">中文</a></li> </ul>
        </ul>
    </div>
</div>

<div class="container feedback-container py-5">
    <div class="card feedback-card">
        <div class="pet-header">
            <?php 
                $petImg = !empty($requestData['petImage']) ? "../uploads/pets/".$requestData['petImage'] : "https://via.placeholder.com/100";
            ?>
            <img src="<?= $petImg ?>" class="pet-avatar" alt="Pet">
            <h4 class="fw-bold mb-1"><?= $lang['how_is_pet'] ?? "How's" ?> <?= htmlspecialchars($requestData['petName']) ?> <?= $lang['doing'] ?? "doing?" ?></h4>
            <p class="text-muted small mb-0"><?= htmlspecialchars($requestData['breed']) ?> <?= $lang['adoption_success'] ?? 'Adoption Success Story' ?></p>
        </div>

        <div class="card-body p-4 p-md-5">
            <form method="POST">
                <div class="text-center mb-5">
                    <label class="form-label d-block fw-bold text-uppercase small tracking-wider mb-3"><?= $lang['overall_experience'] ?? 'Overall Experience' ?></label>
                    <div class="star-rating">
                        <input type="radio" id="star5" name="rating" value="5" required /><label for="star5" class="bi bi-star-fill"></label>
                        <input type="radio" id="star4" name="rating" value="4" /><label for="star4" class="bi bi-star-fill"></label>
                        <input type="radio" id="star3" name="rating" value="3" /><label for="star3" class="bi bi-star-fill"></label>
                        <input type="radio" id="star2" name="rating" value="2" /><label for="star2" class="bi bi-star-fill"></label>
                        <input type="radio" id="star1" name="rating" value="1" /><label for="star1" class="bi bi-star-fill"></label>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="comments" class="form-label fw-bold small text-uppercase"><?= $lang['your_adoption_story'] ?? 'Your Adoption Story' ?></label>
                    <textarea class="form-control" id="comments" name="comments" rows="5" 
                        placeholder="<?= $lang['placeholder_story'] ?? 'Tell us about the adoption process and how your new friend is settling in...' ?>" required></textarea>
                </div>

                <div class="d-grid gap-3 mt-5">
                    <button type="submit" class="btn btn-submit shadow-sm"><?= $lang['submit_feedback'] ?? 'SUBMIT FEEDBACK' ?></button>
                    <a href="dashboard.php?tab=adoption_history" class="btn btn-link text-muted text-decoration-none small text-center">
                        <i class="bi bi-arrow-left me-1"></i> <?= $lang['back_to_dashboard'] ?? 'Back to Dashboard' ?>
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <p class="text-center text-white-50 mt-4 small">
        <i class="bi bi-shield-check me-1"></i> <?= $lang['footer_feedback_help'] ?? 'Your feedback helps other animals find their forever homes.' ?>
    </p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>