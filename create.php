<?php
session_start();
if (!isset($_SESSION['logged_in'])) {
    header("Location: login.html");
    exit;
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Buat Server</title>
  <style>
    body{font-family:system-ui;background:#0b0f14;color:#e6eef8;margin:0;padding:28px}
    .card{background:#0f1720;padding:18px;border-radius:12px;max-width:760px;margin:0 auto;box-shadow:0 10px 30px rgba(0,0,0,.5)}
    .top{display:flex;justify-content:space-between;align-items:center}
    .logout{color:#f66;text-decoration:none}
    label{display:block;margin-top:12px;font-size:14px}
    input,select{width:100%;padding:10px;margin-top:6px;border-radius:8px;border:1px solid #203040;background:#07101a;color:#ddf}
    button{margin-top:16px;padding:10px 14px;border:none;border-radius:10px;background:#0ea5a4;color:#042;cursor:pointer}
    .small{font-size:13px;color:#9fb0c8;margin-top:8px}
  </style>
</head>
<body>
  <div class="card">
    <div class="top">
      <h2>Buat Server — Selamat datang, <?php echo htmlspecialchars($_SESSION['username']); ?></h2>
      <a class="logout" href="logout.php">Logout</a>
    </div>

    <form method="post" action="create_panel.php">
      <label>Nama Server</label>
      <input type="text" name="server_name" required placeholder="contoh: wahyz-1gb">

      <label>RAM (pilih GB)</label>
      <select name="package" required>
        <?php for($i=1;$i<=30;$i++): ?>
          <option value="<?php echo $i; ?>"><?php echo $i; ?> GB</option>
        <?php endfor; ?>
        <option value="unlimited">Unlimited</option>
      </select>

      <label>Email Owner</label>
      <input type="email" name="owner_email" required placeholder="pemilik@example.com">

      <label>Startup Command (opsional)</label>
      <input type="text" name="startup" placeholder="mis: java -Xmx{{SERVER_MEMORY}} -jar server.jar">

      <button type="submit">Buat Server</button>
    </form>

    <div class="small">Catatan: pastikan <code>config.php</code> sudah diisi API key & URL panel Pterodactyl.</div>
  </div>
</body>
</html>