<?php
// تنظيف أي مخلفات قد تؤثر على الإخراج
ob_start();

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

error_reporting(E_ALL);
ini_set('display_errors', 1);

// بدء الجلسة
session_start();

// تضمين ملف الاتصال بقاعدة البيانات
require_once 'config.php';

// دالة لتنظيف وفحص المدخلات
function sanitizeInput($conn, $input) {
    return trim(mysqli_real_escape_string($conn, $input));
}

// التحقق من أن الطلب هو طلب POST فقط
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'يجب استخدام طلب POST']);
    exit;
}

try {
    // تحقق من البيانات المرسلة
    $name = sanitizeInput($conn, $_POST['name'] ?? '');
    $email = sanitizeInput($conn, $_POST['email'] ?? '');
    $phone = sanitizeInput($conn, $_POST['phone'] ?? ''); // إضافة حقل الهاتف
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirmPassword'] ?? '');
    $userType = sanitizeInput($conn, $_POST['userType'] ?? '');

    // التحقق من اكتمال البيانات الأساسية
    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($confirmPassword) || empty($userType)) {
        throw new Exception('جميع الحقول مطلوبة');
    }

    // التحقق من تطابق كلمات المرور
    if ($password !== $confirmPassword) {
        throw new Exception('كلمات المرور غير متطابقة');
    }

    // التحقق من صحة البريد الإلكتروني
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('البريد الإلكتروني غير صالح');
    }

    // التحقق من صحة رقم الهاتف
    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        throw new Exception('يجب أن يكون رقم الهاتف مكونًا من 10 أرقام');
    }

    // التحقق من أن رقم الهاتف يبدأ بـ 05
    if (substr($phone, 0, 2) !== '05') {
        throw new Exception('يجب أن يبدأ رقم الهاتف بـ 05');
    }

    // التحقق من قوة كلمة المرور
    if (strlen($password) < 8 || 
        !preg_match('/[A-Z]/', $password) || 
        !preg_match('/[a-z]/', $password) || 
        !preg_match('/[0-9]/', $password) || 
        !preg_match('/[^A-Za-z0-9]/', $password)) {
        throw new Exception('كلمة المرور يجب أن تحتوي على 8 أحرف على الأقل مع حرف كبير وحرف صغير ورقم ورمز خاص');
    }

    // التحقق من وجود البريد الإلكتروني في قاعدة البيانات
    $checkEmail = "SELECT id FROM User WHERE email = ?";
    $stmt = mysqli_prepare($conn, $checkEmail);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    if (mysqli_stmt_num_rows($stmt) > 0) {
        throw new Exception('البريد الإلكتروني مستخدم بالفعل');
    }

    // تشفير كلمة المرور
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // التحقق من صحة نوع المستخدم
    $validUserTypes = ['investor', 'ideaOwner', 'consultant'];
    if (!in_array($userType, $validUserTypes)) {
        throw new Exception('نوع المستخدم غير صالح');
    }

    // بدء معاملة لضمان إدراج البيانات بشكل صحيح
    mysqli_begin_transaction($conn);

    // إدراج بيانات المستخدم العامة مع رقم الهاتف
    $sql = "INSERT INTO User (name, email, phone, password, user_type) VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $phone, $hashed_password, $userType);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("خطأ في تسجيل البيانات الأساسية: " . mysqli_error($conn));
    }

    // الحصول على معرف المستخدم الجديد
    $userId = mysqli_insert_id($conn);

    // إدراج بيانات المستخدم حسب نوعه
    if ($userType === 'investor') {
        $budget = isset($_POST['budget']) ? floatval($_POST['budget']) : 0;
        $interests = isset($_POST['investmentInterests']) ? $_POST['investmentInterests'] : [];
        $interestsStr = !empty($interests) ? implode(',', array_map(fn($item) => sanitizeInput($conn, $item), $interests)) : '';

        $sql = "INSERT INTO Investor (id, budget, investment_interests) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ids", $userId, $budget, $interestsStr);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("خطأ في تسجيل بيانات المستثمر: " . mysqli_error($conn));
        }
    } elseif ($userType === 'ideaOwner') {
        $businessIdea = sanitizeInput($conn, $_POST['businessIdea'] ?? '');
        $ideaCategory = sanitizeInput($conn, $_POST['ideaCategory'] ?? '');

        $sql = "INSERT INTO IdeaOwner (id, business_idea, idea_category) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "iss", $userId, $businessIdea, $ideaCategory);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("خطأ في تسجيل بيانات صاحب الفكرة: " . mysqli_error($conn));
        }
    } elseif ($userType === 'consultant') {
        $experience = sanitizeInput($conn, $_POST['experience'] ?? '');
        $specialization = sanitizeInput($conn, $_POST['specialization'] ?? '');
        $yearsOfExperience = isset($_POST['yearsOfExperience']) ? intval($_POST['yearsOfExperience']) : 0;

        $sql = "INSERT INTO Consultant (id, experience, specialization, years_of_experience) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "issi", $userId, $experience, $specialization, $yearsOfExperience);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("خطأ في تسجيل بيانات المستشار: " . mysqli_error($conn));
        }
    }

    // تأكيد المعاملة
    mysqli_commit($conn);

    // إنشاء جلسة للمستخدم بعد التسجيل الناجح
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_type'] = $userType;

    // تنظيف الإخراج وإرسال JSON فقط
    ob_end_clean();
    echo json_encode([
        'status' => 'success', 
        'message' => 'تم إنشاء الحساب بنجاح',
        'redirect' => 'http://localhost/sharkWeb/home.php'// تحويل المستخدم إلى صفحة المقاطع
    ]);

} catch (Exception $e) {
    // التراجع عن المعاملة في حالة حدوث خطأ
    mysqli_rollback($conn);
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
} finally {
    if (isset($stmt)) {
        mysqli_stmt_close($stmt);
    }
}
?>