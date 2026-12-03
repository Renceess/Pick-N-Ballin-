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

sqlsrv_query($connect, "IF COL_LENGTH('VENUES', 'player_id') IS NULL ALTER TABLE VENUES ADD player_id INT");
sqlsrv_query($connect, "IF COL_LENGTH('VENUES', 'venue_photo') IS NULL ALTER TABLE VENUES ADD venue_photo VARCHAR(255)");
sqlsrv_query($connect, "IF COL_LENGTH('OPEN_PLAYS', 'venue_photo') IS NULL ALTER TABLE OPEN_PLAYS ADD venue_photo VARCHAR(255)");

if (!isset($_GET['player_id']) || $_GET['player_id'] == "") {
    header("Location: login.php");
    exit();
}

$player_id = $_GET['player_id'];
$queryParam = "?player_id=" . $player_id;

$resPlayer = sqlsrv_query($connect, "SELECT email FROM PLAYERS WHERE player_id = ?", array($player_id));
$playerRow = ($resPlayer) ? sqlsrv_fetch_array($resPlayer) : null;
$ownerEmail = ($playerRow && isset($playerRow['email'])) ? $playerRow['email'] : "";

if (isset($_POST['register_venue'])) {
    $venue_name = trim($_POST['venue_name']);
    $location = trim($_POST['location']);
    $email = ($ownerEmail != "") ? $ownerEmail : "owner@example.com";
    $pwd = "OWNER_LOCKED";
    $targetfilepath = "";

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
            if (!move_uploaded_file($_FILES['venue_photo']['tmp_name'], $targetfilepath)) {
                $targetfilepath = "";
            }
        }
    }

    $sql = "INSERT INTO VENUES (venue_name, location, email, pwd, venue_photo, player_id) VALUES (?, ?, ?, ?, ?, ?)";
    $params = array($venue_name, $location, $email, $pwd, $targetfilepath, $player_id);
    $result = sqlsrv_query($connect, $sql, $params);

    if ($result == false) {
        $resMaxV = sqlsrv_query($connect, "SELECT MAX(venue_id) AS MAXID FROM VENUES");
        $rowMaxV = ($resMaxV) ? sqlsrv_fetch_array($resMaxV) : null;
        $next_vid = ($rowMaxV && $rowMaxV['MAXID'] != "") ? $rowMaxV['MAXID'] + 1 : 1;

        $sql2 = "INSERT INTO VENUES (venue_id, venue_name, location, email, pwd, venue_photo, player_id) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $params2 = array($next_vid, $venue_name, $location, $email, $pwd, $targetfilepath, $player_id);
        $result = sqlsrv_query($connect, $sql2, $params2);

        if ($result == false) {
            die(print_r(sqlsrv_errors(), true));
        }
        $new_vid = $next_vid;
    } else {
        $sqlMax = "SELECT MAX(venue_id) AS VENUEID FROM VENUES";
        $resMax = sqlsrv_query($connect, $sqlMax);
        $row = sqlsrv_fetch_array($resMax);
        $new_vid = $row['VENUEID'];
    }

    $defaultTitle = "";
    $defaultDetails = "";
    $defaultDate = date("Y-m-d");
    $defaultTime = "";
    $defaultPrice = "";

    $sqlPlay = "INSERT INTO OPEN_PLAYS (venue_id, venue_name, play_title, details, play_date, play_time, price, venue_photo) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $paramsPlay = array($new_vid, $venue_name, $defaultTitle, $defaultDetails, $defaultDate, $defaultTime, $defaultPrice, $targetfilepath);
    $resPlay = sqlsrv_query($connect, $sqlPlay, $paramsPlay);

    if ($resPlay == false) {
        $resMaxP = sqlsrv_query($connect, "SELECT MAX(play_id) AS MAXID FROM OPEN_PLAYS");
        $rowMaxP = ($resMaxP) ? sqlsrv_fetch_array($resMaxP) : null;
        $next_pid = ($rowMaxP && $rowMaxP['MAXID'] != "") ? $rowMaxP['MAXID'] + 1 : 1;

        $sqlPlay2 = "INSERT INTO OPEN_PLAYS (play_id, venue_id, venue_name, play_title, details, play_date, play_time, price, venue_photo) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $paramsPlay2 = array($next_pid, $new_vid, $venue_name, $defaultTitle, $defaultDetails, $defaultDate, $defaultTime, $defaultPrice, $targetfilepath);
        sqlsrv_query($connect, $sqlPlay2, $paramsPlay2);
    }

    header("Location: admin_venue.php?venue_id=" . $new_vid . "&player_id=" . $player_id . "&registered=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Venue | Play Together</title>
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
            <ul class="navbar-nav mx-auto gap-4 small">
                <li class="nav-item"><a href="index.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Home</a></li>
                <li class="nav-item"><a href="open_play.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Open Play</a></li>
                <li class="nav-item"><a href="court_rental.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Court Rental</a></li>
                <li class="nav-item"><a href="rankings.php<?php echo $queryParam; ?>" class="nav-link text-white-50">Rankings</a></li>
            </ul>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="player_dashboard.php<?php echo $queryParam; ?>" class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-3" style="background-color: #D97848;">My Profile</a>
            <a href="index.php" class="nav-link text-white-50 small px-2">Sign Out</a>
        </div>
    </div>
</nav>

<main class="py-5 flex-grow-1 d-flex align-items-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-body p-4 p-md-5">
                        <div class="small fw-bold text-uppercase mb-1" style="color: #D97848;">PARTNER YOUR VENUE</div>
                        <h3 class="fw-bold mb-1">Register Venue</h3>
                        <p class="small text-muted mb-4">List your courts under your account and manage them anytime from My Profile.</p>

                        <form action="venue_register.php<?php echo $queryParam; ?>" method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Venue Name</label>
                                <input type="text" name="venue_name" class="form-control border" style="background-color: #F9F6F1;" placeholder="ALAB COURT" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Location</label>
                                <input type="text" name="location" class="form-control border" style="background-color: #F9F6F1;" placeholder="Open Canal, Imus, Cavite" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-semibold mb-1">Venue Photo</label>
                                <input type="file" name="venue_photo" class="form-control border" style="background-color: #F9F6F1;" accept=".jpg, .jpeg, .png, .webp">
                            </div>
                            <button type="submit" name="register_venue" class="btn text-white fw-semibold w-100 py-2 rounded-3" style="background-color: #D97848;">Register Venue</button>
                        </form>

                        <div class="pt-4 mt-4 border-top text-center small text-muted">
                            Already registered a venue? Go to <a href="player_dashboard.php<?php echo $queryParam; ?>" class="fw-semibold text-decoration-none" style="color: #D97848;">My Profile</a> to edit or remove it directly.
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
