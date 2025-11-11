<?php
// api_sensor.php

// Header untuk memastikan responsnya adalah JSON
header('Content-Type: application/json');
// Header untuk mengizinkan akses dari domain lain (CORS)
header('Access-Control-Allow-Origin: *'); 

// --- 1. Konfigurasi Database ---
$host = 'localhost';
$db   = 'sensor_db'; // GANTI dengan nama database Anda
$user = 'root'; // Default Laragon
$pass = 'oop'; // Default Laragon
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     http_response_code(500);
     // Respon error jika koneksi gagal
     die(json_encode(['error' => 'Koneksi database gagal: ' . $e->getMessage()]));
}

// --- 2. Inisialisasi Array Respons JSON ---
$response = [];

// --- 3. Query Statistik (suhumax, suhumin, suhurata) ---
$sql_stats = "SELECT 
                MAX(suhu) AS suhumax, 
                MIN(suhu) AS suhumin, 
                AVG(suhu) AS suhurata 
              FROM data_sensor";
$stmt_stats = $pdo->query($sql_stats);
$stats = $stmt_stats->fetch();

// Pastikan data tidak kosong sebelum mengaksesnya
if ($stats) {
    // Casting ke int/float dan pembulatan sesuai format soal
    $response['suhumax'] = (int)$stats['suhumax']; 
    $response['suhumin'] = (int)$stats['suhumin']; 
    $response['suhurata'] = round((float)$stats['suhurata'], 2); // 2 angka di belakang koma
} else {
    // Default jika tabel kosong
    $response['suhumax'] = 0; $response['suhumin'] = 0; $response['suhurata'] = 0.00;
}


// --- 4. Query Data Detail (nilai_suhu_max_humid_max) ---
// Ambil 2 data sensor terakhir (atau dengan suhu tertinggi, tergantung interpretasi)
$sql_detail = "SELECT 
                  id AS idx, 
                  ROUND(suhu) AS suhun, 
                  ROUND(humidity) AS humid, 
                  lux AS kecerahan, 
                  timestamp 
               FROM data_sensor 
               ORDER BY timestamp DESC  /* <--- KUNCI: AMBIL DATA YANG PALING BARU */
               LIMIT 2";
$stmt_detail = $pdo->query($sql_detail);
$response['nilai_suhu_max_humid_max'] = $stmt_detail->fetchAll();

// Memastikan 'suhun' (suhu) dan 'humid' (humidity) diubah menjadi INT (ROUND) 
// agar sesuai dengan contoh JSON (36, 36) yang berupa integer.
foreach ($response['nilai_suhu_max_humid_max'] as $key => $item) {
    $response['nilai_suhu_max_humid_max'][$key]['suhun'] = (int)$item['suhun'];
    $response['nilai_suhu_max_humid_max'][$key]['humid'] = (int)$item['humid'];
}


// --- 5. Query Month Year Max ---
// Ambil 2 kombinasi bulan-tahun unik terbaru
$sql_month_year = "SELECT 
                       DATE_FORMAT(timestamp, '%c-%Y') AS month_year 
                   FROM data_sensor 
                   GROUP BY month_year 
                   ORDER BY MAX(timestamp) ASC  /* <--- Urutan ASC (Paling Lama dulu) */
                   LIMIT 2";

$stmt_my = $pdo->query($sql_month_year);
$month_year_results = $stmt_my->fetchAll();

$response['month_year_max'] = [];
// Format array menjadi [{ "month_year": "9-2010" }, ...]
foreach ($month_year_results as $row) {
    $response['month_year_max'][] = ['month_year' => $row['month_year']];
}

// --- 6. Output JSON ---
// Menggunakan JSON_PRETTY_PRINT agar output mudah dibaca
echo json_encode($response, JSON_PRETTY_PRINT);

?>