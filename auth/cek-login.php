<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

try {
    $query = "SELECT id, nama, nim, email, status, role, foto
              FROM users
              WHERE id = :id
              AND deleted_at IS NULL
              LIMIT 1";

    $stmt = $conn->prepare($query);
    $stmt->execute([
        ":id" => $_SESSION["user_id"]
    ]);

    $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$currentUser) {
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                "",
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();

        header("Location: ../auth/login.php");
        exit;
    }

    // Sinkronisasi data session
    $_SESSION["nama"] = $currentUser["nama"];
    $_SESSION["nim"] = $currentUser["nim"];
    $_SESSION["email"] = $currentUser["email"];
    $_SESSION["status"] = $currentUser["status"];
    $_SESSION["role"] = $currentUser["role"];

} catch (PDOException $e) {
    error_log("Findora Auth Error: " . $e->getMessage());

    http_response_code(503);
    exit("Layanan sementara tidak tersedia. Silakan coba kembali.");
}