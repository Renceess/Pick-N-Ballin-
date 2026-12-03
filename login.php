<?php
$serverName = "Rence\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
];
$connect = sqlsrv_connect($serverName, $connectionOptions);
if ($connect == false) {
    die(print_r(sqlsrv_errors(), true));
}

$error_msg = "";

if (isset($_POST['login_btn'])) {
    $email = trim($_POST['email']);
    $pwd = $_POST['pwd'];

    $sqlP = "SELECT * FROM PLAYERS WHERE email = ? AND pwd = ?";
    $resP = sqlsrv_query($connect, $sqlP, array($email, $pwd));
    $player = ($resP) ? sqlsrv_fetch_array($resP) : null;

    if ($player) {
        $pid = $player['player_id'];
        header("Location: player_dashboard.php?player_id=$pid");
        exit();
    } else {
        $error_msg = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | Play Together</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="d-flex flex-column min-vh-100" style="background-color: #FAF7F2; color: #231F1E;">

<nav class="navbar navbar-expand-lg navbar-dark sticky-top py-3" style="background-color: #231F1E;">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold fs-5" href="index.php">
            <span class="d-inline-flex align-items-center justify-content-center rounded-2 px-2 py-1" style="background-color: #D97848;">
                <i class="bi bi-trophy-fill text-white small"></i>
            </span>
            <span>Pick N'<span style="color: #D97848;">Ballin'</span></span>
        </a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav mx-auto gap-4 small">
                <li class="nav-item"><a href="index.php" class="nav-link text-white-50">Home</a></li>
                <li class="nav-item"><a href="open_play.php" class="nav-link text-white-50">Open Play</a></li>
                <li class="nav-item"><a href="court_rental.php" class="nav-link text-white-50">Court Rental</a></li>
                <li class="nav-item"><a href="rankings.php" class="nav-link text-white-50">Rankings</a></li>
            </ul>
        </div>
        <a href="register_player.php" class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-3" style="background-color: #D97848;">Register</a>
    </div>
</nav>

<main class="py-5 flex-grow-1 d-flex align-items-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-body p-4 p-md-5">
                        <div class="small fw-bold text-uppercase mb-1" style="color: #D97848;">WELCOME BACK</div>
                        <h3 class="fw-bold mb-1">Sign In</h3>
                        <p class="small text-muted mb-4">Access your player profile, open plays, and court bookings.</p>

                        <?php if ($error_msg != "") { ?>
                            <div class="alert alert-danger rounded-3 border-0 small py-2 mb-3">
                                <i class="bi bi-exclamation-circle me-1"></i><?php echo $error_msg; ?>
                            </div>
                        <?php } ?>

                        <form action="login.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Email</label>
                                <input type="email" name="email" class="form-control border" style="background-color: #F9F6F1;" placeholder="you@example.com" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-semibold mb-1">Password</label>
                                <input type="password" name="pwd" class="form-control border" style="background-color: #F9F6F1;" placeholder="Enter password" required>
                            </div>
                            <button type="submit" name="login_btn" class="btn text-white fw-semibold w-100 py-2 rounded-3" style="background-color: #D97848;">Sign In</button>
                        </form>

                        <div class="pt-4 mt-4 border-top text-center small">
                            <span class="text-muted">Don't have an account?</span>
                            <a href="register_player.php" class="text-decoration-none fw-semibold ms-1" style="color: #D97848;">Create Player Account</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<footer class="text-white py-4 mt-auto" style="background-color: #231F1E;">
    <div class="container">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small text-white-50">
            <span>Pick N' Ballin' Community Club</span>
            <span>DLSUD Pickle Ball Team</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
