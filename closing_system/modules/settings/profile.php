<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$conn = new mysqli('localhost', 'vikas', '', 'vikas_close');
$message = '';

// Get current user data
$user_id = $_SESSION['user_id'];
$user_sql = "SELECT * FROM users WHERE id = $user_id";
$user_result = $conn->query($user_sql);
$user = $user_result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $update_sql = "UPDATE users SET 
                  full_name = '$full_name',
                  email = '$email'";
    
    // Check if password change is requested
    if (!empty($new_password)) {
        if ($current_password != 'vikas123') { // Simple check
            $message = "<div class='alert alert-danger'>Current password is incorrect!</div>";
        } elseif ($new_password != $confirm_password) {
            $message = "<div class='alert alert-danger'>New passwords do not match!</div>";
        } else {
            // Hash password (in production use password_hash())
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_sql .= ", password = '$hashed_password'";
            $message = "<div class='alert alert-success'>Profile and password updated successfully!</div>";
        }
    } else {
        $message = "<div class='alert alert-success'>Profile updated successfully!</div>";
    }
    
    $update_sql .= " WHERE id = $user_id";
    
    if (empty($message) || strpos($message, 'success') !== false) {
        if ($conn->query($update_sql)) {
            // Update session
            $_SESSION['full_name'] = $full_name;
            $user['full_name'] = $full_name;
            $user['email'] = $email;
        } else {
            $message = "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Closing System</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0" style="background: #2c3e50; min-height: 100vh;">
                <div class="p-3 text-white">
                    <h4>Closing System</h4>
                    <p class="mb-0">Welcome, <?php echo $_SESSION['full_name']; ?></p>
                </div>
                <nav class="nav flex-column">
                    <a href="../dashboard/index.php" class="text-white p-3">← Dashboard</a>
                    <a href="profile.php" class="text-white p-3 active">👤 Profile</a>
                    <a href="system-settings.php" class="text-white p-3">⚙️ Settings</a>
                    <a href="../auth/logout.php" class="text-white p-3 mt-5">🚪 Logout</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2>User Profile</h2>
                <p class="text-muted">Manage your account settings</p>
                
                <?php echo $message; ?>
                
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5>Personal Information</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label>Username</label>
                                                <input type="text" class="form-control" 
                                                       value="<?php echo $user['username']; ?>" disabled>
                                                <small class="text-muted">Username cannot be changed</small>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label>Full Name *</label>
                                                <input type="text" name="full_name" class="form-control" 
                                                       value="<?php echo $user['full_name']; ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label>Email Address</label>
                                        <input type="email" name="email" class="form-control" 
                                               value="<?php echo $user['email']; ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label>User Type</label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo ucfirst($user['user_type']); ?>" disabled>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label>Last Login</label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo $user['last_login'] ? date('d-m-Y H:i:s', strtotime($user['last_login'])) : 'Never'; ?>" disabled>
                                    </div>
                                    
                                    <hr>
                                    <h5>Change Password</h5>
                                    <p class="text-muted">Leave blank to keep current password</p>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label>Current Password</label>
                                                <input type="password" name="current_password" class="form-control">
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label>New Password</label>
                                                <input type="password" name="new_password" class="form-control">
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label>Confirm New Password</label>
                                                <input type="password" name="confirm_password" class="form-control">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <strong>Default Password:</strong> vikas123 (if not changed)
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">Update Profile</button>
                                    <a href="../dashboard/index.php" class="btn btn-secondary">Cancel</a>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Account Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="text-center mb-4">
                                    <div style="width: 100px; height: 100px; background: #007bff; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: white; font-size: 40px;">
                                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                    </div>
                                    <h4 class="mt-3"><?php echo $user['full_name']; ?></h4>
                                    <p class="text-muted"><?php echo ucfirst($user['user_type']); ?></p>
                                </div>
                                
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item">
                                        <strong>Member Since:</strong><br>
                                        <?php echo date('d-m-Y', strtotime($user['created_at'])); ?>
                                    </li>
                                    <li class="list-group-item">
                                        <strong>Account Status:</strong><br>
                                        <span class="badge bg-success">Active</span>
                                    </li>
                                    <li class="list-group-item">
                                        <strong>Total Logins:</strong><br>
                                        <?php echo $user['last_login'] ? 'Multiple' : 'First time'; ?>
                                    </li>
                                </ul>
                                
                                <div class="mt-3">
                                    <a href="../auth/logout.php" class="btn btn-outline-danger w-100">
                                        <i class="fas fa-sign-out-alt"></i> Logout
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>