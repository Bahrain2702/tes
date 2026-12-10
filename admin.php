<?php
declare(strict_types=1);
session_start();

$root = __DIR__;
$configFile = $root . '/config.php';
$dataDir = $root . '/data';
$uploadDir = $root . '/uploads';
$dataFile = $dataDir . '/news.json';

if (!is_dir($dataDir)) mkdir($dataDir, 0755, true);
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
if (!file_exists($dataFile)) file_put_contents($dataFile, "[]");

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function loadNews(string $file): array {
    $raw = @file_get_contents($file);
    $items = json_decode($raw ?: '[]', true);
    return is_array($items) ? $items : [];
}
function saveNews(string $file, array $items): void {
    file_put_contents($file, json_encode(array_values($items), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}
function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function checkCsrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403); exit('Permintaan tidak valid. Silakan kembali dan coba lagi.');
    }
}
function redirectTo(string $url): never { header('Location: ' . $url); exit; }

$config = file_exists($configFile) ? require $configFile : null;
$setupMode = !is_array($config);
$error = '';

if ($setupMode && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'setup') {
    checkCsrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (strlen($username) < 3 || strlen($password) < 10) {
        $error = 'Username minimal 3 karakter dan password minimal 10 karakter.';
    } else {
        $configData = [
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'site_name' => 'RE:INK',
        ];
        $php = "<?php\nreturn " . var_export($configData, true) . ";\n";
        if (file_put_contents($configFile, $php, LOCK_EX) === false) {
            $error = 'Tidak dapat membuat config.php. Periksa permission folder.';
        } else {
            redirectTo('admin.php');
        }
    }
}

if (!$setupMode) {
    if (isset($_GET['logout'])) {
        $_SESSION = [];
        session_destroy();
        redirectTo('admin.php');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
        checkCsrf();
        if (hash_equals((string)$config['username'], trim($_POST['username'] ?? '')) &&
            password_verify((string)($_POST['password'] ?? ''), (string)$config['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['logged_in'] = true;
            redirectTo('admin.php');
        }
        $error = 'Username atau password salah.';
    }
}
$loggedIn = !$setupMode && !empty($_SESSION['logged_in']);

if ($loggedIn && $_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['save','delete'], true)) {
    checkCsrf();
    $items = loadNews($dataFile);
    $action = $_POST['action'];

    if ($action === 'delete') {
        $id = (string)($_POST['id'] ?? '');
        foreach ($items as $i => $item) {
            if (($item['id'] ?? '') === $id) {
                if (!empty($item['image'])) {
                    $old = $uploadDir . '/' . basename($item['image']);
                    if (is_file($old)) @unlink($old);
                }
                unset($items[$i]);
                break;
            }
        }
        saveNews($dataFile, $items);
        redirectTo('admin.php?deleted=1');
    }

    $id = trim($_POST['id'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $date = trim($_POST['date'] ?? date('Y-m-d'));
    $category = $_POST['category'] ?? 'Announcements';
    $allowed = ['Projects','Blog','Announcements'];
    if (!in_array($category, $allowed, true)) $category = 'Announcements';
    $summary = trim($_POST['summary'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $url = trim($_POST['url'] ?? '');
    if ($title === '' || $content === '') {
        $error = 'Judul dan isi berita wajib diisi.';
    } else {
        $existing = null;
        foreach ($items as $item) if (($item['id'] ?? '') === $id) $existing = $item;
        $imageName = $existing['image'] ?? '';
        if (!empty($_FILES['image']['name'])) {
            $tmp = $_FILES['image']['tmp_name'];
            $size = (int)$_FILES['image']['size'];
            $mime = $tmp && is_uploaded_file($tmp) ? mime_content_type($tmp) : '';
            $exts = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            if (!isset($exts[$mime]) || $size > 5 * 1024 * 1024) {
                $error = 'Gambar harus JPG, PNG, atau WEBP dan maksimal 5 MB.';
            } else {
                $imageName = bin2hex(random_bytes(12)) . '.' . $exts[$mime];
                if (!move_uploaded_file($tmp, $uploadDir . '/' . $imageName)) {
                    $error = 'Upload gambar gagal.';
                } elseif (!empty($existing['image'])) {
                    $old = $uploadDir . '/' . basename($existing['image']);
                    if (is_file($old)) @unlink($old);
                }
            }
        }
        if ($error === '') {
            $record = [
                'id' => $id !== '' ? $id : bin2hex(random_bytes(8)),
                'title' => $title,
                'date' => $date,
                'category' => $category,
                'summary' => $summary,
                'content' => $content,
                'url' => $url,
                'image' => $imageName,
            ];
            $updated = false;
            foreach ($items as $i => $item) {
                if (($item['id'] ?? '') === $record['id']) { $items[$i] = $record; $updated = true; break; }
            }
            if (!$updated) $items[] = $record;
            usort($items, fn($a,$b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));
            saveNews($dataFile, $items);
            redirectTo('admin.php?saved=1');
        }
    }
}

$items = loadNews($dataFile);
$edit = null;
if ($loggedIn && isset($_GET['edit'])) {
    foreach ($items as $item) if (($item['id'] ?? '') === $_GET['edit']) $edit = $item;
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>RE:INK News Admin</title>
<style>
:root{--ink:#29251f;--gold:#b08d57;--paper:#f6f5f1;--line:#e7e1d8}
*{box-sizing:border-box}body{margin:0;background:var(--paper);color:var(--ink);font:15px/1.6 Arial,sans-serif}
header{background:#24211d;color:white;padding:18px 5%;display:flex;justify-content:space-between;align-items:center}
header b{letter-spacing:3px;font-size:20px}header a{color:#e8d4b2;text-decoration:none}
.wrap{max-width:1100px;margin:35px auto;padding:0 20px}.panel{background:white;border:1px solid var(--line);padding:26px;border-radius:8px;margin-bottom:24px}
h1,h2{margin-top:0}h1{font-size:27px}h2{font-size:20px}.muted{color:#81796e}.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
label{display:block;font-weight:bold;margin:12px 0 6px}input,select,textarea{width:100%;padding:12px;border:1px solid #d8d0c5;border-radius:4px;font:inherit;background:#fff}
textarea{min-height:130px;resize:vertical}.wide{grid-column:1/-1}.btn{display:inline-block;border:0;background:var(--gold);color:#fff;padding:11px 19px;border-radius:3px;text-decoration:none;cursor:pointer;font-weight:bold}
.btn.dark{background:#29251f}.btn.red{background:#9b4438}.actions{display:flex;gap:8px;flex-wrap:wrap}.item{display:flex;justify-content:space-between;gap:15px;align-items:center;border-top:1px solid var(--line);padding:15px 0}.item strong{display:block}.tag{font-size:12px;color:#8c6b3d}.notice{background:#f4eddf;padding:12px 15px;margin-bottom:16px;border-left:3px solid var(--gold)}.error{color:#a12e24}.preview{width:85px;height:65px;object-fit:cover;border-radius:4px}
@media(max-width:650px){.grid{grid-template-columns:1fr}.wide{grid-column:auto}.item{align-items:flex-start;flex-direction:column}.panel{padding:18px}}
</style>
</head>
<body>
<header><b>RE:INK <span style="font-weight:400;font-size:13px;letter-spacing:1px">NEWS ADMIN</span></b><a href="news.php" target="_blank">Lihat Website ↗</a></header>
<div class="wrap">
<?php if ($setupMode): ?>
<div class="panel" style="max-width:520px;margin:45px auto">
<h1>Setup Admin RE:INK</h1><p class="muted">Buat akun administrator. Halaman ini hanya muncul saat pertama kali digunakan.</p>
<?php if($error): ?><p class="error"><?=e($error)?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="setup">
<label>Username</label><input name="username" required minlength="3" value="admin">
<label>Password (minimal 10 karakter)</label><input type="password" name="password" required minlength="10">
<p><button class="btn">Buat Akun Admin</button></p></form>
</div>
<?php elseif(!$loggedIn): ?>
<div class="panel" style="max-width:440px;margin:55px auto">
<h1>Admin Login</h1><p class="muted">Kelola berita website RE:INK.</p>
<?php if($error): ?><p class="error"><?=e($error)?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="login">
<label>Username</label><input name="username" required autocomplete="username">
<label>Password</label><input type="password" name="password" required autocomplete="current-password">
<p><button class="btn">Login</button></p></form>
</div>
<?php else: ?>
<h1>News Management</h1><p class="muted">Tambah, edit, dan hapus berita yang tampil di website RE:INK.</p>
<?php if(isset($_GET['saved'])): ?><div class="notice">Berita berhasil disimpan.</div><?php endif; ?>
<?php if(isset($_GET['deleted'])): ?><div class="notice">Berita berhasil dihapus.</div><?php endif; ?>
<?php if($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?>
<div class="panel">
<h2><?=$edit ? 'Edit Berita' : 'Tambah Berita Baru'?></h2>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="save">
<input type="hidden" name="id" value="<?=e($edit['id'] ?? '')?>">
<div class="grid">
<div><label>Judul berita *</label><input name="title" required value="<?=e($edit['title'] ?? '')?>"></div>
<div><label>Tanggal *</label><input type="date" name="date" required value="<?=e($edit['date'] ?? date('Y-m-d'))?>"></div>
<div><label>Kategori</label><select name="category">
<?php foreach(['Projects','Blog','Announcements'] as $cat): ?><option value="<?=e($cat)?>" <?=($edit['category'] ?? 'Announcements')===$cat?'selected':''?>><?=e($cat)?></option><?php endforeach; ?>
</select></div>
<div><label>Link tujuan (opsional)</label><input name="url" placeholder="contoh: detail-berita.php?id=..." value="<?=e($edit['url'] ?? '')?>"></div>
<div class="wide"><label>Ringkasan</label><textarea name="summary" style="min-height:75px"><?=e($edit['summary'] ?? '')?></textarea></div>
<div class="wide"><label>Isi berita * (teks biasa, paragraf baru diperbolehkan)</label><textarea name="content" required><?=e($edit['content'] ?? '')?></textarea></div>
<div class="wide"><label>Gambar (JPG, PNG, WEBP – maksimal 5 MB)</label><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
<?php if(!empty($edit['image'])): ?><p><img class="preview" src="uploads/<?=e(rawurlencode($edit['image']))?>" alt="Current image"></p><?php endif; ?></div>
</div><p class="actions"><button class="btn">Simpan Berita</button><?php if($edit): ?><a class="btn dark" href="admin.php">Batal Edit</a><?php endif; ?></p>
</form>
</div>
<div class="panel"><h2>Daftar Berita (<?=count($items)?>)</h2>
<?php if(!$items): ?><p class="muted">Belum ada berita.</p><?php endif; ?>
<?php foreach($items as $item): ?><div class="item">
<div><?php if(!empty($item['image'])): ?><img class="preview" src="uploads/<?=e(rawurlencode($item['image']))?>" alt=""><?php endif; ?><strong><?=e($item['title'] ?? '')?></strong><span class="tag"><?=e($item['date'] ?? '')?> · <?=e($item['category'] ?? '')?></span></div>
<div class="actions"><a class="btn dark" href="admin.php?edit=<?=e($item['id'])?>">Edit</a><form method="post" onsubmit="return confirm('Yakin ingin menghapus berita ini?')"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=e($item['id'])?>"><button class="btn red">Hapus</button></form></div>
</div><?php endforeach; ?>
</div>
<p><a class="btn dark" href="admin.php?logout=1">Logout</a></p>
<?php endif; ?>
</div></body></html>
