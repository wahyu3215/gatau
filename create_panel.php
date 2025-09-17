<?php
session_start();
if (!isset($_SESSION['logged_in'])) {
    header("Location: login.html");
    exit;
}

require 'config.php';

function ptero_api_request($method, $path, $data = null) {
    $url = rtrim(PTERO_PANEL_URL, '/') . '/api/application' . $path;
    $ch = curl_init($url);
    $headers = [
        'Content-Type: application/json',
        'Accept: Application/vnd.pterodactyl.v1+json',
        'Authorization: Bearer ' . PTERO_API_KEY
    ];

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($resp === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new Exception("cURL error: $err");
    }
    curl_close($ch);
    $decoded = json_decode($resp, true);
    return ['http' => $http, 'body' => $decoded, 'raw' => $resp];
}

// Ambil input
$server_name = trim($_POST['server_name'] ?? '');
$package = $_POST['package'] ?? '1';
$owner_email = trim($_POST['owner_email'] ?? '');
$startup = trim($_POST['startup'] ?? '');

if (!$server_name || !$owner_email) {
    die('Nama server dan email owner wajib diisi.');
}

// mapping packages 1-30 GB ke memory (MB), disk (MB), cpu (unit)
$packages = [];
for ($i = 1; $i <= 30; $i++) {
    $packages[(string)$i] = [
        'memory' => $i * 1024,      // MB
        'disk'   => $i * 10240,     // MB (contoh: 10GB per 1GB ram)
        'cpu'    => $i * 20         // unit relative
    ];
}
$packages['unlimited'] = ['memory' => 0, 'disk' => 0, 'cpu' => 0];

if (!isset($packages[$package])) {
    die('Pilihan paket tidak valid.');
}

$sel = $packages[$package];

try {
    // 1) Create or find user
    $user_id = null;

    // coba cari user by email
    $search = ptero_api_request('GET', '/users?filter[email]=' . urlencode($owner_email));
    if ($search['http'] == 200 && !empty($search['body']['data'][0])) {
        $user_id = $search['body']['data'][0]['attributes']['id'];
    } else {
        // buat user baru
        $username = explode('@', $owner_email)[0] . rand(100,999);
        $password = bin2hex(random_bytes(6));
        $userPayload = [
            "username" => $username,
            "email" => $owner_email,
            "first_name" => $username,
            "last_name" => "",
            "password" => $password
        ];
        $resUser = ptero_api_request('POST', '/users', ['user' => $userPayload]);
        if ($resUser['http'] == 201) {
            $user_id = $resUser['body']['attributes']['id'];
        } else {
            // jika gagal membuat user, tampilkan pesan API
            echo "<h3>Gagal membuat user. Response API:</h3>";
            echo "<pre>" . htmlspecialchars($resUser['raw']) . "</pre>";
            exit;
        }
    }

    // 2) Buat server
    $payload = [
        "name" => $server_name,
        "user" => (int)$user_id,
        "egg" => (int)PTERO_EGG_ID,
        "docker_image" => null,
        "startup" => $startup ?: "java -Xms512M -Xmx{{SERVER_MEMORY}} -jar server.jar",
        "environment" => (object)[],
        "limits" => [
            "memory" => (int)$sel['memory'],
            "swap" => 0,
            "disk" => (int)$sel['disk'],
            "io" => 500,
            "cpu" => (int)$sel['cpu']
        ],
        "feature_limits" => (object)[],
        "allocation" => [
            "default" => (int)PTERO_ALLOCATION_ID,
            "additional" => []
        ],
        "node" => (int)PTERO_NODE_ID
    ];

    $resCreate = ptero_api_request('POST', '/servers', $payload);

    if ($resCreate['http'] == 201) {
        echo "<h2>Sukses membuat server!</h2>";
        echo "<pre>" . htmlspecialchars(json_encode($resCreate['body'], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)) . "</pre>";
    } else {
        echo "<h2>Gagal membuat server — response API:</h2>";
        echo "<pre>" . htmlspecialchars($resCreate['raw']) . "</pre>";
    }

} catch (Exception $e) {
    echo "<h2>Error:</h2>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}