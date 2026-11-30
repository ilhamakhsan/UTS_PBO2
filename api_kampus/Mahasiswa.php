<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/config/Database.php';

$database = new Database();
$db = $database->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

function sendResponse(int $code, bool $status, string $message, mixed $data = null): void {
    http_response_code($code);
    $response = ["status" => $status, "message" => $message];
    if ($data !== null) {
        $response["data"] = $data;
    }
    echo json_encode($response);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true) ?? [];

try {
    switch ($method) {
        case 'GET':
            $keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
            if ($keyword !== '') {
                $stmt = $db->prepare(
                    "SELECT id, nim, nama, jurusan, angkatan, email 
                     FROM mahasiswa 
                     WHERE nim LIKE :q1 OR nama LIKE :q2 OR jurusan LIKE :q3 
                     ORDER BY id DESC"
                );
                $searchTerm = "%{$keyword}%";
                $stmt->execute([
                    ':q1' => $searchTerm,
                    ':q2' => $searchTerm,
                    ':q3' => $searchTerm,
                ]);
            } else {
                $stmt = $db->query(
                    "SELECT id, nim, nama, jurusan, angkatan, email 
                     FROM mahasiswa 
                     ORDER BY id DESC"
                );
            }
            $rows = $stmt->fetchAll();
            sendResponse(200, true, "Data berhasil diambil", $rows);
            break;

        case 'POST':
            $nim      = trim($input['nim'] ?? '');
            $nama     = trim($input['nama'] ?? '');
            $jurusan  = trim($input['jurusan'] ?? '');
            $angkatan = (int)($input['angkatan'] ?? 0);
            $email    = trim($input['email'] ?? '');

            if ($nim === '' || $nama === '' || $jurusan === '' || $angkatan <= 0) {
                sendResponse(400, false, "NIM, Nama, Jurusan, dan Angkatan wajib diisi.");
            }

            $stmt = $db->prepare(
                "INSERT INTO mahasiswa (nim, nama, jurusan, angkatan, email) 
                 VALUES (:nim, :nama, :jurusan, :angkatan, :email)"
            );
            $stmt->execute([
                ':nim'      => $nim,
                ':nama'     => $nama,
                ':jurusan'  => $jurusan,
                ':angkatan' => $angkatan,
                ':email'    => $email !== '' ? $email : null
            ]);

            sendResponse(201, true, "Mahasiswa berhasil ditambahkan", ["id" => (int)$db->lastInsertId()]);
            break;

        case 'PUT':
            $id       = (int)($input['id'] ?? 0);
            $nim      = trim($input['nim'] ?? '');
            $nama     = trim($input['nama'] ?? '');
            $jurusan  = trim($input['jurusan'] ?? '');
            $angkatan = (int)($input['angkatan'] ?? 0);
            $email    = trim($input['email'] ?? '');

            if ($id <= 0 || $nim === '' || $nama === '' || $jurusan === '' || $angkatan <= 0) {
                sendResponse(400, false, "ID, NIM, Nama, Jurusan, dan Angkatan wajib diisi.");
            }

            $stmt = $db->prepare(
                "UPDATE mahasiswa 
                 SET nim = :nim, nama = :nama, jurusan = :jurusan, angkatan = :angkatan, email = :email 
                 WHERE id = :id"
            );
            $stmt->execute([
                ':id'       => $id,
                ':nim'      => $nim,
                ':nama'     => $nama,
                ':jurusan'  => $jurusan,
                ':angkatan' => $angkatan,
                ':email'    => $email !== '' ? $email : null
            ]);

            sendResponse(200, true, "Data mahasiswa berhasil diperbarui");
            break;

        case 'DELETE':
            $id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($input['id'] ?? 0);
            if ($id <= 0) {
                sendResponse(400, false, "ID mahasiswa tidak valid.");
            }

            $stmt = $db->prepare("DELETE FROM mahasiswa WHERE id = :id");
            $stmt->execute([':id' => $id]);

            if ($stmt->rowCount() === 0) {
                sendResponse(404, false, "Data mahasiswa tidak ditemukan.");
            }

            sendResponse(200, true, "Data mahasiswa berhasil dihapus");
            break;

        default:
            sendResponse(405, false, "Metode HTTP tidak diizinkan.");
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        sendResponse(409, false, "NIM sudah terdaftar. Gunakan NIM lain.");
    }
    sendResponse(500, false, "Kesalahan server: " . $e->getMessage());
}