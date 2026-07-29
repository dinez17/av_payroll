<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('profile.php');

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->connect();
$userModel = new User($db);
$currentUser = $userModel->getUserById($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Payroll Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .profile-header {
            background: linear-gradient(135deg, #0f766e 0%, #2563eb 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }

        .profile-header h1 {
            margin: 0 0 10px 0;
            font-size: 32px;
        }

        .profile-header p {
            margin: 5px 0;
            opacity: 0.95;
            font-size: 16px;
        }

        .profile-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-bottom: 20px;
        }

        .profile-card h2 {
            margin: 0 0 25px 0;
            color: #333;
            font-size: 22px;
            border-bottom: 2px solid #0f766e;
            padding-bottom: 15px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s ease;
            box-sizing: border-box;
        }

        .form-group input:focus {
            outline: none;
            border-color: #0f766e;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
            display: none;
            animation: slideIn 0.3s ease;
        }

        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert.show {
            display: block;
        }

        .button-group {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 25px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 120px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0f766e 0%, #2563eb 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(15, 118, 110, 0.4);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-secondary {
            background: #e0e0e0;
            color: #333;
        }

        .btn-secondary:hover {
            background: #d0d0d0;
        }

        .info-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .info-item {
            padding: 15px;
            background: #f5f5f5;
            border-radius: 6px;
        }

        .info-label {
            color: #666;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .info-value {
            color: #333;
            font-size: 16px;
            font-weight: 500;
        }

        .divider {
            height: 1px;
            background: #e0e0e0;
            margin: 25px 0;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/partials/navbar.php'; ?>

    <div class="profile-container">
        <div class="profile-header">
            <h1>My Profile</h1>
            <p><?php echo htmlspecialchars($currentUser['full_name']); ?></p>
            <p><?php echo htmlspecialchars($currentUser['email']); ?></p>
        </div>

        <div id="alert" class="alert"></div>

        <div class="profile-card">
            <h2>Personal Information</h2>

            <div class="info-row">
                <div class="info-item">
                    <div class="info-label">Role</div>
                    <div class="info-value"><?php echo htmlspecialchars($currentUser['role']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Member Since</div>
                    <div class="info-value"><?php echo date('M d, Y', strtotime($currentUser['created_at'])); ?></div>
                </div>
            </div>

            <form id="profileForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="fullName">Full Name</label>
                        <input 
                            type="text" 
                            id="fullName" 
                            name="full_name" 
                            value="<?php echo htmlspecialchars($currentUser['full_name']); ?>"
                            required
                        >
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            value="<?php echo htmlspecialchars($currentUser['email']); ?>"
                            required
                        >
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" id="updateProfileBtn">Update Profile</button>
            </form>
        </div>

        <div class="profile-card">
            <h2>Change Password</h2>
            <p style="color: #666; margin-bottom: 20px;">Leave blank to keep your current password</p>

            <form id="passwordForm">
                <div class="form-group">
                    <label for="currentPassword">Current Password <span style="color: red;">*</span></label>
                    <input 
                        type="password" 
                        id="currentPassword" 
                        name="current_password" 
                        placeholder="Enter your current password"
                        autocomplete="current-password"
                    >
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="newPassword">New Password</label>
                        <input 
                            type="password" 
                            id="newPassword" 
                            name="new_password" 
                            placeholder="Enter new password (min 6 characters)"
                            autocomplete="new-password"
                        >
                    </div>
                    <div class="form-group">
                        <label for="confirmPassword">Confirm Password</label>
                        <input 
                            type="password" 
                            id="confirmPassword" 
                            name="confirm_password" 
                            placeholder="Confirm new password"
                            autocomplete="new-password"
                        >
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" id="changePasswordBtn">Change Password</button>
            </form>
        </div>
    </div>

    <script src="/js/app.js"></script>
    <script>
        // Handle profile update
        document.getElementById('profileForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const fullName = document.getElementById('fullName').value.trim();
            const email = document.getElementById('email').value.trim();
            const updateBtn = document.getElementById('updateProfileBtn');

            if (!fullName || !email) {
                showAlert('Please fill in all fields', 'error');
                return;
            }

            updateBtn.disabled = true;
            updateBtn.textContent = 'Updating...';

            try {
                const response = await fetch('../ajax/profile.php?action=updateProfile', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        full_name: fullName,
                        email: email
                    })
                });

                const result = await response.json();

                if (result.success) {
                    showAlert('Profile updated successfully', 'success');
                    updateBtn.disabled = false;
                    updateBtn.textContent = 'Update Profile';
                } else {
                    showAlert(result.message, 'error');
                    updateBtn.disabled = false;
                    updateBtn.textContent = 'Update Profile';
                }
            } catch (error) {
                showAlert('Error: ' + error.message, 'error');
                updateBtn.disabled = false;
                updateBtn.textContent = 'Update Profile';
            }
        });

        // Handle password change
        document.getElementById('passwordForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const changeBtn = document.getElementById('changePasswordBtn');

            // Only validate if user is trying to change password
            if (newPassword || confirmPassword) {
                if (!currentPassword) {
                    showAlert('Current password is required to change password', 'error');
                    return;
                }

                if (!newPassword) {
                    showAlert('New password cannot be empty', 'error');
                    return;
                }

                if (newPassword.length < 6) {
                    showAlert('New password must be at least 6 characters', 'error');
                    return;
                }

                if (newPassword !== confirmPassword) {
                    showAlert('New password and confirm password do not match', 'error');
                    return;
                }
            } else {
                showAlert('Please enter new password to change it', 'error');
                return;
            }

            changeBtn.disabled = true;
            changeBtn.textContent = 'Changing...';

            try {
                const response = await fetch('../ajax/profile.php?action=updateProfile', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        current_password: currentPassword,
                        new_password: newPassword
                    })
                });

                const result = await response.json();

                if (result.success) {
                    showAlert('Password changed successfully', 'success');
                    setTimeout(() => {
                        document.getElementById('passwordForm').reset();
                    }, 1000);
                } else {
                    showAlert(result.message, 'error');
                }

                changeBtn.disabled = false;
                changeBtn.textContent = 'Change Password';
            } catch (error) {
                showAlert('Error: ' + error.message, 'error');
                changeBtn.disabled = false;
                changeBtn.textContent = 'Change Password';
            }
        });

        function showAlert(message, type) {
            const alert = document.getElementById('alert');
            alert.textContent = message;
            alert.className = `alert ${type} show`;
            setTimeout(() => {
                alert.classList.remove('show');
            }, 5000);
        }
    </script>
</body>
</html>
