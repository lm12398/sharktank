<?php
// بدء الجلسة
session_start();

// التحقق من تسجيل الدخول وأن المستخدم من نوع مستثمر
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'investor') {
    header("Location: login.php");
    exit;
}

// تضمين ملف الاتصال بقاعدة البيانات
require_once 'config.php';

// دالة لتنظيف المدخلات
function sanitizeInput($conn, $input) {
    return trim(mysqli_real_escape_string($conn, $input));
}

// متغيرات للرسائل
$successMessage = '';
$errorMessage = '';

// معالجة إضافة طلب استثمار جديد
if (isset($_POST['add_investment_request'])) {
    $projectId = intval($_POST['project_id']);
    $amountRequested = floatval($_POST['amount_requested']);
    $projectDescription = sanitizeInput($conn, $_POST['project_description']);
    
    // التحقق من إدخال البيانات المطلوبة
    if (empty($projectId) || empty($amountRequested) || empty($projectDescription)) {
        $errorMessage = "جميع الحقول المميزة بـ * مطلوبة";
    } else {
        // الحصول على معرف صاحب المشروع
        $sql = "SELECT owner_id FROM projects WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $projectId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            mysqli_stmt_bind_result($stmt, $ideaOwnerId);
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);
            
            // إدراج البيانات في جدول طلبات الاستثمار
            $sql = "INSERT INTO investmentrequest (investor_id, ideaOwner_id, project_id, amount_requested, project_description, created_at) 
                    VALUES (?, ?, ?, ?, ?, NOW())";
            
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "iiids", $_SESSION['user_id'], $ideaOwnerId, $projectId, $amountRequested, $projectDescription);
            
            if (mysqli_stmt_execute($stmt)) {
                $successMessage = "تم إرسال طلب الاستثمار بنجاح";
            } else {
                $errorMessage = "حدث خطأ أثناء إرسال طلب الاستثمار: " . mysqli_error($conn);
            }
            
            mysqli_stmt_close($stmt);
        } else {
            $errorMessage = "لم يتم العثور على المشروع المحدد";
            mysqli_stmt_close($stmt);
        }
    }
}

// معالجة تحديث طلب استثمار
if (isset($_POST['update_investment_request'])) {
    $requestId = intval($_POST['request_id']);
    $amountRequested = floatval($_POST['amount_requested']);
    $projectDescription = sanitizeInput($conn, $_POST['project_description']);
    
    // التحقق من إدخال البيانات المطلوبة
    if (empty($amountRequested) || empty($projectDescription)) {
        $errorMessage = "جميع الحقول المميزة بـ * مطلوبة";
    } else {
        // التأكد من أن طلب الاستثمار يخص المستخدم الحالي
        $checkOwnership = "SELECT investor_id FROM investmentrequest WHERE id = ? AND investor_id = ?";
        $stmt = mysqli_prepare($conn, $checkOwnership);
        mysqli_stmt_bind_param($stmt, "ii", $requestId, $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            mysqli_stmt_close($stmt);
            
            // تحديث بيانات طلب الاستثمار
            $sql = "UPDATE investmentrequest SET amount_requested = ?, project_description = ? 
                    WHERE id = ? AND investor_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "dsii", $amountRequested, $projectDescription, $requestId, $_SESSION['user_id']);
            
            if (mysqli_stmt_execute($stmt)) {
                $successMessage = "تم تحديث طلب الاستثمار بنجاح";
            } else {
                $errorMessage = "حدث خطأ أثناء تحديث طلب الاستثمار: " . mysqli_error($conn);
            }
            
            mysqli_stmt_close($stmt);
        } else {
            $errorMessage = "ليس لديك صلاحية تعديل هذا الطلب";
            mysqli_stmt_close($stmt);
        }
    }
}

// معالجة حذف طلب استثمار
if (isset($_POST['delete_investment_request'])) {
    $requestId = intval($_POST['request_id']);
    
    // التحقق من ملكية طلب الاستثمار
    $checkOwnership = "SELECT investor_id FROM investmentrequest WHERE id = ? AND investor_id = ?";
    $stmt = mysqli_prepare($conn, $checkOwnership);
    mysqli_stmt_bind_param($stmt, "ii", $requestId, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        mysqli_stmt_close($stmt);
        
        // حذف طلب الاستثمار
        $sql = "DELETE FROM investmentrequest WHERE id = ? AND investor_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $requestId, $_SESSION['user_id']);
        
        if (mysqli_stmt_execute($stmt)) {
            $successMessage = "تم حذف طلب الاستثمار بنجاح";
        } else {
            $errorMessage = "حدث خطأ أثناء حذف طلب الاستثمار: " . mysqli_error($conn);
        }
        
        mysqli_stmt_close($stmt);
    } else {
        $errorMessage = "ليس لديك صلاحية حذف هذا الطلب";
        mysqli_stmt_close($stmt);
    }
}

// جلب كافة طلبات الاستثمار للمستخدم
$sql = "SELECT ir.id, ir.amount_requested, ir.project_description, ir.review, ir.created_at, ir.created_at as updated_at, 
        p.project_name, u.name as idea_owner_name
        FROM investmentrequest ir 
        JOIN projects p ON ir.project_id = p.id
        JOIN user u ON p.owner_id = u.id 
        WHERE ir.investor_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($result)) {
    $investmentRequests[] = $row;
}

mysqli_stmt_close($stmt);

// جلب قائمة المشاريع المتاحة للاستثمار
$availableProjects = [];
$sql = "SELECT p.id, p.project_name, p.description, p.category, p.budget, p.duration, u.name as owner_name
        FROM projects p
        JOIN user u ON p.owner_id = u.id
        WHERE p.status = 'In Progress'
        ORDER BY p.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($result)) {
    $availableProjects[] = $row;
}

mysqli_stmt_close($stmt);

// جلب معلومات المستثمر
$userInfo = [];
$sql = "SELECT u.name, u.email, u.phone, i.budget, i.investment_interests 
        FROM user u 
        JOIN investor i ON u.id = i.id 
        WHERE u.id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($row = mysqli_fetch_assoc($result)) {
    $userInfo = $row;
    // تحويل سلسلة المجالات إلى مصفوفة
    $userInfo['investment_interests'] = explode(',', $userInfo['investment_interests']);
}

mysqli_stmt_close($stmt);

// إحصائيات طلبات الاستثمار
$investmentRequests = isset($investmentRequests) && is_array($investmentRequests) ? $investmentRequests : [];
$totalRequests = count($investmentRequests);
$pendingReview = 0;
$reviewedRequests = 0;

foreach ($investmentRequests as $request) {
    if (empty($request['review'])) {
        $pendingReview++;
    } else {
        $reviewedRequests++;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المستثمر</title>
    <link rel="stylesheet" href="main.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            font-family: 'Tajawal', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
            color: #333;
        }
        


        .logout-btn {
            background-color: #e74c3c;
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            transition: background-color 0.3s ease;
            margin-right: 10px;
        }

        .logout-btn:hover {
            background-color: #c0392b;
        }
        
        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-top: 80px;
            padding: 20px;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .dashboard-title {
            font-size: 24px;
            margin-bottom: 20px;
            color: #1a365d;
            border-bottom: 2px solid #1a365d;
            padding-bottom: 10px;
        }
        
        /* ===== STATISTICS ===== */
        .statistics {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .stat-card {
            flex: 1;
            min-width: 200px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
            padding: 15px;
            margin: 0 10px 10px 0;
            text-align: center;
        }
        
        .stat-card h3 {
            font-size: 16px;
            color: #666;
            margin-top: 0;
        }
        
        .stat-card .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #1a365d;
        }
        
        /* ===== TABS ===== */
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }
        
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .tab.active {
            border-bottom: 3px solid #1a365d;
            color: #1a365d;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* ===== FORM STYLES ===== */
        .form-container {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        input, textarea, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
            font-family: 'Tajawal', sans-serif;
        }
        
        input:focus, textarea:focus, select:focus {
            border-color: #1a365d;
            outline: none;
        }
        
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        button {
            padding: 10px 15px;
            background-color: #1a365d;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s ease;
            font-family: 'Tajawal', sans-serif;
        }
        
        button:hover {
            background-color: #15294a;
        }
        
        .btn-danger {
            background-color: #e74c3c;
        }
        
        .btn-danger:hover {
            background-color: #c0392b;
        }
        
        /* ===== INVESTMENT REQUESTS TABLE ===== */
        .requests-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .requests-table th, .requests-table td {
            padding: 12px 15px;
            text-align: right;
            border-bottom: 1px solid #ddd;
        }
        
        .requests-table th {
            background-color: #f9f9f9;
            color: #333;
            font-weight: 600;
        }
        
        .requests-table tr:hover {
            background-color: #f5f5f5;
        }
        
        .requests-table .actions {
            display: flex;
            justify-content: flex-end;
        }
        
        .requests-table .actions button {
            margin-right: 5px;
            padding: 6px 10px;
            font-size: 14px;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-pending {
            background-color: #ffeaa7;
            color: #d35400;
        }
        
        .status-reviewed {
            background-color: #d4edda;
            color: #155724;
        }
        
        /* ===== ALERTS ===== */
        .alert {
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-weight: 500;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* ===== PROFILE INFO ===== */
        .profile-info {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .profile-info h3 {
            margin-top: 0;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        
        .profile-info p {
            margin: 5px 0;
        }
        
        .profile-info .label {
            font-weight: 600;
            margin-left: 10px;
            color: #555;
        }
        
        .interests-tags {
            display: flex;
            flex-wrap: wrap;
            margin-top: 5px;
        }
        
        .interest-tag {
            background-color: #e2e8f0;
            color: #4a5568;
            padding: 5px 10px;
            border-radius: 15px;
            margin-left: 5px;
            margin-bottom: 5px;
            font-size: 14px;
        }
        
        /* ===== MODAL ===== */
        .modal {
            display: none;
            position: fixed;
            z-index: 1050;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
        }
        
        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            width: 60%;
            max-width: 700px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .close {
            color: #aaa;
            float: left;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #000;
        }
        
        /* ===== IDEA OWNERS LIST ===== */
        .idea-owners-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .idea-owner-card {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
            padding: 15px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .idea-owner-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .idea-owner-card h4 {
            margin-top: 0;
            color: #1a365d;
            font-size: 18px;
        }
        
        .idea-owner-card p {
            margin: 5px 0;
            color: #4a5568;
        }
        
        .idea-owner-card .card-footer {
            display: flex;
            justify-content: flex-end;
            margin-top: 15px;
        }
        
        .idea-category-badge {
            background-color: #e2e8f0;
            color: #4a5568;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            display: inline-block;
            margin-top: 5px;
        }
        
        @media (max-width: 768px) {
            .statistics {
                flex-direction: column;
            }
            
            .stat-card {
                margin-bottom: 10px;
                margin-right: 0;
            }
            
            .modal-content {
                width: 80%;
            }
            
            .requests-table {
                font-size: 14px;
            }
            
            .requests-table .actions {
                flex-direction: column;
            }
            
            .requests-table .actions button {
                margin-bottom: 5px;
            }
            
            .idea-owners-list {
                grid-template-columns: 1fr;
            }
        }
    </style>

</head>
<body>
<header>
    <div class="header-container">
        <div class="logo-class">
            <img src="images/logo-removebg-preview.png" alt="Logo">
        </div>
        <nav>
            <ul>
                <li><a href="home.php">الرئيسية</a></li>
                <li><a href="about_as.php">نبذة عنا</a></li>
                <li class="dropdown">
                    <a href="#" class="dropdown-btn">خدماتنا</a>
                    <div class="dropdown-content">
                        <a href="enrichment.php">معاينة المواد الإثرائية</a>
                        <a href="consultants.php">استشارات من محترفين</a>
                        <a href="investors.php">تواصل مع مستثمرين</a>
                    </div>
                </li>
                <li><a href="contactUs.php">تواصل معنا</a></li>
            </ul>
        </nav>


<a href="logout.php" class="logout-btn">تسجيل الخروج</a>
        
    </div>
</header>
    
    <div class="main-content">
        <h1 class="dashboard-title">لوحة تحكم المستثمر</h1>
        
        <?php if(!empty($successMessage)): ?>
            <div class="alert alert-success"><?php echo $successMessage; ?></div>
        <?php endif; ?>
        
        <?php if(!empty($errorMessage)): ?>
            <div class="alert alert-danger"><?php echo $errorMessage; ?></div>
        <?php endif; ?>
        
        <div class="statistics">
            <div class="stat-card">
                <h3>إجمالي طلبات الاستثمار</h3>
                <div class="stat-value"><?php echo $totalRequests; ?></div>
            </div>
            <div class="stat-card">
                <h3>طلبات بانتظار الرد</h3>
                <div class="stat-value"><?php echo $pendingReview; ?></div>
            </div>
            <div class="stat-card">
                <h3>طلبات تمت مراجعتها</h3>
                <div class="stat-value"><?php echo $reviewedRequests; ?></div>
            </div>
            <div class="stat-card">
                <h3>الميزانية المتاحة</h3>
                <div class="stat-value"><?php echo number_format(isset($userInfo['budget']) ? $userInfo['budget'] : 0); ?> ريال</div>
            </div>
        </div>
        
        <div class="tabs">
            <div class="tab active" data-tab="requests">طلبات الاستثمار</div>
            <div class="tab" data-tab="explore">استكشاف المشاريع</div>
            <div class="tab" data-tab="add-request">إرسال طلب استثمار</div>
            <div class="tab" data-tab="profile">الملف الشخصي</div>
        </div>
        
        <!-- قسم طلبات الاستثمار -->
        <div class="tab-content active" id="requests-tab">
            <?php if(empty($investmentRequests)): ?>
                <div class="form-container">
                    <p>لا توجد طلبات استثمار حالياً. يمكنك استكشاف المشاريع وإرسال طلبات استثمار جديدة.</p>
                </div>
            <?php else: ?>
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th>المشروع</th>
                            <th>صاحب المشروع</th>
                            <th>المبلغ المطلوب (ريال)</th>
                            <th>تاريخ الطلب</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($investmentRequests as $request): ?>
                            <tr>
                                <td><?php echo $request['project_name']; ?></td>
                                <td><?php echo $request['idea_owner_name']; ?></td>
                                <td><?php echo number_format($request['amount_requested']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($request['created_at'])); ?></td>
                                <td>
                                    <?php if(empty($request['review'])): ?>
                                        <span class="status-badge status-pending">بانتظار الرد</span>
                                    <?php else: ?>
                                        <span class="status-badge status-reviewed">تمت المراجعة</span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <button onclick="viewRequest(<?php echo htmlspecialchars(json_encode($request)); ?>)" class="btn-view">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if(empty($request['review'])): ?>
                                        <button onclick="editRequest(<?php echo htmlspecialchars(json_encode($request)); ?>)" class="btn-edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="confirmDelete(<?php echo $request['id']; ?>)" class="btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- قسم استكشاف المشاريع -->
        <div class="tab-content" id="explore-tab">
            <div class="form-container">
                <h3>استكشاف المشاريع المتاحة</h3>
                <p>استعرض المشاريع المتاحة للاستثمار وتواصل مع أصحابها لبدء رحلة استثمار ناجحة.</p>
                
                <?php if(empty($availableProjects)): ?>
                    <p>لا توجد مشاريع متاحة للاستثمار حالياً.</p>
                <?php else: ?>
                    <div class="projects-list">
                        <?php foreach($availableProjects as $project): ?>
                            <div class="project-card">
                                <h4><?php echo $project['project_name']; ?></h4>
                                <p><strong>صاحب المشروع:</strong> <?php echo $project['owner_name']; ?></p>
                                <p><strong>وصف المشروع:</strong> <?php echo $project['description']; ?></p>
                                <div class="project-details">
                                    <span class="project-category-badge"><?php echo $project['category']; ?></span>
                                    <span class="project-budget">الميزانية: <?php echo number_format($project['budget']); ?> ريال</span>
                                    <span class="project-duration">المدة المتوقعة: <?php echo $project['duration']; ?> شهر</span>
                                </div>
                                <div class="card-footer">
                                    <button onclick="startInvestmentRequest(<?php echo $project['id']; ?>, '<?php echo addslashes($project['project_name']); ?>')">
                                        إرسال طلب استثمار <i class="fas fa-paper-plane"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- قسم إرسال طلب استثمار -->
        <div class="tab-content" id="add-request-tab">
            <div class="form-container">
                <h3>إرسال طلب استثمار جديد</h3>
                <form method="post" action="">
                    <div class="form-group">
                        <label for="project_id">المشروع المراد *</label>
                        <select name="project_id" id="project_id" required>
                            <option value="">اختر المشروع</option>
                            <?php foreach($availableProjects as $project): ?>
                                <option value="<?php echo $project['id']; ?>">
                                    <?php echo $project['project_name']; ?> - <?php echo $project['owner_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="amount_requested">المبلغ المطلوب استثماره (ريال) *</label>
                        <input type="number" name="amount_requested" id="amount_requested" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="project_description">وصف الاستثمار المقترح *</label>
                        <textarea name="project_description" id="project_description" rows="5" required></textarea>
                    </div>
                    
                    <button type="submit" name="add_investment_request">إرسال الطلب</button>
                </form>
            </div>
        </div>
        
        <!-- قسم الملف الشخصي -->
        <div class="tab-content" id="profile-tab">
            <div class="profile-info">
                <h3>معلومات المستثمر</h3>
                
                <p><span class="label">الاسم:</span> <?php echo isset($userInfo['name']) ? $userInfo['name'] : ''; ?></p>
                <p><span class="label">البريد الإلكتروني:</span> <?php echo isset($userInfo['email']) ? $userInfo['email'] : ''; ?></p>
                <p><span class="label">رقم الهاتف:</span> <?php echo isset($userInfo['phone']) ? $userInfo['phone'] : ''; ?></p>
                <p><span class="label">الميزانية المتاحة:</span> <?php echo number_format(isset($userInfo['budget']) ? $userInfo['budget'] : 0); ?> ريال</p>
                
                <p><span class="label">مجالات الاستثمار:</span></p>
                <div class="interests-tags">
                    <?php if(isset($userInfo['investment_interests']) && is_array($userInfo['investment_interests'])): ?>
                        <?php foreach($userInfo['investment_interests'] as $interest): ?>
                            <span class="interest-tag"><?php echo $interest; ?></span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div style="margin-top: 20px;">
                    <a href="edit_investor_profile.php" style="text-decoration: none;">
                        <button>تعديل الملف الشخصي</button>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- نوافذ الموديل (Modal Windows) -->
        <!-- موديل عرض تفاصيل الطلب -->
        <div id="viewRequestModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="closeModal('viewRequestModal')">&times;</span>
                <h3>تفاصيل طلب الاستثمار</h3>
                
                <div id="requestDetails">
                    <!-- سيتم ملء المحتوى بواسطة JavaScript -->
                </div>
            </div>
        </div>
        
        <!-- موديل تعديل الطلب -->
        <div id="editRequestModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="closeModal('editRequestModal')">&times;</span>
                <h3>تعديل طلب الاستثمار</h3>
                
                <form method="post" action="" id="edit-request-form">
                    <input type="hidden" name="request_id" id="edit_request_id">
                    
                    <div class="form-group">
                        <label for="edit_amount_requested">المبلغ المطلوب استثماره (ريال) *</label>
                        <input type="number" name="amount_requested" id="edit_amount_requested" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_project_description">وصف الاستثمار المقترح *</label>
                        <textarea name="project_description" id="edit_project_description" rows="5" required></textarea>
                    </div>
                    
                    <button type="submit" name="update_investment_request">تحديث الطلب</button>
                </form>
            </div>
        </div>
        
        <!-- موديل حذف الطلب -->
        <div id="deleteRequestModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="closeModal('deleteRequestModal')">&times;</span>
                <h3>تأكيد حذف الطلب</h3>
                
                <p>هل أنت متأكد من رغبتك في حذف طلب الاستثمار هذا؟</p>
                
                <form method="post" action="">
                    <input type="hidden" name="request_id" id="delete_request_id">
                    
                    <div style="display: flex; justify-content: space-between; margin-top: 20px;">
                        <button type="button" onclick="closeModal('deleteRequestModal')">إلغاء</button>
                        <button type="submit" name="delete_investment_request" class="btn-danger">حذف</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // تبديل التبويبات
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', function() {
                // إزالة الكلاس النشط من كل التبويبات
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(tc => tc.classList.remove('active'));
                
                // إضافة الكلاس النشط للتبويب الذي تم النقر عليه
                this.classList.add('active');
                
                // إظهار المحتوى المرتبط بالتبويب
                const tabId = this.getAttribute('data-tab') + '-tab';
                document.getElementById(tabId).classList.add('active');
            });
        });
        
        // عرض موديل
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }
        
        // إغلاق موديل
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // عرض تفاصيل الطلب
        function viewRequest(request) {
            const requestDetailsElement = document.getElementById('requestDetails');
            
            // تنسيق تاريخ الإنشاء
            const createdDate = new Date(request.created_at).toLocaleDateString('ar-SA');
            
            // إنشاء محتوى HTML يعرض تفاصيل الطلب
            let detailsHTML = `
                <div class="form-group">
                    <label>المشروع:</label>
                    <p>${request.project_name}</p>
                </div>
                <div class="form-group">
                    <label>صاحب المشروع:</label>
                    <p>${request.idea_owner_name}</p>
                </div>
                <div class="form-group">
                    <label>المبلغ المطلوب:</label>
                    <p>${request.amount_requested.toLocaleString()} ريال</p>
                </div>
                <div class="form-group">
                    <label>وصف الاستثمار المقترح:</label>
                    <p>${request.project_description}</p>
                </div>
                <div class="form-group">
                    <label>تاريخ الطلب:</label>
                    <p>${createdDate}</p>
                </div>
            `;
            
            // إضافة التعليق إذا كان موجوداً
            if (request.review) {
                const reviewDate = request.created_at ? new Date(request.created_at).toLocaleDateString('ar-SA') : '';
                detailsHTML += `
                    <div class="form-group">
                        <label>التعليق على الطلب:</label>
                        <p>${request.review}</p>
                    </div>
                    <div class="form-group">
                        <label>تاريخ الرد:</label>
                        <p>${reviewDate}</p>
                    </div>
                `;
            }
            requestDetailsElement.innerHTML = detailsHTML;
            openModal('viewRequestModal');
        }
        
        // تعديل طلب
        function editRequest(request) {
            document.getElementById('edit_request_id').value = request.id;
            document.getElementById('edit_amount_requested').value = request.amount_requested;
            document.getElementById('edit_project_description').value = request.project_description;
            
            openModal('editRequestModal');
        }
        
        // تأكيد حذف الطلب
        function confirmDelete(requestId) {
            document.getElementById('delete_request_id').value = requestId;
            openModal('deleteRequestModal');
        }
        
        // بدء طلب استثمار من صفحة استكشاف المشاريع
        function startInvestmentRequest(projectId, projectName) {
            // اختيار المشروع في نموذج إرسال الطلب
            const selectElement = document.getElementById('project_id');
            for (let i = 0; i < selectElement.options.length; i++) {
                if (selectElement.options[i].value == projectId) {
                    selectElement.selectedIndex = i;
                    break;
                }
            }
            
            // التبديل إلى تبويب إرسال طلب استثمار
            document.querySelector('.tab[data-tab="add-request"]').click();
            
            // التمرير إلى النموذج
            document.getElementById('add-request-tab').scrollIntoView({behavior: 'smooth'});
        }
        
        // إغلاق المودال عند النقر خارجه
        window.onclick = function(event) {
            const modals = document.getElementsByClassName('modal');
            for (let i = 0; i < modals.length; i++) {
                if (event.target == modals[i]) {
                    modals[i].style.display = 'none';
                }
            }
        }
        
        // إخفاء رسائل النجاح والخطأ بعد 5 ثوانٍ
        setTimeout(function() {
            const alerts = document.getElementsByClassName('alert');
            for (let i = 0; i < alerts.length; i++) {
                alerts[i].style.display = 'none';
            }
        }, 5000);
    </script>
</body>
</html>