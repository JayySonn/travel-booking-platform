<?php
/**
 * app/Core/Validator.php — Bộ kiểm tra dữ liệu dùng chung (SERVER là nguồn kiểm tra chính).
 *
 * Cách dùng:
 *     $v = new Validator($_POST);
 *     $v->name('fullname', 'Họ tên');
 *     $v->email('email');
 *     $v->phone('phone');
 *     $v->password('password', 'password_confirm');
 *     if ($v->fails()) { $errors = $v->errors(); }          // ['field' => 'Thông báo lỗi']
 *     else { $clean = $v->values(); }                       // dữ liệu đã làm sạch/chuẩn hóa
 *
 * Quy tắc phía client (assets/js/form-validate.js) dùng CÙNG biểu thức chính quy với file này.
 * Mọi hằng số giới hạn nằm ở lớp VRules để sửa một chỗ.
 */

/** Hằng số/quy tắc dùng chung (khớp với assets/js/form-validate.js). */
final class VRules
{
    public const NAME_MIN = 2;
    public const NAME_MAX = 50;
    public const EMAIL_MAX = 100;
    public const PASSWORD_MIN = 8;
    public const PASSWORD_MAX = 72;               // giới hạn của bcrypt
    public const PRICE_MAX = 100000000;           // 100.000.000 đ
    public const DISCOUNT_MIN = 1;
    public const DISCOUNT_MAX = 90;
    public const UPLOAD_MAX_BYTES = 2097152;      // 2 MB
    public const UPLOAD_MAX_DIM = 6000;           // px
    public const NAME_REGEX = '/^\p{L}+(?: \p{L}+)*$/u';
    public const PHONE_REGEX = '/^(0|\+84)(3|5|7|8|9)\d{8}$/';
    public const COUPON_REGEX = '/^[A-Z0-9]{4,20}$/';
}

class Validator
{
    /** @var array<string,mixed> dữ liệu đầu vào thô */
    private array $input;
    /** @var array<string,string> lỗi theo trường */
    private array $errors = [];
    /** @var array<string,mixed> giá trị đã chuẩn hóa */
    private array $values = [];

    public function __construct(array $input)
    {
        $this->input = $input;
    }

    /* ───────────── Truy xuất kết quả ───────────── */

    public function fails(): bool { return !empty($this->errors); }
    public function errors(): array { return $this->errors; }
    public function error(string $field): string { return $this->errors[$field] ?? ''; }
    public function values(): array { return $this->values; }
    public function value(string $field, $default = null) { return $this->values[$field] ?? $default; }

    /** Thêm lỗi thủ công (ví dụ email đã tồn tại, hết chỗ…). */
    public function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    /* ───────────── Hàm nội bộ ───────────── */

    /** Lấy chuỗi thô của trường (mảng/null -> ''), bỏ ký tự điều khiển (trừ xuống dòng/tab). */
    private function raw(string $field): string
    {
        $v = $this->input[$field] ?? '';
        if (!is_string($v)) { return ''; }
        $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
        return $v;
    }

    private function fail(string $field, string $message): bool
    {
        $this->addError($field, $message);
        return false;
    }

    private static function len(string $s): int { return mb_strlen($s, 'UTF-8'); }

    /** Trường rỗng? Nếu không bắt buộc thì ghi giá trị rỗng và coi như hợp lệ. */
    private function isEmpty(string $field, string $label, string $v, bool $required): ?bool
    {
        if ($v !== '') { return null; }
        if ($required) { return $this->fail($field, $label . ' không được để trống.'); }
        $this->values[$field] = '';
        return true;
    }

    /* ───────────── Các loại dữ liệu ───────────── */

    /** Họ tên: 2–50 ký tự, chỉ chữ cái (có dấu) và khoảng trắng; tự trim + gộp khoảng trắng. */
    public function name(string $field, string $label = 'Họ tên', bool $required = true): bool
    {
        $v = trim(preg_replace('/\s+/u', ' ', $this->raw($field)) ?? '');
        if (($r = $this->isEmpty($field, $label, $v, $required)) !== null) { return $r; }
        $n = self::len($v);
        if ($n < VRules::NAME_MIN || $n > VRules::NAME_MAX) {
            return $this->fail($field, $label . ' phải từ ' . VRules::NAME_MIN . ' đến ' . VRules::NAME_MAX . ' ký tự.');
        }
        if (!preg_match(VRules::NAME_REGEX, $v)) {
            return $this->fail($field, $label . ' chỉ được chứa chữ cái và khoảng trắng.');
        }
        $this->values[$field] = $v;
        return true;
    }

    /** Email: đúng định dạng, ≤100 ký tự, chuyển về chữ thường. */
    public function email(string $field, string $label = 'Email', bool $required = true): bool
    {
        $v = mb_strtolower(trim($this->raw($field)), 'UTF-8');
        if (($r = $this->isEmpty($field, $label, $v, $required)) !== null) { return $r; }
        if (self::len($v) > VRules::EMAIL_MAX) {
            return $this->fail($field, $label . ' tối đa ' . VRules::EMAIL_MAX . ' ký tự.');
        }
        if (!filter_var($v, FILTER_VALIDATE_EMAIL) || preg_match('/\s/', $v)) {
            return $this->fail($field, $label . ' không đúng định dạng (ví dụ: ten@gmail.com).');
        }
        $this->values[$field] = $v;
        return true;
    }

    /** SĐT Việt Nam: bỏ khoảng trắng/dấu chấm/gạch; chấp nhận 0xxxxxxxxx hoặc +84xxxxxxxxx; lưu dạng 0xxxxxxxxx. */
    public function phone(string $field, string $label = 'Số điện thoại', bool $required = true): bool
    {
        $v = preg_replace('/[\s.\-]/', '', trim($this->raw($field))) ?? '';
        if (($r = $this->isEmpty($field, $label, $v, $required)) !== null) { return $r; }
        if (!preg_match(VRules::PHONE_REGEX, $v)) {
            return $this->fail($field, $label . ' không hợp lệ (10 số, bắt đầu 03/05/07/08/09 hoặc +84).');
        }
        if (strpos($v, '+84') === 0) { $v = '0' . substr($v, 3); }
        $this->values[$field] = $v;
        return true;
    }

    /**
     * Mật khẩu: ≥8 ký tự, có chữ hoa, chữ thường và số; ≤72 ký tự (giới hạn bcrypt).
     * Nếu truyền $confirmField thì ô nhập lại phải khớp. Không trim mật khẩu.
     */
    public function password(string $field, ?string $confirmField = null, string $label = 'Mật khẩu'): bool
    {
        $v = $this->input[$field] ?? '';
        $v = is_string($v) ? $v : '';
        if ($v === '') { return $this->fail($field, $label . ' không được để trống.'); }
        if (self::len($v) < VRules::PASSWORD_MIN) {
            return $this->fail($field, $label . ' tối thiểu ' . VRules::PASSWORD_MIN . ' ký tự.');
        }
        if (strlen($v) > VRules::PASSWORD_MAX) {
            return $this->fail($field, $label . ' tối đa ' . VRules::PASSWORD_MAX . ' ký tự.');
        }
        if (!preg_match('/\p{Lu}/u', $v) || !preg_match('/\p{Ll}/u', $v) || !preg_match('/\d/', $v)) {
            return $this->fail($field, $label . ' phải có ít nhất 1 chữ hoa, 1 chữ thường và 1 chữ số.');
        }
        if ($confirmField !== null) {
            $c = $this->input[$confirmField] ?? '';
            if (!is_string($c) || !hash_equals($v, $c)) {
                $this->addError($confirmField, 'Mật khẩu nhập lại không khớp.');
                return false;
            }
        }
        $this->values[$field] = $v;
        return true;
    }

    /** Văn bản tự do: trim, chuẩn hóa xuống dòng, giới hạn độ dài; chặn thẻ <script> rõ ràng. */
    public function text(string $field, string $label, int $min = 0, int $max = 1000, bool $required = true, bool $multiline = true): bool
    {
        $v = str_replace(["\r\n", "\r"], "\n", $this->raw($field));
        $v = $multiline ? trim(preg_replace("/\n{3,}/", "\n\n", $v) ?? '') : trim(preg_replace('/\s+/u', ' ', $v) ?? '');
        if (($r = $this->isEmpty($field, $label, $v, $required)) !== null) { return $r; }
        $n = self::len($v);
        if ($n < $min) { return $this->fail($field, $label . ' tối thiểu ' . $min . ' ký tự.'); }
        if ($n > $max) { return $this->fail($field, $label . ' tối đa ' . $max . ' ký tự (hiện ' . $n . ').'); }
        if (preg_match('/<\s*\/?\s*(script|iframe|object|embed)\b/i', $v)) {
            return $this->fail($field, $label . ' chứa nội dung không được phép.');
        }
        $this->values[$field] = $v;
        return true;
    }

    /** Số nguyên trong khoảng [min, max]. */
    public function intRange(string $field, string $label, int $min, int $max, bool $required = true): bool
    {
        $v = trim($this->raw($field));
        if (($r = $this->isEmpty($field, $label, $v, $required)) !== null) { return $r; }
        if (!preg_match('/^-?\d{1,12}$/', $v)) { return $this->fail($field, $label . ' phải là số nguyên.'); }
        $n = (int)$v;
        if ($n < $min || $n > $max) {
            return $this->fail($field, $label . ' phải từ ' . number_format($min, 0, ',', '.') . ' đến ' . number_format($max, 0, ',', '.') . '.');
        }
        $this->values[$field] = $n;
        return true;
    }

    /** Tiền tệ (VNĐ): số nguyên dương; chấp nhận dấu chấm/phẩy/khoảng trắng/“đ” ngăn cách; tối đa PRICE_MAX. */
    public function money(string $field, string $label = 'Giá', int $min = 1, int $max = VRules::PRICE_MAX, bool $required = true): bool
    {
        $v = preg_replace('/[\s.,đĐ₫]|vnd|VND/u', '', trim($this->raw($field))) ?? '';
        if (($r = $this->isEmpty($field, $label, $v, $required)) !== null) { return $r; }
        if (!preg_match('/^\d{1,12}$/', $v)) { return $this->fail($field, $label . ' phải là số nguyên dương.'); }
        $n = (int)$v;
        if ($n < $min) { return $this->fail($field, $label . ' phải lớn hơn hoặc bằng ' . number_format($min, 0, ',', '.') . ' đ.'); }
        if ($n > $max) { return $this->fail($field, $label . ' tối đa ' . number_format($max, 0, ',', '.') . ' đ.'); }
        $this->values[$field] = $n;
        return true;
    }

    /** Phần trăm giảm giá nguyên trong [min, max] (mặc định 1–90). */
    public function percent(string $field, string $label = 'Phần trăm giảm', int $min = VRules::DISCOUNT_MIN, int $max = VRules::DISCOUNT_MAX, bool $required = true): bool
    {
        $v = trim($this->raw($field));
        if (($r = $this->isEmpty($field, $label, $v, $required)) !== null) { return $r; }
        if (!preg_match('/^\d{1,3}$/', $v)) { return $this->fail($field, $label . ' phải là số nguyên.'); }
        $n = (int)$v;
        if ($n < $min || $n > $max) { return $this->fail($field, $label . ' phải từ ' . $min . '% đến ' . $max . '%.'); }
        $this->values[$field] = $n;
        return true;
    }

    /**
     * Ngày: định dạng Y-m-d (mặc định) hoặc d/m/Y; hợp lệ theo lịch.
     * $notBefore: 'today' => không nhỏ hơn hôm nay; hoặc 'Y-m-d' cụ thể; null => không giới hạn.
     * Giá trị lưu: chuỗi Y-m-d.
     */
    public function date(string $field, string $label, ?string $notBefore = 'today', bool $required = true, string $format = 'Y-m-d'): bool
    {
        $v = trim($this->raw($field));
        if (($r = $this->isEmpty($field, $label, $v, $required)) !== null) { return $r; }
        $d = self::parseDate($v, $format);
        if (!$d) { return $this->fail($field, $label . ' không phải ngày hợp lệ' . ($format === 'd/m/Y' ? ' (dd/mm/yyyy).' : ' (yyyy-mm-dd).')); }
        if ($notBefore !== null) {
            $min = $notBefore === 'today' ? new DateTimeImmutable('today') : self::parseDate($notBefore, 'Y-m-d');
            if ($min && $d < $min) {
                return $this->fail($field, $label . ' không được nhỏ hơn ' . ($notBefore === 'today' ? 'ngày hôm nay' : $min->format('d/m/Y')) . '.');
            }
        }
        $this->values[$field] = $d->format('Y-m-d');
        return true;
    }

    /** Ngày kết thúc phải SAU ngày bắt đầu (cả hai đã qua date()). */
    public function dateAfter(string $endField, string $startField, string $label = 'Ngày kết thúc', bool $orEqual = false): bool
    {
        if (isset($this->errors[$endField]) || isset($this->errors[$startField])) { return false; }
        $s = $this->values[$startField] ?? '';
        $e = $this->values[$endField] ?? '';
        if ($s === '' || $e === '') { return true; }
        if ($orEqual ? ($e < $s) : ($e <= $s)) {
            return $this->fail($endField, $label . ' phải ' . ($orEqual ? 'từ ngày bắt đầu trở đi.' : 'sau ngày bắt đầu.'));
        }
        return true;
    }

    /** Ngày giờ (datetime-local hoặc 'Y-m-d H:i[:s]'); lưu 'Y-m-d H:i:s'. */
    public function datetime(string $field, string $label, bool $required = true): bool
    {
        $v = str_replace('T', ' ', trim($this->raw($field)));
        if (($r = $this->isEmpty($field, $label, $v, $required)) !== null) { return $r; }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', strlen($v) === 16 ? $v . ':00' : $v);
        $err = DateTimeImmutable::getLastErrors();
        if (!$d || ($err && ($err['warning_count'] || $err['error_count']))) {
            return $this->fail($field, $label . ' không phải thời điểm hợp lệ.');
        }
        $this->values[$field] = $d->format('Y-m-d H:i:s');
        return true;
    }

    /** Thời điểm kết thúc phải sau thời điểm bắt đầu. */
    public function datetimeAfter(string $endField, string $startField, string $label = 'Thời gian kết thúc'): bool
    {
        if (isset($this->errors[$endField]) || isset($this->errors[$startField])) { return false; }
        $s = $this->values[$startField] ?? ''; $e = $this->values[$endField] ?? '';
        if ($s !== '' && $e !== '' && $e <= $s) { return $this->fail($endField, $label . ' phải sau thời gian bắt đầu.'); }
        return true;
    }

    /** Mã giảm giá: chữ HOA + số, 4–20 ký tự (tự viết hoa, bỏ khoảng trắng). Kiểm tra hạn/lượt dùng thực hiện ở tầng nghiệp vụ. */
    public function couponCode(string $field, string $label = 'Mã giảm giá', bool $required = false): bool
    {
        $v = strtoupper(preg_replace('/\s+/', '', trim($this->raw($field))) ?? '');
        if (($r = $this->isEmpty($field, $label, $v, $required)) !== null) { return $r; }
        if (!preg_match(VRules::COUPON_REGEX, $v)) {
            return $this->fail($field, $label . ' gồm chữ HOA và số, từ 4 đến 20 ký tự.');
        }
        $this->values[$field] = $v;
        return true;
    }

    /** Giá trị phải thuộc danh sách cho phép. */
    public function choice(string $field, string $label, array $allowed, bool $required = true): bool
    {
        $v = trim($this->raw($field));
        if (($r = $this->isEmpty($field, $label, $v, $required)) !== null) { return $r; }
        if (!in_array($v, array_map('strval', $allowed), true)) { return $this->fail($field, $label . ' không hợp lệ.'); }
        $this->values[$field] = $v;
        return true;
    }

    /** Ảnh: link http/https hợp lệ (≤500 ký tự) HOẶC đường dẫn ảnh nội bộ image/... (xem app/Services/ImageService.php). */
    public function image(string $field, string $label = 'Ảnh', bool $required = false): bool
    {
        $v = trim($this->raw($field));
        if (($r = $this->isEmpty($field, $label, $v, $required)) !== null) { return $r; }
        if (!anh_url_hop_le($v)) {
            return $this->fail($field, $label . ' phải là địa chỉ http:// hoặc https:// hợp lệ, hoặc đường dẫn ảnh trong thư mục image/.');
        }
        $this->values[$field] = $v;
        return true;
    }

    /** URL http/https hợp lệ, ≤500 ký tự. */
    public function url(string $field, string $label = 'Liên kết', bool $required = false): bool
    {
        $v = trim($this->raw($field));
        if (($r = $this->isEmpty($field, $label, $v, $required)) !== null) { return $r; }
        if (strlen($v) > 500 || !preg_match('#^https?://#i', $v) || !filter_var($v, FILTER_VALIDATE_URL)) {
            return $this->fail($field, $label . ' phải là địa chỉ bắt đầu bằng http:// hoặc https://.');
        }
        $this->values[$field] = $v;
        return true;
    }

    /** Ô ngân sách/tìm kiếm số: chỉ nhận số không âm (VNĐ); rỗng => null (không lọc). */
    public function budget(string $field, string $label = 'Ngân sách'): bool
    {
        $v = preg_replace('/[\s.,đĐ₫]|vnd|VND/u', '', trim($this->raw($field))) ?? '';
        if ($v === '') { $this->values[$field] = null; return true; }
        if (!preg_match('/^\d{1,12}$/', $v)) { return $this->fail($field, $label . ' phải là số không âm.'); }
        $n = (int)$v;
        if ($n > VRules::PRICE_MAX * 10) { return $this->fail($field, $label . ' quá lớn.'); }
        $this->values[$field] = $n;
        return true;
    }

    /* ───────────── Tiện ích tĩnh ───────────── */

    /** Phân tích ngày nghiêm ngặt theo $format ('Y-m-d' | 'd/m/Y'); trả DateTimeImmutable (00:00) hoặc null. */
    public static function parseDate(string $s, string $format = 'Y-m-d'): ?DateTimeImmutable
    {
        $d = DateTimeImmutable::createFromFormat('!' . $format, $s);
        $err = DateTimeImmutable::getLastErrors();
        if (!$d || ($err && ($err['warning_count'] || $err['error_count'])) || $d->format($format) !== $s) { return null; }
        return $d;
    }

    /**
     * Xử lý ảnh upload an toàn.
     *  - Chỉ nhận jpg/png/webp, tối đa 2 MB; kiểm tra MIME THẬT bằng finfo (không tin đuôi/Content-Type do client gửi).
     *  - Kiểm tra là ảnh thật bằng getimagesize và giới hạn kích thước điểm ảnh.
     *  - Đổi tên ngẫu nhiên; lưu vào $destDir (tạo nếu chưa có).
     * @return array{ok:bool,path:string,error:string}  path là đường dẫn tương đối so với thư mục dự án (vd "uploads/tours/ab12.jpg").
     */
    public static function imageUpload(?array $file, string $destDir, int $maxBytes = VRules::UPLOAD_MAX_BYTES): array
    {
        $fail = function (string $m): array { return ['ok' => false, 'path' => '', 'error' => $m]; };
        if (!$file || !isset($file['error'])) { return $fail('Chưa chọn tệp ảnh.'); }
        if ($file['error'] === UPLOAD_ERR_NO_FILE) { return $fail('Chưa chọn tệp ảnh.'); }
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            return $fail('Ảnh vượt quá dung lượng cho phép (' . round($maxBytes / 1048576, 1) . ' MB).');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) { return $fail('Tải ảnh lên không thành công. Vui lòng thử lại.'); }
        if (!is_uploaded_file($file['tmp_name'])) { return $fail('Tệp tải lên không hợp lệ.'); }
        if ((int)$file['size'] <= 0 || (int)$file['size'] > $maxBytes) {
            return $fail('Ảnh vượt quá dung lượng cho phép (' . round($maxBytes / 1048576, 1) . ' MB).');
        }
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($file['tmp_name']);
        if (!isset($allowed[$mime])) { return $fail('Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.'); }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || $info[0] < 1 || $info[1] < 1) { return $fail('Tệp không phải ảnh hợp lệ.'); }
        if ($info[0] > VRules::UPLOAD_MAX_DIM || $info[1] > VRules::UPLOAD_MAX_DIM) {
            return $fail('Kích thước ảnh tối đa ' . VRules::UPLOAD_MAX_DIM . '×' . VRules::UPLOAD_MAX_DIM . ' px.');
        }
        $root = BASE_PATH;
        $dir = $root . DIRECTORY_SEPARATOR . trim(str_replace('/', DIRECTORY_SEPARATOR, $destDir), '\\/');
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) { return $fail('Không tạo được thư mục lưu ảnh.'); }
        $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        if (!@move_uploaded_file($file['tmp_name'], $dir . DIRECTORY_SEPARATOR . $name)) { return $fail('Không lưu được ảnh. Vui lòng thử lại.'); }
        return ['ok' => true, 'path' => trim(str_replace('\\', '/', $destDir), '/') . '/' . $name, 'error' => ''];
    }
}

/** Giá trị cũ của ô nhập (đã escape) để hiện lại sau khi gửi form lỗi. */
function old(string $field, $default = ''): string
{
    $v = $_POST[$field] ?? $default;
    return htmlspecialchars(is_string($v) ? $v : (string)$default, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** HTML thông báo lỗi dưới ô nhập: <?= field_error($errors, 'email') ?>. */
function field_error(array $errors, string $field): string
{
    if (empty($errors[$field])) { return ''; }
    return '<div class="field-error" role="alert" data-error-for="' . htmlspecialchars($field, ENT_QUOTES) . '">'
        . htmlspecialchars($errors[$field], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div>';
}

/** Class CSS cho ô nhập: 'is-invalid' nếu có lỗi. */
function field_class(array $errors, string $field): string
{
    return empty($errors[$field]) ? '' : ' is-invalid';
}
