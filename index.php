<?php
require 'db.php';

// show errors while debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

function computeAgeFromDate(?string $birthday): ?int {
    if (empty($birthday)) return null;
    $dob = DateTime::createFromFormat('Y-m-d', $birthday);
    if (!$dob) return null;
    $now = new DateTime('now');
    return $dob->diff($now)->y;
}

$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $birthday = trim($_POST['birthday'] ?? '');
    $agePosted = trim($_POST['age'] ?? '');

    // Validation
    if ($name === '' || $email === '' || $birthday === '') {
        $errors[] = "Name, email and birthday are required.";
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    $dobObj = DateTime::createFromFormat('Y-m-d', $birthday);
    if (!$dobObj || $dobObj->format('Y-m-d') !== $birthday) {
        $errors[] = "Invalid birthday format (YYYY-MM-DD).";
    } else {
        $now = new DateTime('now');
        if ($dobObj > $now) $errors[] = "Birthday cannot be in the future.";
    }

    // compute server age (authoritative)
    $serverAge = computeAgeFromDate($birthday);
    if ($serverAge === null) {
        $errors[] = "Unable to compute age from birthday.";
    }

    // unique email check
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = "Email already exists.";
        }
    }

    // insert
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, birthday, age, email) VALUES (:name, :birthday, :age, :email)");
            $stmt->execute([
                ':name' => $name,
                ':birthday' => $birthday,
                ':age' => $serverAge,
                ':email' => $email
            ]);
            header("Location: index.php?added=1");
            exit;
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

// show success after redirect
if (isset($_GET['added']) && $_GET['added'] == '1') {
    $success = "User added successfully!";
}

// fetch users safely
try {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
    $errors[] = "DB fetch error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Student Directory</title>
<style>
  body { font-family: Arial, sans-serif; margin: 20px; }
  table { width: 100%; border-collapse: collapse; margin-top: 16px; }
  th, td { border: 1px solid #ddd; padding: 8px; text-align: center; }
  th { background: #f7f7f7; }
  .error{ color: #b00020; }
  .success{ color: #006400; }
  .form-row{ margin-bottom: 10px; }
</style>
</head>
<body>
  <h2>Student Directory</h2>

  <?php if ($errors): ?>
    <div class="error"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
  <?php endif; ?>
  <?php if ($success): ?>
    <div class="success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <h3>Add User</h3>
  <form method="POST" id="addForm">
    <div class="form-row">
      <label>Name</label><br>
      <input type="text" name="name" required>
    </div>

    <div class="form-row">
      <label>Email</label><br>
      <input type="email" name="email" required>
    </div>

    <div class="form-row">
      <label>Birthday</label><br>
      <input type="date" name="birthday" id="birthday" required>
    </div>

    <div class="form-row">
      <label>Age</label><br>
      <!-- readonly still posts value; required ok -->
      <input type="number" name="age" id="age" readonly required>
    </div>

    <button type="submit" name="add_user">Add User</button>
  </form>

  <h3>User List</h3>
  <table>
    <thead>
      <tr><th>Name</th><th>Email</th><th>Birthday</th><th>Age</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php if (!empty($users)): ?>
        <?php foreach ($users as $u): ?>
          <?php
            // use null coalescing to avoid undefined key warnings
            $nameOut = htmlspecialchars((string)($u['name'] ?? ''));
            $emailOut = htmlspecialchars((string)($u['email'] ?? ''));
            $birthdayOut = htmlspecialchars((string)($u['birthday'] ?? ''));
            $ageOut = htmlspecialchars((string)($u['age'] ?? ''));
          ?>
          <tr>
            <td><?= $nameOut ?></td>
            <td><?= $emailOut ?></td>
            <td><?= $birthdayOut ?></td>
            <td><?= $ageOut ?></td>
            <td>
              <form action="edit.php" method="GET" style="display:inline-block;">
                <input type="hidden" name="id" value="<?= htmlspecialchars($u['id'] ?? '') ?>">
                <button type="submit">Edit</button>
              </form>
              <form action="delete.php" method="POST" style="display:inline-block;" onsubmit="return confirm('Delete this user?');">
                <input type="hidden" name="id" value="<?= htmlspecialchars($u['id'] ?? '') ?>">
                <button type="submit" name="delete_user">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="5">No users found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

<script>
function computeAgeFromYMD(ymd) {
    if (!ymd) return '';
    const parts = ymd.split('-');
    if (parts.length !== 3) return '';
    const y = parseInt(parts[0], 10);
    const m = parseInt(parts[1], 10) - 1;
    const d = parseInt(parts[2], 10);
    const dob = new Date(y, m, d);
    if (isNaN(dob)) return '';
    const today = new Date();
    let age = today.getFullYear() - dob.getFullYear();
    const mm = today.getMonth() - dob.getMonth();
    if (mm < 0 || (mm === 0 && today.getDate() < dob.getDate())) age--;
    return age >= 0 ? age : '';
}
function updateAgeField() {
    const birthday = document.getElementById('birthday').value;
    const ageInput = document.getElementById('age');
    const age = computeAgeFromYMD(birthday);
    ageInput.value = age === '' ? '' : age;
}
document.getElementById('birthday').addEventListener('change', updateAgeField);
document.getElementById('birthday').addEventListener('input', updateAgeField);
window.addEventListener('load', updateAgeField);
</script>
</body>
</html>