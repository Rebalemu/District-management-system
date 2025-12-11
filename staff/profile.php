<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['staff_id'])) {
    header('Location: login.php');
    exit();
}

// Get user data
try {
    $stmt = $conn->prepare("SELECT name, email, profile_picture, department FROM staff WHERE id = ?");
    $stmt->execute([$_SESSION['staff_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Error fetching profile data";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $success = false;
    $error = null;

    try {
        // Handle profile picture upload
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['profile_picture']['name'];
            $filetype = pathinfo($filename, PATHINFO_EXTENSION);
            
            if (in_array(strtolower($filetype), $allowed)) {
                $newname = "profile_" . $_SESSION['staff_id'] . "_" . time() . "." . $filetype;
                $uploadPath = "../uploads/profiles/" . $newname;
                
                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $uploadPath)) {
                    $stmt = $conn->prepare("UPDATE staff SET name = ?, email = ?, profile_picture = ? WHERE id = ?");
                    $success = $stmt->execute([$name, $email, $newname, $_SESSION['staff_id']]);
                }
            }
        } else {
            // Update without profile picture
            $stmt = $conn->prepare("UPDATE staff SET name = ?, email = ? WHERE id = ?");
            $success = $stmt->execute([$name, $email, $_SESSION['staff_id']]);
        }

        if ($success) {
            $message = "Profile updated successfully!";
            // Refresh user data
            $stmt = $conn->prepare("SELECT name, email, profile_picture, department FROM staff WHERE id = ?");
            $stmt->execute([$_SESSION['staff_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } catch(PDOException $e) {
        $error = "Error updating profile";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Management</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 15px;
        }
        .profile-picture-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background-color: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: #666;
            margin: 0 auto 15px;
        }
        .department-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 14px;
            margin-top: 10px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"],
        input[type="email"] {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        input[type="file"] {
            margin-top: 5px;
        }
        button {
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background-color: #45a049;
        }
        .alert {
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .alert-success {
            background-color: #dff0d8;
            color: #3c763d;
            border: 1px solid #d6e9c6;
        }
        .alert-error {
            background-color: #f2dede;
            color: #a94442;
            border: 1px solid #ebccd1;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="profile-header">
            <h1>Profile Management</h1>
            <?php if ($user['profile_picture']): ?>
                <img src="../uploads/profiles/<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile Picture" class="profile-picture">
            <?php else: ?>
                <div class="profile-picture-placeholder">
                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                </div>
            <?php endif; ?>
            
            <div class="department-badge" style="background-color: <?php
                switch($user['department']) {
                    case 'Birth Certification':
                        echo '#E8E0FF; color: #6941C6;';
                        break;
                    case 'ID Service':
                        echo '#E0EAFF; color: #3538CD;';
                        break;
                    case 'Residence Registration':
                        echo '#E0FFE6; color: #027A48;';
                        break;
                    case 'Land Management':
                        echo '#FFE9E0; color: #C4320A;';
                        break;
                    default:
                        echo '#E0E0E0; color: #666666;';
                }
            ?>">
                <?php echo htmlspecialchars($user['department']); ?>
            </div>
        </div>

        <?php if (isset($message)): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>

            <div class="form-group">
                <label for="profile_picture">Profile Picture:</label>
                <input type="file" id="profile_picture" name="profile_picture" accept="image/*">
                <small>Allowed formats: JPG, JPEG, PNG, GIF</small>
            </div>

            <button type="submit">Update Profile</button>
        </form>
    </div>
</body>
</html> 