<?php
// تنظيف أي مخلفات قد تؤثر على الإخراج
ob_start();

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");

// تضمين ملف الاتصال بقاعدة البيانات
require_once 'config.php';

// دالة لتنظيف وفحص المدخلات
function sanitizeInput($conn, $input) {
    return trim(mysqli_real_escape_string($conn, $input));
}

try {
    // استعلام أساسي لجلب المستثمرين
    $query = "SELECT u.id, u.name, u.email, i.budget, i.investment_interests 
              FROM User u 
              JOIN Investor i ON u.id = i.id 
              WHERE u.user_type = 'investor'";
    
    // إضافة عوامل التصفية إذا كانت موجودة
    $params = [];
    $types = "";
    
    // تصفية حسب البحث (الاسم أو مجال الاستثمار أو البريد الإلكتروني)
    if (isset($_GET['search']) && !empty($_GET['search'])) {
        $search = sanitizeInput($conn, $_GET['search']);
        $query .= " AND (u.name LIKE ? OR i.investment_interests LIKE ? OR u.email LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
        $types .= "sss";
    }
    
    // تصفية حسب مجال الاستثمار
    if (isset($_GET['category']) && !empty($_GET['category'])) {
        $category = sanitizeInput($conn, $_GET['category']);
        $query .= " AND i.investment_interests LIKE ?";
        $params[] = "%$category%";
        $types .= "s";
    }
    
    // تصفية حسب الميزانية
    if (isset($_GET['budget']) && !empty($_GET['budget'])) {
        $budget = sanitizeInput($conn, $_GET['budget']);
        
        if ($budget === '10000-50000') {
            $query .= " AND i.budget BETWEEN 10000 AND 50000";
        } elseif ($budget === '50000-100000') {
            $query .= " AND i.budget BETWEEN 50000 AND 100000";
        } elseif ($budget === '100000+') {
            $query .= " AND i.budget >= 100000";
        }
    }
    
    // ترتيب النتائج
    $query .= " ORDER BY i.budget DESC";
    
    // إعداد وتنفيذ الاستعلام
    $stmt = mysqli_prepare($conn, $query);
    
    // ربط المعلمات إذا كانت موجودة
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    // تخزين النتائج في مصفوفة
    $investors = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // تحويل الميزانية إلى نص للعرض
        $budgetText = number_format($row['budget']) . ' ريال سعودي';
        
        // تحويل مجالات الاستثمار إلى نص
        $interests = $row['investment_interests'] ? $row['investment_interests'] : 'متنوعة';
        
        // إضافة المستثمر إلى المصفوفة
        $investors[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'interests' => $interests,
            'image' => 'images/default-investor.png', // صورة افتراضية
            'budget' => $budgetText,
            'email' => $row['email'],
            'funded_projects' => rand(1, 10) // عدد عشوائي من المشاريع الممولة للعرض
        ];
    }
    
    // تنظيف الإخراج وإرسال JSON
    ob_end_clean();
    echo json_encode([
        'status' => 'success',
        'investors' => $investors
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