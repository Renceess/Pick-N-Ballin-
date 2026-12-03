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

$selected_date = "2026-10-26";
if (isset($_GET['rental_date'])) {
    $selected_date = $_GET['rental_date'];
}

$resPickABall = sqlsrv_query($connect, "SELECT TOP 1 * FROM VENUES WHERE venue_name = 'Pick A Ball'");
$currentVenue = ($resPickABall) ? sqlsrv_fetch_array($resPickABall) : null;

if (!$currentVenue) {
    $sqlInsertFixed = "INSERT INTO VENUES (venue_name, location, email, pwd, venue_photo) 
                       VALUES ('Pick A Ball', 'Open Canal, Imus, Cavite', 'pickaball@example.com', '1234', 'uploads/picklerental.jpg')";
    $resInsertV = sqlsrv_query($connect, $sqlInsertFixed);

    if ($resInsertV == false) {
        $resMaxV = sqlsrv_query($connect, "SELECT MAX(venue_id) AS MAXID FROM VENUES");
        $rowMaxV = ($resMaxV) ? sqlsrv_fetch_array($resMaxV) : null;
        $next_vid = ($rowMaxV && $rowMaxV['MAXID'] != "") ? $rowMaxV['MAXID'] + 1 : 1;

        $sqlInsertFixed2 = "INSERT INTO VENUES (venue_id, venue_name, location, email, pwd, venue_photo) 
                            VALUES ('$next_vid', 'Pick A Ball', 'Open Canal, Imus, Cavite', 'pickaball@example.com', '1234', 'uploads/picklerental.jpg')";
        sqlsrv_query($connect, $sqlInsertFixed2);
    }

    $resPickABall = sqlsrv_query($connect, "SELECT TOP 1 * FROM VENUES WHERE venue_name = 'Pick A Ball'");
    $currentVenue = ($resPickABall) ? sqlsrv_fetch_array($resPickABall) : null;
}

$fixed_venue_id = ($currentVenue) ? $currentVenue['venue_id'] : "1";
$venueTitle = ($currentVenue) ? $currentVenue['venue_name'] : "Pick A Ball";
$venueLocation = "Open Canal, Imus, Cavite · Covered Timber Arena · Tournament Acrylic";

$venuePhoto = "uploads/picklerental.jpg";
if ($currentVenue && isset($currentVenue['venue_photo']) && trim($currentVenue['venue_photo']) != "" && file_exists($currentVenue['venue_photo'])) {
    $venuePhoto = $currentVenue['venue_photo'];
}

$alert_msg = "";

if (isset($_POST['book_court'])) {
    $pid = $_POST['player_id'];
    $rdate = $_POST['rental_date'];
    $tslot = $_POST['time_slot'];

    if ($pid == "") {
        header("Location: login.php");
        exit();
    } else {
        $sqlBook = "INSERT INTO COURT_RENTALS (venue_id, player_id, rental_date, time_slot, status) VALUES ('$fixed_venue_id', '$pid', '$rdate', '$tslot', 'BOOKED')";
        $resBook = sqlsrv_query($connect, $sqlBook);
        if ($resBook == false) {
            $resMaxR = sqlsrv_query($connect, "SELECT MAX(rental_id) AS MAXID FROM COURT_RENTALS");
            $rowMaxR = ($resMaxR) ? sqlsrv_fetch_array($resMaxR) : null;
            $next_rid = ($rowMaxR && $rowMaxR['MAXID'] != "") ? $rowMaxR['MAXID'] + 1 : 1;

            $sqlBook2 = "INSERT INTO COURT_RENTALS (rental_id, venue_id, player_id, rental_date, time_slot, status) VALUES ('$next_rid', '$fixed_venue_id', '$pid', '$rdate', '$tslot', 'BOOKED')";
            $resBook = sqlsrv_query($connect, $sqlBook2);
            if ($resBook == false) {
                die(print_r(sqlsrv_errors(), true));
            }
        }
        $player_id = $pid;
        $selected_date = $rdate;
        $alert_msg = "Court slot reserved at Pick A Ball!";
    }
}

$queryParam = "";
if ($player_id != "") {
    $queryParam = "?player_id=" . $player_id;
}

$displayDay = date("d", strtotime($selected_date));
$displayMonth = strtoupper(date("M", strtotime($selected_date)));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Court Rental | Play Together</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="d-flex flex-column min-vh-100" style="background-color: #F3EFE2; color: #231F1E;">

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
                    <a href="court_rental.php<?php echo $queryParam; ?>" class="nav-link active fw-semibold pb-1" style="border-bottom: 2px solid #D97848;">Court Rental</a>
                </li>
                <li class="nav-item">
                    <a href="rankings.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Rankings</a>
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
        <?php if ($alert_msg != "") { ?>
            <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo $alert_msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php } ?>

        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
            <div>
                <div class="small fw-bold text-uppercase mb-1" style="color: #D97848;">PRIVATE COURT BOOKING</div>
                <h2 class="fw-bold fs-3 mb-0">Court Rental</h2>
            </div>

            <form method="GET" action="court_rental.php" class="bg-white border rounded-4 p-2 px-3 d-flex flex-wrap align-items-center gap-3 shadow-sm">
                <input type="hidden" name="player_id" value="<?php echo $player_id; ?>">

                <div class="rounded-3 px-3 py-1 text-center" style="background-color: #F7F3EB;">
                    <div class="small fw-bold text-uppercase" style="color: #D97848; font-size: 0.7rem;"><?php echo $displayMonth; ?></div>
                    <div class="fs-4 fw-bold lh-1"><?php echo $displayDay; ?></div>
                </div>

                <div class="vr d-none d-sm-block"></div>

                <div>
                    <label class="form-label fw-bold text-uppercase text-muted mb-0 d-block" style="font-size: 0.68rem;">DATE</label>
                    <input type="date" name="rental_date" class="form-control form-control-sm border-0 bg-transparent p-0 fw-semibold" value="<?php echo $selected_date; ?>" onchange="this.form.submit()">
                </div>

                <div class="vr d-none d-sm-block"></div>

                <div class="pe-2">
                    <span class="fw-bold text-uppercase text-muted d-block" style="font-size: 0.68rem;">COURT</span>
                    <span class="fw-semibold small">Pick A Ball</span>
                </div>
            </form>
        </div>

        <div class="row g-4 align-items-stretch">
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden bg-white">
                    <img src="<?php echo $venuePhoto; ?>" alt="<?php echo $venueTitle; ?>" class="w-100 border-bottom" style="height: 300px; object-fit: cover;">
                    <div class="card-body p-4 mt-auto">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h4 class="fw-bold mb-0"><?php echo $venueTitle; ?></h4>
                            <span class="fw-bold small">&#8369;450.00 <span class="fw-normal text-muted">/ hr</span></span>
                        </div>
                        <p class="small text-muted mb-0">
                            <i class="bi bi-geo-alt me-1" style="color: #D97848;"></i><?php echo $venueLocation; ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0">Full Hourly Court Schedule</h5>
                            <span class="small text-muted"><?php echo $selected_date; ?></span>
                        </div>

                        <?php
                        $slots = array("6:00 AM", "7:00 AM", "8:00 AM", "9:00 AM", "4:00 PM", "5:00 PM", "6:00 PM", "7:00 PM", "8:00 PM");
                        foreach ($slots as $slot) {
                            $sqlCheck = "SELECT * FROM COURT_RENTALS WHERE venue_id = '$fixed_venue_id' AND rental_date = '$selected_date' AND time_slot = '$slot'";
                            $resCheck = sqlsrv_query($connect, $sqlCheck);
                            $bookedRow = ($resCheck) ? sqlsrv_fetch_array($resCheck) : null;
                        ?>
                        <div class="rounded-3 px-3 py-2 mb-2 d-flex justify-content-between align-items-center" style="background-color: #F9F6F1;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-clock small text-muted"></i>
                                <span class="fw-semibold small"><?php echo $slot; ?></span>
                            </div>
                            <?php if ($bookedRow) { ?>
                                <span class="small text-muted pe-2">Booked</span>
                            <?php } else { ?>
                                <form method="POST" action="court_rental.php<?php echo $queryParam; ?>" class="m-0">
                                    <input type="hidden" name="player_id" value="<?php echo $player_id; ?>">
                                    <input type="hidden" name="rental_date" value="<?php echo $selected_date; ?>">
                                    <input type="hidden" name="time_slot" value="<?php echo $slot; ?>">
                                    <button type="submit" name="book_court" class="btn btn-sm bg-white border fw-semibold px-3 rounded-2">Reserve</button>
                                </form>
                            <?php } ?>
                        </div>
                        <?php } ?>
                    </div>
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
                <a href="venue_register.php<?php echo $queryParam; ?>" class="text-white-50 text-decoration-none">Partner Your Venue</a>
            </div>
        </div>
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center pt-3 small text-white-50">
            <span>DLSUD Pickle Ball Team</span>
            <span>Pick N' Ballin' Community Club</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
