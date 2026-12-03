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

$player_id = "";
if (isset($_GET['player_id'])) {
    $player_id = $_GET['player_id'];
}

$queryParam = "";
if ($player_id != "") {
    $queryParam = "?player_id=" . $player_id;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rankings | Play Together</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="d-flex flex-column min-vh-100" style="background-color: #FAF7F2; color: #231F1E;">

<nav class="navbar navbar-expand-lg navbar-dark sticky-top py-3" style="background-color: #231F1E;">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold fs-5" href="index.php<?php echo $queryParam; ?>">
            <span class="d-inline-flex align-items-center justify-content-center rounded-2 px-2 py-1" style="background-color: #D97848;">
                <i class="bi bi-trophy-fill text-white small"></i>
            </span>
            <span>Pick N'<span style="color: #D97848;">Ballin'</span></span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#topNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="topNav">
            <ul class="navbar-nav mx-auto gap-lg-4 my-2 my-lg-0 small">
                <li class="nav-item">
                    <a href="index.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Home</a>
                </li>
                <li class="nav-item">
                    <a href="open_play.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Open Play</a>
                </li>
                <li class="nav-item">
                    <a href="court_rental.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Court Rental</a>
                </li>
                <li class="nav-item">
                    <a href="rankings.php<?php echo $queryParam; ?>" class="nav-link active fw-semibold pb-1" style="border-bottom: 2px solid #D97848;">Rankings</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if ($player_id != "") { ?>
                    <a href="player_dashboard.php?player_id=<?php echo $player_id; ?>" class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-3" style="background-color: #D97848;">My Profile</a>
                    <a href="index.php" class="nav-link text-white-50 small px-2">Sign Out</a>
                <?php } else { ?>
                    <a href="login.php" class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-3" style="background-color: #D97848;">Sign In</a>
                <?php } ?>
            </div>
        </div>
    </div>
</nav>

<main class="py-5 flex-grow-1">
    <div class="container">
        <div class="mb-4">
            <div class="small fw-bold text-uppercase mb-1" style="color: #D97848;">COMMUNITY STANDINGS</div>
            <h2 class="fw-bold fs-3 mb-0">Player Rankings</h2>
        </div>

        <div class="card border-0 shadow-sm rounded-4 bg-white">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr class="small text-uppercase text-muted">
                                <th>Player ID</th>
                                <th>Full Name</th>
                                <th>Rankings</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sqlRank = "SELECT * FROM PLAYERS";
                            $resRank = sqlsrv_query($connect, $sqlRank);
                            while ($rk = sqlsrv_fetch_array($resRank)) {
                            ?>
                            <tr>
                                <td class="fw-bold">#<?php echo $rk['player_id']; ?></td>
                                <td class="fw-semibold"><?php echo $rk['full_name']; ?></td>
                                <td><span class="badge rounded-2 px-3 py-2" style="background-color: #F3EFE2; color: #231F1E;"><?php echo $rk['rankings']; ?></span></td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<footer class="text-white py-5 mt-auto" style="background-color: #231F1E;">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-4 border-bottom border-secondary border-opacity-25">
            <div>
                <div class="fw-bold fs-5">Play<span style="color: #D97848;">Together</span></div>
                <div class="small text-white-50">Sports Hub and Community &middot; Dasmariñas, Cavite</div>
            </div>
            <div class="d-flex flex-wrap gap-3 gap-md-4 small">
                <a href="index.php<?php echo $queryParam; ?>" class="text-white-50 text-decoration-none">Home</a>
                <a href="open_play.php<?php echo $queryParam; ?>" class="text-white-50 text-decoration-none">Open Play</a>
                <a href="court_rental.php<?php echo $queryParam; ?>" class="text-white-50 text-decoration-none">Court Rental</a>
                <a href="register_player.php" class="text-white-50 text-decoration-none">Player Registration</a>
                <a href="venue_register.php" class="text-white-50 text-decoration-none">Partner Your Venue</a>
            </div>
        </div>
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center pt-3 small text-white-50">
            <span>Pick N' Ballin' Community Club</span>
            <span>DLSUD Pickle Ball Team</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
