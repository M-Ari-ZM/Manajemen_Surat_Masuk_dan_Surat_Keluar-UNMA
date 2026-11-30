<?php
require_once '../../config/helpers.php';
requireRole([1, 2]); // Super Admin (1) & Administrator (2)
include_once '../../config/koneksi.php';

// Tentukan tab aktif
$allowed_tabs = ['user'];
if ((int)$_SESSION['admin'] === 1) {
    array_unshift($allowed_tabs, 'instansi');
    $allowed_tabs[] = 'backup';
    $allowed_tabs[] = 'restore';
}

$default_tab = ((int)$_SESSION['admin'] === 1) ? 'instansi' : 'user';
$tab = isset($_GET['tab']) && in_array($_GET['tab'], $allowed_tabs, true) ? $_GET['tab'] : $default_tab;

// Handle POST Backup langsung di tab ini jika tab=backup
$backup_success = false;
$backup_file = '';
if ($tab === 'backup' && isset($_POST['backup'])) {
    $backup_file = date("Y-m-d_His") . '.sql';
    
    function run_backup($host, $user, $pass, $dbname, $nama_file) {
        $db = new mysqli($host, $user, $pass, $dbname);
        if ($db->connect_error) return false;
        $return = '';
        $db->query("SET NAMES 'utf8'");
        $tables = [];
        $res = $db->query("SHOW TABLES");
        while ($row = $res->fetch_row()) {
            $tables[] = $row[0];
        }
        foreach ($tables as $table) {
            $result = $db->query("SELECT * FROM `$table`");
            $return .= "DROP TABLE IF EXISTS `$table`;\n";
            $row2 = $db->query("SHOW CREATE TABLE `$table`")->fetch_row();
            $return .= $row2[1] . ";\n\n";
            while ($row = $result->fetch_assoc()) {
                $values = [];
                foreach ($row as $val) {
                    $values[] = is_null($val) ? "NULL" : "'" . $db->real_escape_string($val) . "'";
                }
                $return .= "INSERT INTO `$table` VALUES(" . implode(',', $values) . ");\n";
            }
            $return .= "\n\n";
        }
        $folder = '../../backup/';
        if (!is_dir($folder)) mkdir($folder, 0777, true);
        file_put_contents($folder . $nama_file, $return);
        $db->close();
        return true;
    }

    if (run_backup($host, $username, $password, $database, $backup_file)) {
        $backup_success = true;
    }
}

// Handle Download file SQL dari tab backup
if ($tab === 'backup' && isset($_REQUEST['download_file'])) {
    $file = "../../backup/" . basename($_REQUEST['download_file']);
    if (file_exists($file)) {
        if (ob_get_level()) ob_end_clean();
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename=' . basename($file));
        header('Content-Length: ' . filesize($file));
        flush();
        readfile($file);
        exit;
    }
}

// Handle POST Restore jika tab=restore
if ($tab === 'restore' && isset($_POST['restore'])) {
    $idUser = (int)($_SESSION['id_user'] ?? 0);
    $inputPassword = $_POST['password'] ?? '';
    $stmtUser = $koneksi->prepare("SELECT password FROM tbl_user WHERE id_user = ?");
    $stmtUser->bind_param("i", $idUser);
    $stmtUser->execute();
    $resUser = $stmtUser->get_result()->fetch_assoc();

    $passwordValid = $resUser && (password_verify($inputPassword, $resUser['password']) || md5($inputPassword) === $resUser['password']);
    if (!$passwordValid) {
        $_SESSION['errUpload'] = 'Password konfirmasi salah! Restore dibatalkan.';
    } else {
        $file = $_FILES['file'] ?? null;
        if ($file && strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) === 'sql') {
            $destination = '../../backup/' . date('Ymd_His') . '_' . basename($file['name']);
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $db = new mysqli($host, $username, $password, $database);
                $sqlContent = file_get_contents($destination);
                if ($db->multi_query($sqlContent)) {
                    do { $db->store_result(); } while ($db->next_result());
                    $_SESSION['succRestore'] = 'Restore database berhasil dieksekusi.';
                } else {
                    $_SESSION['errUpload'] = 'Gagal mengeksekusi SQL: ' . $db->error;
                }
                $db->close();
            } else {
                $_SESSION['errUpload'] = 'Gagal mengupload file ke folder backup.';
            }
        } else {
            $_SESSION['errUpload'] = 'Format file harus .sql';
        }
    }
    header("Location: index.php?tab=restore");
    exit;
}

include '../../layouts/header.php';
include '../../layouts/navbar.php';
include '../../layouts/sidebar.php';
?>

<div class="content-wrapper">
  <!-- Content Header -->
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-sliders-h mr-2"></i> Pengaturan Sistem</h1>
        </div>
      </div>
    </div>
  </div>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">

      <!-- Alert Notifikasi General -->
      <?php if (isset($_GET['info'])): ?>
        <?php if ($_GET['info'] == "simpan" || $_GET['info'] == "update" || $_GET['info'] == "hapus"): ?>
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="icon fas fa-check"></i>
            <?= $_GET['info'] == "hapus" ? "Data berhasil dihapus." : ($_GET['info'] == "simpan" ? "Data berhasil disimpan." : "Data berhasil diperbarui."); ?>
            <button type="button" class="close" data-dismiss="alert">&times;</button>
          </div>
        <?php elseif ($_GET['info'] == "noaction"): ?>
          <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="icon fas fa-exclamation-triangle"></i> Akun Super Admin tidak dapat diubah atau dihapus.
            <button type="button" class="close" data-dismiss="alert">&times;</button>
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <!-- Card Pengaturan dengan Nav Tabs di Atas -->
      <div class="card card-primary card-outline card-outline-tabs shadow-sm">
        <div class="card-header p-0 border-bottom-0">
          <ul class="nav nav-tabs" id="settingsTab" role="tablist">
            <?php if ((int)$_SESSION['admin'] === 1): ?>
              <li class="nav-item">
                <a class="nav-link <?= $tab === 'instansi' ? 'active' : '' ?>" href="index.php?tab=instansi">
                  <i class="fas fa-university mr-1"></i> Profil Instansi
                </a>
              </li>
            <?php endif; ?>

            <li class="nav-item">
              <a class="nav-link <?= $tab === 'user' ? 'active' : '' ?>" href="index.php?tab=user">
                <i class="fas fa-users mr-1"></i> Manajemen Pengguna
              </a>
            </li>

            <?php if ((int)$_SESSION['admin'] === 1): ?>
              <li class="nav-item">
                <a class="nav-link <?= $tab === 'backup' ? 'active' : '' ?>" href="index.php?tab=backup">
                  <i class="fas fa-database mr-1"></i> Backup Database
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link <?= $tab === 'restore' ? 'active' : '' ?>" href="index.php?tab=restore">
                  <i class="fas fa-history mr-1"></i> Restore Database
                </a>
              </li>
            <?php endif; ?>
          </ul>
        </div>

        <div class="card-body">
          <div class="tab-content" id="settingsTabContent">

            <!-- ============================================== -->
            <!-- TAB 1: PROFIL INSTANSI                        -->
            <!-- ============================================== -->
            <?php if ($tab === 'instansi' && (int)$_SESSION['admin'] === 1): ?>
              <?php
              $qInstansi = mysqli_query($koneksi, "SELECT * FROM tbl_instansi LIMIT 1");
              $dataInstan = mysqli_fetch_assoc($qInstansi) ?: [];
              ?>
              <form method="POST" action="../master/instansi/svinstan.php" enctype="multipart/form-data">
                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label>Nama Instansi</label>
                      <input type="text" name="nama" value="<?= e($dataInstan['nama'] ?? ''); ?>" class="form-control" placeholder="Nama Instansi" required>
                    </div>
                    <div class="form-group">
                      <label>Alamat</label>
                      <input type="text" name="alamat" value="<?= e($dataInstan['alamat'] ?? ''); ?>" class="form-control" placeholder="Alamat">
                    </div>
                    <div class="form-group">
                      <label>Website</label>
                      <input type="text" name="website" value="<?= e($dataInstan['website'] ?? ''); ?>" class="form-control" placeholder="Website">
                    </div>
                  </div>

                  <div class="col-md-6">
                    <div class="form-group">
                      <label>Nama Fakultas / Institusi</label>
                      <input type="text" name="institusi" value="<?= e($dataInstan['institusi'] ?? ''); ?>" class="form-control" placeholder="Fakultas / Institusi">
                    </div>
                    <div class="form-group">
                      <label>Nama Pimpinan / Dekan</label>
                      <input type="text" name="kepsek" value="<?= e($dataInstan['kepsek'] ?? ''); ?>" class="form-control" placeholder="Nama Pimpinan">
                    </div>
                    <div class="form-group">
                      <label>NIDN / NIP Pimpinan</label>
                      <input type="text" name="nidn" value="<?= e($dataInstan['nidn'] ?? ''); ?>" class="form-control" placeholder="NIDN / NIP">
                    </div>
                    <div class="form-group">
                      <label>Email Instansi</label>
                      <input type="email" name="email" value="<?= e($dataInstan['email'] ?? ''); ?>" class="form-control" placeholder="Email Instansi">
                    </div>
                  </div>
                </div>

                <div class="row align-items-center mt-2">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="fileLogo" class="font-weight-bold">Logo Instansi</label>
                      <div class="custom-file">
                        <input type="file" class="custom-file-input" id="fileLogo" name="file" accept=".jpg,.jpeg,.png">
                        <label class="custom-file-label" for="fileLogo"><?= e($dataInstan['logo'] ?? 'Pilih logo baru...'); ?></label>
                      </div>
                      <small class="form-text text-muted mt-1">*Format: JPG, JPEG, PNG (Maks 10MB).</small>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <?php if (!empty($dataInstan['logo']) && file_exists('../../upload/' . $dataInstan['logo'])): ?>
                      <img src="<?= $base_url ?>upload/<?= e($dataInstan['logo']); ?>" alt="Logo" class="img-thumbnail" style="max-height: 80px;">
                    <?php endif; ?>
                  </div>
                </div>

                <div class="mt-3">
                  <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan Pengaturan Instansi</button>
                </div>
              </form>

            <!-- ============================================== -->
            <!-- TAB 2: MANAJEMEN USER                         -->
            <!-- ============================================== -->
            <?php elseif ($tab === 'user'): ?>
              <?php
              $search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';
              $qUser = $search !== ''
                  ? mysqli_query($koneksi, "SELECT * FROM tbl_user WHERE username LIKE '%$search%' OR nip LIKE '%$search%' OR nama LIKE '%$search%'")
                  : mysqli_query($koneksi, "SELECT * FROM tbl_user");
              ?>
              <div class="d-flex justify-content-between align-items-center mb-3">
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modal-tambah-user">
                  <i class="fas fa-user-plus mr-1"></i> Tambah User Baru
                </button>

                <form method="GET" action="index.php" class="form-inline">
                  <input type="hidden" name="tab" value="user">
                  <div class="input-group input-group-sm">
                    <input type="text" class="form-control" name="search" placeholder="Cari username/nama..." value="<?= e($_GET['search'] ?? '') ?>">
                    <div class="input-group-append">
                      <button class="btn btn-default" type="submit"><i class="fas fa-search"></i></button>
                    </div>
                  </div>
                </form>
              </div>

              <div class="table-responsive">
                <table class="table table-bordered table-hover">
                  <thead class="thead-light">
                    <tr>
                      <th style="width: 50px;">No</th>
                      <th>Username</th>
                      <th>Nama & NIP</th>
                      <th>Level Akses</th>
                      <th style="width: 220px;">Tindakan</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $no = 1;
                    while ($usr = mysqli_fetch_assoc($qUser)):
                      $lvl = ((int)$usr['admin'] === 1) ? 'Super Admin' : (((int)$usr['admin'] === 2) ? 'Administrator' : 'User Biasa');
                      $badge = ((int)$usr['admin'] === 1) ? 'badge-danger' : (((int)$usr['admin'] === 2) ? 'badge-primary' : 'badge-secondary');
                    ?>
                      <tr>
                        <td><?= $no++; ?></td>
                        <td><strong><?= e($usr['username']); ?></strong></td>
                        <td><?= e($usr['nama']); ?><br><small class="text-muted">NIP: <?= e($usr['nip']); ?></small></td>
                        <td><span class="badge <?= $badge; ?>"><?= $lvl; ?></span></td>
                        <td>
                          <?php if ((int)$usr['admin'] !== 1): ?>
                            <button class="btn btn-warning btn-sm" data-toggle="modal" data-target="#modal-edit-user<?= $usr['id_user'] ?>">
                              <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-danger btn-sm" data-toggle="modal" data-target="#modal-hapus-user<?= $usr['id_user'] ?>">
                              <i class="fas fa-trash"></i> Hapus
                            </button>
                          <?php else: ?>
                            <span class="badge badge-light border">No Action</span>
                          <?php endif; ?>

                          <?php if ((int)$_SESSION['admin'] === 1): ?>
                            <button class="btn btn-info btn-sm" data-toggle="modal" data-target="#modal-pass-user<?= $usr['id_user'] ?>" title="Ganti Password">
                              <i class="fas fa-key"></i>
                            </button>
                          <?php endif; ?>
                        </td>
                      </tr>

                      <!-- Modal Edit User -->
                      <div class="modal fade" id="modal-edit-user<?= $usr['id_user']; ?>">
                        <div class="modal-dialog">
                          <div class="modal-content">
                            <form method="post" action="../master/user/actions/edituser.php">
                              <input type="hidden" name="id_user" value="<?= $usr['id_user']; ?>">
                              <div class="modal-header">
                                <h5 class="modal-title">Edit User: <?= e($usr['username']); ?></h5>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                              </div>
                              <div class="modal-body">
                                <div class="form-group">
                                  <label>Username</label>
                                  <input type="text" name="username" value="<?= e($usr['username']); ?>" class="form-control" required>
                                </div>
                                <div class="form-group">
                                  <label>Nama</label>
                                  <input type="text" name="nama" value="<?= e($usr['nama']); ?>" class="form-control" required>
                                </div>
                                <div class="form-group">
                                  <label>Level Akses</label>
                                  <select name="admin" class="form-control">
                                    <option value="2" <?= (int)$usr['admin'] === 2 ? 'selected' : ''; ?>>Administrator</option>
                                    <option value="3" <?= (int)$usr['admin'] === 3 ? 'selected' : ''; ?>>User Biasa</option>
                                  </select>
                                </div>
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                              </div>
                            </form>
                          </div>
                        </div>
                      </div>

                      <!-- Modal Hapus User -->
                      <div class="modal fade" id="modal-hapus-user<?= $usr['id_user']; ?>">
                        <div class="modal-dialog">
                          <div class="modal-content">
                            <form action="../master/user/actions/hapususer.php" method="post">
                              <input type="hidden" name="id_user" value="<?= $usr['id_user']; ?>">
                              <div class="modal-header">
                                <h5 class="modal-title">Konfirmasi Hapus User</h5>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                              </div>
                              <div class="modal-body">
                                <p>Apakah Anda yakin ingin menghapus user <strong><?= e($usr['username']); ?></strong>?</p>
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                              </div>
                            </form>
                          </div>
                        </div>
                      </div>

                      <!-- Modal Ganti Password Admin -->
                      <div class="modal fade" id="modal-pass-user<?= $usr['id_user']; ?>">
                        <div class="modal-dialog">
                          <div class="modal-content">
                            <form method="post" action="../auth/ubah_password.php">
                              <input type="hidden" name="id_user_password" value="<?= $usr['id_user']; ?>">
                              <div class="modal-header">
                                <h5 class="modal-title">Ubah Password: <?= e($usr['username']); ?></h5>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                              </div>
                              <div class="modal-body">
                                <div class="form-group">
                                  <label>Password Baru</label>
                                  <input type="password" name="password_baru_admin" class="form-control" required placeholder="Masukkan password baru">
                                </div>
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                <button type="submit" name="ubah_password_admin" class="btn btn-info">Ubah Password</button>
                              </div>
                            </form>
                          </div>
                        </div>
                      </div>
                    <?php endwhile; ?>
                  </tbody>
                </table>
              </div>

              <!-- Modal Tambah User -->
              <div class="modal fade" id="modal-tambah-user">
                <div class="modal-dialog">
                  <div class="modal-content">
                    <form method="post" action="../master/user/actions/tambahuser.php">
                      <div class="modal-header">
                        <h5 class="modal-title">Tambah User Baru</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                      </div>
                      <div class="modal-body">
                        <div class="form-group">
                          <label>Username</label>
                          <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="form-group">
                          <label>Password</label>
                          <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="form-group">
                          <label>Nama Lengkap</label>
                          <input type="text" class="form-control" name="nama" required>
                        </div>
                        <div class="form-group">
                          <label>NIP</label>
                          <input type="text" class="form-control" name="nip">
                        </div>
                        <div class="form-group">
                          <label>Tipe User</label>
                          <select name="admin" class="form-control">
                            <?php if ((int)$_SESSION['admin'] === 1): ?>
                              <option value="1">Super Admin</option>
                            <?php endif; ?>
                            <option value="2">Administrator</option>
                            <option value="3" selected>User Biasa</option>
                          </select>
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan User</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>

            <!-- ============================================== -->
            <!-- TAB 3: BACKUP DATABASE                        -->
            <!-- ============================================== -->
            <?php elseif ($tab === 'backup' && (int)$_SESSION['admin'] === 1): ?>
              <?php if ($backup_success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                  <i class="fas fa-check-circle mr-1"></i> Backup database berhasil dibuat: <strong><?= e($backup_file); ?></strong>
                  <a href="index.php?tab=backup&download_file=<?= urlencode($backup_file) ?>" class="btn btn-dark btn-sm ml-2">
                    <i class="fas fa-download mr-1"></i> Download Sekarang
                  </a>
                  <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
              <?php endif; ?>

              <div class="p-3">
                <h5><i class="fas fa-database text-primary mr-1"></i> Cadangkan Database Sistem</h5>
                <p class="text-muted">
                  Membuat snapshot database MySQL saat ini ke dalam format file <code>.sql</code>. Anda dapat mengunduh dan menyimpannya di tempat yang aman untuk mengantisipasi kehilangan data.
                </p>

                <form method="post" action="index.php?tab=backup">
                  <button type="submit" name="backup" class="btn btn-success btn-lg">
                    <i class="fas fa-cloud-download-alt mr-1"></i> Mulai Backup Database
                  </button>
                </form>
              </div>

            <!-- ============================================== -->
            <!-- TAB 4: RESTORE DATABASE                       -->
            <!-- ============================================== -->
            <?php elseif ($tab === 'restore' && (int)$_SESSION['admin'] === 1): ?>
              <?php if (isset($_SESSION['succRestore'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                  <i class="fas fa-check-circle mr-1"></i> <?= e($_SESSION['succRestore']); ?>
                  <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
                <?php unset($_SESSION['succRestore']); ?>
              <?php elseif (isset($_SESSION['errUpload'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                  <i class="fas fa-exclamation-circle mr-1"></i> <?= e($_SESSION['errUpload']); ?>
                  <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
                <?php unset($_SESSION['errUpload']); ?>
              <?php endif; ?>

              <div class="p-3">
                <div class="alert alert-warning">
                  <h5><i class="fas fa-exclamation-triangle mr-1"></i> Peringatan Penting!</h5>
                  Proses restore akan <strong>mengganti dan menimpa seluruh data saat ini</strong> dengan isi file SQL cadangan. Pastikan file backup valid.
                </div>

                <form method="post" action="index.php?tab=restore" enctype="multipart/form-data">
                  <div class="form-row align-items-end">
                    <div class="col-md-5">
                      <div class="form-group mb-md-0">
                        <label>Pilih File Cadangan (.sql)</label>
                        <div class="custom-file">
                          <input type="file" class="custom-file-input" id="fileRestore" name="file" accept=".sql" required>
                          <label class="custom-file-label" for="fileRestore">Pilih file .sql...</label>
                        </div>
                      </div>
                    </div>

                    <div class="col-md-4">
                      <div class="form-group mb-md-0">
                        <label>Konfirmasi Password Anda</label>
                        <input type="password" class="form-control" name="password" placeholder="Masukkan password login Anda" required>
                      </div>
                    </div>

                    <div class="col-md-3">
                      <button type="submit" name="restore" class="btn btn-warning btn-block" onclick="return confirm('Apakah Anda yakin ingin merestore database? Seluruh data saat ini akan ditimpa.')">
                        <i class="fas fa-history mr-1"></i> Jalankan Restore
                      </button>
                    </div>
                  </div>
                </form>
              </div>

            <?php endif; ?>

          </div>
        </div>
      </div>

    </div>
  </section>
</div>

<?php include '../../layouts/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const fileInputs = document.querySelectorAll('.custom-file-input');
  fileInputs.forEach(function(input) {
    input.addEventListener('change', function(e) {
      const fileName = e.target.files.length > 0 ? e.target.files[0].name : 'Pilih file...';
      const label = e.target.nextElementSibling;
      if (label) {
        label.textContent = fileName;
      }
    });
  });
});
</script>
