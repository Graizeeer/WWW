<?php
require 'db.php';

function computeAgeFromDate(?string $birthday): ?int {
    if (empty($birthday)) return null;
    $dob = DateTime::createFromFormat('Y-m-d', $birthday);
    if (!$dob) return null;
    $now = new DateTime('now');
    return $dob->diff($now)->y;
}

$id = $_GET['id'] ?? null;

if (!$id) {
    die("No user selected.");
}

$errors = [];
$success = "";

// Fetch user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    die("User not found.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $birthday = trim($_POST['birthday'] ?? '');

    if ($name === '' || $email === '' || $birthday === '') {
        $errors[] = "All fields are required.";
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    $dob = DateTime::createFromFormat('Y-m-d', $birthday);
    if (!$dob || $dob->format('Y-m-d') !== $birthday) {
        $errors[] = "Invalid birthday format.";
    }

    $serverAge = computeAgeFromDate($birthday);

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE users 
                                   SET name = :name, email = :email, birthday = :birthday, age = :age 
                                   WHERE id = :id");
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':birthday' => $birthday,
                ':age' => $serverAge,
                ':id' => $id
            ]);

            header("Location: index.php?updated=1");
            exit;
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Edit User</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .error { color: #b00020; }
        .success { color: #006400; }
    </style>
</head>
<body>
    <h2>Edit User</h2>

    <?php if ($errors): ?>
        <div class="error"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div>
            <label>Name</label><br>
            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
        </div>
        <div>
            <label>Email</label><br>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
        </div>
        <div>
            <label>Birthday</label><br>
            <input type="date" name="birthday" id="birthday" value="<?= htmlspecialchars($user['birthday']) ?>" required>
        </div>
        <div>
            <label>Age</label><br>
            <input type="number" name="age" id="age" value="<?= htmlspecialchars($user['age']) ?>" readonly>
        </div>
        <br>
        <button type="submit" name="update_user">Update</button>
        <a href="index.php">Cancel</a>
    </form>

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