<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once APP_PATH . '/Core/session_boot.php';
}

// Chưa đăng nhập quản trị -> về trang đăng nhập admin
if (!isset($_SESSION['ma_quan_tri'])) {
    header('Location: login_admin.php');
    exit();
}
include APP_PATH . '/bootstrap.php';

$form = ['id' => 0, 'name' => '', 'desc' => ''];
$errors = [];
$open_modal = false;   // mở lại hộp thêm/sửa khi có lỗi validate

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
        header('Location: admin_categories.php');
        exit();
    }
    $action = $_POST['action'] ?? '';

    try {
        // --- THÊM / SỬA ---
        if ($action === 'create' || $action === 'update') {
            $form['id'] = (int)($_POST['id'] ?? 0);
            $form['name'] = trim((string)($_POST['cat_name'] ?? ''));
            $form['desc'] = trim(str_replace("\r\n", "\n", (string)($_POST['cat_desc'] ?? '')));

            if ($form['name'] === '') { $errors['name'] = 'Vui lòng nhập tên danh mục.'; }
            elseif (mb_strlen($form['name']) > 100) { $errors['name'] = 'Tên danh mục tối đa 100 ký tự.'; }
            if (mb_strlen($form['desc']) > 1000) { $errors['desc'] = 'Mô tả tối đa 1000 ký tự.'; }

            if ($action === 'update') {
                $stmt = mysqli_prepare($conn, "SELECT ma_danh_muc FROM danh_muc WHERE ma_danh_muc = ?");
                mysqli_stmt_bind_param($stmt, "i", $form['id']);
                mysqli_stmt_execute($stmt);
                $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);
                if (!$exists) {
                    flash_set('warning', 'Không tìm thấy danh mục cần sửa (có thể đã bị xóa).');
                    header('Location: admin_categories.php');
                    exit();
                }
            }

            if (!isset($errors['name'])) {
                $excl = ($action === 'update') ? $form['id'] : 0;
                $stmt = mysqli_prepare($conn, "SELECT ma_danh_muc FROM danh_muc WHERE ten_danh_muc = ? AND ma_danh_muc <> ? LIMIT 1");
                mysqli_stmt_bind_param($stmt, "si", $form['name'], $excl);
                mysqli_stmt_execute($stmt);
                $dup = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);
                if ($dup) { $errors['name'] = 'Danh mục này đã tồn tại. Vui lòng chọn tên khác.'; }
            }

            if (!$errors) {
                $desc_val = ($form['desc'] === '') ? null : $form['desc'];
                if ($action === 'create') {
                    $stmt = mysqli_prepare($conn, "INSERT INTO danh_muc (ten_danh_muc, mo_ta) VALUES (?, ?)");
                    mysqli_stmt_bind_param($stmt, "ss", $form['name'], $desc_val);
                    mysqli_stmt_execute($stmt);
                    $ok = mysqli_stmt_affected_rows($stmt) > 0;
                    mysqli_stmt_close($stmt);
                    flash_set($ok ? 'success' : 'danger', $ok ? 'Đã thêm danh mục "' . $form['name'] . '".' : 'Không thể thêm danh mục. Vui lòng thử lại.');
                } else {
                    $stmt = mysqli_prepare($conn, "UPDATE danh_muc SET ten_danh_muc = ?, mo_ta = ? WHERE ma_danh_muc = ?");
                    mysqli_stmt_bind_param($stmt, "ssi", $form['name'], $desc_val, $form['id']);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    flash_set('success', 'Đã cập nhật danh mục "' . $form['name'] . '".');
                }
                header('Location: admin_categories.php');
                exit();
            }
            $open_modal = true;
        }

        // --- XÓA ---
        elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = mysqli_prepare($conn, "SELECT ten_danh_muc FROM danh_muc WHERE ma_danh_muc = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $cat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if ($id <= 0 || !$cat) {
                flash_set('warning', 'Không tìm thấy danh mục cần xóa (có thể đã bị xóa trước đó).');
            } else {
                $stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM tours WHERE ma_danh_muc = ?");
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                $n = (int)mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
                mysqli_stmt_close($stmt);

                if ($n > 0) {
                    flash_set('danger', 'Không thể xóa danh mục "' . $cat['ten_danh_muc'] . '" vì đang có ' . $n . ' tour thuộc danh mục này. Hãy chuyển các tour sang danh mục khác trước.');
                } else {
                    $stmt = mysqli_prepare($conn, "DELETE FROM danh_muc WHERE ma_danh_muc = ?");
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);
                    $deleted = mysqli_stmt_affected_rows($stmt);
                    mysqli_stmt_close($stmt);
                    if ($deleted > 0) { flash_set('success', 'Đã xóa danh mục "' . $cat['ten_danh_muc'] . '".'); }
                    else { flash_set('warning', 'Không có danh mục nào được xóa.'); }
                }
            }
            header('Location: admin_categories.php');
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        error_log('admin_categories: ' . $e->getMessage());
        if ($action === 'create' || $action === 'update') {
            $errors['_form'] = 'Không thể lưu danh mục do lỗi hệ thống. Vui lòng thử lại sau.';
            $open_modal = true;
        } else {
            flash_set('danger', 'Không thể xóa danh mục do ràng buộc dữ liệu. Vui lòng thử lại sau.');
            header('Location: admin_categories.php');
            exit();
        }
    }
}

// Danh sách danh mục + số tour
$cats = [];
$db_error = false;
try {
    $rs = mysqli_query($conn, "SELECT c.ma_danh_muc, c.ten_danh_muc, c.mo_ta, COUNT(t.ma_tour) AS TourCount
                               FROM danh_muc c LEFT JOIN tours t ON t.ma_danh_muc = c.ma_danh_muc
                               GROUP BY c.ma_danh_muc, c.ten_danh_muc, c.mo_ta
                               ORDER BY c.ma_danh_muc DESC");
    while ($r = mysqli_fetch_assoc($rs)) { $cats[] = $r; }
} catch (mysqli_sql_exception $e) {
    error_log('admin_categories list: ' . $e->getMessage());
    $db_error = true;
}
$modal_state = ['open' => $open_modal, 'mode' => ($form['id'] > 0 ? 'update' : 'create'), 'id' => $form['id']];

// Giao diện: Views/admin/categories.php
require VIEW_PATH . '/admin/categories.php';
