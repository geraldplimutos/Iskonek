<?php
$authType = $authType ?? 'login';
$isLogin = $authType === 'login';
$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);
?>
<section class="auth-card <?= $isLogin ? '' : 'auth-card-wide' ?>" aria-labelledby="authHeading">
    <div class="auth-card-heading">
        <h1 id="authHeading"><?= $isLogin ? 'Log In' : 'Sign-up' ?></h1>
        <?php if (!$isLogin): ?>
            <p>Create an ISKONEK account using your PUP student information.</p>
        <?php endif; ?>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger py-2 small" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($isLogin): ?>
        <form action="auth/login.php" method="post" id="loginForm">
            <div class="auth-field">
                <label for="institutionalEmail">Institutional Email</label>
                <input class="form-control" type="email" id="institutionalEmail" name="institutional_email"
                       placeholder="name@pup.edu.ph" autocomplete="username" required>
            </div>

            <div class="auth-field">
                <label for="loginPassword">Password</label>
                <input class="form-control" type="password" id="loginPassword" name="password"
                       placeholder="Password" autocomplete="current-password" required>
            </div>

            <div class="auth-utility">
                <a href="forgot-password.php">Forgot Password?</a>
            </div>

            <button class="btn auth-submit" type="submit">Log In</button>
        </form>

        <p class="auth-switch">
            Don't have an account? <a href="signup.php">Register here.</a>
        </p>
    <?php else: ?>
        <form action="auth/register.php" method="post" id="signupForm">
            <div class="auth-field">
                <label for="signupStudentNumber">Student Number</label>
                <input class="form-control" type="text" id="signupStudentNumber" name="student_number"
                       placeholder="ST-XXXX-XXX-XXX" autocomplete="username" required>
            </div>

            <div class="auth-field">
                <label for="signupEmail">Institutional Email</label>
                <input class="form-control" type="email" id="signupEmail" name="institutional_email"
                       placeholder="name@pup.edu.ph" autocomplete="email" required>
            </div>

            <div class="row g-2">
                <div class="col-6">
                    <div class="auth-field">
                        <label for="firstName">First name</label>
                        <input class="form-control" type="text" id="firstName" name="first_name"
                               placeholder="First name" autocomplete="given-name" required>
                    </div>
                </div>
                <div class="col-6">
                    <div class="auth-field">
                        <label for="lastName">Last name</label>
                        <input class="form-control" type="text" id="lastName" name="last_name"
                               placeholder="Last name" autocomplete="family-name" required>
                    </div>
                </div>
            </div>

            <div class="auth-field">
                <label for="contactNumber">Contact Number</label>
                <input class="form-control" type="tel" id="contactNumber" name="contact_number"
                       placeholder="09XXXXXXXXX" pattern="09[0-9]{9}" maxlength="11"
                       autocomplete="tel" required>
            </div>

            <div class="row g-2">
                <div class="col-7">
                    <div class="auth-field">
                        <label for="program">Program</label>
                        <select class="form-select" id="program" name="program" required>
                            <option value="" selected disabled>Select program</option>
                            <option value="BSIT">BSIT</option>
                            <option value="BSCS">BSCS</option>
                            <option value="BSBA">BSBA</option>
                            <option value="BSA">BSA</option>
                            <option value="BSED">BSED</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="col-5">
                    <div class="auth-field">
                        <label for="section">Section</label>
                        <input class="form-control" type="text" id="section" name="section"
                               placeholder="e.g. 3-1" required>
                    </div>
                </div>
            </div>

            <div class="auth-field">
                <label for="signupPassword">Password</label>
                <input class="form-control" type="password" id="signupPassword" name="password"
                       placeholder="Password" minlength="8" autocomplete="new-password" required>
                <small class="auth-hint">Use at least 8 characters.</small>
            </div>

            <div class="auth-field">
                <label for="confirmPassword">Re-Enter Password</label>
                <input class="form-control" type="password" id="confirmPassword" name="confirm_password"
                       placeholder="Re-Enter Password" minlength="8" autocomplete="new-password" required>
                <small class="password-error d-none" id="passwordError">Passwords do not match.</small>
            </div>

            <button class="btn auth-submit" type="submit">Sign-up</button>
        </form>
    <?php endif; ?>

    <div class="auth-footer">
        What is <a href="index.php"><strong>ISKONEK?</strong></a>
    </div>
</section>
