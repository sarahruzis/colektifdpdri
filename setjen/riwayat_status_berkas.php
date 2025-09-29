<?php
// --- Guard koneksi (gunakan koneksi dari induk bila ada) ---
if (!isset($koneksi)) {
    require_once __DIR__ . "/../include/koneksi.php"; // sesuaikan path jika perlu
}

// --- Helper escape (pakai yang sudah ada di induk bila tersedia) ---
if (!function_exists('e')) {
    function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

// --- Ambil berkasId (diutamakan dari variabel yang di-pass induk) ---
if (!isset($berkasId)) {
    $berkasId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
}
if (!$berkasId || $berkasId < 1) {
    // Jika tidak valid, cukup tampilkan card kosong yang informatif
    ?>
    <div class="card shadow mb-4">
      <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">History Perpindahan Berkas</h6>
      </div>
      <div class="card-body">
        <div class="alert alert-warning mb-0">
          Berkas tidak diketahui. History tidak dapat ditampilkan.
        </div>
      </div>
    </div>
    <?php
    return;
}

// --- Query data history ---
$history = [];
$sql = "SELECT id, berkas_id, tahap, urutan, waktu, catatan_revisi, nama
        FROM status_berkas
        WHERE berkas_id = ?
        ORDER BY COALESCE(urutan, 999999) ASC,
                 COALESCE(waktu, '1970-01-01 00:00:00') ASC";
if ($stmt = $koneksi->prepare($sql)) {
    $stmt->bind_param('i', $berkasId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $history[] = $row;
    }
    $stmt->close();
} else {
    // Jika prepare gagal, tampilkan pesan aman (tanpa detail error sensitif)
    ?>
    <div class="card shadow mb-4">
      <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">History Perpindahan Berkas</h6>
      </div>
      <div class="card-body">
        <div class="alert alert-danger mb-0">
          Gagal memuat data history.
        </div>
      </div>
    </div>
    <?php
    return;
}

// --- Mapping label tahap (opsional, sesuaikan kebutuhan Anda) ---
$tahapMap = [
    'SUBMIT'  => 'Diajukan',
    'VERIF'   => 'Verifikasi',
    'REVISI'  => 'Perlu Revisi',
    'APPROVE' => 'Disetujui',
    'SELESAI' => 'Selesai',
];
?>

<!-- Card History Perpindahan -->
<div class="card shadow mb-4">
  <div class="card-header py-3 d-flex align-items-center justify-content-between">
    <h6 class="m-0 font-weight-bold text-primary">History Perpindahan Berkas</h6>
    <?php if (!empty($history)): ?>
      <small class="text-muted">Total langkah: <?= count($history) ?></small>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <?php if (empty($history)): ?>
      <div class="alert alert-light border d-flex align-items-center mb-0">
        <i class="fas fa-info-circle mr-2"></i>
        Belum ada history untuk berkas ini.
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm table-striped table-hover">
          <thead class="thead-light">
            <tr>
              <th style="width: 80px;">Urutan</th>
              <th style="width: 160px;">Waktu</th>
              <th>Tahap</th>
              <th style="width: 220px;">Nama/Operator</th>
              <th>Catatan Revisi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($history as $h): ?>
              <tr>
                <td><?= e((string)$h['urutan']) ?></td>
                <td>
                  <?php
                    $w = $h['waktu'] ?? '';
                    echo e($w ? date('d M Y H:i', strtotime($w)) : '-');
                  ?>
                </td>
                <td><?= e($tahapMap[$h['tahap']] ?? (string)$h['tahap']) ?></td>
                <td><?= e((string)$h['nama']) ?></td>
                <td><?= nl2br(e((string)$h['catatan_revisi'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Timeline ringkas (opsional) -->
      <hr>
      <div class="mt-3">
        <h6 class="text-muted mb-3"><i class="fas fa-stream mr-1"></i>Timeline</h6>
        <ul class="list-unstyled">
          <?php foreach ($history as $h): ?>
            <li class="media mb-3">
              <div class="mr-3">
                <span class="badge badge-primary" style="min-width:48px;">
                  <?= e((string)$h['urutan']) ?>
                </span>
              </div>
              <div class="media-body">
                <div class="font-weight-bold">
                  <?php $w = $h['waktu'] ?? ''; ?>
                  <?= e($w ? date('d M Y H:i', strtotime($w)) : '-') ?> ·
                  <?= e($tahapMap[$h['tahap']] ?? (string)$h['tahap']) ?>
                </div>
                <div class="text-muted">Oleh: <?= e((string)$h['nama']) ?></div>
                <?php if (!empty($h['catatan_revisi'])): ?>
                  <div class="mt-1"><?= nl2br(e((string)$h['catatan_revisi'])) ?></div>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</div>
