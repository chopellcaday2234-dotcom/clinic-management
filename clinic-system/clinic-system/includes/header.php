<?php
// ============================================================
// includes/header.php - HTML Head + Sidebar Layout
// ============================================================
$page_title = $page_title ?? 'Clinic System';
$active_page = $active_page ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($page_title); ?> | TrustMed clinic</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <i class="fa-solid fa-hospital-user"></i>
<span>TrustMed clinic</span>
        </div>

        <div class="sidebar-user">
            <div class="avatar"><i class="fa-solid fa-user-circle"></i></div>
            <div>
                <div class="user-name"><?php echo htmlspecialchars(currentUser()); ?></div>
                <div class="user-role"><?php echo ucfirst(currentRole()); ?></div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="<?php echo BASE_URL; ?>pages/dashboard.php"
               class="nav-item <?php echo $active_page==='dashboard'?'active':''; ?>">
                <i class="fa-solid fa-gauge"></i> Dashboard
            </a>

            <?php if(in_array(currentRole(), ['admin','staff','doctor'])): ?>
            <a href="<?php echo BASE_URL; ?>pages/patients.php"
               class="nav-item <?php echo $active_page==='patients'?'active':''; ?>">
                <i class="fa-solid fa-users"></i> Patients
            </a>
            <?php endif; ?>

            <?php if(in_array(currentRole(), ['admin','staff','doctor'])): ?>
            <a href="<?php echo BASE_URL; ?>pages/appointments.php"
               class="nav-item <?php echo $active_page==='appointments'?'active':''; ?>">
                <i class="fa-solid fa-calendar-check"></i> Appointments
            </a>
            <?php endif; ?>

            <?php if(in_array(currentRole(), ['admin','staff'])): ?>
            <a href="<?php echo BASE_URL; ?>pages/billing.php"
               class="nav-item <?php echo $active_page==='billing'?'active':''; ?>">
                <i class="fa-solid fa-file-invoice-dollar"></i> Billing
            </a>
            <?php endif; ?>

            <?php if(in_array(currentRole(), ['admin','staff'])): ?>
            <a href="<?php echo BASE_URL; ?>pages/inventory.php"
               class="nav-item <?php echo $active_page==='inventory'?'active':''; ?>">
                <i class="fa-solid fa-pills"></i> Inventory
            </a>
            <?php endif; ?>

            <?php if(currentRole() === 'admin'): ?>
            <a href="<?php echo BASE_URL; ?>pages/reports.php"
               class="nav-item <?php echo $active_page==='reports'?'active':''; ?>">
                <i class="fa-solid fa-chart-bar"></i> Reports
            </a>
            <a href="<?php echo BASE_URL; ?>pages/users.php"
               class="nav-item <?php echo $active_page==='users'?'active':''; ?>">
                <i class="fa-solid fa-user-gear"></i> Users
            </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <a href="<?php echo BASE_URL; ?>pages/logout.php" class="logout-btn">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="topbar">
            <h1 class="page-title"><?php echo htmlspecialchars($page_title); ?></h1>
            <div class="topbar-right">
                <span><i class="fa-regular fa-clock"></i> <?php echo date('F j, Y'); ?></span>
                <label class="theme-toggle">
                    <input type="checkbox" id="darkModeToggle">
                    <span></span>
                </label>
            </div>
        </div>
        <div class="content-body">
