<?php 
require_once 'config/db.php';

// Fetch dynamic content
$stmt = $conn->prepare("SELECT setting_key, setting_value FROM page_settings WHERE page_name = 'about'");
$stmt->execute();
$result = $stmt->get_result();
$settings = [];
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$stmt->close();

include 'includes/header.php'; 
?>

<div class="hero" style="padding: 2rem 0;">
    <h1><?php echo htmlspecialchars($settings['hero_title'] ?? 'About Us'); ?></h1>
</div>

<div class="form-container" style="max-width: 800px;">
    <h2>Who We Are</h2>
    <div style="line-height: 1.6;color: var(--text-color); margin-bottom: 1rem;">
        <?php echo nl2br(htmlspecialchars($settings['who_we_are'] ?? 'EventSys is a premier event management company...')); ?>
    </div>
    
    <h3 style="color: var(--accent-color); margin-top: 2rem; margin-bottom: 1rem;">Our Mission</h3>
    <div style="line-height: 1.6;">
        <?php echo nl2br(htmlspecialchars($settings['mission'] ?? 'To provide innovative, professional...')); ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>


