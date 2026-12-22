<?php
session_start();
include '../config/config.php';

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $query = $conn->query("SELECT * FROM users WHERE username='$username' AND password='$password'");

    if ($query->num_rows > 0) {
        $data = $query->fetch_assoc();

        $_SESSION['user_id'] = $data['id'];
        $_SESSION['role'] = $data['role'];
        $_SESSION['username'] = $data['username'];

        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }

}
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login SIM MSS</title>

    <link rel="stylesheet" href="../assets/css/login.css">

</head>

<body>

    <div class="container">
        <div class="login-card">

            <div class="logo">
                <img src="../assets/img/login/login-logo.png" alt="Logo SIMSS">
            </div>
            <div class="title">SIMSS</div>
            <div class="subtitle">Sistem Informasi Chapter</div>

            <?php if (isset($error)) { ?>
                <div class="error"><?php echo $error; ?></div>
            <?php } ?>

            <form method="POST">

                <div class="form-group">
                    <label>User Name</label>
                    <input type="text" name="username" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <button type="submit" name="login" class="btn-login">
                    Log In
                </button>

            </form>

        </div>
    </div>

</body>

</html>