<?php

function enforceActiveSession($conn) {
    if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
        return;
    }

    if (!isset($_SESSION['user_id'])) {
        session_unset();
        session_destroy();
        header("Location: login.php?account=inactive");
        exit;
    }

    $user_id = (int)$_SESSION['user_id'];
    $status_query = mysqli_query($conn, "SELECT status FROM users WHERE id = {$user_id} LIMIT 1");

    if (!$status_query || mysqli_num_rows($status_query) === 0) {
        session_unset();
        session_destroy();
        header("Location: login.php?account=inactive");
        exit;
    }

    $user = mysqli_fetch_assoc($status_query);
    if ((string)$user['status'] !== '1') {
        session_unset();
        session_destroy();
        header("Location: login.php?account=inactive");
        exit;
    }

    $_SESSION['status'] = (string)$user['status'];
}
