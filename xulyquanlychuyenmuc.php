<?php
/**
 * Xu ly them / sua / xoa chuyen muc.
 * Co output buffering de header chuyen huong khong bi chan boi BOM/khoang trang.
 */
if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/common.php';

// Trang quan ly va xu ly deu chi danh cho quan tri vien.
require_admin();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: quanlychuyenmuc.php', true, 303);
    exit;
}

// Bao ve yeu cau POST bang CSRF token cua phien dang nhap.
verify_csrf();

$action = (string)($_POST['action'] ?? '');
$id = (int)($_POST['machuyenmuc'] ?? 0);

try {
    if (in_array($action, ['create', 'update'], true)) {
        $name = trim((string)($_POST['tenchuyenmuc'] ?? ''));

        if ($name === '') {
            throw new RuntimeException('Tên chuyên mục không được để trống.');
        }

        if (mb_strlen($name, 'UTF-8') > 150) {
            throw new RuntimeException('Tên chuyên mục không được vượt quá 150 ký tự.');
        }

        $categoryRaw = trim((string)($_POST['madanhmuc'] ?? ''));
        $categoryId = $categoryRaw !== '' ? (int)$categoryRaw : null;

        if ($categoryId !== null && $categoryId <= 0) {
            throw new RuntimeException('Danh mục cha không hợp lệ.');
        }

        if ($categoryId !== null) {
            $checkCategory = $conn->prepare(
                'SELECT COUNT(*) FROM danhmuc WHERE madanhmuc = ?'
            );
            $checkCategory->execute([$categoryId]);

            if ((int)$checkCategory->fetchColumn() === 0) {
                throw new RuntimeException('Danh mục cha không tồn tại. Vui lòng chọn lại.');
            }
        }

        $type = trim((string)($_POST['theloai'] ?? ''));
        $type = $type !== '' ? $type : null;

        $description = trim((string)($_POST['motangan'] ?? ''));
        $description = $description !== '' ? $description : null;

        $status = (int)($_POST['trang_thai'] ?? 1);
        if (!in_array($status, [0, 1], true)) {
            $status = 1;
        }

        if ($action === 'create') {
            $stmt = $conn->prepare(
                'INSERT INTO chuyenmuc
                    (tenchuyenmuc, madanhmuc, theloai, motangan, trang_thai, ngay, time, nguoidang)
                 VALUES (?, ?, ?, ?, ?, CURDATE(), CURTIME(), ?)'
            );
            $stmt->execute([
                $name,
                $categoryId,
                $type,
                $description,
                $status,
                current_user_name()
            ]);

            flash('Đã thêm chuyên mục thành công.');
        } else {
            if ($id <= 0) {
                throw new RuntimeException('Mã chuyên mục cần cập nhật không hợp lệ.');
            }

            $exists = $conn->prepare(
                'SELECT COUNT(*) FROM chuyenmuc WHERE machuyenmuc = ?'
            );
            $exists->execute([$id]);

            if ((int)$exists->fetchColumn() === 0) {
                throw new RuntimeException('Không tìm thấy chuyên mục cần cập nhật.');
            }

            $stmt = $conn->prepare(
                'UPDATE chuyenmuc
                 SET tenchuyenmuc = ?, madanhmuc = ?, theloai = ?, motangan = ?, trang_thai = ?
                 WHERE machuyenmuc = ?'
            );
            $stmt->execute([
                $name,
                $categoryId,
                $type,
                $description,
                $status,
                $id
            ]);

            flash('Đã cập nhật chuyên mục thành công.');
        }

    } elseif ($action === 'delete') {
        if ($id <= 0) {
            throw new RuntimeException('Mã chuyên mục cần xóa không hợp lệ.');
        }

        $exists = $conn->prepare(
            'SELECT COUNT(*) FROM chuyenmuc WHERE machuyenmuc = ?'
        );
        $exists->execute([$id]);

        if ((int)$exists->fetchColumn() === 0) {
            throw new RuntimeException('Chuyên mục không tồn tại hoặc đã được xóa.');
        }

        $stmt = $conn->prepare('DELETE FROM chuyenmuc WHERE machuyenmuc = ?');
        $stmt->execute([$id]);

        flash('Đã xóa chuyên mục.');
    } else {
        throw new RuntimeException('Thao tác không hợp lệ. Vui lòng thử lại.');
    }

} catch (Throwable $e) {
    // Ghi loi ky thuat vao Render Logs de quan tri vien co the doi chieu.
    error_log(
        'xulyquanlychuyenmuc.php: ' .
        get_class($e) . ': ' .
        $e->getMessage()
    );

    if ($e instanceof PDOException) {
        flash(
            'Không thể lưu chuyên mục vào cơ sở dữ liệu. Vui lòng kiểm tra cấu trúc bảng hoặc khóa liên kết.',
            'error'
        );
    } else {
        flash($e->getMessage(), 'error');
    }
}

header('Location: quanlychuyenmuc.php', true, 303);
exit;
