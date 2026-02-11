<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Closing System</title>

    <!-- Bootstrap CSS from CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }

        .custom-navbar {
            background: linear-gradient(135deg, #2c3e50, #3498db) !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 0.8rem 1rem;
        }

        .custom-navbar .navbar-brand {
            color: #fff !important;
            font-weight: 700;
            font-size: 1.4rem;
        }

        .custom-navbar .nav-link {
            color: #fff !important;
            font-weight: 500;
            padding: 8px 16px !important;
            border-radius: 6px;
            transition: all 0.3s ease;
            margin: 0 4px;
        }

        .custom-navbar .nav-link:hover {
            background: rgba(255,255,255,0.2);
        }

        .custom-navbar .dropdown-menu {
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .welcome-text {
            color: #fff;
            font-weight: 600;
        }

        .logout-btn {
            border-color: rgba(255,255,255,0.5) !important;
            color: #fff !important;
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.2) !important;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
        }

        .page-header h2 {
            color: #2c3e50;
            font-weight: 700;
            margin: 0;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }

        .table thead th {
            background: linear-gradient(135deg, #34495e, #2c3e50);
            color: #fff;
            font-weight: 600;
            padding: 15px;
        }

        .table tbody td {
            vertical-align: middle;
            padding: 12px 15px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg custom-navbar">
    <div class="container-fluid">
        <!-- YE LINE CHANGE KARO -->
        <a class="navbar-brand" href="/closing_system/modules/dashboard/home.php">
            <i class="bi bi-bar-chart-fill"></i> Closing System
        </a>
        
        <button class="navbar-toggler navbar-dark" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <!-- YE LINE CHANGE KARO -->
                    <a class="nav-link" href="/closing_system/modules/dashboard/home.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-gear-fill"></i> Master
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item" href="/closing_system/modules/branches/list.php">
                                <i class="bi bi-building"></i> Branches
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="/closing_system/modules/users/list.php">
                                <i class="bi bi-people-fill"></i> Users
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>

            <div class="d-flex align-items-center">
                <span class="welcome-text me-3">
                    <i class="bi bi-person-circle"></i> Welcome, <?php echo $_SESSION['username'] ?? 'Guest'; ?>
                </span>
                <a href="/closing_system/logout.php" class="btn btn-sm btn-outline-light logout-btn">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<div class="container-fluid mt-4">