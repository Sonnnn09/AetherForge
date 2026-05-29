<?php

function logActivity($user_id, $activity_type, $description) {
    global $conn;   // Menggunakan koneksi dari koneksi.php

    $user_id       = mysqli_real_escape_string($conn, $user_id);
    $activity_type = mysqli_real_escape_string($conn, $activity_type);
    $description   = mysqli_real_escape_string($conn, $description);

    $sql = "INSERT INTO activity_logs (user_id, activity_type, description) 
            VALUES ('$user_id', '$activity_type', '$description')";

    mysqli_query($conn, $sql);
}
?>