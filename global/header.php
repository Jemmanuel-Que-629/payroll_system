<?php
// Ensure session and DB are available so we can load the logged-in user's avatar
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../app/config.php';

$avatarUrl = 'https://ui-avatars.com/api/?name=User&background=198754&color=fff';

if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];

    $stmt = $conn->prepare('SELECT first_name, last_name, profile_pic FROM users WHERE user_id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            if (!empty($row['profile_pic'])) {
                $avatarUrl = '/payroll_system/uploads/profile_pics/' . $row['profile_pic'];
            } else {
                $name = trim(($row['first_name'] ?? 'User') . ' ' . ($row['last_name'] ?? ''));
                $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=198754&color=fff';
            }
        }
        $stmt->close();
    }
}
?>
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom fixed-top px-3" style="height: 60px; z-index: 1060;">
    <div class="container-fluid d-flex align-items-center justify-content-between">
        
        <div class="d-flex align-items-center">
            <button class="btn btn-light border-0 d-flex align-items-center justify-content-center" id="menu-toggle" style="width: 40px; height: 40px;">
                <span class="material-symbols-outlined text-success">menu</span>
            </button>
            <span class="ms-2 fw-bold text-success d-none d-sm-inline">PAYROLL SYSTEM</span>
        </div>

        <div class="text-center">
            <div class="fw-medium text-secondary small">
                <span class="material-symbols-outlined v-middle fs-6 me-1" style="font-size: 16px;">calendar_month</span>
                <span id="currentDateTime">Loading...</span>
            </div>
        </div>

        <div class="d-flex align-items-center">
            <div class="dropdown me-3">
                <a href="#" class="text-secondary position-relative" data-bs-toggle="dropdown">
                    <span class="material-symbols-outlined">notifications</span>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">3</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                    <li><h6 class="dropdown-header">Notifications</h6></li>
                    <li><a class="dropdown-item small" href="#">New faculty record added</a></li>
                </ul>
            </div>

            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-dark" data-bs-toggle="dropdown">
                    <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="Profile" width="32" height="32" class="rounded-circle border">
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                    <li><a class="dropdown-item" href="/payroll_system/views/profile.php">Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="../../logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<script>
    function updateClock() {
        const now = new Date();
        const options = { weekday: 'short', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
        document.getElementById('currentDateTime').textContent = now.toLocaleDateString('en-US', options);
    }
    setInterval(updateClock, 1000);
    updateClock();
</script>