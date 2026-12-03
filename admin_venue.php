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

if (!isset($_GET['venue_id']) || $_GET['venue_id'] == "") {
    header("Location: player_dashboard.php" . $queryParam);
    exit();
}

$venue_id = $_GET['venue_id'];
$adminQuery = "?venue_id=" . $venue_id . "&player_id=" . $player_id;

$sqlV = "SELECT * FROM VENUES WHERE venue_id = ? AND player_id = ?";
$resV = sqlsrv_query($connect, $sqlV, array($venue_id, $player_id));
$venue = ($resV) ? sqlsrv_fetch_array($resV) : null;

if (!$venue || $venue['venue_name'] == "Pick A Ball") {
    header("Location: player_dashboard.php" . $queryParam);
    exit();
}

$msg = "";
if (isset($_GET['registered']) && $_GET['registered'] == "1") {
    $msg = "Venue registered! Please complete all required Open Play details below before leaving this page.";
}

if (isset($_POST['update_venue'])) {
    $old_vname = $venue['venue_name'];
    $new_vname = trim($_POST['venue_name']);
    $new_loc = trim($_POST['location']);

    $sqlUpdV = "UPDATE VENUES SET venue_name = ?, location = ? WHERE venue_id = ? AND player_id = ?";
    $resUpdV = sqlsrv_query($connect, $sqlUpdV, array($new_vname, $new_loc, $venue_id, $player_id));
    if ($resUpdV == false) {
        die(print_r(sqlsrv_errors(), true));
    }

    sqlsrv_query($connect, "UPDATE OPEN_PLAYS SET venue_name = ? WHERE venue_id = ? OR venue_name = ?", array($new_vname, $venue_id, $old_vname));

    if (isset($_POST['play_ids']) && is_array($_POST['play_ids'])) {
        for ($i = 0; $i < count($_POST['play_ids']); $i++) {
            $pid = $_POST['play_ids'][$i];
            $ptitle = trim($_POST['play_titles'][$i]);
            $pdetails = trim($_POST['play_details'][$i]);
            $ptime = trim($_POST['play_times'][$i]);
            $pprice = trim($_POST['play_prices'][$i]);

            sqlsrv_query(
                $connect,
                "UPDATE OPEN_PLAYS SET venue_name = ?, play_title = ?, details = ?, play_time = ?, price = ? WHERE play_id = ? AND venue_id = ?",
                array($new_vname, $ptitle, $pdetails, $ptime, $pprice, $pid, $venue_id)
            );
        }
    }

    $msg = "Venue details updated! You can now navigate freely.";
}

if (isset($_POST['delete_play'])) {
    $play_id = $_POST['delete_play'];
    sqlsrv_query($connect, "DELETE FROM PLAY_REGISTRATIONS WHERE play_id = ?", array($play_id));
    sqlsrv_query($connect, "DELETE FROM OPEN_PLAYS WHERE play_id = ? AND venue_id = ?", array($play_id, $venue_id));
    $msg = "Open Play session removed.";
}

if (isset($_POST['remove_venue'])) {
    sqlsrv_query($connect, "DELETE FROM PLAY_REGISTRATIONS WHERE play_id IN (SELECT play_id FROM OPEN_PLAYS WHERE venue_id = ?)", array($venue_id));
    sqlsrv_query($connect, "DELETE FROM OPEN_PLAYS WHERE venue_id = ?", array($venue_id));
    sqlsrv_query($connect, "DELETE FROM COURT_RENTALS WHERE venue_id = ?", array($venue_id));

    if (isset($venue['venue_photo']) && $venue['venue_photo'] != "" && file_exists($venue['venue_photo'])) {
        unlink($venue['venue_photo']);
    }

    $resDelV = sqlsrv_query($connect, "DELETE FROM VENUES WHERE venue_id = ? AND player_id = ?", array($venue_id, $player_id));
    if ($resDelV == false) {
        die(print_r(sqlsrv_errors(), true));
    }

    header("Location: player_dashboard.php?player_id=" . $player_id . "&venue_deleted=1");
    exit();
}

if (isset($_POST['change_photo'])) {
    if (isset($_FILES['venue_photo']) && $_FILES['venue_photo']['error'] == 0 && $_FILES['venue_photo']['name'] != "") {
        $destination = "uploads/";
        if (!is_dir($destination)) {
            mkdir($destination, 0777, true);
        }
        $filetype = strtolower(pathinfo($_FILES['venue_photo']['name'], PATHINFO_EXTENSION));
        $allowfile = array('jpg', 'jpeg', 'png', 'webp');

        if (in_array($filetype, $allowfile)) {
            $filename = "venue_" . time() . "_" . rand(100, 999) . "." . $filetype;
            $targetfilepath = $destination . $filename;
            if (move_uploaded_file($_FILES['venue_photo']['tmp_name'], $targetfilepath)) {
                $sqlPhoto = "UPDATE VENUES SET venue_photo = ? WHERE venue_id = ? AND player_id = ?";
                sqlsrv_query($connect, $sqlPhoto, array($targetfilepath, $venue_id, $player_id));
                $msg = "Venue photo updated!";
            }
        }
    }
}

$resV = sqlsrv_query($connect, "SELECT * FROM VENUES WHERE venue_id = ? AND player_id = ?", array($venue_id, $player_id));
$venue = sqlsrv_fetch_array($resV);
$vname = $venue['venue_name'];
$vloc = $venue['location'];
$vphoto = (isset($venue['venue_photo'])) ? $venue['venue_photo'] : "";

$sqlOP = "SELECT * FROM OPEN_PLAYS WHERE venue_id = ?";
$resOP = sqlsrv_query($connect, $sqlOP, array($venue_id));
$openPlays = array();
$isIncomplete = (trim($vname) == "" || trim($vloc) == "");
while ($resOP && $op = sqlsrv_fetch_array($resOP)) {
    $openPlays[] = $op;
    if (trim($op['play_title']) == "" || trim($op['details']) == "" || trim($op['play_time']) == "" || trim($op['price']) == "") {
        $isIncomplete = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Venue | Play Together</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="d-flex flex-column min-vh-100" style="background-color: #FAF7F2; color: #231F1E;">

<nav class="navbar navbar-expand-lg navbar-dark sticky-top py-3" style="background-color: #231F1E;">
    <div class="container">
        <?php if ($isIncomplete) { ?>
            <span class="navbar-brand d-flex align-items-center gap-2 fw-bold fs-5">
                <span class="d-inline-flex align-items-center justify-content-center rounded-2 px-2 py-1" style="background-color: #D97848;">
                    <i class="bi bi-trophy-fill text-white small"></i>
                </span>
                <span>Pick N'<span style="color: #D97848;">Ballin'</span></span>
            </span>
            <div class="ms-auto">
                <span class="badge bg-warning text-dark px-3 py-2 rounded-3">Complete Setup to Unlock Navigation</span>
            </div>
        <?php } else { ?>
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold fs-5" href="index.php<?php echo $queryParam; ?>">
                <span class="d-inline-flex align-items-center justify-content-center rounded-2 px-2 py-1" style="background-color: #D97848;">
                    <i class="bi bi-trophy-fill text-white small"></i>
                </span>
                <span>Pick N'<span style="color: #D97848;">Ballin'</span></span>
            </a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav mx-auto gap-4 small">
                    <li class="nav-item"><a href="index.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Home</a></li>
                    <li class="nav-item"><a href="open_play.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Open Play</a></li>
                    <li class="nav-item"><a href="court_rental.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Court Rental</a></li>
                </ul>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="open_play.php<?php echo $queryParam; ?>" class="btn btn-sm btn-outline-light fw-semibold px-3 py-2 rounded-3">View Open Play</a>
                <a href="player_dashboard.php<?php echo $queryParam; ?>" class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-3" style="background-color: #D97848;">My Profile</a>
            </div>
        <?php } ?>
    </div>
</nav>

<main class="py-5 flex-grow-1">
    <div class="container">
        <?php if ($isIncomplete) { ?>
            <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4 mx-auto" style="max-width: 720px;" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>Please fill out all required Venue and Open Play fields and click <strong>Save Venue Changes</strong> (or <strong>Remove Venue</strong>) before navigating to other pages.
            </div>
        <?php } else if ($msg != "") { ?>
            <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4 mx-auto" style="max-width: 720px;" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo $msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php } ?>

        <div class="row justify-content-center">
            <div class="col-12 col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
                    <?php if ($vphoto != "" && file_exists($vphoto)) { ?>
                        <img src="<?php echo $vphoto; ?>" alt="<?php echo $vname; ?>" class="w-100 border-bottom" style="height: 260px; object-fit: cover;">
                    <?php } else { ?>
                        <div class="w-100 border-bottom" style="height: 260px; background-color: #E8E2D7;"></div>
                    <?php } ?>
                    <div class="card-body p-4">
                        <div class="small fw-bold text-uppercase mb-1" style="color: #D97848;">VENUE DETAILS</div>
                        <h4 class="fw-bold mb-1">Pickle Play</h4>
                        <p class="small text-muted mb-4"><i class="bi bi-geo-alt me-1" style="color: #D97848;"></i><?php echo $vloc; ?></p>

                        <form action="admin_venue.php<?php echo $adminQuery; ?>" method="POST" class="mb-4">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Venue Name</label>
                                <input type="text" name="venue_name" class="form-control border" style="background-color: #F9F6F1;" placeholder="ALAB COURT" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Location</label>
                                <input type="text" name="location" class="form-control border" style="background-color: #F9F6F1;" placeholder="Open Canal, Imus, Cavite" required>
                            </div>

                            <?php foreach ($openPlays as $op) { ?>
                                <input type="hidden" name="play_ids[]" value="<?php echo $op['play_id']; ?>">
                                <div class="pt-3 mt-3 border-top">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="small fw-bold text-uppercase" style="color: #D97848;">Open Play Session</span>
                                        <button type="submit" name="delete_play" value="<?php echo $op['play_id']; ?>" class="btn btn-sm btn-outline-danger py-0 px-2" formnovalidate>Remove Session</button>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-12 col-sm-6">
                                            <label class="form-label small fw-semibold mb-1">Play Title</label>
                                            <input type="text" name="play_titles[]" class="form-control border" style="background-color: #F9F6F1;" value="<?php echo $op['play_title']; ?>" placeholder="Sunrise Open Play" required>
                                        </div>
                                        <div class="col-12 col-sm-6">
                                            <label class="form-label small fw-semibold mb-1">Details</label>
                                            <input type="text" name="play_details[]" class="form-control border" style="background-color: #F9F6F1;" value="<?php echo $op['details']; ?>" placeholder="All Levels" required>
                                        </div>
                                        <div class="col-12 col-sm-6">
                                            <label class="form-label small fw-semibold mb-1">Time</label>
                                            <input type="text" name="play_times[]" class="form-control border" style="background-color: #F9F6F1;" value="<?php echo $op['play_time']; ?>" placeholder="6:00 AM - 9:00 AM" required>
                                        </div>
                                        <div class="col-12 col-sm-6">
                                            <label class="form-label small fw-semibold mb-1">Price</label>
                                            <input type="text" name="play_prices[]" class="form-control border" style="background-color: #F9F6F1;" value="<?php echo $op['price']; ?>" placeholder="P200.00" required>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>

                            <button type="submit" name="update_venue" class="btn text-white fw-semibold w-100 py-2 rounded-3 mt-4" style="background-color: #D97848;">Save Venue Changes</button>
                        </form>

                        <hr class="my-4">

                        <form action="admin_venue.php<?php echo $adminQuery; ?>" method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Upload Venue Photo</label>
                                <input type="file" name="venue_photo" class="form-control border" style="background-color: #F9F6F1;" accept=".jpg, .jpeg, .png, .webp" required>
                            </div>
                            <button type="submit" name="change_photo" class="btn bg-white border fw-semibold w-100 py-2 rounded-3">Change Venue Photo</button>
                        </form>

                        <hr class="my-3">
                        <button type="button" class="btn btn-outline-danger fw-semibold w-100 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#removeVenueModal">
                            <i class="bi bi-trash me-1"></i> Remove Venue
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="removeVenueModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4" style="background-color: #FAF7F2; color: #231F1E;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Remove Venue?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body small text-muted">
                    Are you sure you want to remove <strong class="text-dark"><?php echo $vname; ?></strong>? This will permanently delete the venue and its open play sessions.
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-sm bg-white border fw-semibold px-3 py-2 rounded-3" data-bs-dismiss="modal">Keep Venue</button>
                    <form method="POST" action="admin_venue.php<?php echo $adminQuery; ?>" class="m-0">
                        <button type="submit" name="remove_venue" class="btn btn-sm btn-danger fw-semibold px-3 py-2 rounded-3">Yes, Remove Venue</button>
                    </form>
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
