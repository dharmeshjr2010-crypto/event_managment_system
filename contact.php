<?php $form_page = true; include 'includes/header.php'; ?>

<?php
require_once 'config/db.php';

// Fetch dynamic content
$stmt = $conn->prepare("SELECT setting_key, setting_value FROM page_settings WHERE page_name = 'contact'");
$stmt->execute();
$result = $stmt->get_result();
$settings = [];
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $message = $_POST['message'];

    $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $message);

    if ($stmt->execute()) {
        echo "<script>
            alert('Message sent successfully!');
            window.location.href='contact.php';
        </script>";
    } else {
        echo "<script>
            alert('Failed to send message. Please try again.');
            window.location.href='contact.php';
        </script>";
    }
    $stmt->close();
}
?>

<div class="form-container">
    <h2><?php echo htmlspecialchars($settings['heading'] ?? 'Contact Us'); ?></h2>
    <p style="text-align: center; margin-bottom: 2rem; "><?php echo htmlspecialchars($settings['subtitle'] ?? "We'd love to hear from you. Send us a message!"); ?></p>
    <form method="POST">
        <div class="form-group">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" class="form-control"
                   data-validation="required alphabetic" placeholder="Your full name">
            <div class="invalid-feedback" id="name_error"></div>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control"
                   data-validation="required email" placeholder="you@example.com">
            <div class="invalid-feedback" id="email_error"></div>
        </div>
        <div class="form-group">
            <label for="message">Message</label>
            <textarea id="message" name="message" rows="4" class="form-control"
                      data-validation="required" data-min-length="10"
                      placeholder="Write your message here..."></textarea>
            <div class="invalid-feedback" id="message_error"></div>
        </div>
        <button type="submit" class="btn btn-register" style="width: 100%;">Send Message</button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>


