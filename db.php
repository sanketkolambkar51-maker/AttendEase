<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "attendance_system";

$conn = mysqli_connect($host, $username, $password);

if (!$conn) {
    die("Connection Failed: " . mysqli_connect_error());
}

if (!mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
    die("Database Creation Failed: " . mysqli_error($conn));
}

if (!mysqli_select_db($conn, $database)) {
    die("Database Selection Failed: " . mysqli_error($conn));
}

mysqli_set_charset($conn, "utf8mb4");

$schemaQueries = [
    "CREATE TABLE IF NOT EXISTS admins (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS classes (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        class_name VARCHAR(100) NOT NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS subjects (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        subject_name VARCHAR(100) NOT NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS students (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        roll_no VARCHAR(50) NOT NULL UNIQUE,
        name VARCHAR(150) NOT NULL,
        email VARCHAR(150) DEFAULT NULL,
        mobile VARCHAR(20) DEFAULT NULL,
        class_id INT UNSIGNED DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_students_class
            FOREIGN KEY (class_id) REFERENCES classes(id)
            ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS attendance (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        student_id INT UNSIGNED NOT NULL,
        subject_id INT UNSIGNED NOT NULL,
        attendance_date DATE NOT NULL,
        status ENUM('Present', 'Absent') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_attendance (student_id, subject_id, attendance_date),
        CONSTRAINT fk_attendance_student
            FOREIGN KEY (student_id) REFERENCES students(id)
            ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_attendance_subject
            FOREIGN KEY (subject_id) REFERENCES subjects(id)
            ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

foreach ($schemaQueries as $sql) {
    if (!mysqli_query($conn, $sql)) {
        die("Schema Setup Failed: " . mysqli_error($conn));
    }
}

$seedQueries = [
    "INSERT IGNORE INTO classes (class_name) VALUES
        ('BCA FY'),
        ('BCA SY'),
        ('BCA TY')",

    "INSERT IGNORE INTO subjects (subject_name) VALUES
        ('Database Management'),
        ('Web Development'),
        ('Data Structures'),
        ('Computer Networks')"
];

foreach ($seedQueries as $sql) {
    if (!mysqli_query($conn, $sql)) {
        die("Seed Data Failed: " . mysqli_error($conn));
    }
}

$adminCheck = mysqli_query($conn, "SELECT id FROM admins LIMIT 1");
if ($adminCheck && mysqli_num_rows($adminCheck) === 0) {
    $defaultUsername = "admin";
    $defaultPassword = md5("admin123");
    $stmt = mysqli_prepare($conn, "INSERT INTO admins (username, password) VALUES (?, ?)");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $defaultUsername, $defaultPassword);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}
?>
