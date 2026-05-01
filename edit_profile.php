<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        
        if (empty($name) || empty($email)) {
            $error = "Name and email are required.";
        } else {
            // Check if email belongs to someone else
            $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check_stmt->bind_param("si", $email, $user_id);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $error = "Email is already in use by another account.";
            } else {
                $upd_stmt = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                $upd_stmt->bind_param("ssi", $name, $email, $user_id);
                if ($upd_stmt->execute()) {
                    $_SESSION['username'] = $name; // Update session
                    $success = "Profile updated successfully.";
                } else {
                    $error = "Failed to update profile.";
                }
                $upd_stmt->close();
            }
            $check_stmt->close();
        }
    } elseif (isset($_POST['update_password'])) {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = "All password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match.";
        } else {
            // Verify current password
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res->num_rows === 1) {
                $user = $res->fetch_assoc();
                $passwordMatched = false;
                
                if (password_verify($current_password, $user['password'])) {
                    $passwordMatched = true;
                } elseif (md5($current_password) === $user['password']) {
                    $passwordMatched = true;
                } elseif (password_verify(md5($current_password), $user['password'])) {
                    $passwordMatched = true;
                }

                if ($passwordMatched) {
                    $hashed_new = password_hash($new_password, PASSWORD_DEFAULT);
                    $upd_pwd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $upd_pwd->bind_param("si", $hashed_new, $user_id);
                    if ($upd_pwd->execute()) {
                        $success = "Password changed successfully.";
                    } else {
                        $error = "Failed to change password.";
                    }
                    $upd_pwd->close();
                } else {
                    $error = "Incorrect current password.";
                }
            }
            $stmt->close();
        }
    } elseif (isset($_POST['upload_picture'])) {
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['profile_pic']['tmp_name'];
            $fileName = $_FILES['profile_pic']['name'];
            $fileSize = $_FILES['profile_pic']['size'];
            $fileType = $_FILES['profile_pic']['type'];
            $fileNameCmps = explode(".", $fileName);
            $fileExtension = strtolower(end($fileNameCmps));
            
            $allowedfileExtensions = array('jpg', 'gif', 'png', 'jpeg');
            if (in_array($fileExtension, $allowedfileExtensions)) {
                // Ensure upload directory exists
                $uploadFileDir = './assets/uploads/profiles/';
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }
                $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                $dest_path = $uploadFileDir . $newFileName;
                
                if(move_uploaded_file($fileTmpPath, $dest_path)) {
                    $upd_pic = $conn->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
                    $upd_pic->bind_param("si", $newFileName, $user_id);
                    if ($upd_pic->execute()) {
                        $_SESSION['profile_picture'] = $newFileName;
                        $success = "Profile picture updated.";
                    } else {
                        $error = "Database update failed.";
                    }
                    $upd_pic->close();
                } else {
                    $error = "Error moving uploaded file.";
                }
            } else {
                $error = "Upload failed. Allowed file types: " . implode(',', $allowedfileExtensions);
            }
        } else {
            $error = "No file uploaded or an upload error occurred.";
        }
    }
}

// Fetch current data
$stmt = $conn->prepare("SELECT name, email, profile_picture FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$current_user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$form_page = true; 
include 'includes/header.php'; 
?>

<div class="container" style="max-width: 800px; margin: 2rem auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
        <h2 style="margin-bottom: 0;">Edit Profile</h2>
        <a href="index.php" class="btn btn-login" style="text-decoration: none; padding: 0.5rem 1rem; border-radius: 6px;">Back to Home</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error" style="background: rgba(255, 91, 91, 0.15); color: #ff5b5b; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
            ⚠️ <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success" style="background: rgba(72, 199, 142, 0.15); color: #48c78e; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
            ✅ <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <div style="display: flex; flex-wrap: wrap; gap: 2rem;">
        
        <!-- Profile Picture Section -->
        <div style="flex: 1; min-width: 250px; background: var(--glass-bg, #fff); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--glass-border, #ccc); text-align: center;">
            <h3>Profile Picture</h3>
            <div style="margin: 1.5rem 0;">
                <?php if (!empty($current_user['profile_picture']) && file_exists('assets/uploads/profiles/' . $current_user['profile_picture'])): ?>
                    <img src="assets/uploads/profiles/<?php echo htmlspecialchars($current_user['profile_picture']); ?>" alt="Profile Picture" style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 3px solid var(--accent-color, #007bff);">
                <?php else: ?>
                    <div style="width: 150px; height: 150px; border-radius: 50%; background: #ccc; margin: 0 auto; display: flex; align-items: center; justify-content: center; font-size: 3rem; color: #fff;">
                        👤
                    </div>
                <?php endif; ?>
            </div>
            <form action="edit_profile.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="upload_picture" value="1">
                <input type="file" id="profile_pic" name="profile_pic" accept="image/*" required style="display: none;" onchange="this.form.submit()">
                <label for="profile_pic" class="btn btn-login" style="display: block; width: 100%; text-align: center; box-sizing: border-box; cursor: pointer; padding: 0.8rem; border-radius: 6px;">
                    Change Photo
                </label>
            </form>
        </div>

        <!-- Details Section -->
        <div style="flex: 2; min-width: 300px;">
            <!-- Profile Info Form -->
            <div style="background: var(--glass-bg, #fff); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--glass-border, #ccc); margin-bottom: 1.5rem;">
                <h3>Personal Details</h3>
                <form id="editProfileForm" action="edit_profile.php" method="POST" style="margin-top: 1rem;" novalidate>
                    <div class="form-group" style="margin-bottom: 1rem; position: relative;">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($current_user['name']); ?>" data-validation="required alphabetic" style="width: 100%; padding: 0.8rem; border-radius: 6px;">
                        <span class="validation-icon valid">✅</span>
                        <span class="validation-icon invalid">❌</span>
                        <div class="invalid-feedback" id="name_error"></div>
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem; position: relative;">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($current_user['email']); ?>" data-validation="required email" style="width: 100%; padding: 0.8rem; border-radius: 6px;">
                        <span class="validation-icon valid">✅</span>
                        <span class="validation-icon invalid">❌</span>
                        <div class="invalid-feedback" id="email_error"></div>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-login">Save Changes</button>
                </form>
            </div>

            <!-- Change Password Form -->
            <div style="background: var(--glass-bg, #fff); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--glass-border, #ccc);">
                <h3>Change Password</h3>
                <form id="editPasswordForm" action="edit_profile.php" method="POST" style="margin-top: 1rem;" novalidate>
                    <div class="form-group" style="margin-bottom: 1rem; position: relative;">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" class="form-control" data-validation="required" style="width: 100%; padding: 0.8rem; border-radius: 6px;">
                        <span class="validation-icon valid">✅</span>
                        <span class="validation-icon invalid">❌</span>
                        <div class="invalid-feedback" id="current_password_error"></div>
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem; position: relative;">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-control" data-validation="required strongPassword" style="width: 100%; padding: 0.8rem; border-radius: 6px;">
                        <span class="validation-icon valid">✅</span>
                        <span class="validation-icon invalid">❌</span>
                        <div class="invalid-feedback" id="new_password_error"></div>
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem; position: relative;">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" data-validation="required confirmPassword" data-match="new_password" style="width: 100%; padding: 0.8rem; border-radius: 6px;">
                        <span class="validation-icon valid">✅</span>
                        <span class="validation-icon invalid">❌</span>
                        <div class="invalid-feedback" id="confirm_password_error"></div>
                    </div>
                    <button type="submit" name="update_password" class="btn btn-login">Update Password</button>
                </form>
            </div>
        </div>
        
    </div>
</div>

<?php include 'includes/footer.php'; ?>


