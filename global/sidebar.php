<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$role = $_SESSION['role_id'] ?? null;

// Base URLs for HR and Accounting sections (absolute paths to avoid broken links when included from different folders)
$baseViews = '/payroll_system/views';
$hrBase = $baseViews . '/hr';
$acctBase = $baseViews . '/accounting';

$dashboardUrl = ($role == 1) ? $hrBase . '/dashboard.php' : $acctBase . '/dashboard.php';
$employeeUrl   = $hrBase . '/employee_masterlist.php';
$dtrUrl       = $acctBase . '/dtr.php';
$payrollUrl   = $acctBase . '/payroll.php';
$ratesUrl     = $acctBase . '/rates.php';
$archivesUrl  = $acctBase . '/archives.php';
?>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />

<style>
    :root {
        --sb-width: 260px;
        --sb-collapsed: 75px;
        --header-h: 60px;
        --main-green: #198754;
        --dark-green: #146c43;
    }

    body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; margin: 0; }

    #sidebar {
        width: var(--sb-width);
        height: calc(100vh - var(--header-h));
        position: fixed;
        left: 0;
        top: var(--header-h);
        background-color: var(--main-green);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        z-index: 1050;
        overflow-y: auto;
        overflow-x: hidden;
    }

    #main-content {
        margin-left: var(--sb-width);
        padding: 20px;
        margin-top: var(--header-h);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        min-height: calc(100vh - var(--header-h));
    }

    /* DESKTOP COLLAPSE */
    @media (min-width: 992px) {
        #sidebar.collapsed { width: var(--sb-collapsed); }
        #sidebar.collapsed .link-text, #sidebar.collapsed .role-label { display: none; }
        #main-content.expanded { margin-left: var(--sb-collapsed); }
    }

    /* MOBILE BEHAVIOR (Android/Phones) */
    @media (max-width: 991.98px) {
        #sidebar {
            left: calc(-1 * var(--sb-width)); /* Hide off-screen */
        }
        #main-content {
            margin-left: 0 !important; /* Full width on mobile */
        }
        #sidebar.mobile-show {
            left: 0; /* Slide in */
            box-shadow: 5px 0 15px rgba(0,0,0,0.1);
        }
    }

    /* Nav Links Styling */
    .nav-link {
        color: #fff !important;
        display: flex;
        align-items: center;
        padding: 12px 25px;
        white-space: nowrap;
        transition: 0.2s;
        border-radius: 0;
    }

    .nav-link:hover, .nav-link.active {
        background-color: var(--dark-green);
    }

    @media (min-width: 992px) {
        #sidebar.collapsed .nav-link { justify-content: center; padding: 12px 0; }
        #sidebar.collapsed .material-symbols-outlined { margin-right: 0 !important; }
    }
    
    .material-symbols-outlined { font-size: 24px; }
</style>

<div id="sidebar">
    <div class="p-3 border-bottom border-white border-opacity-10 text-center role-label">
        <small class="text-white text-uppercase fw-bold" style="letter-spacing: 1px;">
            <?= ($role == 1) ? 'HR Management' : 'Accounting Dept'; ?>
        </small>
    </div>

    <ul class="nav flex-column mt-2 h-100">
        <li class="nav-item">
            <a href="<?= htmlspecialchars($dashboardUrl) ?>" class="nav-link" data-bs-toggle="tooltip" data-bs-placement="right" title="Dashboard">
                <span class="material-symbols-outlined me-3">dashboard</span>
                <span class="link-text">Dashboard</span>
            </a>
        </li>

        <?php if ($role == 1): ?>
        <li class="nav-item">
            <a href="<?= htmlspecialchars($employeeUrl) ?>" class="nav-link" data-bs-toggle="tooltip" data-bs-placement="right" title="Employee Masterlist">
                <span class="material-symbols-outlined me-3">groups</span>
                <span class="link-text">Employee Masterlist</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($role == 2): ?>
        <li class="nav-item">
            <a href="<?= htmlspecialchars($dtrUrl) ?>" class="nav-link" data-bs-toggle="tooltip" data-bs-placement="right" title="Daily Time Record">
                <span class="material-symbols-outlined me-3">more_time</span>
                <span class="link-text">Daily Time Record</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= htmlspecialchars($payrollUrl) ?>" class="nav-link" data-bs-toggle="tooltip" data-bs-placement="right" title="Payroll">
                <span class="material-symbols-outlined me-3">payments</span>
                <span class="link-text">Payroll</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= htmlspecialchars($ratesUrl) ?>" class="nav-link" data-bs-toggle="tooltip" data-bs-placement="right" title="Rate Per Location">
                <span class="material-symbols-outlined me-3">location_on</span>
                <span class="link-text">Rate Per Location</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= htmlspecialchars($archivesUrl) ?>" class="nav-link" data-bs-toggle="tooltip" data-bs-placement="right" title="Archived Rates">
                <span class="material-symbols-outlined me-3">inventory_2</span>
                <span class="link-text">Archived Rates</span>
            </a>
        </li>
        <?php endif; ?>

        <li class="nav-item mt-auto border-top border-white border-opacity-10">
            <a href="../../logout.php" class="nav-link text-warning" data-bs-toggle="tooltip" data-bs-placement="right" title="Logout">
                <span class="material-symbols-outlined me-3">logout</span>
                <span class="link-text">Logout</span>
            </a>
        </li>
    </ul>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // 1. Tooltips - Only enable on Desktop
    if (window.innerWidth > 992) {
        const tooltips = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltips.map(function (el) {
            return new bootstrap.Tooltip(el, { container: 'body', trigger: 'hover' });
        });
    }

    // 2. Toggle Logic
    const btn = document.getElementById('menu-toggle');
    const sb = document.getElementById('sidebar');
    const mc = document.getElementById('main-content');

    if (btn && sb && mc) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (window.innerWidth < 992) {
                // Mobile behavior: Slide in/out
                sb.classList.toggle('mobile-show');
            } else {
                // Desktop behavior: Collapse/Expand
                sb.classList.toggle('collapsed');
                mc.classList.toggle('expanded');
            }
        });

        // Close sidebar when clicking outside on Mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth < 992 && sb.classList.contains('mobile-show')) {
                if (!sb.contains(e.target) && !btn.contains(e.target)) {
                    sb.classList.remove('mobile-show');
                }
            }
        });
    }
});
</script>