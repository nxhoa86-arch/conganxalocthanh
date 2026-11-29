<?php
declare(strict_types=1);

/*
 * Endpoint tải ảnh cho TinyMCE.
 * Thư mục lưu: /uploads/tintuc/ (cùng vị trí với website).
 * Trên Render nên gắn Persistent Disk trực tiếp vào thư mục này.
 */

while (ob_get_level() > 0) {
    ob_end_clean();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function json_err(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(
        ['error' => ['message' => $message]],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

// Đồng bộ cách xác thực với common.php và trang quản lý tin tức.
require_once __DIR__ . '/common.php';

if (!function_exists('is_admin') || !is_admin() || !current_user_id()) {
    json_err(403, 'Bạn cần đăng nhập bằng tài khoản quản trị viên để tải ảnh lên.');
}

// Chống request giả mạo; token được gửi kèm từ TinyMCE.
$sentToken = (string)($_POST['_csrf'] ?? '');
$sessionToken = (string)($_SESSION['_csrf'] ?? '');
if ($sentToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $sentToken)) {
    json_err(403, 'Phiên bảo mật không hợp lệ. Vui lòng tải lại trang rồi thử lại.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_err(405, 'Phương thức gửi dữ liệu không được hỗ trợ.');
}

if (!isset($_FILES['file'])) {
    json_err(400, 'Không nhận được tệp ảnh. Kiểm tra giới hạn upload_max_filesize và post_max_size trên máy chủ.');
}

$file = $_FILES['file'];
$uploadError = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);

if ($uploadError !== UPLOAD_ERR_OK) {
    $messages = [
        UPLOAD_ERR_INI_SIZE   => 'Ảnh vượt quá upload_max_filesize của PHP.',
        UPLOAD_ERR_FORM_SIZE  => 'Ảnh vượt quá dung lượng cho phép của biểu mẫu.',
        UPLOAD_ERR_PARTIAL    => 'Ảnh chỉ được tải lên một phần. Vui lòng thử lại.',
        UPLOAD_ERR_NO_FILE    => 'Bạn chưa chọn ảnh.',
        UPLOAD_ERR_NO_TMP_DIR => 'Máy chủ chưa cấu hình thư mục tạm để tải ảnh.',
        UPLOAD_ERR_CANT_WRITE => 'Máy chủ không ghi được tệp tạm. Kiểm tra dung lượng và quyền ghi.',
        UPLOAD_ERR_EXTENSION  => 'Một tiện ích PHP đã chặn việc tải ảnh lên.'
    ];
    json_err(400, $messages[$uploadError] ?? 'Lỗi tải ảnh không xác định.');
}

$tmpName = (string)($file['tmp_name'] ?? '');
if ($tmpName === '' || !is_uploaded_file($tmpName)) {
    json_err(400, 'Tệp tải lên không hợp lệ.');
}

$maxBytes = 10 * 1024 * 1024;
$fileSize = (int)($file['size'] ?? 0);
if ($fileSize <= 0 || $fileSize > $maxBytes) {
    json_err(400, 'Dung lượng ảnh phải lớn hơn 0 và không vượt quá 10 MB.');
}

// Xác thực nội dung thực tế, không tin MIME/đuôi tệp do trình duyệt gửi lên.
$imageInfo = @getimagesize($tmpName);
$mime = is_array($imageInfo) ? (string)($imageInfo['mime'] ?? '') : '';

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

if (!isset($allowed[$mime])) {
    json_err(400, 'Chỉ chấp nhận ảnh JPG, PNG, WEBP hoặc GIF hợp lệ.');
}

// Lưu tại thư mục công khai uploads/tintuc nằm cùng mã nguồn.
$uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tintuc' . DIRECTORY_SEPARATOR;

if (!is_dir($uploadDir)) {
    if (!@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        error_log('TinyMCE upload: cannot create directory: ' . $uploadDir);
        json_err(500, 'Không tạo được thư mục lưu ảnh. Kiểm tra cấu hình đường dẫn và quyền ghi trên Render.');
    }
}

if (!is_writable($uploadDir)) {
    error_log('TinyMCE upload: directory is not writable: ' . $uploadDir);
    json_err(500, 'Thư mục lưu ảnh không có quyền ghi. Kiểm tra quyền thư mục hoặc Persistent Disk trên Render.');
}

try {
    $fileName = 'bv_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
} catch (Throwable $e) {
    json_err(500, 'Không tạo được tên tệp ảnh.');
}

$targetPath = $uploadDir . $fileName;
if (!@move_uploaded_file($tmpName, $targetPath)) {
    error_log('TinyMCE upload: move_uploaded_file failed for ' . $targetPath);
    json_err(500, 'Không lưu được ảnh. Kiểm tra quyền ghi, dung lượng đĩa và cấu hình Persistent Disk.');
}

@chmod($targetPath, 0644);

// Tạo URL công khai theo đúng thư mục triển khai của website.
$scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/upload_anh_baiviet.php'));
$scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
if ($scriptDir === '.' || $scriptDir === '/') {
    $scriptDir = '';
}
$publicPath = $scriptDir . '/uploads/tintuc/' . rawurlencode($fileName);

// Trả về đường dẫn tương đối từ gốc domain để TinyMCE lưu chính xác trong nội dung.
echo json_encode(
    ['location' => $publicPath],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
exit;
