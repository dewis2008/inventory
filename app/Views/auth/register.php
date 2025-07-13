<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register - Inventory Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="/inventory/public/css/register.css">
</head>

<body>
  <div class="register-container">
    <div class="register-header">
      <h1><i class="fas fa-boxes"></i> Inventory System</h1>
      <p>Create your account</p>
    </div>

    <?php if (isset($error)): ?>
      <div class="alert alert-danger" role="alert">
        <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
      </div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
      <div class="alert alert-success" role="alert">
        <i class="fas fa-check-circle"></i> <?= $success ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/inventory/public/register" id="registerForm">
      <div class="row">
        <div class="col-md-6">
          <div class="form-group">
            <label for="first_name">First Name</label>
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-user"></i>
              </span>
              <input type="text" class="form-control" id="first_name" name="first_name" required
                placeholder="First name"
                value="<?= isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : '' ?>">
            </div>
            <div class="invalid-feedback"></div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label for="last_name">Last Name</label>
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-user"></i>
              </span>
              <input type="text" class="form-control" id="last_name" name="last_name" required
                placeholder="Last name"
                value="<?= isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : '' ?>">
            </div>
            <div class="invalid-feedback"></div>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label for="username">Username</label>
        <div class="input-group">
          <span class="input-group-text">
            <i class="fas fa-at"></i>
          </span>
          <input type="text" class="form-control" id="username" name="username" required
            placeholder="Choose a username"
            value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
        </div>
        <div class="invalid-feedback"></div>
        <div class="valid-feedback"></div>
      </div>

      <div class="form-group">
        <label for="email">Email Address</label>
        <div class="input-group">
          <span class="input-group-text">
            <i class="fas fa-envelope"></i>
          </span>
          <input type="email" class="form-control" id="email" name="email" required
            placeholder="Enter your email address"
            value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
        </div>
        <div class="invalid-feedback"></div>
        <div class="valid-feedback"></div>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <div class="input-group">
          <span class="input-group-text">
            <i class="fas fa-lock"></i>
          </span>
          <input type="password" class="form-control" id="password" name="password" required
            placeholder="Create a password">
          <button type="button" class="password-toggle" onclick="togglePassword('password', 'toggleIcon1')">
            <i class="fas fa-eye" id="toggleIcon1"></i>
          </button>
        </div>
        <div class="password-requirements">
          <ul id="passwordRequirements">
            <li id="length">At least 8 characters</li>
            <li id="uppercase">At least one uppercase letter</li>
            <li id="lowercase">At least one lowercase letter</li>
            <li id="number">At least one number</li>
          </ul>
        </div>
      </div>

      <div class="form-group">
        <label for="confirm_password">Confirm Password</label>
        <div class="input-group">
          <span class="input-group-text">
            <i class="fas fa-lock"></i>
          </span>
          <input type="password" class="form-control" id="confirm_password" name="confirm_password" required
            placeholder="Confirm your password">
          <button type="button" class="password-toggle" onclick="togglePassword('confirm_password', 'toggleIcon2')">
            <i class="fas fa-eye" id="toggleIcon2"></i>
          </button>
        </div>
        <div class="invalid-feedback"></div>
        <div class="valid-feedback"></div>
      </div>

      <button type="submit" class="btn btn-register">
        <i class="fas fa-user-plus"></i> Create Account
      </button>
    </form>

    <div class="auth-links">
      <p>Already have an account? <a href="/inventory/public/login">Sign in here</a></p>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function togglePassword(inputId, iconId) {
      const passwordInput = document.getElementById(inputId);
      const toggleIcon = document.getElementById(iconId);

      if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.className = 'fas fa-eye-slash';
      } else {
        passwordInput.type = 'password';
        toggleIcon.className = 'fas fa-eye';
      }
    }

    // Password validation
    document.getElementById('password').addEventListener('input', function() {
      const password = this.value;
      const requirements = {
        length: password.length >= 8,
        uppercase: /[A-Z]/.test(password),
        lowercase: /[a-z]/.test(password),
        number: /[0-9]/.test(password)
      };

      for (const [key, met] of Object.entries(requirements)) {
        const element = document.getElementById(key);
        if (met) {
          element.classList.add('valid');
          element.classList.remove('invalid');
        } else {
          element.classList.add('invalid');
          element.classList.remove('valid');
        }
      }

      // Update form control styling
      const allMet = Object.values(requirements).every(met => met);
      if (password.length > 0) {
        if (allMet) {
          this.classList.add('is-valid');
          this.classList.remove('is-invalid');
        } else {
          this.classList.add('is-invalid');
          this.classList.remove('is-valid');
        }
      }
    });

    // Confirm password validation
    document.getElementById('confirm_password').addEventListener('input', function() {
      const password = document.getElementById('password').value;
      const confirmPassword = this.value;
      const feedback = this.parentElement.parentElement.querySelector('.invalid-feedback');
      const validFeedback = this.parentElement.parentElement.querySelector('.valid-feedback');

      if (confirmPassword.length > 0) {
        if (password === confirmPassword) {
          this.classList.add('is-valid');
          this.classList.remove('is-invalid');
          feedback.textContent = '';
          validFeedback.textContent = 'Passwords match!';
        } else {
          this.classList.add('is-invalid');
          this.classList.remove('is-valid');
          feedback.textContent = 'Passwords do not match';
          validFeedback.textContent = '';
        }
      } else {
        this.classList.remove('is-valid', 'is-invalid');
        feedback.textContent = '';
        validFeedback.textContent = '';
      }
    });

    // Username validation
    let usernameTimeout;
    document.getElementById('username').addEventListener('input', function() {
      const username = this.value;
      const feedback = this.parentElement.parentElement.querySelector('.invalid-feedback');
      const validFeedback = this.parentElement.parentElement.querySelector('.valid-feedback');

      clearTimeout(usernameTimeout);

      if (username.length < 3) {
        this.classList.add('is-invalid');
        this.classList.remove('is-valid');
        feedback.textContent = 'Username must be at least 3 characters long';
        validFeedback.textContent = '';
        return;
      }

      if (!/^[a-zA-Z0-9_]+$/.test(username)) {
        this.classList.add('is-invalid');
        this.classList.remove('is-valid');
        feedback.textContent = 'Username can only contain letters, numbers, and underscores';
        validFeedback.textContent = '';
        return;
      }

      // Check for duplicate username
      usernameTimeout = setTimeout(() => {
        fetch('/inventory/public/auth/check-duplicate-username', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'username=' + encodeURIComponent(username)
          })
          .then(response => response.json())
          .then(data => {
            if (data.exists) {
              this.classList.add('is-invalid');
              this.classList.remove('is-valid');
              feedback.textContent = 'Username already exists';
              validFeedback.textContent = '';
            } else {
              this.classList.add('is-valid');
              this.classList.remove('is-invalid');
              feedback.textContent = '';
              validFeedback.textContent = 'Username is available';
            }
          });
      }, 500);
    });

    // Email validation
    let emailTimeout;
    document.getElementById('email').addEventListener('input', function() {
      const email = this.value;
      const feedback = this.parentElement.parentElement.querySelector('.invalid-feedback');
      const validFeedback = this.parentElement.parentElement.querySelector('.valid-feedback');

      clearTimeout(emailTimeout);

      if (email.length === 0) {
        this.classList.remove('is-valid', 'is-invalid');
        feedback.textContent = '';
        validFeedback.textContent = '';
        return;
      }

      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        this.classList.add('is-invalid');
        this.classList.remove('is-valid');
        feedback.textContent = 'Please enter a valid email address';
        validFeedback.textContent = '';
        return;
      }

      // Check for duplicate email
      emailTimeout = setTimeout(() => {
        fetch('/inventory/public/auth/check-duplicate-email', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'email=' + encodeURIComponent(email)
          })
          .then(response => response.json())
          .then(data => {
            if (data.exists) {
              this.classList.add('is-invalid');
              this.classList.remove('is-valid');
              feedback.textContent = 'Email already exists';
              validFeedback.textContent = '';
            } else {
              this.classList.add('is-valid');
              this.classList.remove('is-invalid');
              feedback.textContent = '';
              validFeedback.textContent = 'Email is available';
            }
          });
      }, 500);
    });

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
      const alerts = document.querySelectorAll('.alert');
      alerts.forEach(function(alert) {
        alert.style.opacity = '0';
        setTimeout(function() {
          alert.remove();
        }, 300);
      });
    }, 5000);
  </script>
</body>

</html>