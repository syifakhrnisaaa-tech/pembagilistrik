<?php
declare(strict_types=1);

require __DIR__ . '/src/Calculator.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/PerhitunganRepository.php';

function e(mixed $v): string
{
    return htmlspecialchars(is_scalar($v) ? (string) $v : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function rp(int $n): string
{
    return ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
}
function signedRp(int $n): string
{
    return ($n > 0 ? '+' : ($n < 0 ? '−' : '')) . 'Rp ' . number_format(abs($n), 0, ',', '.');
}
function kwhFmt(float $n): string
{
    return number_format($n, 1, ',', '.');
}

function itemRow(string $prefix, int|string $i, array $it): string
{
    $p = $prefix . '[' . $i . ']';
    ob_start(); ?>
    <div class="item">
      <label class="f-name"><span>Alat</span>
        <input type="text" name="<?= e($p) ?>[name]" value="<?= e($it['name']) ?>" maxlength="60" placeholder="mis. AC, kipas, laptop" required></label>
      <label><span>Watt</span>
        <input type="number" name="<?= e($p) ?>[watt]" value="<?= e($it['watt']) ?>" min="0" max="10000" step="any" inputmode="decimal" required></label>
      <label><span>Jumlah</span>
        <input type="number" name="<?= e($p) ?>[qty]" value="<?= e($it['qty']) ?>" min="1" max="100" step="1" inputmode="numeric" required></label>
      <label><span>Jam/hari</span>
        <input type="number" name="<?= e($p) ?>[hours]" value="<?= e($it['hours']) ?>" min="0" max="24" step="any" inputmode="decimal" required></label>
      <button type="button" class="icon-btn" data-remove="item" aria-label="Hapus alat" title="Hapus alat">×</button>
    </div>
    <?php return (string) ob_get_clean();
}

function roomBlock(int|string $r, array $room): string
{
    ob_start(); ?>
    <section class="room card">
      <div class="room-head">
        <label class="f-name"><span>Nama kamar / penghuni</span>
          <input type="text" name="rooms[<?= e($r) ?>][name]" value="<?= e($room['name']) ?>" maxlength="60" placeholder="mis. Kamar 5 – Ayu" required></label>
        <button type="button" class="ghost danger" data-remove="room">Hapus kamar</button>
      </div>
      <div class="items" data-prefix="rooms[<?= e($r) ?>][items]">
        <?php foreach (array_values($room['items']) as $i => $it) { echo itemRow("rooms[$r][items]", $i, $it); } ?>
      </div>
      <button type="button" class="ghost" data-add="item">+ Tambah alat</button>
    </section>
    <?php return (string) ob_get_clean();
}

$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

$repo    = null;
$dbError = null;
try {
    $repo = new PerhitunganRepository(Database::connection());
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$saved     = null;
$historyId = isset($_GET['riwayat']) ? (int) $_GET['riwayat'] : 0;
if (!$isPost && $historyId > 0) {
    if ($repo) {
        $saved = $repo->find($historyId);
        if ($saved === null) {
            $dbError = 'Riwayat perhitungan #' . $historyId . ' tidak ditemukan.';
        }
    } else {
        $dbError = 'Riwayat tidak bisa dibuka karena database belum tersambung.';
    }
}

$state = $isPost ? Calculator::parseInput($_POST) : ($saved['state'] ?? require __DIR__ . '/data/sample.php');

$errors = $isPost ? Calculator::validate($state) : [];
$result = null;
if ($saved) {
    $result = $saved['result'];
} elseif ($isPost && $errors === []) {
    $result = Calculator::compute($state);
    if ($repo) {
        try {
            $id = $repo->save($state, $result);
            header('Location: index.php?riwayat=' . $id . '#hasil', true, 303);
            exit;
        } catch (Throwable $e) {
            $dbError = 'Hasil tidak bisa disimpan ke database: ' . $e->getMessage();
        }
    }
} elseif ($errors === [] && !$isPost) {
    // Saat pertama dibuka, data contoh langsung dihitung agar fitur bisa dilihat tanpa mengisi apa pun.
    $result = Calculator::compute($state);
}

$history = [];
if ($repo && $dbError === null) {
    try {
        $history = $repo->latest(10);
    } catch (Throwable $e) {
        $dbError = 'Riwayat tidak bisa dimuat: ' . $e->getMessage();
    }
}

$emptyItem = ['name' => '', 'watt' => '', 'qty' => '1', 'hours' => ''];
$maxAmount = $result ? max(array_column($result['rooms'], 'amount')) : 0;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Adil Listrik Kos – bagi tagihan listrik per kamar</title>
  <meta name="description" content="Bagi tagihan listrik kos dengan adil berdasarkan pemakaian alat tiap kamar. Tanpa login.">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="hero">
  <div class="wrap">
    <p class="eyebrow">Untuk penghuni &amp; pemilik kos dengan satu meteran listrik</p>
    <h1>Adil Listrik Kos</h1>
    <p class="lead">Tagihan listrik jangan dibagi rata kalau satu kamar pakai AC dan yang lain hanya kipas. Masukkan alat tiap kamar, lihat bagian yang adil untuk masing-masing — tanpa login.</p>
  </div>
</header>

<main class="wrap">
  <?php if ($errors): ?>
    <div class="alert" role="alert">
      <strong>Periksa kembali isian berikut:</strong>
      <ul><?php foreach ($errors as $msg): ?><li><?= e($msg) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <?php if ($dbError): ?>
    <div class="alert" role="alert">
      <strong>Database:</strong> <?= e($dbError) ?>
      <p class="hint">Pastikan MariaDB/MySQL Laragon sudah berjalan, lalu jalankan <code>php database/setup.php</code>.</p>
    </div>
  <?php endif; ?>

  <?php if ($result): ?>
  <section class="card result" id="hasil" aria-labelledby="hasil-judul">
    <div class="result-top">
      <h2 id="hasil-judul"><?= $saved ? 'Hasil tersimpan #' . $saved['id'] . ' (' . e($saved['dibuat_pada']) . ')' : ($isPost ? 'Hasil pembagian' : 'Contoh hasil (memakai data contoh)') ?></h2>
      <button type="button" class="primary small" data-copy="#ringkasan">Salin untuk grup WhatsApp</button>
    </div>

    <div class="stats">
      <div><span>Total tagihan</span><strong><?= e(rp($result['total'])) ?></strong></div>
      <div><span>Estimasi total pemakaian</span><strong><?= e(kwhFmt($result['total_kwh'])) ?> kWh</strong></div>
      <div><span>Tarif efektif</span><strong><?= e(rp((int) round($result['tariff']))) ?>/kWh</strong></div>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kamar</th>
            <th class="num">Sendiri</th>
            <th class="num">Bersama</th>
            <th>Bagian</th>
            <th class="num">Bayar</th>
            <th class="num">vs bagi rata</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($result['rooms'] as $r): ?>
          <tr>
            <td data-label="Kamar"><?= e($r['name']) ?></td>
            <td class="num" data-label="Sendiri"><?= e(kwhFmt($r['own_kwh'])) ?> kWh</td>
            <td class="num" data-label="Bersama"><?= e(kwhFmt($r['shared_kwh'])) ?> kWh</td>
            <td data-label="Bagian">
              <div class="bar" role="img" aria-label="<?= e(number_format($r['percent'], 1, ',', '.')) ?> persen">
                <i style="width: <?= $maxAmount > 0 ? e(round($r['amount'] / $maxAmount * 100, 1)) : 0 ?>%"></i>
              </div>
              <small><?= e(number_format($r['percent'], 1, ',', '.')) ?>%</small>
            </td>
            <td class="num strong" data-label="Bayar"><?= e(rp($r['amount'])) ?></td>
            <td class="num diff <?= $r['vs_equal'] > 0 ? 'up' : ($r['vs_equal'] < 0 ? 'down' : '') ?>" data-label="vs bagi rata"><?= e(signedRp($r['vs_equal'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="note">“vs bagi rata” membandingkan dengan pembagian sama rata (<?= e(rp($result['equal'])) ?> per kamar). Hijau = lebih murah dari bagi rata, merah = lebih mahal.</p>
    <pre id="ringkasan" hidden><?= e(Calculator::summaryText($result)) ?></pre>

    <details>
      <summary>Bagaimana ini dihitung?</summary>
      <ol>
        <li>Tiap alat: <code>watt × jumlah × jam/hari × <?= e($result['days']) ?> hari ÷ 1000</code> = kWh per bulan.</li>
        <li>Pemakaian bersama (<?= e(kwhFmt($result['shared_kwh'])) ?> kWh) dibagi sama rata ke semua kamar.</li>
        <li>Biaya tetap (<?= e(rp($result['fixed'])) ?>) dibagi sama rata.</li>
        <li>Sisa tagihan dibagi sebanding dengan kWh tiap kamar. Hasil dibulatkan ke rupiah, jumlah akhir selalu pas dengan total tagihan.</li>
      </ol>
    </details>
  </section>
  <?php endif; ?>

  <form method="post" action="#hasil" id="form" autocomplete="off">
    <h2 class="section-title">1. Data tagihan</h2>
    <div class="card grid-3">
      <label><span>Total tagihan bulan ini (Rp)</span>
        <input type="text" name="total" value="<?= e($state['total']) ?>" inputmode="numeric" placeholder="520000" required></label>
      <label><span>Biaya tetap, dibagi rata (Rp)</span>
        <input type="text" name="fixed" value="<?= e($state['fixed']) ?>" inputmode="numeric" placeholder="0"></label>
      <label><span>Jumlah hari</span>
        <input type="number" name="days" value="<?= e($state['days']) ?>" min="1" max="31" step="1" required></label>
    </div>

    <h2 class="section-title">2. Pemakaian bersama</h2>
    <p class="hint">Lampu lorong, pompa air, dan alat lain yang dipakai semua orang. Dibagi sama rata.</p>
    <div class="card">
      <div class="items" data-prefix="shared">
        <?php foreach (array_values($state['shared']) as $i => $it) { echo itemRow('shared', $i, $it); } ?>
      </div>
      <button type="button" class="ghost" data-add="item">+ Tambah alat bersama</button>
    </div>

    <h2 class="section-title">3. Alat listrik tiap kamar</h2>
    <p class="hint">Isi daya (watt) dari label alat. Jam/hari adalah perkiraan lama menyala dalam sehari; boleh desimal (0,5 = 30 menit).</p>
    <div id="rooms">
      <?php foreach (array_values($state['rooms']) as $r => $room) { echo roomBlock($r, $room); } ?>
    </div>
    <button type="button" class="ghost add-room" data-add="room">+ Tambah kamar</button>

    <div class="actions">
      <button type="submit" class="primary">Hitung pembagian</button>
      <a class="ghost-link" href="index.php">Kembalikan data contoh</a>
    </div>
  </form>

  <section class="card history" aria-labelledby="riwayat-judul">
    <h2 id="riwayat-judul">Riwayat perhitungan tersimpan</h2>
    <?php if (!$history): ?>
      <p class="hint">Belum ada perhitungan tersimpan. Klik <strong>Hitung pembagian</strong> untuk menyimpannya ke database.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>#</th><th>Tanggal</th><th class="num">Total tagihan</th><th class="num">Hari</th><th></th></tr>
          </thead>
          <tbody>
          <?php foreach ($history as $h): ?>
            <tr>
              <td data-label="#"><?= e($h['id']) ?></td>
              <td data-label="Tanggal"><?= e($h['dibuat_pada']) ?></td>
              <td class="num" data-label="Total tagihan"><?= e(rp((int) $h['total'])) ?></td>
              <td class="num" data-label="Hari"><?= e($h['hari']) ?></td>
              <td><a class="ghost-link" href="index.php?riwayat=<?= e($h['id']) ?>#hasil">Lihat</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</main>

<footer class="wrap foot">
  <p>Perhitungan berupa estimasi dari data yang dimasukkan, bukan pengukuran meteran. Setiap perhitungan yang valid disimpan ke database MariaDB/MySQL Laragon (lihat riwayat di atas).</p>
</footer>

<template id="tpl-item"><?= itemRow('__P__', '__I__', $emptyItem) ?></template>
<template id="tpl-room"><?= roomBlock('__R__', ['name' => '', 'items' => [$emptyItem]]) ?></template>
<script src="assets/app.js"></script>
</body>
</html>
