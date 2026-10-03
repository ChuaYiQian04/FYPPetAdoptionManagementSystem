<?php
session_start();
include "../config/db.php";
include "../config/lang_core.php";

if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role']) !== 'adopter') {
    header("Location: ../public/login.php");
    exit();
}

$reqID = intval($_GET['req_id']);
$userID = $_SESSION['user']['userID'];
$message = "";
$messageType = "";

$verify = $conn->prepare("
    SELECT ar.*, p.name as petName, p.breed, s.name as shelterName, s.address as shelterAddress,
           (SELECT filePath FROM petphoto pp WHERE pp.petID = p.petID LIMIT 1) as image
    FROM adoptionrequest ar 
    JOIN pet p ON ar.petID = p.petID 
    JOIN shelter s ON p.shelterID = s.shelterID
    JOIN adopter a ON ar.adopterID = a.adopterID 
    WHERE ar.adoptionRequestID = ? AND a.userID = ? AND ar.status = 'Approved'
");
$verify->bind_param("ii", $reqID, $userID);
$verify->execute();
$request = $verify->get_result()->fetch_assoc();

if (!$request) die("Invalid or unapproved request.");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $date = $_POST['date'];
    $time = $_POST['time'];
    $assignedStaff = $request['staffID'];

    $checkConflict = $conn->prepare("SELECT appointmentID FROM appointment WHERE staffID = ? AND date = ? AND time = ? AND status IN ('Scheduled', 'Adopted')");
    $checkConflict->bind_param("iss", $assignedStaff, $date, $time);
    $checkConflict->execute();
    
    if ($checkConflict->get_result()->num_rows > 0) {
        $message = $lang['msg_conflict'] ?? "Conflict detected. This slot was just taken. Please choose another.";
        $messageType = "danger";
    } else {
        $conn->begin_transaction();
        try {
            $insert = $conn->prepare("INSERT INTO appointment (adoptionRequestID, adopterID, staffID, time, date, status) VALUES (?, ?, ?, ?, ?, 'Scheduled')");
            $insert->bind_param("iiiss", $reqID, $request['adopterID'], $assignedStaff, $time, $date);
            $insert->execute();

            $update = $conn->prepare("UPDATE adoptionrequest SET status = 'Scheduled' WHERE adoptionRequestID = ?");
            $update->bind_param("i", $reqID);
            $update->execute();

            $getStaffUser = $conn->prepare("SELECT userID FROM staff WHERE staffID = ?");
            $getStaffUser->bind_param("i", $assignedStaff);
            $getStaffUser->execute();
            $staffUserID = $getStaffUser->get_result()->fetch_assoc()['userID'];

            $notifMsg = "Adopter " . $_SESSION['user']['name'] . " booked a visit for " . $request['petName'] . " on " . date('d M', strtotime($date)) . ".";
            $notifStmt = $conn->prepare("INSERT INTO notification (userID, title, message, type, isRead) VALUES (?, 'Appointment Scheduled', ?, 'Appointment', 0)");
            $notifStmt->bind_param("is", $staffUserID, $notifMsg);
            $notifStmt->execute();

            $conn->commit();
            header("Location: dashboard.php?tab=my_requests&msg=booked");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $message = ($lang['msg_error'] ?? "Error: ") . $e->getMessage();
            $messageType = "danger";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $lang['page_title_book'] ?? 'Schedule Visit' ?> | <?= htmlspecialchars($request['petName']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Inter', sans-serif; }
        .booking-card { border: none; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.08); background: white; }
        .pet-preview { background: #eef2f7; padding: 2rem; text-align: center; border-right: 1px solid #dee2e6; }
        .pet-img-circle { width: 120px; height: 120px; object-fit: cover; border-radius: 50%; border: 4px solid white; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .btn-slot { border: 1.5px solid #dee2e6; text-align: left; transition: 0.2s; font-weight: 600; }
        .btn-check:checked + .btn-slot { background-color: #0d6efd; color: white; border-color: #0d6efd; }
        .btn-check:disabled + .btn-slot { background-color: #f8f9fa; color: #adb5bd; border-style: dashed; cursor: not-allowed; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <a href="dashboard.php?tab=my_requests" class="text-decoration-none text-muted fw-bold">
                    <i class="bi bi-arrow-left me-1"></i> <?= $lang['back'] ?? 'Back' ?>
                </a>

                <div class="dropdown">
                    <a href="#" class="btn btn-light border rounded-pill px-3 fw-bold text-decoration-none dropdown-toggle btn-sm shadow-sm" data-bs-toggle="dropdown">
                        <i class="bi bi-globe me-1"></i> <?= strtoupper($_SESSION['lang']) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                        <li><a class="dropdown-item" href="?req_id=<?= $reqID ?>&lang=en">English</a></li>
                        <li><a class="dropdown-item" href="?req_id=<?= $reqID ?>&lang=ms">Bahasa Melayu</a></li>
                        <li><a class="dropdown-item" href="?req_id=<?= $reqID ?>&lang=zh">中文</a></li> </ul>
                    </ul>
                </div>
            </div>

            <?php if($message): ?>
                <div class="alert alert-<?= $messageType ?> border-0 shadow-sm mb-4 rounded-3"><?= $message ?></div>
            <?php endif; ?>

            <div class="card booking-card">
                <div class="row g-0">
                    <div class="col-md-4 pet-preview">
                        <img src="<?= !empty($request['image']) ? "../uploads/pets/".$request['image'] : "https://via.placeholder.com/150" ?>" class="pet-img-circle mb-3">
                        <h4 class="fw-bold mb-1"><?= htmlspecialchars($request['petName']) ?></h4>
                        <p class="text-muted small mb-4"><?= htmlspecialchars($request['breed']) ?></p>
                        <hr class="my-4 opacity-10">
                        <div class="text-start">
                            <h6 class="small fw-bold text-uppercase text-primary mb-1"><?= $lang['shelter_location'] ?? 'Shelter Location' ?></h6>
                            <p class="small mb-0 fw-bold"><?= htmlspecialchars($request['shelterName']) ?></p>
                            <p class="text-muted small"><?= htmlspecialchars($request['shelterAddress']) ?></p>
                        </div>
                    </div>

                    <div class="col-md-8 p-4 p-lg-5">
                        <h3 class="fw-bold mb-4"><?= $lang['select_date_time'] ?? 'Select Date & Time' ?></h3>
                        <form method="POST">
                            <input type="hidden" id="staffID" value="<?= $request['staffID'] ?>">
                            
                            <div class="row">
                                <div class="col-md-7 mb-4">
                                    <label class="form-label"><?= $lang['pick_date'] ?? '1. Pick a Date' ?></label>
                                    <input type="text" name="date" id="calendar-input" class="form-control d-none" required>
                                    <div id="inline-calendar"></div>
                                </div>
                                <div class="col-md-5 mb-4">
                                    <label class="form-label"><?= $lang['pick_time'] ?? '2. Pick a Time' ?></label>
                                    <div class="d-grid gap-2" id="slot-container">
                                        <input type="radio" class="btn-check time-slot" name="time" id="t1" value="09:00:00" required>
                                        <label class="btn btn-slot py-2" for="t1" id="label-t1">09:00 AM</label>

                                        <input type="radio" class="btn-check time-slot" name="time" id="t2" value="11:00:00">
                                        <label class="btn btn-slot py-2" for="t2" id="label-t2">11:00 AM</label>

                                        <input type="radio" class="btn-check time-slot" name="time" id="t3" value="13:00:00">
                                        <label class="btn btn-slot py-2" for="t3" id="label-t3">01:00 PM</label>

                                        <input type="radio" class="btn-check time-slot" name="time" id="t4" value="15:00:00">
                                        <label class="btn btn-slot py-2" for="t4" id="label-t4">03:00 PM</label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3 shadow-sm mt-3"><?= $lang['confirm_appointment'] ?? 'Confirm Appointment' ?></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    const staffID = document.getElementById('staffID').value;
    
    const textFull = "<?= $lang['slot_full'] ?? 'Full' ?>";
    
    const timeLabels = {
        "09:00:00": "09:00 AM",
        "11:00:00": "11:00 AM",
        "13:00:00": "01:00 PM",
        "15:00:00": "03:00 PM"
    };

    const today = new Date();
    const tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1); 

    const oneMonthLater = new Date(today);
    oneMonthLater.setMonth(oneMonthLater.getMonth() + 1);

    const fp = flatpickr("#calendar-input", {
        inline: true,
        dateFormat: "Y-m-d",
        defaultDate: tomorrow, 
        minDate: tomorrow,     
        maxDate: oneMonthLater, 
        appendTo: document.getElementById('inline-calendar'),
        onReady: function(selectedDates, dateStr) {
            checkAvailability(dateStr);
        },
        onChange: function(selectedDates, dateStr) {
            checkAvailability(dateStr);
        }
    });

    function checkAvailability(date) {
        if (!date) return;
        
        fetch('check_availability.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `date=${date}&staffID=${staffID}`
        })
        .then(response => response.json())
        .then(bookedTimes => {
            document.querySelectorAll('.time-slot').forEach(input => {
                input.disabled = false;
                input.checked = false;
                const label = document.querySelector(`label[for="${input.id}"]`);
                label.innerHTML = timeLabels[input.value];
            });

            bookedTimes.forEach(time => {
                const input = document.querySelector(`.time-slot[value="${time}"]`);
                if (input) {
                    input.disabled = true;
                    const label = document.querySelector(`label[for="${input.id}"]`);
                    label.innerHTML += ` <span class="badge bg-secondary ms-2">${textFull}</span>`;
                }
            });
        });
    }
</script>
</body>
</html>