<?php
// Bat output buffering truoc khi nap cac file phu de bao ve header Location.
if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/common.php';

// Chi cho phep dieu huong ve trang phan anh da duoc chi dinh.
$next = (($_POST['next'] ?? ($_SESSION['redirect_after_login'] ?? '')) === 'Phananhkiennghi.php')
    ? 'Phananhkiennghi.php'
    : '';

$loginUrl = 'DangNhap.php' . ($next !== '' ? '?next=' . urlencode($next) : '');
$registerUrl = 'DangKy.php' . ($next !== '' ? '?next=' . urlencode($next) : '');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ' . $registerUrl, true, 303);
    exit;
}

$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$email = trim((string)($_POST['email'] ?? ''));
$hoten = trim((string)($_POST['hoten'] ?? ''));
$address = trim((string)($_POST['diachi'] ?? ''));

if ($username === '' || $hoten === '' || strlen($password) < 8) {
    flash('Tên đăng nhập và họ tên không được để trống; mật khẩu phải có ít nhất 8 ký tự.', 'error');
    header('Location: ' . $registerUrl, true, 303);
    exit;
}

if (strlen($username) > 50 || mb_strlen($hoten, 'UTF-8') > 150 ||
    strlen($email) > 150 || mb_strlen($address, 'UTF-8') > 255) {
    flash('Thông tin vượt quá độ dài cho phép. Vui lòng kiểm tra lại.', 'error');
    header('Location: ' . $registerUrl, true, 303);
    exit;
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('Địa chỉ email không hợp lệ.', 'error');
    header('Location: ' . $registerUrl, true, 303);
    exit;
}

try {
    $check = $conn->prepare('SELECT COUNT(*) FROM nguoidung WHERE taikhoan = ?');
    $check->execute([$username]);

    if ((int)$check->fetchColumn() > 0) {
        flash('Tên đăng nhập đã tồn tại. Vui lòng chọn tên khác.', 'error');
        header('Location: ' . $registerUrl, true, 303);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    // Tai khoan dang ky moi mac dinh la cong dan; khong tu dong dang nhap.
    $stmt = $conn->prepare(
        'INSERT INTO nguoidung
            (taikhoan, matkhau, hoten, email, diachi, vaitro, trangthai)
         VALUES (?, ?, ?, ?, ?, ?, 1)'
    );
    $stmt->execute([
        $username,
        $hash,
        $hoten,
        $email !== '' ? $email : null,
        $address !== '' ? $address : null,
        'congdan'
    ]);

    // Xoa cac khoa xac thuc cu (neu co) de dam bao buoc tiep theo la dang nhap thu cong.
    unset(
        $_SESSION['nguoidung_id'],
        $_SESSION['MaNguoiDung'],
        $_SESSION['taikhoan'],
        $_SESSION['hoten'],
        $_SESSION['vaitro'],
        $_SESSION['UserName'],
        $_SESSION['PhanQuyen']
    );

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    flash('Đăng ký tài khoản thành công. Vui lòng đăng nhập bằng tài khoản vừa tạo.', 'success');
    header('Location: ' . $loginUrl, true, 303);
    exit;

} catch (Throwable $e) {
    // Ghi chi tiet vao Render Logs, khong hien thong tin ky thuat cho nguoi dung.
    error_log('Registration error: ' . $e->getMessage());
    flash('Không thể đăng ký tài khoản. Vui lòng thử lại hoặc liên hệ quản trị viên.', 'error');
    header('Location: ' . $registerUrl, true, 303);
    exit;
}
