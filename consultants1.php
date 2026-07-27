<?php
// تنظيف أي مخلفات قد تؤثر على الإخراج
ob_start();

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");

// إزالة عرض الأخطاء في بيئة الإنتاج
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

// تضمين ملف الاتصال بقاعدة البيانات
require_once 'config.php';

// دالة لتنظيف وفحص المدخلات
function sanitizeInput($conn, $input) {
    return trim(mysqli_real_escape_string($conn, $input));
}

try {
    // استعلام أساسي لجلب المستشارين - إضافة حقل الهاتف إلى الاستعلام
    $query = "SELECT u.id, u.name, u.email, u.phone, c.specialization, c.years_of_experience 
              FROM User u 
              JOIN Consultant c ON u.id = c.id 
              WHERE u.user_type = 'consultant'";
    
    // إضافة عوامل التصفية إذا كانت موجودة
    $params = [];
    $types = "";
    
    // تصفية حسب البحث (الاسم أو التخصص أو البريد الإلكتروني)
    if (isset($_GET['search']) && !empty($_GET['search'])) {
        $search = sanitizeInput($conn, $_GET['search']);
        $query .= " AND (u.name LIKE ? OR c.specialization LIKE ? OR u.email LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $types .= "sss";
    }
    
    // تصفية حسب التخصص
    if (isset($_GET['specialty']) && !empty($_GET['specialty'])) {
        $specialty = sanitizeInput($conn, $_GET['specialty']);
        $query .= " AND c.specialization = ?";
        $params[] = $specialty;
        $types .= "s";
    }
    
    // تصفية حسب سنوات الخبرة
    if (isset($_GET['experience']) && !empty($_GET['experience'])) {
        $experience = sanitizeInput($conn, $_GET['experience']);
        
        if ($experience === '1-3') {
            $query .= " AND c.years_of_experience BETWEEN 1 AND 3";
        } elseif ($experience === '4-7') {
            $query .= " AND c.years_of_experience BETWEEN 4 AND 7";
        } elseif ($experience === '10+') {
            $query .= " AND c.years_of_experience >= 10";
        }
    }
    
    // ترتيب النتائج
    $query .= " ORDER BY c.years_of_experience DESC";
    
    // إعداد وتنفيذ الاستعلام
    $stmt = mysqli_prepare($conn, $query);
    
    // ربط المعلمات إذا كانت موجودة
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    // تخزين النتائج في مصفوفة
    $consultants = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // تحويل سنوات الخبرة إلى نص للعرض
        $experienceText = $row['years_of_experience'] . ' سنوات';
        
        // استخدام رقم الهاتف الفعلي من قاعدة البيانات أو قيمة افتراضية إذا كان فارغًا
        $phone = !empty($row['phone']) ? $row['phone'] : '+966 5X XXX XXXX';
        
        // إضافة المستشار إلى المصفوفة
        $consultants[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'specialty' => $row['specialization'],
            'image' => 'images/default-profile.png', // صورة افتراضية
            'experience' => $experienceText,
            'rating' => rand(40, 50) / 10, // تقييم افتراضي بين 4.0 و 5.0
            'email' => $row['email'],
            'phone' => $phone // استخدام رقم الهاتف من قاعدة البيانات
        ];
    }
    
    // تنظيف الإخراج وإرسال JSON
    ob_end_clean();
    echo json_encode([
        'status' => 'success',
        'consultants' => $consultants
    ]);
    
} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
} finally {
    if (isset($stmt)) {
        mysqli_stmt_close($stmt);
    }
    
    if (isset($conn)) {
        mysqli_close($conn);
    }
}
?>