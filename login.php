<?php
session_start();
include 'config.php';

// Handle Registration (Without Student ID)
if (isset($_POST['action']) && $_POST['action'] == 'register') {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $conn->real_escape_string($_POST['password']); // Note: In production, hash this password
    $role = 'student'; // Default to student

    // Check if username already exists
    $check_sql = "SELECT * FROM users WHERE username='$username'";
    $check_result = $conn->query($check_sql);
    
    if ($check_result->num_rows > 0) {
        $reg_error = "Username already exists!";
    } else {
        // Insert into users without student_id (assuming DB allows NULL or no foreign key)
        $insert_sql = "INSERT INTO users (username, password, role) VALUES ('$username', '$password', '$role')";
        if ($conn->query($insert_sql) === TRUE) {
            $reg_success = "Registration successful! You can now log in.";
        } else {
            $reg_error = "Registration error: " . $conn->error;
        }
    }
}

// Original Login Handling (Unchanged, but student_id will be NULL if not set)
if ($_SERVER["REQUEST_METHOD"] == "POST" && (!isset($_POST['action']) || $_POST['action'] == 'login')) {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $conn->real_escape_string($_POST['password']);

    $sql = "SELECT * FROM users WHERE username='$username' AND password='$password'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        $_SESSION['user_id'] = $row['user_id'];
        $_SESSION['role'] = $row['role'];
        $_SESSION['student_id'] = $row['student_id'] ?? null; // Handle if student_id is NULL

        if ($row['role'] == 'admin') {
            header("Location: admin_dashboard.php");
        } elseif ($row['role'] == 'student') {
            header("Location: student_dashboard.php");
        }
        exit();
    } else {
        $error = "Invalid username or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Student Information System</title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #4facfe, #00f2fe);
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
    }

    .login {
      background: #fff;
      padding: 40px 30px;
      border-radius: 16px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.2);
      width: 380px;
      text-align: center;
      animation: fadeIn 1s ease-in-out;
      position: relative;
    }

    .login img {
      width: 80px;
      margin-bottom: 15px;
    }

    .login h1 {
      font-size: 22px;
      margin-bottom: 5px;
      color: #333;
    }
 
    .login h2 {
      font-size: 18px;
      margin-bottom: 25px;
      color: #666;
      font-weight: normal;
    }

    .login label {
      display: block;
      text-align: left;
      margin: 10px 0 5px;
      font-weight: bold;
      color: #444;
    }

    .login input[type="text"],
    .login input[type="password"] {
      width: 90%;
      padding: 14px;
      margin-bottom: 18px;
      border: 1px solid #ccc;
      border-radius: 110px;
      outline: none;
      transition: 0.3s;
    }

    .login input[type="text"]:focus,
    .login input[type="password"]:focus {
      border-color: #4facfe;
      box-shadow: 0 0 10px rgba(79,172,254,0.6);
    }

    .login button {
      width: 100%;
      padding: 14px;
      background: linear-gradient(135deg, #43e97b, #38f9d7);
      border: none;
      border-radius: 110px;
      font-size: 16px;
      font-weight: bold;
      color: #fff;
      cursor: pointer;
      transition: transform 0.2s ease, background 0.3s;
    }

    .login button:hover {
      background: linear-gradient(135deg, #38f9d7, #43e97b);
      transform: translateY(-2px);
    }

    .error {
      color: #e63946;
      font-size: 14px;
      margin-top: 12px;
      background: #ffe6e6;
      padding: 8px;
      border-radius: 6px;
    }

    /* Minimal additions for toggle and registration */
    .toggle-link {
      display: block;
      margin-top: 20px;
      color: #4facfe;
      text-decoration: none;
      font-size: 14px;
      cursor: pointer;
      transition: color 0.3s;
    }

    .toggle-link:hover {
      color: #00f2fe;
      text-decoration: underline;
    }

    .form-container {
      display: none;
    }

    .form-container.active {
      display: block;
    }

    .reg-error, .reg-success {
      color: #e63946;
      font-size: 14px;
      margin-top: 12px;
      background: #ffe6e6;
      padding: 8px;
      border-radius: 6px;
    }
    .reg-success {
      color: #28a745;
      background: #d4edda;
    }

    @keyframes fadeIn {
      from {opacity: 0; transform: scale(0.9);}
      to {opacity: 1; transform: scale(1);}
    }
  </style>
</head>
<body>
  <div class="login">
    <img src="logo/itso_logo.jpg" alt="logo"> <!-- Replace with your system logo -->
    
    <!-- Login Form (Visible by default) -->
    <div id="loginForm" class="form-container active">
      <h1>Student Information System</h1>
      <h2>Login to your account</h2>
      <form method="post">
        <input type="hidden" name="action" value="login">
        <label>Username</label>
        <input type="text" name="username" placeholder="Enter your username" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>

        <button type="submit">Login</button>
      </form>
      <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
      <a href="#" class="toggle-link" onclick="showRegister()">Don't have an account? Register here</a>
    </div>

    <!-- Registration Form (Without Student ID) -->
    <div id="registerForm" class="form-container">
      <h1>Student Information System</h1>
      <h2>Create your student account</h2>
      <form method="post">
        <input type="hidden" name="action" value="register">
        <label>Username</label>
        <input type="text" name="username" placeholder="Choose a username" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>

        <!-- Student ID removed from form -->

        <button type="submit">Register</button>
      </form>
      <?php if (!empty($reg_error)) echo "<p class='reg-error'>$reg_error</p>"; ?>
      <?php if (!empty($reg_success)) echo "<p class='reg-success'>$reg_success</p>"; ?>
      <a href="#" class="toggle-link" onclick="showLogin()">Already have an account? Login here</a>
    </div>
  </div>

  <script>
    function showRegister() {
      document.getElementById('loginForm').classList.remove('active');
      document.getElementById('registerForm').classList.add('active');
    }

    function showLogin() {
      document.getElementById('registerForm').classList.remove('active');
      document.getElementById('loginForm').classList.add('active');
    }
  </script>
</body>
</html>