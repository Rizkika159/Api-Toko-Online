<?php
header('Content-Type: application/json');
include 'koneksi.php';

// --- PENGATURAN METHOD & INPUT ---
$method   = $_SERVER['REQUEST_METHOD'];
$resource = isset($_GET['data']) ? $_GET['data'] : '';
$id       = isset($_GET['id']) ? intval($_GET['id']) : null;
$input    = json_decode(file_get_contents('php://input'), true);

// ========================================================
// 1. ENDPOINT LOGIN (Tanpa Token)
// ========================================================
if ($resource == 'login' && $method == 'POST') {
    $user = $input['username'];
    $pass = $input['password'];

    // Validasi login ke tabel users
    $query = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$user' AND password='$pass'");
    $data  = mysqli_fetch_assoc($query);

    if ($data) {
        // Generate kode/token random
        $token = bin2hex(random_bytes(16));
        // Simpan token ke database agar bisa divalidasi nanti
        mysqli_query($koneksi, "UPDATE users SET token='$token' WHERE id=" . $data['id']);
        
        echo json_encode(["status" => "success", "token" => $token]);
    } else {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Autentikasi Gagal! Username atau password salah."]);
    }
    exit; // Berhenti di sini untuk login
}

// ========================================================
// 2. VALIDASI TOKEN (Middleware)
// Seluruh request di bawah ini WAJIB menyertakan token
// ========================================================
$headers = getallheaders();
$user_token = isset($headers['X-Auth-Token']) ? $headers['X-Auth-Token'] : '';

// Cek apakah token ada di database
$checkToken = mysqli_query($koneksi, "SELECT * FROM users WHERE token='$user_token' AND token IS NOT NULL AND token != ''");
if (mysqli_num_rows($checkToken) == 0) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Akses Ditolak! Token tidak valid atau Anda belum login."]);
    exit;
}

// ========================================================
// 3. ENDPOINT DATA (Hanya bisa diakses jika token benar)
// ========================================================
switch ($resource) {
    // --- TABEL PRODUK ---
    case 'produk':
        if ($method == 'GET') {
            $sql = mysqli_query($koneksi, "SELECT * FROM produk");
            echo json_encode(["status" => "success", "data" => mysqli_fetch_all($sql, MYSQLI_ASSOC)]);
        } elseif ($method == 'POST') {
            $nama = $input['nama_produk']; $harga = $input['harga']; $stok = $input['stok'];
            mysqli_query($koneksi, "INSERT INTO produk (nama_produk, harga, stok) VALUES ('$nama', $harga, $stok)");
            echo json_encode(["status" => "success", "message" => "Produk ditambah"]);
        } elseif ($method == 'PUT') {
            $nama = $input['nama_produk']; $harga = $input['harga']; $stok = $input['stok'];
            mysqli_query($koneksi, "UPDATE produk SET nama_produk='$nama', harga=$harga, stok=$stok WHERE id_produk=$id");
            echo json_encode(["status" => "success", "message" => "Produk diupdate"]);
        } elseif ($method == 'DELETE') {
            mysqli_query($koneksi, "DELETE FROM produk WHERE id_produk=$id");
            echo json_encode(["status" => "success", "message" => "Produk dihapus"]);
        }
        break;

    // --- TABEL PELANGGAN ---
    case 'pelanggan':
        if ($method == 'GET') {
            $sql = mysqli_query($koneksi, "SELECT * FROM pelanggan");
            echo json_encode(["status" => "success", "data" => mysqli_fetch_all($sql, MYSQLI_ASSOC)]);
        } elseif ($method == 'POST') {
            $nama = $input['nama']; $email = $input['email']; $no_hp = $input['no_hp'];
            mysqli_query($koneksi, "INSERT INTO pelanggan (nama, email, no_hp) VALUES ('$nama', '$email', '$no_hp')");
            echo json_encode(["status" => "success", "message" => "Pelanggan ditambah"]);
        } elseif ($method == 'PUT') {
            $nama = $input['nama']; $email = $input['email']; $no_hp = $input['no_hp'];
            mysqli_query($koneksi, "UPDATE pelanggan SET nama='$nama', email='$email', no_hp='$no_hp' WHERE id_pelanggan=$id");
            echo json_encode(["status" => "success", "message" => "Pelanggan diupdate"]);
        } elseif ($method == 'DELETE') {
            mysqli_query($koneksi, "DELETE FROM pelanggan WHERE id_pelanggan=$id");
            echo json_encode(["status" => "success", "message" => "Pelanggan dihapus"]);
        }
        break;

    // --- TABEL PESANAN ---
    case 'pesanan':
        if ($method == 'GET') {
            $sql = mysqli_query($koneksi, "SELECT * FROM pesanan");
            echo json_encode(["status" => "success", "data" => mysqli_fetch_all($sql, MYSQLI_ASSOC)]);
        } elseif ($method == 'POST') {
            $id_p = $input['id_pelanggan']; $total = $input['total_harga'];
            mysqli_query($koneksi, "INSERT INTO pesanan (id_pelanggan, total_harga) VALUES ($id_p, $total)");
            echo json_encode(["status" => "success", "message" => "Pesanan dibuat"]);
        } elseif ($method == 'PUT') {
            $total = $input['total_harga'];
            mysqli_query($koneksi, "UPDATE pesanan SET total_harga=$total WHERE id_pesanan=$id");
            echo json_encode(["status" => "success", "message" => "Pesanan diupdate"]);
        } elseif ($method == 'DELETE') {
            mysqli_query($koneksi, "DELETE FROM pesanan WHERE id_pesanan=$id");
            echo json_encode(["status" => "success", "message" => "Pesanan dihapus"]);
        }
        break;

    // --- TABEL DETAIL PESANAN ---
    case 'detail_pesanan':
        if ($method == 'GET') {
            $sql = mysqli_query($koneksi, "SELECT * FROM detail_pesanan");
            echo json_encode(["status" => "success", "data" => mysqli_fetch_all($sql, MYSQLI_ASSOC)]);
        } elseif ($method == 'POST') {
            $id_pes = $input['id_pesanan']; $id_pro = $input['id_produk']; $qty = $input['jumlah']; $hrg = $input['harga_satuan'];
            mysqli_query($koneksi, "INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, harga_satuan) VALUES ($id_pes, $id_pro, $qty, $hrg)");
            echo json_encode(["status" => "success", "message" => "Detail ditambah"]);
        } elseif ($method == 'PUT') {
            $qty = $input['jumlah']; $hrg = $input['harga_satuan'];
            mysqli_query($koneksi, "UPDATE detail_pesanan SET jumlah=$qty, harga_satuan=$hrg WHERE id_detail=$id");
            echo json_encode(["status" => "success", "message" => "Detail diupdate"]);
        } elseif ($method == 'DELETE') {
            mysqli_query($koneksi, "DELETE FROM detail_pesanan WHERE id_detail=$id");
            echo json_encode(["status" => "success", "message" => "Detail dihapus"]);
        }
        break;

    // --- STATISTIK ---
    case 'statistik':
        if ($method == 'GET') {
            $q1 = mysqli_query($koneksi, "SELECT COUNT(*) as total_transaksi FROM pesanan");
            $q2 = mysqli_query($koneksi, "SELECT SUM(total_harga) as total_pendapatan FROM pesanan");
            echo json_encode([
                "status" => "success", 
                "data" => [
                    "total_transaksi" => mysqli_fetch_assoc($q1)['total_transaksi'],
                    "total_pendapatan" => mysqli_fetch_assoc($q2)['total_pendapatan']
                ]
            ]);
        }
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Resource tidak ditemukan"]);
        break;
}
?>