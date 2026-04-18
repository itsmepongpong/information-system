<?php
session_start();
include 'config.php';

if ($_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_student'])) {
    $student_id = intval($_POST['student_id']);
    $delete_sql = "DELETE FROM students WHERE student_id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $student_id);
    if ($stmt->execute()) {
        // Redirect to refresh the page after deletion
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } else {
        echo "Error deleting student.";
    }
    $stmt->close();
}

$sql = "SELECT s.student_id, s.first_name, s.last_name, s.course, s.year_level, sec.section_name, ay.ay_name 
        FROM students s
        JOIN sections sec ON s.section_id = sec.section_id
        JOIN academic_years ay ON s.ay_id = ay.ay_id";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f4f6f9;
      margin: 0;
      padding: 0;
      display: flex;
    }

    .sidebar {
      width: 250px;
      background: #4facfe;
      color: white;
      height: 100vh;
      position: fixed;
      left: 0;
      top: 0;
      padding: 20px;
      box-shadow: 2px 0 6px rgba(0,0,0,0.1);
      display: flex;
      flex-direction: column;
    }

    .sidebar h1 {
      margin: 0 0 30px 0;
      font-size: 22px;
      text-align: center;
    }

    .sidebar nav {
      flex-grow: 1;
    }

    .sidebar nav a {
      display: block;
      color: white;
      text-decoration: none;
      padding: 15px;
      margin-bottom: 10px;
      border-radius: 6px;
      transition: 0.3s;
    }

    .sidebar nav a:hover, .sidebar nav a.active {
      background: rgba(255, 255, 255, 0.2);
    }

    .sidebar .about-toggle, .sidebar .logout-toggle {
      cursor: pointer;
      background: none;
      border: none;
      color: white;
      text-align: left;
      padding: 15px;
      margin-bottom: 10px;
      border-radius: 6px;
      width: 100%;
      transition: 0.3s;
    }

    .sidebar .about-toggle:hover, .sidebar .logout-toggle:hover {
      background: rgba(255, 255, 255, 0.2);
    }

    .sidebar .about-content, .sidebar .logout-content {
      display: none;
      padding: 10px 15px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 6px;
      margin-bottom: 10px;
      font-size: 12px;
    }

    .sidebar .logout-content .logout-btn {
      padding: 8px 15px;
      background: #ff4b5c;
      border: none;
      border-radius: 6px;
      color: #fff;
      font-size: 12px;
      font-weight: bold;
      cursor: pointer;
      transition: 0.3s;
      width: 100%;
    }

    .sidebar .logout-content .logout-btn:hover {
      background: #d93645;
    }

    .main-content {
      margin-left: 250px;
      flex-grow: 1;
      padding: 30px;
    }

    .container {
      max-width: 1000px;
      margin: 0 auto;
      padding: 20px;
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 6px 20px rgba(0,0,0,0.1);
    }

    h2 {
      color: #333;
      margin-bottom: 10px;
    }

    h3 {
      margin-top: 30px;
      color: #444;
    }

    .add-btn {
      padding: 10px 18px;
      background: #28a745;
      border: none;
      border-radius: 6px;
      color: #fff;
      font-size: 14px;
      font-weight: bold;
      cursor: pointer;
      transition: 0.3s;
      margin-bottom: 15px;
    }

    .add-btn:hover {
      background: #218838;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 15px;
    }

    table th, table td {
      padding: 12px;
      border: 1px solid #ddd;
      text-align: center;
    }

    table th {
      background: #4facfe;
      color: white;
    }

    table tr:nth-child(even) {
      background: #f9f9f9;
    }

    .action-btn {
      padding: 6px 12px;
      border: none;
      border-radius: 4px;
      color: #fff;
      font-size: 12px;
      cursor: pointer;
      margin: 0 2px;
    }

    .edit-btn {
      background: #ffc107;
    }

    .edit-btn:hover {
      background: #e0a800;
    }

    .delete-btn {
      background: #dc3545;
    }

    .delete-btn:hover {
      background: #c82333;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <div>
      <h1>Admin Dashboard</h1>
      <nav>
        <a href="admin_dashboard.php" class="active">Profile</a>
        <button class="about-toggle" onclick="toggleAbout()">About</button>
        <div class="about-content" id="aboutContent">
          <p><strong>Student Information System</strong></p>
          <p>Admin Panel for managing students.</p>
          <p>BSIT - 2nd Year Database Project</p>
        </div>
        <button class="logout-toggle" onclick="toggleLogout()">Logout</button>
        <div class="logout-content" id="logoutContent">
          <form action="logout.php" method="post">
            <button type="submit" class="logout-btn">Confirm Logout</button>
          </form>
        </div>
      </nav>
    </div>
  </div>

  <div class="main-content">
    <div class="container">
      <p>Welcome, <strong>Admin!</strong></p>
      <h3>Student List</h3>
      <a href="add_student.php"><button class="add-btn">Add New Student</button></a>

      <table>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Course</th>
          <th>Year</th>
          <th>Section</th>
          <th>Academic Year</th>
          <th>Actions</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $row['student_id'] ?></td>
            <td><?= $row['first_name'] . " " . $row['last_name'] ?></td>
            <td><?= $row['course'] ?></td>
            <td><?= $row['year_level'] ?></td>
            <td><?= $row['section_name'] ?></td>
            <td><?= $row['ay_name'] ?></td>
            <td>
              <a href="edit_student.php?id=<?= $row['student_id'] ?>"><button class="action-btn edit-btn">Edit</button></a>
              <form action="" method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this student?');">
                <input type="hidden" name="student_id" value="<?= $row['student_id'] ?>">
                <button type="submit" name="delete_student" class="action-btn delete-btn">Delete</button>
              </form>
            </td>
          </tr>
        <?php endwhile; ?>
      </table>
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
