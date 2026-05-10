<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php'); exit;
}
require 'db.php';
$uid = $_SESSION['user_id'];
 $isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

// tambahkan flag untuk pakai storage lokal (set true untuk menyimpan ke file JSON)
$USE_LOCAL_STORAGE = true;
if($USE_LOCAL_STORAGE){
    require_once __DIR__ . '/teachers_storage.php';
}

// helper cek tabel (reuse pattern)
function table_exists($conn, $name){
    $res = $conn->query("SHOW TABLES LIKE '".$conn->real_escape_string($name)."'");
    return $res && $res->num_rows>0;
}

// --- tambah / edit / hapus handler ---
$err = '';
$success = '';
$editing = null;

// jika memilih storage lokal, gunakan fungsi file-based, else gunakan DB existing logic
if($USE_LOCAL_STORAGE){
    // Hapus jika diminta (file storage)
    if(isset($_GET['delete'])){
        if(!$isAdmin){ $err = 'Akses ditolak.'; }
        else {
          $del_id = (int)$_GET['delete'];
        if(delete_teacher($del_id)){
            header('Location: /Projek_kik_tim_1/data_guru.php?msg=deleted'); exit;
        } else {
            $err = 'Gagal menghapus data (local storage).';
        }
        }
    }

    // Ambil data untuk edit jika diminta (file storage)
    if(isset($_GET['edit'])){
        $edit_id = (int)$_GET['edit'];
        if($isAdmin){
          $editing = find_teacher($edit_id);
        } else {
          $err = 'Akses ditolak.';
        }
    }

    // Proses POST add/update (file storage)
    if($_SERVER['REQUEST_METHOD']==='POST'){
        $act = $_POST['action'] ?? 'add';
        if(!$isAdmin){ $err = 'Akses ditolak.'; }
        else {
        $name = trim($_POST['name'] ?? '');
        $nip = trim($_POST['nip'] ?? '');
        $subject = trim($_POST['subject'] ?? '');

        if($name=='' || $nip=='' || $subject=='') {
            $err = 'Lengkapi semua field.';
            $editing = ['name'=>$name,'nip'=>$nip,'subject'=>$subject];
        } else {
            if($act === 'add'){
                $id = add_teacher(['name'=>$name,'nip'=>$nip,'subject'=>$subject]);
                if($id !== false){
                    header('Location: /Projek_kik_tim_1/data_guru.php?msg=added'); exit;
                } else {
                    $err = 'Gagal menambahkan (local storage).';
                    $editing = ['name'=>$name,'nip'=>$nip,'subject'=>$subject];
                }
            } elseif($act === 'update' && !empty($_POST['id'])){
                $id = (int)$_POST['id'];
                if(update_teacher($id, ['name'=>$name,'nip'=>$nip,'subject'=>$subject])){
                    header('Location: /Projek_kik_tim_1/data_guru.php?msg=updated'); exit;
                } else {
                    $err = 'Gagal memperbarui (local storage).';
                    $editing = ['id'=>$id,'name'=>$name,'nip'=>$nip,'subject'=>$subject];
                }
            }
        }
        }
    }
} else {
    if(table_exists($conn, 'teachers')) {
        // Hapus jika diminta
        if(isset($_GET['delete'])){
          if(!$isAdmin){ $err = 'Akses ditolak.'; }
          else {
            $del_id = (int)$_GET['delete'];
            $stmt = $conn->prepare("DELETE FROM teachers WHERE id = ?");
            if($stmt){
                $stmt->bind_param('i',$del_id);
                if($stmt->execute()){
                    header('Location: /Projek_kik_tim_1/data_guru.php?msg=deleted'); exit;
                } else {
                    $err = 'Gagal menghapus data: ' . htmlspecialchars($stmt->error . ' / ' . $conn->error);
                }
            } else {
                $err = 'Gagal menyiapkan query hapus: ' . htmlspecialchars($conn->error);
            }
          }
        }

        // Ambil data untuk edit jika diminta
        if(isset($_GET['edit'])){
          if(!$isAdmin){ $err = 'Akses ditolak.'; }
          else {
            $edit_id = (int)$_GET['edit'];
            $s = $conn->prepare("SELECT id,name,nip,subject FROM teachers WHERE id = ?");
            if($s){ $s->bind_param('i',$edit_id); $s->execute(); $res = $s->get_result(); $editing = $res->fetch_assoc(); }
          }
        }

        // Proses POST add/update
        if($_SERVER['REQUEST_METHOD']==='POST'){
            $act = $_POST['action'] ?? 'add';
            $name = trim($_POST['name'] ?? '');
            $nip = trim($_POST['nip'] ?? '');
            $subject = trim($_POST['subject'] ?? '');

            if($name=='' || $nip=='' || $subject=='') {
                $err = 'Lengkapi semua field.';
                // keep form open and prefill with posted values
                $editing = ['name'=>$name,'nip'=>$nip,'subject'=>$subject];
            } else {
                if($act === 'add'){
                    $ins = $conn->prepare("INSERT INTO teachers (name,nip,subject) VALUES (?,?,?)");
                    if($ins){
                        $ins->bind_param('sss',$name,$nip,$subject);
                        if($ins->execute()){
                            header('Location: /Projek_kik_tim_1/data_guru.php?msg=added'); exit;
                        } else {
                            $err='Gagal menambahkan: ' . htmlspecialchars($ins->error . ' / ' . $conn->error);
                            $editing = ['name'=>$name,'nip'=>$nip,'subject'=>$subject];
                        }
                    } else {
                        $err='Gagal menyiapkan query: ' . htmlspecialchars($conn->error);
                        $editing = ['name'=>$name,'nip'=>$nip,'subject'=>$subject];
                    }
                } elseif($act === 'update' && !empty($_POST['id'])){
                    $id = (int)$_POST['id'];
                    $up = $conn->prepare("UPDATE teachers SET name=?, nip=?, subject=? WHERE id=?");
                    if($up){
                        $up->bind_param('sssi',$name,$nip,$subject,$id);
                        if($up->execute()){
                            header('Location: /Projek_kik_tim_1/data_guru.php?msg=updated'); exit;
                        } else {
                            $err='Gagal memperbarui: ' . htmlspecialchars($up->error . ' / ' . $conn->error);
                            $editing = ['id'=>$id,'name'=>$name,'nip'=>$nip,'subject'=>$subject];
                        }
                    } else {
                        $err='Gagal menyiapkan query: ' . htmlspecialchars($conn->error);
                        $editing = ['id'=>$id,'name'=>$name,'nip'=>$nip,'subject'=>$subject];
                    }
                }
            }
        }
    }

    // Ambil list baris jika tabel ada
    $rows = [];
    $columns = [];
    $table_found = false;
    if(table_exists($conn, 'teachers')) {
        $table_found = true;
        $res = $conn->query("SELECT * FROM teachers ORDER BY name");
        while($r = $res->fetch_assoc()) $rows[] = $r;
        $columns = $res ? array_keys($rows[0] ?? []) : [];
    } elseif(table_exists($conn, 'users')) {
        $table_found = true;
        // gunakan SELECT * supaya tidak gagal jika beberapa kolom tidak ada
        $res = $conn->query("SELECT * FROM users WHERE role LIKE '%guru%' OR role LIKE '%teacher%' ORDER BY name");
        while($r = $res->fetch_assoc()) $rows[] = $r;
        $columns = $res ? array_keys($rows[0] ?? []) : [];
    }
}

// Jika menggunakan storage lokal, pastikan $rows berasal dari load_teachers()
if($USE_LOCAL_STORAGE){
    $rows = load_teachers();
    $table_found = true;
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Data Guru</title>
<link rel="stylesheet" href="/Projek_kik_tim_1/assets/style.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="icon">🏠</div>
    <div class="icon">🗓</div>
    <div class="icon">📋</div>
  </aside>

  <main class="main">
    <div class="container">
      <h2 class="page-title">Data Guru</h2>

      <div class="card">
        <?php
          // tampilkan pesan sukses dari redirect ?msg=
          if(isset($_GET['msg'])){
              $m = $_GET['msg'];
              if($m==='added') echo '<div class="note" style="background:#e6f7e6;padding:10px;border-radius:6px;color:#0a6b2b;margin-bottom:10px">Guru berhasil ditambahkan.</div>';
              if($m==='updated') echo '<div class="note" style="background:#e6f7e6;padding:10px;border-radius:6px;color:#0a6b2b;margin-bottom:10px">Data guru diperbarui.</div>';
              if($m==='deleted') echo '<div class="note" style="background:#e6f7e6;padding:10px;border-radius:6px;color:#0a6b2b;margin-bottom:10px">Data guru dihapus.</div>';
          }
        ?>
        <?php if($err): ?><div class="error"><?=htmlspecialchars($err)?></div><?php endif; ?>
        <?php if($success): ?><div class="note" style="background:#e6f7e6;padding:10px;border-radius:6px;color:#0a6b2b;margin-bottom:10px"><?=htmlspecialchars($success)?></div><?php endif; ?>

        <?php if(!$table_found): ?>
          <p class="note">Tabel data guru tidak ditemukan di database. Pastikan tabel <strong>teachers</strong> atau <strong>users</strong> tersedia.</p>
        <?php else: ?>
          <?php if($isAdmin): ?>
          <div style="display:flex;justify-content:flex-start;align-items:center;margin-bottom:14px">
            <button class="add-btn" id="btnAdd">+ Tambah Guru</button>
          </div>

          <div class="form-panel <?= $editing ? 'active' : '' ?>" id="formPanel">
            <form method="post" action="/Projek_kik_tim_1/data_guru.php">
              <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
              <?php if($editing): ?><input type="hidden" name="id" value="<?=htmlspecialchars($editing['id'])?>"><?php endif; ?>

              <div class="row">
                <label>Nama</label>
                <input type="text" name="name" value="<?=htmlspecialchars($editing['name'] ?? '')?>">
              </div>
              <div class="row">
                <label>NIP</label>
                <input type="text" name="nip" value="<?=htmlspecialchars($editing['nip'] ?? '')?>">
              </div>
              <div class="row">
                <label>Mata Pelajaran</label>
                <input type="text" name="subject" value="<?=htmlspecialchars($editing['subject'] ?? '')?>">
              </div>
              <div style="display:flex;gap:10px;align-items:center">
                <button class="add-btn" type="submit"><?= $editing ? 'Simpan Perubahan' : 'Simpan Guru' ?></button>
                <button type="button" class="btn" id="btnCancel">Batal</button>
              </div>
            </form>
          </div>
          <?php endif; ?>

          <div class="table-wrap">
            <table class="tbl">
              <thead>
                <tr>
                  <th>Nama</th>
                  <th>NIP</th>
                  <th>Mata Pelajaran</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($rows as $r): ?>
                  <tr>
                    <td><strong class="name-cell"><?=htmlspecialchars($r['name'] ?? '')?></strong></td>
                    <?php
                      // tampilkan NIP dengan line-break jika berisi spasi / beberapa entri
                      $nip_raw = $r['nip'] ?? ($r['email'] ?? '');
                      $nip_html = $nip_raw ? preg_replace('/\s+/', '<br>', htmlspecialchars($nip_raw)) : '';
                    ?>
                    <td class="nip"><?= $nip_html ?></td>
                    <td><?=htmlspecialchars($r['subject'] ?? ($r['role'] ?? ''))?></td>
                    <td>
                      <div class="table-actions">
                        <?php
                          // show actions when record has id (works for local storage or DB)
                          if(isset($r['id'])){
                            if($isAdmin){
                        ?>
                          <a class="btn-edit" href="/Projek_kik_tim_1/data_guru.php?edit=<?=urlencode($r['id'])?>">Edit</a>
                          <a class="btn-delete" href="/Projek_kik_tim_1/data_guru.php?delete=<?=urlencode($r['id'])?>" onclick="return confirm('Hapus data guru ini?')">Hapus</a>
                        <?php
                            } else {
                              echo '-';
                            }
                          } else {
                            echo '-';
                          }
                        ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

        <div style="margin-top:12px">
          <?php $back = '/Projek_kik_tim_1/dashboard_guru.php'; if($isAdmin) $back = '/Projek_kik_tim_1/dashboard_admin.php'; ?>
          <a class="btn" href="<?=htmlspecialchars($back)?>">Kembali ke Dashboard</a>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
var btnAdd = document.getElementById('btnAdd');
var btnCancel = document.getElementById('btnCancel');
var formPanel = document.getElementById('formPanel');
if(btnAdd && formPanel){
  btnAdd.addEventListener('click', function(){ formPanel.classList.toggle('active'); });
}
if(btnCancel && formPanel){
  btnCancel.addEventListener('click', function(){ formPanel.classList.remove('active'); });
}
</script>
</body>
</html>
