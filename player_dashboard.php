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

if (!isset($_GET['player_id']) || $_GET['player_id'] == "") {
    header("Location: login.php");
    exit();
}

$player_id = $_GET['player_id'];
$queryParam = "?player_id=" . $player_id;
$alert_msg = "";

if (isset($_GET['venue_deleted']) && $_GET['venue_deleted'] == "1") {
    $alert_msg = "Registered venue removed.";
}

sqlsrv_query($connect, "IF COL_LENGTH('PLAYERS', 'profile_photo') IS NULL ALTER TABLE PLAYERS ADD profile_photo VARCHAR(255)");
sqlsrv_query($connect, "IF COL_LENGTH('VENUES', 'player_id') IS NULL ALTER TABLE VENUES ADD player_id INT");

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

if (isset($_POST['update_profile'])) {
    $new_name = trim($_POST['full_name']);
    $new_email = trim($_POST['email']);

    if ($new_name != "" && $new_email != "") {
        $sqlUpdProfile = "UPDATE PLAYERS SET full_name = ?, email = ? WHERE player_id = ?";
        $resUpdProfile = sqlsrv_query($connect, $sqlUpdProfile, array($new_name, $new_email, $player_id));
        if ($resUpdProfile == false) {
            die(print_r(sqlsrv_errors(), true));
        }
        $alert_msg = "Profile details updated successfully!";
    }
}

if (isset($_POST['update_photo'])) {
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['name'] != "") {
        $destination = "uploads/";
        if (!is_dir($destination)) {
            mkdir($destination, 0777, true);
        }
        $filename = "player_" . $player_id . "_" . basename($_FILES['profile_photo']['name']);
        $targetfilepath = $destination . $filename;
        $allowfile = array('jpg', 'jpeg', 'png');
        $filetype = pathinfo($targetfilepath, PATHINFO_EXTENSION);

        if (in_array(strtolower($filetype), $allowfile)) {
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $targetfilepath)) {
                $sqlPhoto = "UPDATE PLAYERS SET profile_photo = ? WHERE player_id = ?";
                $resPhoto = sqlsrv_query($connect, $sqlPhoto, array($targetfilepath, $player_id));
                if ($resPhoto == false) {
                    die(print_r(sqlsrv_errors(), true));
                }
                $alert_msg = "Profile photo updated!";
            }
        }
    }
}

if (isset($_POST['cancel_play'])) {
    $reg_id = $_POST['reg_id'];
    $play_id = $_POST['play_id'];

    if ($reg_id != "") {
        $sqlCancelPlay = "DELETE FROM PLAY_REGISTRATIONS WHERE reg_id = ? AND player_id = ?";
        $resCancelPlay = sqlsrv_query($connect, $sqlCancelPlay, array($reg_id, $player_id));
    } else {
        $sqlCancelPlay = "DELETE FROM PLAY_REGISTRATIONS WHERE player_id = ? AND play_id = ?";
        $resCancelPlay = sqlsrv_query($connect, $sqlCancelPlay, array($player_id, $play_id));
    }

    if ($resCancelPlay == false) {
        die(print_r(sqlsrv_errors(), true));
    }
    $alert_msg = "Scheduled Open Play cancelled.";
}

if (isset($_POST['cancel_rental'])) {
    $rental_id = $_POST['rental_id'];
    $rental_date = $_POST['rental_date'];
    $time_slot = $_POST['time_slot'];

    if ($rental_id != "") {
        $sqlCancelRental = "DELETE FROM COURT_RENTALS WHERE rental_id = ? AND player_id = ?";
        $resCancelRental = sqlsrv_query($connect, $sqlCancelRental, array($rental_id, $player_id));
    } else {
        $sqlCancelRental = "DELETE FROM COURT_RENTALS WHERE player_id = ? AND rental_date = ? AND time_slot = ?";
        $resCancelRental = sqlsrv_query($connect, $sqlCancelRental, array($player_id, $rental_date, $time_slot));
    }

    if ($resCancelRental == false) {
        die(print_r(sqlsrv_errors(), true));
    }
    $alert_msg = "Court rental reservation cancelled.";
}

if (isset($_POST['delete_my_venue'])) {
    $del_vid = $_POST['venue_id'];
    $resCheckV = sqlsrv_query($connect, "SELECT venue_name, venue_photo FROM VENUES WHERE venue_id = ? AND player_id = ?", array($del_vid, $player_id));
    $rowDelV = ($resCheckV) ? sqlsrv_fetch_array($resCheckV) : null;

    if ($rowDelV && $rowDelV['venue_name'] != "Pick A Ball") {
        sqlsrv_query($connect, "DELETE FROM PLAY_REGISTRATIONS WHERE play_id IN (SELECT play_id FROM OPEN_PLAYS WHERE venue_id = ?)", array($del_vid));
        sqlsrv_query($connect, "DELETE FROM OPEN_PLAYS WHERE venue_id = ?", array($del_vid));
        sqlsrv_query($connect, "DELETE FROM COURT_RENTALS WHERE venue_id = ?", array($del_vid));

        if (isset($rowDelV['venue_photo']) && $rowDelV['venue_photo'] != "" && file_exists($rowDelV['venue_photo'])) {
            unlink($rowDelV['venue_photo']);
        }

        $resDelV = sqlsrv_query($connect, "DELETE FROM VENUES WHERE venue_id = ? AND player_id = ?", array($del_vid, $player_id));
        if ($resDelV == false) {
            die(print_r(sqlsrv_errors(), true));
        }
        $alert_msg = "Registered venue removed.";
    }
}

$sqlPlayer = "SELECT * FROM PLAYERS WHERE player_id = ?";
$resPlayer = sqlsrv_query($connect, $sqlPlayer, array($player_id));
$player = ($resPlayer) ? sqlsrv_fetch_array($resPlayer) : null;

if (!$player) {
    header("Location: login.php");
    exit();
}

$playerName = $player['full_name'];
$playerEmail = $player['email'];
$playerRank = (isset($player['rankings']) && $player['rankings'] != "") ? $player['rankings'] : "Unranked";
$playerPhoto = (isset($player['profile_photo'])) ? $player['profile_photo'] : "";

$sqlMyPlays = "SELECT PR.reg_id, PR.play_id, PR.status, OP.play_title, OP.venue_name, OP.details, OP.play_date, OP.play_time, OP.price
               FROM PLAY_REGISTRATIONS PR
               INNER JOIN OPEN_PLAYS OP ON PR.play_id = OP.play_id
               WHERE PR.player_id = ?";
$resMyPlays = sqlsrv_query($connect, $sqlMyPlays, array($player_id));
$playsList = array();
while ($resMyPlays && $rowPlay = sqlsrv_fetch_array($resMyPlays)) {
    $playsList[] = $rowPlay;
}

$sqlMyRentals = "SELECT CR.rental_id, CR.rental_date, CR.time_slot, CR.status, V.venue_name, V.location
                 FROM COURT_RENTALS CR
                 LEFT JOIN VENUES V ON CR.venue_id = V.venue_id
                 WHERE CR.player_id = ?";
$resMyRentals = sqlsrv_query($connect, $sqlMyRentals, array($player_id));
$rentalsList = array();
while ($resMyRentals && $rowRental = sqlsrv_fetch_array($resMyRentals)) {
    $rentalsList[] = $rowRental;
}

$sqlMyVenues = "SELECT * FROM VENUES WHERE player_id = ? AND venue_name != 'Pick A Ball'";
$resMyVenues = sqlsrv_query($connect, $sqlMyVenues, array($player_id));
$venuesList = array();
while ($resMyVenues && $rowVenue = sqlsrv_fetch_array($resMyVenues)) {
    $venuesList[] = $rowVenue;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Play Together</title>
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
                    <a href="rankings.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Rankings</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <a href="player_dashboard.php<?php echo $queryParam; ?>" class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-3" style="background-color: #D97848;">My Profile</a>
                <a href="index.php" class="nav-link text-white-50 small px-2">Sign Out</a>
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

        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-body p-4 text-center">
                        <div class="mb-3 d-flex justify-content-center">
                            <?php if ($playerPhoto != "" && file_exists($playerPhoto)) { ?>
                                <img src="<?php echo $playerPhoto; ?>" alt="<?php echo $playerName; ?>" class="rounded-circle border" style="width: 120px; height: 120px; object-fit: cover;">
                            <?php } else { ?>
                                <div class="rounded-circle d-flex align-items-center justify-content-center border" style="width: 120px; height: 120px; background-color: #F3EFE2; color: #D97848;">
                                    <i class="bi bi-person-fill" style="font-size: 3rem;"></i>
                                </div>
                            <?php } ?>
                        </div>

                        <div class="small fw-bold text-uppercase mb-1" style="color: #D97848;">PLAYER PROFILE</div>
                        <h4 class="fw-bold mb-1"><?php echo $playerName; ?></h4>
                        <p class="small text-muted mb-2"><?php echo $playerEmail; ?></p>
                        <span class="badge rounded-2 px-3 py-2 mb-4" style="background-color: #F3EFE2; color: #231F1E;">
                            <i class="bi bi-award me-1" style="color: #D97848;"></i><?php echo $playerRank; ?>
                        </span>

                        <hr class="my-3">

                        <form action="player_dashboard.php<?php echo $queryParam; ?>" method="POST" class="text-start mb-4">
                            <div class="small fw-bold text-uppercase mb-2" style="color: #D97848;">Edit Profile Details</div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Full Name</label>
                                <input type="text" name="full_name" class="form-control form-control-sm border" style="background-color: #F9F6F1;" value="<?php echo $playerName; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Email Address</label>
                                <input type="email" name="email" class="form-control form-control-sm border" style="background-color: #F9F6F1;" value="<?php echo $playerEmail; ?>" required>
                            </div>
                            <button type="submit" name="update_profile" class="btn text-white fw-semibold w-100 py-2 rounded-3 btn-sm" style="background-color: #D97848;">
                                <i class="bi bi-person-check me-1"></i> Save Profile Details
                            </button>
                        </form>

                        <hr class="my-3">

                        <form action="player_dashboard.php<?php echo $queryParam; ?>" method="POST" enctype="multipart/form-data" class="text-start">
                            <label class="form-label small fw-semibold mb-1">Edit Profile Image</label>
                            <input type="file" name="profile_photo" class="form-control form-control-sm border mb-3" style="background-color: #F9F6F1;" accept=".jpg, .jpeg, .png" required>
                            <button type="submit" name="update_photo" class="btn text-white fw-semibold w-100 py-2 rounded-3 btn-sm" style="background-color: #D97848;">
                                <i class="bi bi-camera me-1"></i> Save Profile Photo
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <div class="small fw-bold text-uppercase mb-1" style="color: #D97848;">DROP-IN SESSIONS</div>
                                <h5 class="fw-bold mb-0">Scheduled Open Plays</h5>
                            </div>
                            <a href="open_play.php<?php echo $queryParam; ?>" class="btn btn-sm bg-white border fw-semibold rounded-3">Browse Plays</a>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr class="small text-uppercase text-muted">
                                        <th>Session</th>
                                        <th>Date &amp; Time</th>
                                        <th>Price</th>
                                        <th>Status</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($playsList) > 0) { ?>
                                        <?php foreach ($playsList as $pIndex => $play) { ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?php echo $play['play_title']; ?></div>
                                                <div class="small text-muted"><?php echo $play['venue_name']; ?> &middot; <?php echo $play['details']; ?></div>
                                            </td>
                                            <td>
                                                <div class="small fw-semibold"><?php echo $play['play_date']; ?></div>
                                                <div class="small text-muted"><?php echo $play['play_time']; ?></div>
                                            </td>
                                            <td class="fw-semibold small" style="color: #D97848;"><?php echo $play['price']; ?></td>
                                            <td>
                                                <span class="badge rounded-2 px-3 py-2" style="background-color: #F3EFE2; color: #231F1E;"><?php echo $play['status']; ?></span>
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-outline-danger fw-semibold rounded-2" data-bs-toggle="modal" data-bs-target="#cancelPlayModal<?php echo $pIndex; ?>">Cancel</button>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    <?php } else { ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted small py-4">No scheduled Open Plays yet.</td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <div class="small fw-bold text-uppercase mb-1" style="color: #D97848;">PRIVATE RESERVATIONS</div>
                                <h5 class="fw-bold mb-0">Court Rental Bookings</h5>
                            </div>
                            <a href="court_rental.php<?php echo $queryParam; ?>" class="btn btn-sm bg-white border fw-semibold rounded-3">Reserve Court</a>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr class="small text-uppercase text-muted">
                                        <th>Court</th>
                                        <th>Date</th>
                                        <th>Time Slot</th>
                                        <th>Status</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($rentalsList) > 0) { ?>
                                        <?php foreach ($rentalsList as $rIndex => $rental) {
                                            $rVenue = (isset($rental['venue_name']) && $rental['venue_name'] != "") ? $rental['venue_name'] : "Pick A Ball";
                                            $rLocation = (isset($rental['location']) && $rental['location'] != "") ? $rental['location'] : "Open Canal, Imus, Cavite";
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?php echo $rVenue; ?></div>
                                                <div class="small text-muted"><?php echo $rLocation; ?></div>
                                            </td>
                                            <td class="small fw-semibold"><?php echo $rental['rental_date']; ?></td>
                                            <td class="small"><?php echo $rental['time_slot']; ?></td>
                                            <td>
                                                <span class="badge rounded-2 px-3 py-2" style="background-color: #F3EFE2; color: #231F1E;"><?php echo $rental['status']; ?></span>
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-outline-danger fw-semibold rounded-2" data-bs-toggle="modal" data-bs-target="#cancelRentalModal<?php echo $rIndex; ?>">Cancel</button>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    <?php } else { ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted small py-4">No court rental reservations yet.</td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <div class="small fw-bold text-uppercase mb-1" style="color: #D97848;">PARTNER VENUES</div>
                                <h5 class="fw-bold mb-0">My Registered Venues</h5>
                            </div>
                            <a href="venue_register.php<?php echo $queryParam; ?>" class="btn btn-sm bg-white border fw-semibold rounded-3">Register Venue</a>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr class="small text-uppercase text-muted">
                                        <th>Venue</th>
                                        <th>Location</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($venuesList) > 0) { ?>
                                        <?php foreach ($venuesList as $vIndex => $myVenue) { ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <?php if (isset($myVenue['venue_photo']) && $myVenue['venue_photo'] != "" && file_exists($myVenue['venue_photo'])) { ?>
                                                        <img src="<?php echo $myVenue['venue_photo']; ?>" alt="<?php echo $myVenue['venue_name']; ?>" class="rounded-2 border" style="width: 44px; height: 44px; object-fit: cover;">
                                                    <?php } ?>
                                                    <span class="fw-bold"><?php echo $myVenue['venue_name']; ?></span>
                                                </div>
                                            </td>
                                            <td class="small text-muted"><?php echo $myVenue['location']; ?></td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-2">
                                                    <a href="admin_venue.php?venue_id=<?php echo $myVenue['venue_id']; ?>&player_id=<?php echo $player_id; ?>" class="btn btn-sm bg-white border fw-semibold rounded-2">Edit</a>
                                                    <button type="button" class="btn btn-sm btn-outline-danger fw-semibold rounded-2" data-bs-toggle="modal" data-bs-target="#removeMyVenueModal<?php echo $vIndex; ?>">Remove</button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    <?php } else { ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted small py-4">You have not registered any venues yet.</td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php foreach ($playsList as $pIndex => $play) { ?>
    <div class="modal fade" id="cancelPlayModal<?php echo $pIndex; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4" style="background-color: #FAF7F2; color: #231F1E;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Cancel Open Play?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body small text-muted">
                    Are you sure you want to cancel your registration for <strong class="text-dark"><?php echo $play['play_title']; ?></strong> on <strong class="text-dark"><?php echo $play['play_date']; ?></strong> (<?php echo $play['play_time']; ?>)?
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-sm bg-white border fw-semibold px-3 py-2 rounded-3" data-bs-dismiss="modal">Keep Session</button>
                    <form method="POST" action="player_dashboard.php<?php echo $queryParam; ?>" class="m-0">
                        <input type="hidden" name="reg_id" value="<?php echo $play['reg_id']; ?>">
                        <input type="hidden" name="play_id" value="<?php echo $play['play_id']; ?>">
                        <button type="submit" name="cancel_play" class="btn btn-sm btn-danger fw-semibold px-3 py-2 rounded-3">Yes, Cancel</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php } ?>

    <?php foreach ($rentalsList as $rIndex => $rental) {
        $rVenue = (isset($rental['venue_name']) && $rental['venue_name'] != "") ? $rental['venue_name'] : "Pick A Ball";
    ?>
    <div class="modal fade" id="cancelRentalModal<?php echo $rIndex; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4" style="background-color: #FAF7F2; color: #231F1E;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Cancel Court Reservation?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body small text-muted">
                    Are you sure you want to cancel your <strong class="text-dark"><?php echo $rVenue; ?></strong> booking on <strong class="text-dark"><?php echo $rental['rental_date']; ?></strong> at <strong class="text-dark"><?php echo $rental['time_slot']; ?></strong>?
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-sm bg-white border fw-semibold px-3 py-2 rounded-3" data-bs-dismiss="modal">Keep Booking</button>
                    <form method="POST" action="player_dashboard.php<?php echo $queryParam; ?>" class="m-0">
                        <input type="hidden" name="rental_id" value="<?php echo $rental['rental_id']; ?>">
                        <input type="hidden" name="rental_date" value="<?php echo $rental['rental_date']; ?>">
                        <input type="hidden" name="time_slot" value="<?php echo $rental['time_slot']; ?>">
                        <button type="submit" name="cancel_rental" class="btn btn-sm btn-danger fw-semibold px-3 py-2 rounded-3">Yes, Cancel</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php } ?>

    <?php foreach ($venuesList as $vIndex => $myVenue) { ?>
    <div class="modal fade" id="removeMyVenueModal<?php echo $vIndex; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4" style="background-color: #FAF7F2; color: #231F1E;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Remove Venue?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body small text-muted">
                    Are you sure you want to remove <strong class="text-dark"><?php echo $myVenue['venue_name']; ?></strong>? This will delete the venue and any open play sessions linked to it.
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-sm bg-white border fw-semibold px-3 py-2 rounded-3" data-bs-dismiss="modal">Keep Venue</button>
                    <form method="POST" action="player_dashboard.php<?php echo $queryParam; ?>" class="m-0">
                        <input type="hidden" name="venue_id" value="<?php echo $myVenue['venue_id']; ?>">
                        <button type="submit" name="delete_my_venue" class="btn btn-sm btn-danger fw-semibold px-3 py-2 rounded-3">Yes, Remove Venue</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php } ?>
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
            <span>Pick N' Ballin' Community Club</span>
            <span>DLSUD Pickle Ball Team</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
