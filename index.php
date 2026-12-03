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

if ($player_id != "") {
    $sqlInc = "SELECT TOP 1 v.venue_id FROM VENUES v 
               INNER JOIN OPEN_PLAYS o ON v.venue_id = o.venue_id 
               WHERE v.player_id = ? AND (o.play_title = '' OR o.details = '' OR o.play_time = '' OR o.price = '')";
    $resInc = sqlsrv_query($connect, $sqlInc, array($player_id));
    $rowInc = ($resInc) ? sqlsrv_fetch_array($resInc) : null;
    if ($rowInc) {
        header("Location: admin_venue.php?venue_id=" . $rowInc['venue_id'] . "&player_id=" . $player_id . "&registered=1");
        exit();
    }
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
            sqlsrv_query($connect, $sqlBook2);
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

$joinedIds = array();
if ($player_id != "") {
    $resJoined = sqlsrv_query($connect, "SELECT play_id FROM PLAY_REGISTRATIONS WHERE player_id = ?", array($player_id));
    while ($resJoined && $rowJoined = sqlsrv_fetch_array($resJoined)) {
        $joinedIds[] = $rowJoined['play_id'];
    }
}

$sqlPlays = "SELECT TOP 3 * FROM OPEN_PLAYS ORDER BY play_id DESC";
$resPlays = sqlsrv_query($connect, $sqlPlays);

$sqlCount = "SELECT COUNT(*) AS TOTAL FROM OPEN_PLAYS";
$resCount = sqlsrv_query($connect, $sqlCount);
$rowCount = ($resCount) ? sqlsrv_fetch_array($resCount) : null;
$totalSessions = ($rowCount && $rowCount['TOTAL'] > 0) ? $rowCount['TOTAL'] : 6;

$displayDay = date("d", strtotime($selected_date));
$displayMonth = strtoupper(date("M", strtotime($selected_date)));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pick N' Ballin' | Sports Hub and Community</title>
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
                <li class="nav-item"><a href="index.php<?php echo $queryParam; ?>" class="nav-link active fw-semibold pb-1" style="border-bottom: 2px solid #D97848;">Home</a></li>
                <li class="nav-item"><a href="open_play.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Open Play</a></li>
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

<main class="flex-grow-1">
    <?php if ($alert_msg != "") { ?>
    <div class="container mt-4">
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-0" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?php echo $alert_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
    <?php } ?>

    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold fs-3 mb-0">Open Plays</h2>
                <a href="open_play.php<?php echo $queryParam; ?>" class="text-decoration-none small fw-semibold text-muted">
                    View all <?php echo $totalSessions; ?> sessions <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="row g-4">
                <?php
                while ($resPlays && $row = sqlsrv_fetch_array($resPlays)) {
                    $isJoined = in_array($row['play_id'], $joinedIds);
                    $priceDisplay = preg_replace('/^P/', '&#8369;', $row['price']);
                    $cardPhoto = (isset($row['venue_photo']) && trim($row['venue_photo']) != "" && file_exists($row['venue_photo'])) ? $row['venue_photo'] : "";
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
                                <span class="small text-muted"><?php echo $row['venue_name']; ?> &middot; <?php echo $row['details']; ?></span>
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
                                <form method="POST" action="index.php<?php echo $queryParam; ?>" class="mt-auto">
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
    </section>

    <section class="py-5 border-top border-bottom" style="background-color: #F3EFE2;">
        <div class="container">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
                <div>
                    <div class="small fw-bold text-uppercase mb-1" style="color: #D97848;">PRIVATE COURT BOOKING</div>
                    <h2 class="fw-bold fs-3 mb-0">Court Rental</h2>
                </div>

                <form method="GET" action="index.php" class="bg-white border rounded-4 p-2 px-3 d-flex flex-wrap align-items-center gap-3 shadow-sm">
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
                        <img src="<?php echo $venuePhoto; ?>" alt="<?php echo $venueTitle; ?>" class="w-100 border-bottom" style="height: 280px; object-fit: cover;">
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
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="fw-bold mb-0">Hourly Court Schedule</h5>
                                    <span class="small text-muted"><?php echo $selected_date; ?></span>
                                </div>

                                <?php
                                $slots = array("6:00 AM", "7:00 AM", "8:00 AM", "9:00 AM", "4:00 PM");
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
                                        <form method="POST" action="index.php<?php echo $queryParam; ?>" class="m-0">
                                            <input type="hidden" name="player_id" value="<?php echo $player_id; ?>">
                                            <input type="hidden" name="rental_date" value="<?php echo $selected_date; ?>">
                                            <input type="hidden" name="time_slot" value="<?php echo $slot; ?>">
                                            <button type="submit" name="book_court" class="btn btn-sm bg-white border fw-semibold px-3 rounded-2">Reserve</button>
                                        </form>
                                    <?php } ?>
                                </div>
                                <?php } ?>
                            </div>

                            <div class="pt-3 mt-2 border-top d-flex justify-content-between align-items-center small">
                                <span class="text-muted">Need evening slots (5 PM &ndash; 9 PM)?</span>
                                <a href="court_rental.php<?php echo $queryParam; ?>" class="text-decoration-none fw-semibold" style="color: #D97848;">
                                    Full Schedule <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row g-4 align-items-stretch">
                <div class="col-12 col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                        <div class="card-body p-4 p-md-5 d-flex flex-column justify-content-between">
                            <div>
                                <div class="small fw-bold text-uppercase mb-3" style="color: #D97848;">CLUB HOUSE NOTE</div>
                                <h2 class="fw-bold lh-sm mb-4">
                                    "Pick a Ball and Ballin' with us."
                                </h2>
                            </div>

                            <div class="pt-4 border-top d-flex flex-wrap justify-content-between align-items-center gap-3">
                                <div class="small text-muted">
                                    Own a court or run weekly open plays in Cavite?<br>
                                    List your venue on Pick N' Ballin'.
                                </div>
                                <a href="venue_register.php<?php echo $queryParam; ?>" class="btn btn-outline-secondary btn-sm fw-semibold px-3 py-2 rounded-3">Register Venue</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                        <div class="card-body p-4 p-md-5">
                            <h4 class="fw-bold mb-1">Send a Message</h4>
                            <p class="small text-muted mb-4">Questions about court availability, group bookings, or paddle rentals.</p>

                            <form action="contact_submit.php<?php echo $queryParam; ?>" method="POST">
                                <input type="hidden" name="player_id" value="<?php echo $player_id; ?>">
                                <div class="row g-3 mb-3">
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label small fw-semibold mb-1">Name</label>
                                        <input type="text" name="name" class="form-control border" style="background-color: #F9F6F1;" placeholder="Clarence A. Oprenario" required>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label small fw-semibold mb-1">Email</label>
                                        <input type="email" name="email" class="form-control border" style="background-color: #F9F6F1;" placeholder="you@example.com" required>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label small fw-semibold mb-1">Message</label>
                                    <textarea name="message" rows="3" class="form-control border" style="background-color: #F9F6F1;" placeholder="Ask about court rates, paddle stack format, or private events..." required></textarea>
                                </div>
                                <button type="submit" name="send_btn" class="btn text-white fw-semibold px-4 py-2 rounded-3" style="background-color: #D97848;">
                                    <i class="bi bi-send me-1"></i> Send Message
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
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
