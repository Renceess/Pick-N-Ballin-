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

sqlsrv_query($connect, "IF COL_LENGTH('OPEN_PLAYS', 'venue_photo') IS NULL ALTER TABLE OPEN_PLAYS ADD venue_photo VARCHAR(255)");

$player_id = "";
if (isset($_GET['player_id'])) {
    $player_id = $_GET['player_id'];
}

$resPickABall = sqlsrv_query($connect, "SELECT TOP 1 venue_id FROM VENUES WHERE venue_name = 'Pick A Ball'");
$rowVenue = ($resPickABall) ? sqlsrv_fetch_array($resPickABall) : null;
$fixed_venue_id = ($rowVenue) ? $rowVenue['venue_id'] : 1;

$builtInPlays = array(
    array(
        "venue_name" => "Play and Pickle",
        "play_title" => "Sunrise Open Play",
        "details" => "All Levels",
        "play_date" => "2026-10-26",
        "play_time" => "5:00 AM - 9:00 AM",
        "price" => "P200.00",
        "venue_photo" => "uploads/sunriseopen.jpg"
    ),
    array(
        "venue_name" => "Dink and Smash",
        "play_title" => "Morning Open Play",
        "details" => "All Levels",
        "play_date" => "2026-10-27",
        "play_time" => "6:00 AM - 10:00 AM",
        "price" => "P200.00",
        "venue_photo" => "uploads/morningopen.jpg"
    ),
    array(
        "venue_name" => "Pick A Ball",
        "play_title" => "Early Morning Stack",
        "details" => "All Levels",
        "play_date" => "2026-10-28",
        "play_time" => "7:00 AM - 12:00 PM",
        "price" => "P250.00",
        "venue_photo" => "uploads/earlystack.jpg"
    ),
    array(
        "venue_name" => "Pick A Ball",
        "play_title" => "Afternoon Rally",
        "details" => "All Levels",
        "play_date" => "2026-10-29",
        "play_time" => "2:00 PM - 5:00 PM",
        "price" => "P220.00",
        "venue_photo" => "uploads/afternoon.jpg"
    ),
    array(
        "venue_name" => "ALAB Court",
        "play_title" => "Sunset Social Play",
        "details" => "All Levels",
        "play_date" => "2026-10-30",
        "play_time" => "5:00 PM - 9:00 PM",
        "price" => "P250.00",
        "venue_photo" => "uploads/sunrisesocial.jpg"
    ),
    array(
        "venue_name" => "Dink and Smash",
        "play_title" => "Night King of Court",
        "details" => "Intermediate",
        "play_date" => "2026-10-31",
        "play_time" => "6:00 PM - 10:00 PM",
        "price" => "P280.00",
        "venue_photo" => "uploads/nightking.jpg"
    )
);

foreach ($builtInPlays as $bp) {
    $resCheckPlay = sqlsrv_query($connect, "SELECT TOP 1 play_id FROM OPEN_PLAYS WHERE play_title = ? AND play_date = ?", array($bp['play_title'], $bp['play_date']));
    $existingPlay = ($resCheckPlay) ? sqlsrv_fetch_array($resCheckPlay) : null;

    if (!$existingPlay) {
        $sqlInsertPlay = "INSERT INTO OPEN_PLAYS (venue_id, venue_name, play_title, details, play_date, play_time, price, venue_photo) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $paramsPlay = array($fixed_venue_id, $bp['venue_name'], $bp['play_title'], $bp['details'], $bp['play_date'], $bp['play_time'], $bp['price'], $bp['venue_photo']);
        sqlsrv_query($connect, $sqlInsertPlay, $paramsPlay);
    } else {
        sqlsrv_query($connect, "UPDATE OPEN_PLAYS SET venue_photo = ? WHERE play_title = ? AND (venue_photo IS NULL OR venue_photo = '')", array($bp['venue_photo'], $bp['play_title']));
    }
}

$alert_msg = "";

if (isset($_POST['join_game'])) {
    $pid = $_POST['player_id'];
    $play_id = $_POST['play_id'];

    if ($pid == "") {
        header("Location: login.php");
        exit();
    } else {
        $sqlJoin = "INSERT INTO PLAY_REGISTRATIONS (player_id, play_id, status) VALUES (?, ?, 'Upcoming')";
        $resJoin = sqlsrv_query($connect, $sqlJoin, array($pid, $play_id));

        if ($resJoin == false) {
            $resMaxReg = sqlsrv_query($connect, "SELECT MAX(reg_id) AS MAXID FROM PLAY_REGISTRATIONS");
            $rowMaxReg = ($resMaxReg) ? sqlsrv_fetch_array($resMaxReg) : null;
            $next_reg = ($rowMaxReg && $rowMaxReg['MAXID'] != "") ? $rowMaxReg['MAXID'] + 1 : 1;

            $sqlJoin2 = "INSERT INTO PLAY_REGISTRATIONS (reg_id, player_id, play_id, status) VALUES (?, ?, ?, 'Upcoming')";
            sqlsrv_query($connect, $sqlJoin2, array($next_reg, $pid, $play_id));
        }
        $player_id = $pid;
        $alert_msg = "Successfully joined Open Play!";
    }
}

$queryParam = "";
if ($player_id != "") {
    $queryParam = "?player_id=" . $player_id;
}

$joinedIds = array();
if ($player_id != "") {
    $resJoined = sqlsrv_query($connect, "SELECT play_id FROM PLAY_REGISTRATIONS WHERE player_id = ?", array($player_id));
    while ($resJoined && $rowJoined = sqlsrv_fetch_array($resJoined)) {
        $joinedIds[] = $rowJoined['play_id'];
    }
}

$sqlPlays = "SELECT o.play_id, o.venue_id, o.venue_name AS play_venue_name, o.play_title, o.details, o.play_date, o.play_time, o.price, o.venue_photo,
                    v.venue_name AS live_venue_name, v.venue_photo AS registered_venue_photo 
             FROM OPEN_PLAYS o 
             LEFT JOIN VENUES v ON o.venue_id = v.venue_id 
             ORDER BY o.play_id DESC";
$resPlays = sqlsrv_query($connect, $sqlPlays);
$allPlays = array();
while ($resPlays && $rowPlay = sqlsrv_fetch_array($resPlays)) {
    $allPlays[] = $rowPlay;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open Play | Play Together</title>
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

        <div class="collapse navbar-collapse">
            <ul class="navbar-nav mx-auto gap-lg-4 my-2 my-lg-0 small">
                <li class="nav-item"><a href="index.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Home</a></li>
                <li class="nav-item"><a href="open_play.php<?php echo $queryParam; ?>" class="nav-link active fw-semibold pb-1" style="border-bottom: 2px solid #D97848;">Open Play</a></li>
                <li class="nav-item"><a href="court_rental.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Court Rental</a></li>
                <li class="nav-item"><a href="rankings.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Rankings</a></li>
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
        <?php if ($alert_msg != "") { ?>
            <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo $alert_msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php } ?>

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-2 mb-4">
            <div>
                <div class="small fw-bold text-uppercase mb-1" style="color: #D97848;">DROP-IN SESSIONS</div>
                <h2 class="fw-bold fs-3 mb-0">Open Plays</h2>
            </div>
            <span class="small text-muted"><?php echo count($allPlays); ?> sessions available</span>
        </div>

        <div class="row g-4">
            <?php foreach ($allPlays as $row) {
                $isJoined = in_array($row['play_id'], $joinedIds);
                $priceDisplay = preg_replace('/^P/', '&#8369;', $row['price']);

                $displayVenueName = (isset($row['live_venue_name']) && trim($row['live_venue_name']) != "" && $row['live_venue_name'] != "Pick A Ball")
                    ? $row['live_venue_name']
                    : $row['play_venue_name'];

                $cardPhoto = "";
                if (isset($row['venue_photo']) && trim($row['venue_photo']) != "" && file_exists($row['venue_photo'])) {
                    $cardPhoto = $row['venue_photo'];
                } else if (isset($row['registered_venue_photo']) && trim($row['registered_venue_photo']) != "" && basename($row['registered_venue_photo']) != "picklerental.jpg" && file_exists($row['registered_venue_photo'])) {
                    $cardPhoto = $row['registered_venue_photo'];
                }
            ?>
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden bg-white">
                    <?php if ($cardPhoto != "") { ?>
                        <img src="<?php echo $cardPhoto; ?>" alt="<?php echo $row['play_title']; ?>" class="w-100 border-bottom" style="height: 200px; object-fit: cover;">
                    <?php } else { ?>
                        <div class="w-100 border-bottom" style="height: 200px; background-color: #E8E2D7;"></div>
                    <?php } ?>
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted"><?php echo $displayVenueName; ?> &middot; <?php echo $row['details']; ?></span>
                            <span class="fw-bold small" style="color: #D97848;"><?php echo $priceDisplay; ?></span>
                        </div>
                        <h5 class="fw-bold mb-3"><?php echo $row['play_title']; ?></h5>
                        <div class="small text-muted mb-1">
                            <i class="bi bi-clock me-2"></i><?php echo $row['play_time']; ?>
                        </div>
                        <div class="small text-muted mb-4">
                            <i class="bi bi-calendar3 me-2"></i><?php echo $row['play_date']; ?>
                        </div>

                        <?php if ($isJoined) { ?>
                            <button type="button" class="btn btn-light border text-muted fw-semibold w-100 py-2 rounded-3 mt-auto" disabled>
                                <i class="bi bi-check2 me-1"></i>Joined
                            </button>
                        <?php } else { ?>
                            <form method="POST" action="open_play.php<?php echo $queryParam; ?>" class="mt-auto">
                                <input type="hidden" name="player_id" value="<?php echo $player_id; ?>">
                                <input type="hidden" name="play_id" value="<?php echo $row['play_id']; ?>">
                                <button type="submit" name="join_game" class="btn text-white fw-semibold w-100 py-2 rounded-3" style="background-color: #D97848;">Join Game</button>
                            </form>
                        <?php } ?>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
</main>

<footer class="text-white py-5 mt-auto" style="background-color: #231F1E;">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-4 border-bottom border-secondary border-opacity-25">
            <div>
                <div class="fw-bold fs-5">Pick N'<span style="color: #D97848;">Ballin'</span></div>
                <div class="small text-white-50">Sports Hub and Community &middot; Dasmariñas, Cavite</div>
            </div>
            <div class="d-flex flex-wrap gap-3 gap-md-4 small">
                <a href="index.php<?php echo $queryParam; ?>" class="text-white-50 text-decoration-none">Home</a>
                <a href="open_play.php<?php echo $queryParam; ?>" class="text-white-50 text-decoration-none">Open Play</a>
                <a href="court_rental.php<?php echo $queryParam; ?>" class="text-white-50 text-decoration-none">Court Rental</a>
                <a href="register_player.php" class="text-white-50 text-decoration-none">Player Registration</a>
                <a href="venue_register.php<?php echo $queryParam; ?>" class="text-white-50 text-decoration-none">Partner Your Venue</a>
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
