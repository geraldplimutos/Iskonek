<?php
/* Login and sign-up card. Expects $authType ('login' or 'signup'), $errors, and optionally $loginError. */
$isLogin = $authType === 'login';
?>
<section class="auth-card <?= $isLogin ? '' : 'auth-card-wide' ?>" aria-labelledby="authHeading">
    <h1 id="authHeading"><?= $isLogin ? 'Log In' : 'Sign Up' ?></h1>
    <?php if (!$isLogin): ?><p class="auth-note">Use your PUP student number. Your student number is private and is never shown on reports.</p><?php endif; ?>

    <?php if ($isLogin && !empty($loginError)): ?>
        <div class="alert alert-danger py-2 small"><?= e($loginError) ?></div>
    <?php endif; ?>

    <?php if ($isLogin): ?>
        <form action="../auth/login.php" method="post" class="row g-3">
            <?= csrfField() ?>
            <input type="hidden" name="next" value="<?= e($_GET['next'] ?? '') ?>">
            <?= field('identifier', 'Student Number or Email', ['placeholder' => 'Enter student number or email', 'attrs' => 'autocomplete="username"']) ?>
            <?= field('password', 'Password', ['type' => 'password', 'placeholder' => 'Password', 'attrs' => 'autocomplete="current-password"']) ?>
            <div class="col-12"><button class="btn auth-submit" type="submit">Log In</button></div>
        </form>
        <p class="auth-switch">Don't have an account? <a href="signup.php">Register here.</a><br><a href="forgot-password.php">Forgot password?</a></p>
    <?php else: ?>
        <form method="post" id="signupForm" class="row g-3"
              data-programs="<?= e(json_encode(PROGRAMS)) ?>" data-per-year="<?= SECTIONS_PER_YEAR ?>" data-selected-section="<?= e(old('section')) ?>">
            <?= csrfField() ?>
            <?= field('student_number', 'Student Number', ['col' => 'col-sm-7', 'placeholder' => 'ST-XXXX-XXXXX-X', 'attrs' => 'pattern="ST-[0-9]{4}-[0-9]{5}-[01]" maxlength="16"']) ?>
            <?= field('contact', 'Mobile Number', ['type' => 'tel', 'col' => 'col-sm-5', 'placeholder' => '09XXXXXXXXX', 'attrs' => 'pattern="09[0-9]{9}" maxlength="11"']) ?>
            <?= field('first_name', 'First Name', ['col' => 'col-sm-6', 'placeholder' => 'First name']) ?>
            <?= field('last_name', 'Last Name', ['col' => 'col-sm-6', 'placeholder' => 'Last name']) ?>
            <?= field('email', 'Email', ['type' => 'email', 'placeholder' => 'name@email.com']) ?>
            <?= field('program', 'Program', ['type' => 'select', 'col' => 'col-sm-6', 'placeholder' => 'Select program', 'options' => optionsFrom(array_keys(PROGRAMS))]) ?>
            <?= field('section', 'Section', ['type' => 'select', 'col' => 'col-sm-6', 'placeholder' => 'Select program first', 'options' => []]) ?>
            <?= field('password', 'Password', ['type' => 'password', 'col' => 'col-sm-6', 'placeholder' => 'Password', 'hint' => 'At least 8 characters.', 'attrs' => 'minlength="8" autocomplete="new-password"']) ?>
            <?= field('confirm_password', 'Re-Enter Password', ['type' => 'password', 'col' => 'col-sm-6', 'placeholder' => 'Re-enter password', 'attrs' => 'minlength="8" autocomplete="new-password"']) ?>
            <div class="col-12"><button class="btn auth-submit" type="submit">Create Account</button></div>
        </form>
        <p class="auth-switch">Already have an account? <a href="login.php">Log in.</a></p>
    <?php endif; ?>
    <p class="auth-switch mt-2">What is <a href="about.php">ISKONEK?</a></p>
</section>
