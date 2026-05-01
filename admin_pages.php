<?php 
session_start();
require_once 'config/db.php';

// Auth check
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$role = $stmt->get_result()->fetch_assoc()['role'];

if($role !== 'admin') {
    header('Location: index.php');
    exit();
}

$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_pages'])) {
    $stmt = $conn->prepare("UPDATE page_settings SET setting_value = ? WHERE page_name = ? AND setting_key = ?");
    
    foreach ($_POST['settings'] as $page_name => $keys) {
        foreach ($keys as $setting_key => $setting_value) {
            $stmt->bind_param("sss", $setting_value, $page_name, $setting_key);
            $stmt->execute();
        }
    }
    
    $stmt->close();
    $msg = 'Page settings updated successfully!';
    $msg_type = 'success';
}

// Fetch current settings
$settings_result = $conn->query("SELECT * FROM page_settings ORDER BY page_name ASC");
$page_settings = [];
if ($settings_result) {
    while($row = $settings_result->fetch_assoc()) {
        $page_settings[$row['page_name']][$row['setting_key']] = $row['setting_value'];
    }
}

include 'includes/header.php'; 
?>

<div class="container" style="max-width: 1200px; margin-top: 2rem;">
    <div class="dashboard-header" style="text-align: left; margin-bottom: 2rem;">
        <h1 style="color: var(--primary-color);">📝 Manage Website Pages</h1>
        <p>Edit the textual content displayed on guest pages (Home, About, Contact).</p>
    </div>

    <?php if($msg): ?>
        <div class="alert alert-success" style="background: rgba(40, 167, 69, 0.1); border: 1px solid #28a745; color: #28a745; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
            <?php echo $msg; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            
            <!-- Index Page Settings -->
            <div class="form-container" style="margin: 0; padding: 1.5rem;">
                <h3 style="color: var(--primary-color); border-bottom: 2px solid var(--secondary-color); padding-bottom: 0.5rem; margin-bottom: 1.5rem;">Home Page Content</h3>
                
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Hero Title</label>
                    <input type="text" name="settings[index][hero_title]" class="form-control" value="<?php echo htmlspecialchars($page_settings['index']['hero_title'] ?? ''); ?>" style="width: 100%;">
                </div>
                
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Hero Description</label>
                    <textarea name="settings[index][hero_desc]" class="form-control" rows="4" style="width: 100%; border: 1px solid var(--glass-border); border-radius: 6px; padding: 0.8rem; background: var(--glass-bg); color: var(--text-color);"><?php echo htmlspecialchars($page_settings['index']['hero_desc'] ?? ''); ?></textarea>
                </div>
                
                <hr style="border: 1px solid var(--glass-border); margin: 1.5rem 0;">
                
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Service 1 Title</label>
                    <input type="text" name="settings[index][service_1_title]" class="form-control" value="<?php echo htmlspecialchars($page_settings['index']['service_1_title'] ?? ''); ?>" style="width: 100%;">
                </div>
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Service 1 Description</label>
                    <input type="text" name="settings[index][service_1_desc]" class="form-control" value="<?php echo htmlspecialchars($page_settings['index']['service_1_desc'] ?? ''); ?>" style="width: 100%;">
                </div>
                
                <hr style="border: 1px solid var(--glass-border); margin: 1.5rem 0;">
                
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Service 2 Title</label>
                    <input type="text" name="settings[index][service_2_title]" class="form-control" value="<?php echo htmlspecialchars($page_settings['index']['service_2_title'] ?? ''); ?>" style="width: 100%;">
                </div>
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Service 2 Description</label>
                    <input type="text" name="settings[index][service_2_desc]" class="form-control" value="<?php echo htmlspecialchars($page_settings['index']['service_2_desc'] ?? ''); ?>" style="width: 100%;">
                </div>
                
                <hr style="border: 1px solid var(--glass-border); margin: 1.5rem 0;">
                
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Service 3 Title</label>
                    <input type="text" name="settings[index][service_3_title]" class="form-control" value="<?php echo htmlspecialchars($page_settings['index']['service_3_title'] ?? ''); ?>" style="width: 100%;">
                </div>
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Service 3 Description</label>
                    <input type="text" name="settings[index][service_3_desc]" class="form-control" value="<?php echo htmlspecialchars($page_settings['index']['service_3_desc'] ?? ''); ?>" style="width: 100%;">
                </div>
            </div>
            
            <!-- About Page Settings -->
            <div class="form-container" style="margin: 0; padding: 1.5rem;">
                <h3 style="color: var(--primary-color); border-bottom: 2px solid var(--secondary-color); padding-bottom: 0.5rem; margin-bottom: 1.5rem;">About Page Content</h3>
                
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Hero Title</label>
                    <input type="text" name="settings[about][hero_title]" class="form-control" value="<?php echo htmlspecialchars($page_settings['about']['hero_title'] ?? ''); ?>" style="width: 100%;">
                </div>
                
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Who We Are Content</label>
                    <textarea name="settings[about][who_we_are]" class="form-control" rows="8" style="width: 100%; border: 1px solid var(--glass-border); border-radius: 6px; padding: 0.8rem; background: var(--glass-bg); color: var(--text-color);"><?php echo htmlspecialchars($page_settings['about']['who_we_are'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Our Mission</label>
                    <textarea name="settings[about][mission]" class="form-control" rows="5" style="width: 100%; border: 1px solid var(--glass-border); border-radius: 6px; padding: 0.8rem; background: var(--glass-bg); color: var(--text-color);"><?php echo htmlspecialchars($page_settings['about']['mission'] ?? ''); ?></textarea>
                </div>
            </div>

            <!-- Contact Page Settings -->
            <div class="form-container" style="margin: 0; padding: 1.5rem;">
                <h3 style="color: var(--primary-color); border-bottom: 2px solid var(--secondary-color); padding-bottom: 0.5rem; margin-bottom: 1.5rem;">Contact Page Content</h3>
                
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Page Subtitle</label>
                    <input type="text" name="settings[contact][subtitle]" class="form-control" value="<?php echo htmlspecialchars($page_settings['contact']['subtitle'] ?? ''); ?>" style="width: 100%;">
                </div>
                
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label>Heading Text</label>
                    <input type="text" name="settings[contact][heading]" class="form-control" value="<?php echo htmlspecialchars($page_settings['contact']['heading'] ?? ''); ?>" style="width: 100%;">
                </div>
            </div>
            
        </div>
        
        <div style="margin-top: 2rem; display: flex; justify-content: space-between; align-items: center;">
            <a href="admin_dashboard.php" style="color: var(--primary-color); text-decoration: none; font-weight: 600;">← Back to Dashboard</a>
            <button type="submit" name="update_pages" class="btn btn-login" style="padding: 1rem 3rem;">Save All Changes</button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
