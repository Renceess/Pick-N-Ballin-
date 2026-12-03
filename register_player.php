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

if (isset($_POST['register_player'])) {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $pwd = $_POST['pwd'];

    $sql = "INSERT INTO PLAYERS (full_name, email, pwd, rankings) VALUES ('$full_name', '$email', '$pwd', 'Unranked')";
    $result = sqlsrv_query($connect, $sql);

    if ($result == false) {
        die(print_r(sqlsrv_errors(), true));
    } else {
        $sql2 = "SELECT MAX(player_id) AS PLAYERID FROM PLAYERS";
        $result2 = sqlsrv_query($connect, $sql2);
        $row = sqlsrv_fetch_array($result2);
        $new_id = $row['PLAYERID'];
        header("Location: player_dashboard.php?player_id=$new_id");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Player Registration | Play Together</title>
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
        <a href="login.php" class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-3" style="background-color: #D97848;">Sign In</a>
    </div>
</nav>

<main class="py-5 flex-grow-1 d-flex align-items-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-body p-4 p-md-5">
                        <div class="small fw-bold text-uppercase mb-1" style="color: #D97848;">PLAYER ACCOUNT</div>
                        <h3 class="fw-bold mb-1">Register as Player</h3>
                        <p class="small text-muted mb-4">Join open play sessions and reserve pickleball courts.</p>

                        <form action="register_player.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Full Name</label>
                                <input type="text" name="full_name" class="form-control border" style="background-color: #F9F6F1;" placeholder="John M. Reyes" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Email</label>
                                <input type="email" name="email" class="form-control border" style="background-color: #F9F6F1;" placeholder="you@example.com" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-semibold mb-1">Password</label>
                                <input type="password" name="pwd" class="form-control border" style="background-color: #F9F6F1;" placeholder="Create password" required>
                            </div>
                            <button type="submit" name="register_player" class="btn text-white fw-semibold w-100 py-2 rounded-3" style="background-color: #D97848;">Create Player Account</button>
                        </form>

                        <div class="text-center mt-4 pt-3 border-top small text-muted">
                            Already registered? <a href="login.php" class="fw-semibold text-decoration-none" style="color: #D97848;">Sign In</a>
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
