<?php
// Configure session settings to expire when browser closes
if (session_status() == PHP_SESSION_NONE) {
    // Set session cookie to expire when browser closes
    session_set_cookie_params([
        'lifetime' => 0,  // Expire when browser closes
        'path' => '/',
        'domain' => '',
        'secure' => false,  // Set to true if using HTTPS
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
    
    // Regenerate session ID to prevent session fixation
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (time() - $_SESSION['created'] > 1800) { // 30 minutes
        // Recreate session to prevent session fixation
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}

// Prevent caching of this page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// Enhanced session validation for browser closure detection
$is_valid_session = isset($_SESSION['user_id']) && 
                   isset($_SESSION['login_time']) &&
                   isset($_SERVER['HTTP_USER_AGENT']) && 
                   isset($_SESSION['user_agent']) && 
                   $_SESSION['user_agent'] === $_SERVER['HTTP_USER_AGENT'];

// Check if session is from a different browser session or too old
if (!$is_valid_session || 
    (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 3600))) {  // 1 hour of inactivity
    
    // Destroy session if it exists
    if (isset($_SESSION)) {
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }
    
    header("Location: login.php");
    exit;
}

// Update last activity time
$_SESSION['last_activity'] = time();

require_once 'config.php';

$user_id = $_SESSION['user_id'];

// Check if avatar has been updated in session recently
$last_updated = !empty($_SESSION['avatar_updated']) ? $_SESSION['avatar_updated'] : 0;
$current_time = time();

// Only fetch from database if it's been more than 30 seconds since last update
if ($current_time - $last_updated > 30) {
    // Fetch user details including avatar
    $user_query = "SELECT id, username, email, full_name, position, department, avatar, role FROM users WHERE id = $user_id";
    $user_result = mysqli_query($connection, $user_query);
    $user = mysqli_fetch_assoc($user_result);
    
    if (!$user) {
        header("Location: login.php");
        exit;
    }
    
    // Update session with fresh user data
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['avatar'] = $user['avatar'];
    $_SESSION['avatar_updated'] = $current_time;
} else {
    // Use existing session data
    $user = [
        'id' => $user_id,
        'full_name' => $_SESSION['full_name'],
        'role' => $_SESSION['role'],
        'avatar' => isset($_SESSION['avatar']) ? $_SESSION['avatar'] : null
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 10px;
        }
        
        .container {
            width: 100%;
            height: calc(100vh - 20px);
            margin: 0;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.2);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-weight: 300;
        }
        
        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .user-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 30px;
            background: #f8f9fa;
            border-bottom: 1px solid #eee;
        }
        
        .user-details {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
            overflow: hidden;
        }
        
        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .logout-btn {
            background: #e74c3c;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .logout-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
        }
        
        .nav-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            padding: 20px;
            background: #f8f9fa;
            flex-wrap: wrap;
        }
        
        .nav-btn {
            background: #28a745;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .nav-btn:hover {
            background: #218838;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }
        
        .menu {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            padding: 20px;
            flex: 1;
            overflow-y: auto;
        }
        
        .menu-item {
            background: white;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border: 1px solid #eee;
        }
        
        .menu-item:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
            border-color: #667eea;
        }
        
        .menu-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #667eea;
        }
        
        .menu-item a {
            text-decoration: none;
            color: #333;
            font-size: 1.3rem;
            font-weight: 600;
            display: block;
            margin-bottom: 10px;
            transition: color 0.3s ease;
        }
        
        .menu-item a:hover {
            color: #667eea;
        }
        
        .menu-item p {
            color: #666;
            line-height: 1.6;
        }
        
        .role-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .admin-badge {
            background: #ffc107;
            color: #856404;
        }
        
        .employee-badge {
            background: #17a2b8;
            color: white;
        }
        
        /* Dark Mode Toggle Button */
        .dark-mode-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.3);
            border: 2px solid white;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            z-index: 1000;
        }
        
        .dark-mode-toggle:hover {
            background: rgba(255, 255, 255, 0.5);
            transform: scale(1.1);
        }
        
        .dark-mode-toggle svg {
            width: 24px;
            height: 24px;
            fill: white;
        }
        
        /* Dark Mode Styles */
        body.dark-mode {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        }
        
        body.dark-mode .container {
            background: #2d2d44;
        }
        
        body.dark-mode .header {
            background: linear-gradient(135deg, #2d2d5a 0%, #3a2d5a 100%);
        }
        
        body.dark-mode .header h1 {
            color: #e0e0e0;
        }
        
        body.dark-mode .header p {
            color: #b0b0b0;
        }
        
        body.dark-mode .user-info {
            background: #3d3d5c;
            border-bottom-color: #4d4d7c;
        }
        
        body.dark-mode .user-details h3 {
            color: #e0e0e0;
        }
        
        body.dark-mode .nav-buttons {
            background: #3d3d5c;
        }
        
        body.dark-mode .menu-item {
            background: #3d3d5c;
            border-color: #4d4d7c;
        }
        
        body.dark-mode .menu-item a {
            color: #e0e0e0;
        }
        
        body.dark-mode .menu-item p {
            color: #b0b0b0;
        }
        
        @media (max-width: 768px) {
            .header h1 {
                font-size: 2rem;
            }
            
            .user-info {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .nav-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .menu {
                grid-template-columns: 1fr;
                padding: 20px;
            }
        }
    </style>
    <link rel="stylesheet" href="assets/styles/animations.css">
</head>
<body>
    <!-- Dark Mode Toggle Button -->
    <button class="dark-mode-toggle" onclick="toggleDarkMode()" title="Toggle Dark Mode">
        <svg id="moon-icon" viewBox="0 0 24 24">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
        </svg>
        <svg id="sun-icon" viewBox="0 0 24 24" style="display: none;">
            <circle cx="12" cy="12" r="5"/>
            <line x1="12" y1="1" x2="12" y2="3"/>
            <line x1="12" y1="21" x2="12" y2="23"/>
            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/>
            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
            <line x1="1" y1="12" x2="3" y2="12"/>
            <line x1="21" y1="12" x2="23" y2="12"/>
            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/>
            <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
        </svg>
    </button>
    
    <div class="container">
        <div class="header">
            <h1>📋 Employee Management System</h1>
            <p>Welcome to your comprehensive workforce management platform</p>
        </div>
        
        <div class="user-info">
            <div class="user-details">
                <div class="avatar" id="dashboardAvatar">
                    <?php if ($user['avatar']): ?>
                        <img src="<?php echo htmlspecialchars($user['avatar']); ?>?t=<?php echo time(); ?>" 
                             alt="User Avatar" 
                             style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;" 
                             onerror="this.style.display='none'; this.parentElement.innerHTML = '<div style=\'width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: #667eea; color: white; font-weight: bold; font-size: 1.2rem; border-radius: 50%;\'><?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?></div>'; this.onerror=null;">
                    <?php else: ?>
                        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: #667eea; color: white; font-weight: bold; font-size: 1.2rem; border-radius: 50%;">
                            <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div>
                    <h3><?php echo htmlspecialchars($_SESSION['full_name']); ?></h3>
                    <p>Role: <span class="role-badge <?php echo $_SESSION['role'] === 'admin' ? 'admin-badge' : 'employee-badge'; ?>">
                        <?php echo ucfirst($_SESSION['role']); ?>
                    </span></p>
                </div>
            </div>
            <a href="logout.php" class="logout-btn">🚪 Logout</a>
        </div>
        
        <div class="nav-buttons">
            <a href="system_overview.php" class="nav-btn">📊 System Overview</a>
            <a href="role_verification.php" class="nav-btn">🔐 Role Verification</a>
            <a href="staff_profile.php" class="nav-btn">👤 My Profile</a>
            
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <!-- Admin Specific Navigation -->
                <a href="manage_users.php" class="nav-btn">👥 Manage Users</a>
                <a href="admin_leave_approval.php" class="nav-btn">✅ Approve Leaves</a>
                <a href="admin_payroll_management.php" class="nav-btn">💳 Manage Payroll</a>
                <a href="admin_punch_management.php" class="nav-btn">⏱️ Punch Management</a>
                <a href="admin_avatar_management.php" class="nav-btn">👤 Avatar Management</a>

                <a href="admin_punch_photo_verification.php" class="nav-btn">📷 Punch Photo Verification</a>
                <a href="admin_functionalities_check.php" class="nav-btn">📋 Admin Check</a>
                <a href="final_validation.php" class="nav-btn">✅ Final Validation</a>
            <?php else: ?>
                <!-- Employee Specific Navigation -->
                <a href="apply_leave.php" class="nav-btn">📝 Apply Leave</a>
                <a href="my_leaves.php" class="nav-btn">📋 My Leaves</a>
                <a href="my_punch_card.php" class="nav-btn">⏰ My Punch Card</a>
                <a href="my_attendance.php" class="nav-btn">📈 My Attendance</a>
                <a href="my_payroll.php" class="nav-btn">💰 My Payroll</a>
                <a href="my_summary.php" class="nav-btn">📊 My Summary</a>
            <?php endif; ?>
            
            <a href="system_check.php" class="nav-btn">🔍 System Check</a>
        </div>
        
        <div class="menu">
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <!-- Admin Menu Items -->
                <div class="menu-item">
                    <div class="menu-icon">👥</div>
                    <a href="manage_users.php">User Management</a>
                    <p>Add, edit, and delete employee accounts</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">✅</div>
                    <a href="admin_leave_approval.php">Leave Approval</a>
                    <p>Review and approve employee leave requests</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">💳</div>
                    <a href="admin_payroll_management.php">Payroll Management</a>
                    <p>Manage employee salary and payment records</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">⏱️</div>
                    <a href="admin_punch_management.php">Punch Record Management</a>
                    <p>View, edit, and delete all employee punch records</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">👤</div>
                    <a href="admin_avatar_management.php">Avatar Management</a>
                    <p>Upload and manage employee avatars</p>
                </div>
                

                
                <div class="menu-item">
                    <div class="menu-icon">📷</div>
                    <a href="admin_punch_photo_verification.php">Punch Photo Verification</a>
                    <p>Upload photos to verify employee Punch In and Punch Out times</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">📊</div>
                    <a href="summary_report.php">Company Reports</a>
                    <p>View comprehensive company-wide summaries</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">👤</div>
                    <a href="staff_profile.php">My Profile</a>
                    <p>View and update your personal information</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">🔍</div>
                    <a href="system_check.php">System Health</a>
                    <p>Monitor system status and performance</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">📋</div>
                    <a href="admin_functionalities_check.php">Admin Check</a>
                    <p>Verify all administrative functions</p>
                </div>
                
            <?php else: ?>
                <!-- Employee Menu Items -->
                <div class="menu-item">
                    <div class="menu-icon">📝</div>
                    <a href="apply_leave.php">Apply for Leave</a>
                    <p>Submit your leave requests and track status</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">📋</div>
                    <a href="my_leaves.php">My Leave History</a>
                    <p>View and manage your leave applications</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">⏰</div>
                    <a href="my_punch_card.php">My Punch Card</a>
                    <p>View and manage your daily punch records</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">⏱️</div>
                    <a href="punch_card.php">All Punch Records</a>
                    <p>Generate and view all punch records</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">📈</div>
                    <a href="my_attendance.php">My Attendance</a>
                    <p>View your detailed attendance records</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">📊</div>
                    <a href="my_summary.php">My Summary</a>
                    <p>View your personal summary report</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">🏢</div>
                    <a href="summary_report.php">Company Summary</a>
                    <p>View company-wide summary report</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">👤</div>
                    <a href="staff_profile.php">My Profile</a>
                    <p>View and update your personal information</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">💰</div>
                    <a href="my_payroll.php">My Payroll</a>
                    <p>View your salary and payment details</p>
                </div>
                
                <div class="menu-item">
                    <div class="menu-icon">💼</div>
                    <a href="kiragaji.php">Company Payroll</a>
                    <p>View company payroll information</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
        // Dark Mode Toggle Functionality with localStorage persistence
        function toggleDarkMode() {
            const body = document.body;
            const moonIcon = document.getElementById('moon-icon');
            const sunIcon = document.getElementById('sun-icon');
            
            body.classList.toggle('dark-mode');
            
            if (body.classList.contains('dark-mode')) {
                moonIcon.style.display = 'none';
                sunIcon.style.display = 'block';
                localStorage.setItem('darkMode', 'enabled');
            } else {
                moonIcon.style.display = 'block';
                sunIcon.style.display = 'none';
                localStorage.setItem('darkMode', 'disabled');
            }
        }
        
        // Check for saved dark mode preference on page load
        window.addEventListener('DOMContentLoaded', () => {
            const darkModeEnabled = localStorage.getItem('darkMode');
            
            if (darkModeEnabled === 'enabled') {
                document.body.classList.add('dark-mode');
                document.getElementById('moon-icon').style.display = 'none';
                document.getElementById('sun-icon').style.display = 'block';
            }
        });
        
        // Function to refresh avatar image to show updates
        function refreshAvatar() {
            const avatarElement = document.getElementById('dashboardAvatar');
            if (avatarElement) {
                // Check if there's an img element inside
                const img = avatarElement.querySelector('img');
                if (img) {
                    const currentSrc = img.src;
                    const separator = currentSrc.indexOf('?') !== -1 ? '&' : '?';
                    const newSrc = currentSrc.split('?')[0] + separator + 't=' + new Date().getTime();
                    img.src = newSrc;
                }
            }
        }
        
        // Refresh avatar periodically (every 30 seconds)
        setInterval(refreshAvatar, 30000);
        
        // Also refresh when tab becomes visible again
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                refreshAvatar();
            }
        });
        
        // Refresh avatar after returning from profile page
        window.addEventListener('focus', function() {
            setTimeout(refreshAvatar, 1000); // Small delay to ensure page is fully loaded
        });
        
        // Check for avatar updates via AJAX periodically
        function checkAvatarUpdate() {
            fetch('get_avatar.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const avatarElement = document.getElementById('dashboardAvatar');
                    if (avatarElement) {
                        if (data.avatar) {
                            // If there's an avatar image, update the src or create img element
                            let img = avatarElement.querySelector('img');
                            if (img) {
                                const currentSrc = img.src;
                                const separator = currentSrc.indexOf('?') !== -1 ? '&' : '?';
                                const newSrc = data.avatar + separator + 't=' + new Date().getTime();
                                img.src = newSrc;
                            } else {
                                // If no img element but avatar exists, create one
                                avatarElement.innerHTML = '<img src="' + data.avatar + '?' + 't=' + new Date().getTime() + '" alt="User Avatar" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;" onerror="this.style.display=\'none\'; this.parentElement.innerHTML = \'<div style=\\\'width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: #667eea; color: white; font-weight: bold; font-size: 1.2rem; border-radius: 50%;\\\'><?php echo strtoupper(substr($_SESSION["full_name"], 0, 1)); ?></div>\'; this.onerror=null;">';
                            }
                        } else {
                            // If no avatar, show initials
                            avatarElement.innerHTML = '<div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: #667eea; color: white; font-weight: bold; font-size: 1.2rem; border-radius: 50%;"><?php echo strtoupper(substr($_SESSION["full_name"], 0, 1)); ?></div>';
                        }
                    }
                }
            })
            .catch(error => console.log('Could not check avatar status:', error));
        }
        
        // Call checkAvatarUpdate periodically (every 30 seconds)
        setInterval(checkAvatarUpdate, 30000);
    </script>
</body>
</html>