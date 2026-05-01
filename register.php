<?php $hide_navbar = true; $form_page = true; include 'includes/header.php'; ?>

<div class="form-container">
    <h2>Create Account</h2>

    <form id="registerForm" action="processors/process_register.php" method="POST">
        
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" class="form-control" data-validation="required alphabetic">
            <span class="validation-icon valid">✅</span>
            <span class="validation-icon invalid">❌</span>
            <div class="invalid-feedback" id="username_error"></div>
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="text" id="email" name="email" class="form-control" data-validation="required email">
            <span class="validation-icon valid">✅</span>
            <span class="validation-icon invalid">❌</span>
            <div class="invalid-feedback" id="email_error"></div>
        </div>

        <div class="form-group" style="position: relative;">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" class="form-control" data-validation="required strongPassword" style="padding-right: 3rem;">
            <span id="togglePassword1" onclick="togglePwd('password','togglePassword1')" style="position:absolute;right:2.5rem;top:2.5rem;cursor:pointer;font-size:1.1rem;user-select:none;z-index:5;">👁️</span>
            <span class="validation-icon valid">✅</span>
            <span class="validation-icon invalid">❌</span>
            <div class="invalid-feedback" id="password_error"></div>
        </div>

        <div class="form-group" style="position: relative;">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" data-validation="required confirmPassword" data-match="password" style="padding-right: 3rem;">
            <span id="togglePassword2" onclick="togglePwd('confirm_password','togglePassword2')" style="position:absolute;right:2.5rem;top:2.5rem;cursor:pointer;font-size:1.1rem;user-select:none;z-index:5;">👁️</span>
            <span class="validation-icon valid">✅</span>
            <span class="validation-icon invalid">❌</span>
            <div class="invalid-feedback" id="confirm_password_error"></div>
        </div>

        <button type="submit" class="btn btn-register" style="width: 100%; margin-top: 1rem;">Register</button>
    </form>

    <p style="text-align: center; margin-top: 1rem; font-size: 0.9rem;">
        Already have an account? <a href="login.php" style="color: var(--accent-color);">Login here</a>
    </p>
</div>

<script>
function togglePwd(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.textContent = '🙈';
    } else {
        input.type = 'password';
        icon.textContent = '👁️';
    }
}
</script>

<?php include 'includes/footer.php'; ?>



