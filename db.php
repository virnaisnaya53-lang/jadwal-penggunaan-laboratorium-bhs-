<?php
// Simple DB bootstrap: connect, create database/tables if missing, and seed a default user.

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'lab_booking';

function createSchemaAndSeed($conn){
    // create users table
    $conn->query("CREATE TABLE IF NOT EXISTS users (
      id INT AUTO_INCREMENT PRIMARY KEY,
      username VARCHAR(100) UNIQUE,
      password VARCHAR(255),
      role ENUM('guru','admin') NOT NULL,
      name VARCHAR(150)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // create reservations table
    $conn->query("CREATE TABLE IF NOT EXISTS reservations (
      id INT AUTO_INCREMENT PRIMARY KEY,
      user_id INT NOT NULL,
      lab VARCHAR(100) NOT NULL,
      subject VARCHAR(150) NOT NULL,
      date DATE NOT NULL,
      start_time TIME NOT NULL,
      end_time TIME NOT NULL,
      status ENUM('menunggu','disetujui','ditolak', 'batal') DEFAULT 'menunggu',
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      decided_by INT NULL,
      decided_at DATETIME NULL,
      FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // migrasi: pastikan kolom teacher_id ada di tabel lama
    $colCheck = $conn->query("SHOW COLUMNS FROM reservations LIKE 'teacher_id'");
    if($colCheck && $colCheck->num_rows === 0){
        $conn->query("ALTER TABLE reservations ADD COLUMN teacher_id INT NULL AFTER user_id");
    }

    // migrasi: pastikan ENUM status sudah include 'batal' di tabel lama
    $conn->query("ALTER TABLE reservations
        MODIFY COLUMN status ENUM('menunggu','disetujui','ditolak','batal') DEFAULT 'menunggu'");

    // seed default user jibrilfawaz with password 12345 (if not exists)
    $defaultUser = 'jibrilfawaz';
    $defaultPass = '12345';
    $defaultRole = 'guru';
    $defaultName = 'Jibril Fawaz';

    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param('s', $defaultUser);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows === 0) {
        $hash = password_hash($defaultPass, PASSWORD_DEFAULT);
        $ins = $conn->prepare("INSERT INTO users (username, password, role, name) VALUES (?, ?, ?, ?)");
        $ins->bind_param('ssss', $defaultUser, $hash, $defaultRole, $defaultName);
        $ins->execute();
    }
    $stmt->close();

    // ensure an admin user exists with username 'adminlab' and password 'admin123' (if not present)
    $adminUser = 'adminlab';
    $adminPass = 'admin123';
    $adminRole = 'admin';
    $adminName = 'Admin Lab';

    // check if desired admin username exists
    $chk = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $chk->bind_param('s', $adminUser);
    $chk->execute();
    $chk->store_result();
    $hasAdmin = ($chk->num_rows > 0);
    $chk->close();

    if(!$hasAdmin){
        // if old username with a space exists, rename it to the desired one
        $oldUser = 'admin lab';
        $chkOld = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $chkOld->bind_param('s', $oldUser);
        $chkOld->execute();
        $chkOld->store_result();
        if($chkOld->num_rows > 0){
            // ensure no conflict then update
            $chkOld->bind_result($oldId);
            $chkOld->fetch();
            $chkOld->close();
            $conf = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $conf->bind_param('s', $adminUser);
            $conf->execute(); $conf->store_result();
            if($conf->num_rows === 0){
                $upd = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
                $upd->bind_param('si', $adminUser, $oldId);
                $upd->execute();
                $upd->close();
                $hasAdmin = true;
            }
            $conf->close();
        } else {
            $chkOld->close();
            // create admin user
            $hash2 = password_hash($adminPass, PASSWORD_DEFAULT);
            $ins2 = $conn->prepare("INSERT INTO users (username, password, role, name) VALUES (?, ?, ?, ?)");
            $ins2->bind_param('ssss', $adminUser, $hash2, $adminRole, $adminName);
            $ins2->execute();
            $ins2->close();
            $hasAdmin = true;
        }
    }
}

try {
    // try connect to the specified database
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

    // seed guru user 'guru' with password 'guru123' (if not exists)
    $guruUser = 'guru';
    $guruPass = 'guru123';
    $guruRole = 'guru';
    $guruName = 'Guru';

    $stmtg = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmtg->bind_param('s', $guruUser);
    $stmtg->execute();
    $stmtg->store_result();
    if ($stmtg->num_rows === 0) {
        $hashg = password_hash($guruPass, PASSWORD_DEFAULT);
        $insg = $conn->prepare("INSERT INTO users (username, password, role, name) VALUES (?, ?, ?, ?)");
        $insg->bind_param('ssss', $guruUser, $hashg, $guruRole, $guruName);
        $insg->execute();
        $insg->close();
    }
    $stmtg->close();
} catch (mysqli_sql_exception $e) {
    // if database not found (1049) => create database then connect
    if (stripos($e->getMessage(), 'Unknown database') !== false || $e->getCode() == 1049) {
        // connect without database
        $tmp = new mysqli($DB_HOST, $DB_USER, $DB_PASS);
        $tmp->query("CREATE DATABASE IF NOT EXISTS `{$DB_NAME}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $tmp->close();

        // connect to newly created database
        $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
        // create tables and seed default user
        createSchemaAndSeed($conn);
    } else {
        // rethrow for other errors
        throw $e;
    }
}

// ensure schema exists on normal connect too (idempotent)
createSchemaAndSeed($conn);

// export $conn for includes
return $conn;