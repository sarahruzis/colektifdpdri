<?php
session_start();

// Session timeout (30 menit)
$session_timeout = 1800;
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $session_timeout) {
        session_unset();
        session_destroy();
        header("Location: ../login.php");
        exit();
    } else {
        $_SESSION['last_activity'] = time();
    }
} else {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] == 'user') {
    header("Location: ../setjen/setjen_dashboard.php");
    exit();
}

require_once "../include/koneksi.php";

// Ambil informasi user login
$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($koneksi, $query);
if (!$result) {
    die("Query error: " . mysqli_error($koneksi));
}
$user = mysqli_fetch_assoc($result);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Colektif</title>

    <!-- Fonts & Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css" />
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,300,400,600,700,800,900" rel="stylesheet" />

    <!-- Styles -->
    <link href="../css/sb-admin-2.css" rel="stylesheet">
    <link href="../vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">

    <style>
        .badge {
            padding: 8px 12px;
            border-radius: 4px;
            display: inline-block;
            font-weight: 600;
            min-width: 140px;
        }

        .badge-secondary {
            background-color: #6c757d;
            color: white;
        }

        .btn-action {
            margin: 2px;
            border-radius: 4px;
            display: inline-block;
            font-weight: 600;
            min-width: 100px;
        }
    </style>
</head>

<body id="page-top">
    <div id="wrapper">
        <?php require_once('../include/navbar_admin.php') ?>
        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">
                <?php require_once('../include/topbar_admin.php') ?>
                <div class="container-fluid">

                    <!-- Page Heading -->
                    <h1 class="h3 mb-2 text-gray-800">Daftar Berkas Masuk</h1>
                    <!-- Notifikasi -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?= $_SESSION['success']; ?>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <?php unset($_SESSION['success']); ?>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?= $_SESSION['error']; ?>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>
                    <!-- DataTales Example -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Data Daftar Berkas Masuk</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th class="text-center">Tanggal Masuk</th>
                                            <th class="text-center">Nomor Berkas</th>
                                            <th class="text-center">Nomor SPP</th>
                                            <th class="text-center">Unit Kerja</th>
                                            <th class="text-center">Nama Pengolah</th>
                                            <th class="text-center">Keterangan</th>
                                            <th class="text-center">Status</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Query tanpa CTE: ambil status terakhir per berkas
                                        $query = "
                                        SELECT b.*,
                                                COALESCE(sb.tahap, 'masuk') AS tahap_terkini,
                                                sb.urutan AS urutan_terkini,
                                                sb.waktu  AS waktu_status
                                        FROM berkas b
                                        LEFT JOIN status_berkas sb
                                            ON sb.id = (
                                            SELECT s1.id
                                            FROM status_berkas s1
                                            WHERE s1.berkas_id = b.id
                                            ORDER BY s1.waktu DESC, s1.id DESC
                                            LIMIT 1
                                            )
                                        ORDER BY b.created_at DESC
                                        ";
                                        $result = mysqli_query($koneksi, $query);
                                        if (!$result) {
                                        echo "<tr><td colspan='8' class='text-center text-danger'>Query error: " . htmlspecialchars(mysqli_error($koneksi)) . "</td></tr>";
                                        } else {
                                        while ($row = mysqli_fetch_assoc($result)) {
                                            // Map badge dari tahap_terkini
                                            $tahap = strtolower($row['tahap_terkini'] ?? '');
                                            switch ($tahap) {
                                            case 'final':
                                                $badgeClass = 'badge-success';
                                                $statusText = 'Selesai (Final)';
                                                break;
                                            case 'keluar':
                                                $badgeClass = 'badge-danger';
                                                $statusText = 'Revisi Keluar';
                                                break;
                                            case 'masuk':
                                            default:
                                                $badgeClass = 'badge-warning';
                                                $statusText = 'Dalam Verifikasi';
                                                break;
                                            }

                                            echo "<tr>";
                                            echo "<td>" . date('d F Y, H:i:s', strtotime($row['created_at'])) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['nomor_berkas']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['nomor_spp']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['unit_kerja']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['nama_pengolah']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['keterangan']) . "</td>";
                                            echo "<td class='text-center'><span class='badge {$badgeClass}'>" . $statusText . "</span></td>";

                                            // Kolom Aksi
                                            echo "<td class='text-center'>";
                                            echo "<a href='edit_berkas.php?id=" . (int)$row['id'] . "' class='btn btn-warning btn-sm btn-action' title='Edit'><i class='fa-solid fa-pen-to-square'></i></a> ";
                                            echo "<a href='hapus_berkas.php?id=" . (int)$row['id'] . "' class='btn btn-danger btn-sm btn-action' onclick='return confirmDelete()' title='Hapus'><i class='fa-solid fa-trash'></i></a> ";
                                            echo "<a href='detail_berkas.php?id=" . (int)$row['id'] . "' class='btn btn-info btn-sm btn-action' title='Detail'><i class='fa-solid fa-eye'></i></a> ";

                                            // TOMBOL KONDISIONAL (sesuai tahap)
                                            if ($tahap === 'masuk' || $tahap === '') {
                                            // Revisi (keluar)
                                            echo "<button
                                                    class='btn btn-primary btn-sm btn-action'
                                                    data-toggle='modal'
                                                    data-target='#modalRevisiKeluar'
                                                    data-id='" . (int)$row['id'] . "'
                                                    title='Tandai Revisi (Berkas Keluar)'>
                                                    Revisi
                                                    </button>";
                                            } elseif ($tahap === 'keluar') {
                                            // Berkas Kembali (masuk)
                                            echo "<button
                                                    class='btn btn-success btn-sm btn-action'
                                                    data-toggle='modal'
                                                    data-target='#modalBerkasKembali'
                                                    data-id='" . (int)$row['id'] . "'
                                                    title='Tandai Berkas Kembali (Masuk)'>
                                                    Berkas Kembali
                                                    </button>";
                                            }
                                            // tahap 'final' → tidak ada tombol tambahan

                                            echo "</td>";
                                            echo "</tr>";
                                        }
                                        mysqli_free_result($result);
                                        }
                                        ?>
                                        </tbody>

                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top"><i class="fas fa-angle-up"></i></a>

    <!-- Scripts -->
    <script src="../vendor/jquery/jquery.min.js"></script>
    <script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="../vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="../vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="../vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <script src="../js/sb-admin-2.min.js"></script>
    <script>
        function confirmDelete() {
            return confirm("Apakah Anda yakin ingin menghapus berkas ini? Tindakan ini tidak dapat dibatalkan.");
        }

        $(document).ready(function() {
            $('#dataTable').DataTable({
                "pageLength": 10,
                "ordering": true,
                "searching": true
            });
        });
    </script>
    <script>
    $('#modalRevisiKeluar, #modalBerkasKembali').on('show.bs.modal', function (e) {
        const button = $(e.relatedTarget);        // tombol yang diklik
        const berkasId = button.data('id');       // ambil data-id dari tombol

        console.log("Berkas ID dari tombol:", berkasId); // DEBUG

        $(this).find('input[name="berkas_id"]').val(berkasId);

        // cek apakah hidden input terisi
        console.log("Nilai hidden input:", $(this).find('input[name="berkas_id"]').val());
    });
    </script>




    <!-- Modal: Revisi (Berkas Keluar) -->
    <div class="modal fade" id="modalRevisiKeluar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <form method="post" action="revisi_keluar.php">
        <div class="modal-header">
            <h5 class="modal-title">Revisi (Berkas Keluar)</h5>
            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="berkas_id" value="">
            <small class="text-muted d-block mb-2">ID berkas: <span class="debug-id"></span></small>
            <div class="form-group">
            <label>Catatan Revisi</label>
            <textarea name="catatan_revisi" class="form-control" required></textarea>
            </div>
            <div class="form-group">
            <label>Nama</label>
            <input type="text" name="nama" class="form-control" required>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
        </form>
    </div></div>
    </div>

    <!-- Modal: Berkas Kembali (Revisi Masuk) -->
    <div class="modal fade" id="modalBerkasKembali" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <form method="post" action="berkas_kembali.php">
        <div class="modal-header">
            <h5 class="modal-title">Berkas Kembali (Revisi Masuk)</h5>
            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="berkas_id" value="">
            <div class="form-group">
            <label>Tanggal Kembali</label>
            <input type="datetime-local" name="tanggal_kembali" class="form-control" required>
            </div>
            <div class="form-group">
            <label>Nama</label>
            <input type="text" name="nama" class="form-control" required>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-success">Simpan</button>
        </div>
        </form>
    </div></div>
    </div>


    <script>
    // Handle berkas_id for both modals separately
    $(document).on('show.bs.modal', '#modalRevisiKeluar', function(e) {
        const button = $(e.relatedTarget);
        const berkasId = button.data('id');
        $(this).find('input[name="berkas_id"]').val(berkasId);
        console.log('RevisiKeluar berkas_id:', berkasId);
    });

    $(document).on('show.bs.modal', '#modalBerkasKembali', function(e) {
        const button = $(e.relatedTarget);
        const berkasId = button.data('id');
        $(this).find('input[name="berkas_id"]').val(berkasId);
        console.log('BerkasKembali berkas_id:', berkasId);
    });
    </script>

</body>
</html>