<?php
// Bat output buffering truoc khi nap common.php de bao ve header Location.
if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/common.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: DangNhap.php', true, 303);
    exit;
}

// Chi cho phep quay ve trang phan anh da duoc chi dinh; tranh open redirect.
$next = (($_POST['next'] ?? ($_SESSION['redirect_after_login'] ?? '')) === 'Phananhkiennghi.php')
    ? 'Phananhkiennghi.php' : '';

$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    flash('Vui lòng nhập tên đăng nhập và mật khẩu.', 'error');
    header('Location: DangNhap.php' . ($next !== '' ? '?next=' . urlencode($next) : ''), true, 303);
    exit;
}

try {
    $stmt = $conn->prepare(
        'SELECT id, taikhoan, matkhau, hoten, vaitro, trangthai
         FROM nguoidung
         WHERE taikhoan = ?
         LIMIT 1'
    );
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$user ||
        (int)$user['trangthai'] !== 1 ||
        !password_verify($password, (string)$user['matkhau'])
    ) {
        flash('Tên đăng nhập hoặc mật khẩu không đúng, hoặc tài khoản đã bị khóa.', 'error');
        header('Location: DangNhap.php' . ($next !== '' ? '?next=' . urlencode($next) : ''), true, 303);
        exit;
    }

    // Tao session ID moi sau khi dang nhap thanh cong.
    session_regenerate_id(true);

    $_SESSION['nguoidung_id'] = (int)$user['id'];
    $_SESSION['taikhoan'] = (string)$user['taikhoan'];
    $_SESSION['hoten'] = (string)$user['hoten'];
    $_SESSION['vaitro'] = strtolower(trim((string)$user['vaitro']));

    // Tuong thich voi cac module cu dang su dung ten session legacy.
    $_SESSION['MaNguoiDung'] = (int)$user['id'];
    $_SESSION['UserName'] = (string)$user['taikhoan'];
    $_SESSION['PhanQuyen'] = $_SESSION['vaitro'] === 'quantri'
        ? 'admin'
        : $_SESSION['vaitro'];

    unset($_SESSION['redirect_after_login']);

    if ($next === 'Phananhkiennghi.php') {
        header('Location: Phananhkiennghi.php', true, 303);
        exit;
    }

    // Giu nguyen huong dieu huong theo vai tro cua website hien tai.
    if ($_SESSION['vaitro'] === 'quantri') {
        header('Location: quanlydanhmuc.php', true, 303);
        exit;
    }

    if ($_SESSION['vaitro'] === 'canbo') {
        header('Location: baocao.php', true, 303);
        exit;
    }

    header('Location: index.php', true, 303);
    exit;

} catch (Throwable $e) {
    error_log('Login error: ' . $e->getMessage());
    flash('Lỗi đăng nhập hệ thống. Vui lòng thử lại hoặc liên hệ quản trị viên.', 'error');
    header('Location: DangNhap.php' . ($next !== '' ? '?next=' . urlencode($next) : ''), true, 303);
    exit;
}
