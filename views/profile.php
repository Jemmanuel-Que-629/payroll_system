<?php
session_start();
require_once __DIR__ . '/../app/config.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php?status=please_login');
    exit();
}

$user_id = $_SESSION['user_id'];
// Fetch user data from the users table
$stmt = $conn->prepare("SELECT user_id, email, first_name, middle_name, last_name, name_extension, phone_number, birthday, sex, civil_status, address, profile_pic, role_id FROM users WHERE user_id = ?");

if (!$stmt) {
    // On failure, log and redirect to login
    error_log('Failed to prepare user profile query: ' . $conn->error);
    header('Location: ../index.php?status=error');
    exit();
}

$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// If user record is missing, force re-login
if (!$user) {
    session_unset();
    session_destroy();
    header('Location: ../index.php?status=user_not_found');
    exit();
}

// Personal information is read-only here; only profile picture has backend update

// Helper for full name
$full_name = $user['first_name'] . ' ' . (!empty($user['middle_name']) ? $user['middle_name'][0] . '. ' : '') . $user['last_name'] . (!empty($user['name_extension']) ? ' ' . $user['name_extension'] : '');

// Helper for profile picture fallback
$profile_img = !empty($user['profile_pic'])
    ? '/payroll_system/uploads/profile_pics/' . $user['profile_pic']
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['first_name'] . ' ' . $user['last_name']) . '&background=198754&color=fff&size=128';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile | Payroll System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7f6; }
        .profile-header { background: #198754; height: 150px; border-radius: 15px 15px 0 0; }
        .profile-img-wrapper {
            margin-top: -75px;
            position: relative;
            display: inline-block;
        }
        .profile-img { width: 150px; height: 150px; object-fit: cover; border: 5px solid #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .camera-icon {
            position: absolute;
            bottom: -6px;
            left: 50%;
            transform: translateX(-50%);
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background-color: #198754;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
            transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }
        .camera-icon:hover {
            transform: translateX(-50%) translateY(-2px) scale(1.05);
            background-color: #157347;
            box-shadow: 0 4px 10px rgba(0,0,0,0.25);
        }
        .camera-icon span { color: #fff; font-size: 22px; }
        .card { border: none; border-radius: 15px; box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075); }
        .info-label { color: #6c757d; font-size: 0.85rem; font-weight: 600; text-transform: uppercase; margin-bottom: 2px; }
        .info-value { color: #333; font-weight: 500; margin-bottom: 15px; }
        .badge-role { background-color: rgba(25, 135, 84, 0.1); color: #198754; border: 1px solid #198754; }
    </style>
</head>
<body>

<?php include '../global/header.php'; ?>

<?php include '../global/sidebar.php'; ?>

<div id="main-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-4">
                <div class="card text-center pb-4">
                    <div class="profile-header"></div>
                    <div class="profile-img-wrapper">
                        <img src="<?= $profile_img ?>" id="profileImg" class="rounded-circle profile-img" alt="User">
                        <label for="profilePicInput" class="camera-icon">
                            <span class="material-symbols-outlined">photo_camera</span>
                        </label>
                    </div>
                    <input type="file" id="profilePicInput" name="profile_pic" accept="image/*" class="d-none">
                    <div class="mt-3">
                        <button type="button" id="uploadPhotoBtn" class="btn btn-outline-success btn-sm" disabled>Upload Photo</button>
                    </div>
                    <div class="mt-3">
                        <h4 class="fw-bold mb-0"><?= $full_name ?></h4>
                        <span class="badge badge-role mt-2 px-3 py-2 rounded-pill">
                            <?= ($user['role_id'] == 1) ? 'HR Administrator' : 'Accounting Specialist' ?>
                        </span>
                        <hr class="mx-4 my-4 opacity-50">
                        <div class="px-4 text-start">
                            <div class="d-flex align-items-center mb-2">
                                <span class="material-symbols-outlined text-success me-2 fs-5">mail</span>
                                <span class="text-secondary small"><?= $user['email'] ?></span>
                            </div>
                            <div class="d-flex align-items-center mb-2">
                                <span class="material-symbols-outlined text-success me-2 fs-5">call</span>
                                <span class="text-secondary small"><?= $user['phone_number'] ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="fw-bold mb-0">Personal Information</h5>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <p class="info-label">First Name</p>
                                <p class="info-value"><?= htmlspecialchars($user['first_name']) ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="info-label">Middle Name</p>
                                <p class="info-value"><?= $user['middle_name'] ? htmlspecialchars($user['middle_name']) : 'N/A' ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="info-label">Last Name</p>
                                <p class="info-value"><?= htmlspecialchars($user['last_name']) ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="info-label">Name Extension</p>
                                <p class="info-value"><?= $user['name_extension'] ? htmlspecialchars($user['name_extension']) : 'None' ?></p>
                            </div>
                        </div>

                        <hr class="my-3 opacity-25">

                        <div class="row mt-3">
                            <div class="col-md-4">
                                <p class="info-label">Birthday</p>
                                <p class="info-value"><?= $user['birthday'] ? date('F j, Y', strtotime($user['birthday'])) : 'N/A' ?></p>
                            </div>
                            <div class="col-md-4">
                                <p class="info-label">Sex</p>
                                <p class="info-value"><?= $user['sex'] ?: 'N/A' ?></p>
                            </div>
                            <div class="col-md-4">
                                <p class="info-label">Civil Status</p>
                                <p class="info-value"><?= $user['civil_status'] ?: 'N/A' ?></p>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-6">
                                <p class="info-label">Phone Number</p>
                                <p class="info-value"><?= $user['phone_number'] ? htmlspecialchars($user['phone_number']) : 'N/A' ?></p>
                            </div>
                            <div class="col-12">
                                <p class="info-label">Residential Address</p>
                                <p class="info-value"><?= $user['address'] ? htmlspecialchars($user['address']) : 'N/A' ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const fileInput = document.getElementById('profilePicInput');
    const img = document.getElementById('profileImg');
    const uploadBtn = document.getElementById('uploadPhotoBtn');

    if (!fileInput || !img) return;

    // Enable upload button only when a file is selected and show instant preview
    fileInput.addEventListener('change', function () {
        if (fileInput.files && fileInput.files.length) {
            const file = fileInput.files[0];

            // Instant preview using FileReader
            const reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);

            if (uploadBtn) uploadBtn.disabled = false;
        } else {
            if (uploadBtn) uploadBtn.disabled = true;
        }
    });

    // Clicking the camera icon (label) opens the file picker via the input's label-for association

    if (uploadBtn) {
        uploadBtn.addEventListener('click', function () {
            if (!fileInput.files || !fileInput.files.length) {
                return;
            }

            const formData = new FormData();
            formData.append('profile_pic', fileInput.files[0]);

            fetch('../backend/users/save_profile_pic.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.image_url) {
                    img.src = data.image_url + '?t=' + Date.now();
                    fileInput.value = '';
                    uploadBtn.disabled = true;

                    if (window.Swal) {
                        const Toast = Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000,
                            timerProgressBar: true,
                            didOpen: (toast) => {
                                toast.addEventListener('mouseenter', Swal.stopTimer);
                                toast.addEventListener('mouseleave', Swal.resumeTimer);
                            }
                        });

                        Toast.fire({
                            icon: 'success',
                            title: 'Profile picture updated'
                        });
                    }
                } else if (data.message) {
                    alert(data.message);
                } else {
                    alert('Failed to upload profile picture.');
                }
            })
            .catch(() => {
                alert('Failed to upload profile picture.');
            });
        });
    }
});
</script>
</body>
</html>