<?php
// Database connection settings
$host = '127.0.0.1';
$user = 'root';
$pass = '';
$dbname = 'lab_booking';

// Create connection
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) die("Connection error");

// Create database if not exists
$conn->query("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db($dbname);

// Create users table
$conn->query("CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) UNIQUE,
  password VARCHAR(255),
  role ENUM('guru','admin') NOT NULL,
  name VARCHAR(150)
) ENGINE=InnoDB");

// Create reservations table
$conn->query("CREATE TABLE IF NOT EXISTS reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  lab VARCHAR(100) NOT NULL,
  subject VARCHAR(150) NOT NULL,
  date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  status ENUM('menunggu','disetujui','ditolak') DEFAULT 'menunggu',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  decided_by INT NULL,
  decided_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB");

// Function to insert user if not exists
function insertUser($conn, $username, $password, $role, $name){
    $stmt = $conn->prepare("SELECT id FROM users WHERE username=?");
    $stmt->bind_param('s',$username);
    $stmt->execute();
    $stmt->store_result();
    if($stmt->num_rows==0){
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $ins = $conn->prepare("INSERT INTO users (username,password,role,name) VALUES (?,?,?,?)");
        $ins->bind_param('ssss',$username,$hash,$role,$name);
        $ins->execute();
    }
}

// Seed users (guru & admin) if not exists
insertUser($conn, 'guru1', 'guru123', 'guru', 'Asep Suryana');
insertUser($conn, 'admin1', 'admin123', 'admin', 'Petugas Lab');

echo "Setup selesai. Users: guru1/guru123, admin1/admin123";