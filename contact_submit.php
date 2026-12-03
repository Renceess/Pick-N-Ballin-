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

// Check if player_id is missing or empty, and redirect to login
$player_id = isset($_POST['player_id']) ? trim($_POST['player_id']) : (isset($_GET['player_id']) ? trim($_GET['player_id']) : "");

if ($player_id == "") {
    header("Location: login.php");
    exit();
}

if (isset($_POST['send_btn'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $message = $_POST['message'];

    $sql = "INSERT INTO INQUIRIES (player_id, name, email, message) VALUES (?, ?, ?, ?)";
    $params = array($player_id, $name, $email, $message);
    $result = sqlsrv_query($connect, $sql, $params);

    if ($result == false) {
        die(print_r(sqlsrv_errors(), true));
    } else {
        header("Location: index.php?player_id=" . $player_id);
        exit();
    }
}
?>
