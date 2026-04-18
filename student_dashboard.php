<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$student_id = $_SESSION['student_id'] ?? null;
$edit_mode = isset($_GET['edit']);
$student = [];

// Handle delete account (for CRUD - Delete)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_account'])) {
    // Delete user account (student data remains unless linked, but user is removed)
    $delete_user_sql = "DELETE FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($delete_user_sql);
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        session_destroy();
        header("Location: index.php");
        exit();
    } else {
        $dashboard_error = "Error deleting account.";
    }
    $stmt->close();
}

// Fetch student info (Read)
if (!empty($student_id)) {
    $sql = "SELECT s.student_id, s.first_name, s.middle_name, s.last_name, s.gender, s.birthdate, s.address,
                   s.course, s.year_level, sec.section_name, ay.ay_name, 
                   s.email, s.contact_number, s.guardian_name, s.guardian_contact, s.date_enrolled
            FROM students s
            JOIN sections sec ON s.section_id = sec.section_id
            JOIN academic_years ay ON s.ay_id = ay.ay_id
            WHERE s.student_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $student = $result->fetch_assoc();
    } else {
        $dashboard_error = "Student profile not found. Please contact the administrator.";
    }
    $stmt->close();
} else {
    $dashboard_error = "No student profile linked. Please contact the administrator.";
}

// Update logic (Update for CRUD)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_profile'])) {
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $birthdate = $_POST['birthdate'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $course = trim($_POST['course'] ?? '');
    $year_level = intval($_POST['year_level'] ?? 0);
    $email = trim($_POST['email'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $guardian_name = trim($_POST['guardian_name'] ?? '');
    $guardian_contact = trim($_POST['guardian_contact'] ?? '');
    $date_enrolled = $_POST['date_enrolled'] ?? '';

    if (empty($first_name) || empty($last_name) || empty($gender)) {
        $dashboard_error = "Required fields (First Name, Last Name, Gender) are missing.";
    } else {
        $update_sql = "UPDATE students SET first_name = ?, middle_name = ?, last_name = ?, gender = ?, birthdate = ?, address = ?, course = ?, year_level = ?, email = ?, contact_number = ?, guardian_name = ?, guardian_contact = ?, date_enrolled = ? WHERE student_id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("sssssssssssssi", $first_name, $middle_name, $last_name, $gender, $birthdate, $address, $course, $year_level, $email, $contact_number, $guardian_name, $guardian_contact, $date_enrolled, $student_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Profile updated successfully!";
            header("Location: student_dashboard.php");
            exit();
        } else {
            $dashboard_error = "Error updating record: " . $conn->error;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Student Dashboard</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0; font-size: 14px; line-height: 1.3; display: flex; }

    .sidebar {
      width: 240px; height: 100vh; background: linear-gradient(135deg, #4facfe, #00f2fe); color: white;
      position: fixed; left: 0; top: 0; padding: 20px; box-shadow: 2px 0 6px rgba(0,0,0,0.1);
      display: flex; flex-direction: column; overflow-y: auto;
    }
    .sidebar h2 { margin: 0 0 20px 0; font-size: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.3); padding-bottom: 10px; }
    .sidebar nav { flex: 1; }
    .sidebar a { display: block; color: white; text-decoration: none; padding: 10px 15px; margin: 5px 0; border-radius: 6px; transition: background 0.3s; }
    .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.2); }
    .sidebar .about-toggle { cursor: pointer; background: none; border: none; color: white; text-align: left; padding: 10px 15px; width: 100%; border-radius: 6px; }
    .sidebar .about-toggle:hover { background: rgba(255,255,255,0.2); }
    .sidebar .about-content { display: none; padding: 10px 15px; background: rgba(255,255,255,0.1); border-radius: 6px; margin-top: 5px; font-size: 12px; }
    .sidebar .logout-toggle {
      cursor: pointer; background: none; border: none; color: white; text-align: left; padding: 10px 15px; width: 100%; border-radius: 6px; margin-top: 20px;
    }
    .sidebar .logout-toggle:hover { background: rgba(255,255,255,0.2); }
    .sidebar .logout-content {
      display: none; padding: 10px 15px; background: rgba(255,255,255,0.1); border-radius: 6px; margin-top: 5px; font-size: 12px;
    }
    .sidebar .logout-content .logout-btn {
      padding: 8px 15px; background: #ff4b5c; border: none; border-radius: 6px;
      color: #fff; font-size: 12px; font-weight: bold; cursor: pointer; transition: 0.3s; width: 100%;
    }
    .sidebar .logout-content .logout-btn:hover { background: #d93645; }

    .main-content { margin-left: 250px; flex: 1; padding: 20px; }

    .container {
      max-width: 100%; margin: 0; padding: 15px;
      background: #fff; border-radius: 12px;
      box-shadow: 0 6px 20px rgba(0,0,0,0.1);
    }

    .welcome { margin-bottom: 10px; font-size: 14px; color: #333; }
    .error {
      color: #e63946; background: #ffe6e6; padding: 8px; border-radius: 6px;
      margin-bottom: 10px; border-left: 4px solid #e63946; font-size: 13px;
    }
    .success {
      background: #d4edda; color: #155724; padding: 8px;
      border-radius: 6px; margin-bottom: 10px; border-left: 4px solid #28a745; font-size: 13px;
    }

    .actions { margin-bottom: 10px; text-align: left; }

    table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 13px; }
    table th, table td { padding: 6px 8px; border: 1px solid #ddd; text-align: left; }
    table th { background: #4facfe; color: white; width: 30%; font-size: 12px; }
    table tr:nth-child(even) { background: #f9f9f9; }

    input, select {
      width: 98%; padding: 5px; border-radius: 4px; border: 1px solid #ccc; font-size: 13px;
    }

    .btn {
      background: #4CAF50; color: #fff; border: none; border-radius: 4px;
      padding: 8px 12px; margin-right: 8px; cursor: pointer; font-size: 12px;
    }
    .btn:hover { background: #45a049; }
    .btn-cancel { background: #2196F3; margin-left: 8px; }
    .btn-delete { background: #dc3545; }
    .btn-delete:hover { background: #c82333; }

    @media (max-width: 768px) {
      .sidebar { width: 100%; height: auto; position: relative; padding: 10px; flex-direction: row; justify-content: space-between; }
      .sidebar h2 { margin: 0; font-size: 18px; border-bottom: none; padding: 0; }
      .sidebar nav { display: none; } /* Hide nav on mobile for simplicity */
      .main-content { margin-left: 0; }
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <h2>Student Dashboard</h2>
    <nav>
      <a href="student_dashboard.php" class="active">Profile</a>
      <button class="about-toggle" onclick="toggleAbout()">About</button>
      <div class="about-content" id="aboutContent">
        <p><strong>Student Information System</strong></p>
        <p>BSIT - 2nd Year Database Project</p>
        <p>Manage your profile, view details, and more.</p>
      </div>
      <button class="logout-toggle" onclick="toggleLogout()">Logout</button>
      <div class="logout-content" id="logoutContent">
        <form action="logout.php" method="post">
          <button type="submit" class="logout-btn">Confirm Logout</button>
        </form>
      </div>
    </nav>
  </div>

  <div class="main-content">
    <div class="container">
      <?php if (isset($_SESSION['success'])): ?>
        <div class="success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
      <?php endif; ?>

      <?php if (!empty($dashboard_error)): ?>
        <div class="error"><?php echo htmlspecialchars($dashboard_error); ?></div>
      <?php endif; ?>

      <p class="welcome">
        Welcome, <strong><?php echo htmlspecialchars(($student['first_name'] ?? 'Student') . " " . ($student['last_name'] ?? '')); ?>!</strong>
      </p>

      <?php if (!$edit_mode): ?>
        <!-- VIEW MODE -->
        <div class="actions">
          <a href="?edit=true"><button class="btn">Edit Profile</button></a>
          <form action="" method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete your account? This action cannot be undone.');">
            <button type="submit" name="delete_account" class="btn btn-delete">Delete My Account</button>
          </form>
        </div>
        <table>
          <?php 
          $fields_to_show = [
            'first_name', 'middle_name', 'last_name', 'gender', 'birthdate', 'address',
            'course', 'year_level', 'section_name', 'ay_name', 'email', 'contact_number',
            'guardian_name', 'guardian_contact', 'date_enrolled'
          ];
          foreach ($fields_to_show as $key) {
            $display_key = ucfirst(str_replace("_", " ", $key));
            $display_value = htmlspecialchars($student[$key] ?? '');
            echo "<tr><th>$display_key</th><td>$display_value</td></tr>";
          }
          ?>
        </table>
      <?php else: ?>
        <!-- EDIT MODE -->
        <form method="POST">
          <table>
            <?php
            $editable_fields = [
              'first_name' => 'First Name',
              'middle_name' => 'Middle Name',
              'last_name' => 'Last Name',
              'gender' => 'Gender',
              'birthdate' => 'Birthdate',
              'address' => 'Address',
              'course' => 'Course',
              'year_level' => 'Year Level',
              'email' => 'Email',
              'contact_number' => 'Contact Number',
              'guardian_name' => 'Guardian Name',
              'guardian_contact' => 'Guardian Contact',
              'date_enrolled' => 'Date Enrolled'
            ];

            foreach ($editable_fields as $key => $label) {
              $value = htmlspecialchars($student[$key] ?? '');
              echo "<tr><th>$label</th><td>";
              if ($key == 'gender') {
                echo "<select name='gender'>
                        <option value='Male' ".(($value=='Male')?'selected':'').">Male</option>
                        <option value='Female' ".(($value=='Female')?'selected':'').">Female</option>
                      </select>";
              } elseif ($key == 'birthdate' || $key == 'date_enrolled') {
                echo "<input type='date' name='$key' value='$value'>";
              } else {
                echo "<input type='text' name='$key' value='$value'>";
              }
              echo "</td></tr>";
            }
            ?>
          </table>
          <button type="submit" name="save_profile" class="btn">Save Changes</button>
          <a href="student_dashboard.php"><button type="button" class="btn btn-cancel">Cancel</button></a>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <script>
    function toggleAbout() {
      const content = document.getElementById('aboutContent');
      content.style.display = content.style.display === 'block' ? 'none' : 'block';
    }

    function toggleLogout() {
      const content = document.getElementById('logoutContent');
      content.style.display = content.style.display === 'block' ? 'none' : 'block';
    }
  </script>
</body>
</html>
