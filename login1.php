<?php
session_start();
ob_start(); // تنظيف أي إخراج سابق

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once 'config.php';

// تنظيف المدخلات
function sanitizeInput($conn, $input) {
    return trim(mysqli_real_escape_string($conn, $input));
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    ob_end_clean();
    echo json_encode(["status" => "error", "message" => "يجب استخدام طلب POST"]);
    exit;
}

$email = sanitizeInput($conn, $_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$userType = sanitizeInput($conn, $_POST['userType'] ?? '');

// التحقق من إدخال جميع الحقول
if (empty($email) || empty($password) || empty($userType)) {
    ob_end_clean();
    echo json_encode(["status" => "error", "message" => "جميع الحقول مطلوبة"]);
    exit;
}

// البحث عن المستخدم في قاعدة البيانات
$sql = "SELECT id, name, email, password FROM User WHERE email = ? AND user_type = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ss", $email, $userType);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($row = mysqli_fetch_assoc($result)) {
    if (password_verify($password, $row['password'])) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['user_name'] = $row['name'];
        $_SESSION['user_email'] = $row['email'];
        $_SESSION['user_type'] = $userType;

        ob_end_clean();
        echo json_encode(["status" => "success", "message" => "تم تسجيل الدخول بنجاح", "redirect" => "http://localhost/sharkWeb/home.php"]);
    } else {
        ob_end_clean();
        echo json_encode(["status" => "error", "message" => "كلمة المرور غير صحيحة"]);
    }
} else {
    ob_end_clean();
    echo json_encode(["status" => "error", "message" => "المستخدم غير موجود"]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>