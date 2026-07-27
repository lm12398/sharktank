<?php
// بدء الجلسة
session_start();

// التحقق من تسجيل الدخول وأن المستخدم من نوع صاحب فكرة
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'ideaOwner') {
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

// معالجة إضافة مشروع جديد
if (isset($_POST['add_project'])) {
    $projectName = sanitizeInput($conn, $_POST['project_name']);
    $projectDescription = sanitizeInput($conn, $_POST['project_description']);
    $projectCategory = sanitizeInput($conn, $_POST['project_category']);
    $projectBudget = floatval($_POST['project_budget']);
    $projectDuration = intval($_POST['project_duration']);
    
    // التحقق من إدخال البيانات المطلوبة
    if (empty($projectName) || empty($projectDescription) || empty($projectCategory)) {
        $errorMessage = "جميع الحقول المميزة بـ * مطلوبة";
    } else {
        // إدراج البيانات في جدول المشاريع
        $sql = "INSERT INTO projects (owner_id, project_name, description, category, budget, duration, created_at, status) 
                VALUES (?, ?, ?, ?, ?, ?, NOW(), 'In Progress')";
        
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "isssdi", $_SESSION['user_id'], $projectName, $projectDescription, $projectCategory, $projectBudget, $projectDuration);
        
        if (mysqli_stmt_execute($stmt)) {
            $successMessage = "تمت إضافة المشروع بنجاح";
        } else {
            $errorMessage = "حدث خطأ أثناء إضافة المشروع: " . mysqli_error($conn);
        }
        
        mysqli_stmt_close($stmt);
    }
}

// معالجة تحديث مشروع
if (isset($_POST['update_project'])) {
    $projectId = intval($_POST['project_id']);
    $projectName = sanitizeInput($conn, $_POST['project_name']);
    $projectDescription = sanitizeInput($conn, $_POST['project_description']);
    $projectCategory = sanitizeInput($conn, $_POST['project_category']);
    $projectBudget = floatval($_POST['project_budget']);
    $projectDuration = intval($_POST['project_duration']);
    
    // التحقق من إدخال البيانات المطلوبة
    if (empty($projectName) || empty($projectDescription) || empty($projectCategory)) {
        $errorMessage = "جميع الحقول المميزة بـ * مطلوبة";
    } else {
        // التأكد من أن المشروع يخص المستخدم الحالي
        $checkOwnership = "SELECT owner_id FROM projects WHERE id = ? AND owner_id = ?";
        $stmt = mysqli_prepare($conn, $checkOwnership);
        mysqli_stmt_bind_param($stmt, "ii", $projectId, $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            mysqli_stmt_close($stmt);
            
            // تحديث بيانات المشروع
            $sql = "UPDATE projects SET project_name = ?, description = ?, category = ?, budget = ?, duration = ? 
                    WHERE id = ? AND owner_id = ?";
            
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssddii", $projectName, $projectDescription, $projectCategory, $projectBudget, $projectDuration, $projectId, $_SESSION['user_id']);
            
            if (mysqli_stmt_execute($stmt)) {
                $successMessage = "تم تحديث المشروع بنجاح";
            } else {
                $errorMessage = "حدث خطأ أثناء تحديث المشروع: " . mysqli_error($conn);
            }
            
            mysqli_stmt_close($stmt);
        } else {
            $errorMessage = "ليس لديك صلاحية تعديل هذا المشروع";
            mysqli_stmt_close($stmt);
        }
    }
}

// معالجة حذف مشروع
if (isset($_POST['delete_project'])) {
    $projectId = intval($_POST['project_id']);
    
    // التحقق من ملكية المشروع
    $checkOwnership = "SELECT owner_id FROM projects WHERE id = ? AND owner_id = ?";
    $stmt = mysqli_prepare($conn, $checkOwnership);
    mysqli_stmt_bind_param($stmt, "ii", $projectId, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        mysqli_stmt_close($stmt);
        
        // حذف المشروع
        $sql = "DELETE FROM projects WHERE id = ? AND owner_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $projectId, $_SESSION['user_id']);
        
        if (mysqli_stmt_execute($stmt)) {
            $successMessage = "تم حذف المشروع بنجاح";
        } else {
            $errorMessage = "حدث خطأ أثناء حذف المشروع: " . mysqli_error($conn);
        }
        
        mysqli_stmt_close($stmt);
    } else {
        $errorMessage = "ليس لديك صلاحية حذف هذا المشروع";
        mysqli_stmt_close($stmt);
    }
}
// Fetch all consultants
$consultants = [];
$sql = "SELECT u.id, u.name, u.email, u.phone, c.specialization, c.years_of_experience, c.experience 
        FROM user u 
        JOIN consultant c ON u.id = c.id 
        WHERE u.user_type = 'Consultant'
        ORDER BY u.name";

$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $consultants[] = $row;
    }
    mysqli_free_result($result);
}

// Handle consultation request submission
if (isset($_POST['send_consultation_request'])) {
    $consultantId = intval($_POST['consultant_id']);
    $sessionData = sanitizeInput($conn, $_POST['session_data']);
    
    // Validate the data
    if (empty($sessionData)) {
        $errorMessage = "الرجاء إدخال تفاصيل الاستشارة المطلوبة";
    } else {
        // Insert consultation request
        $sql = "INSERT INTO consultation (consultant_id, ideaOwner_id, session_data, status) 
                VALUES (?, ?, ?, 'Pending')";
        
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "iis", $consultantId, $_SESSION['user_id'], $sessionData);
        
        if (mysqli_stmt_execute($stmt)) {
            $successMessage = "تم إرسال طلب الاستشارة بنجاح";
        } else {
            $errorMessage = "حدث خطأ أثناء إرسال طلب الاستشارة: " . mysqli_error($conn);
        }
        
        mysqli_stmt_close($stmt);
    }
}

// Fetch existing consultation requests
$consultationRequests = [];
$sql = "SELECT c.id, c.consultant_id, c.session_data, c.status, u.name AS consultant_name
        FROM consultation c
        JOIN user u ON c.consultant_id = u.id
        WHERE c.ideaOwner_id = ?
        ORDER BY c.id DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($result)) {
    $consultationRequests[] = $row;
}

mysqli_stmt_close($stmt);
// معالجة تحديث حالة طلب الاستثمار
if (isset($_POST['update_investment_request'])) {
    $requestId = intval($_POST['request_id']);
    $review = sanitizeInput($conn, $_POST['review']);
    
    // التحقق من ملكية الطلب (أي أنه مرسل إلى المستخدم الحالي)
    $checkOwnership = "SELECT id FROM investmentrequest WHERE id = ? AND ideaOwner_id = ?";
    $stmt = mysqli_prepare($conn, $checkOwnership);
    mysqli_stmt_bind_param($stmt, "ii", $requestId, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        mysqli_stmt_close($stmt);
        
        // تحديث حالة الطلب
        $sql = "UPDATE investmentrequest SET review = ? WHERE id = ? AND ideaOwner_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sii", $review, $requestId, $_SESSION['user_id']);
        
        if (mysqli_stmt_execute($stmt)) {
            $successMessage = "تم تحديث حالة طلب الاستثمار بنجاح";
        } else {
            $errorMessage = "حدث خطأ أثناء تحديث حالة الطلب: " . mysqli_error($conn);
        }
        
        mysqli_stmt_close($stmt);
    } else {
        $errorMessage = "ليس لديك صلاحية تعديل هذا الطلب";
        mysqli_stmt_close($stmt);
    }
}

// جلب كافة مشاريع المستخدم
$projects = [];
$sql = "SELECT id, project_name, description, category, budget, duration, created_at, status 
        FROM projects 
        WHERE owner_id = ? 
        ORDER BY created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($result)) {
    $projects[] = $row;
}

mysqli_stmt_close($stmt);

// جلب معلومات المستخدم
$userInfo = [];
$sql = "SELECT u.name, u.email, u.phone, io.business_idea, io.idea_category 
        FROM user u 
        JOIN ideaowner io ON u.id = io.id 
        WHERE u.id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($row = mysqli_fetch_assoc($result)) {
    $userInfo = $row;
}

mysqli_stmt_close($stmt);

// جلب طلبات الاستثمار للمستخدم
$investmentRequests = [];
$sql = "SELECT ir.id, ir.investor_id, ir.amount_requested, ir.project_description, ir.review, ir.created_at, 
        u.name as investor_name, p.project_name 
        FROM investmentrequest ir 
        JOIN user u ON ir.investor_id = u.id 
        JOIN projects p ON ir.project_id = p.id
        WHERE ir.ideaOwner_id = ? 
        ORDER BY ir.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($result)) {
    $investmentRequests[] = $row;
}

mysqli_stmt_close($stmt);

// إحصائيات المشاريع
$totalProjects = count($projects);
$inProgressProjects = 0;
$completedProjects = 0;
$closedProjects = 0;

foreach ($projects as $project) {
    if ($project['status'] === 'In Progress') {
        $inProgressProjects++;
    } elseif ($project['status'] === 'Completed') {
        $completedProjects++;
    } elseif ($project['status'] === 'Closed') {
        $closedProjects++;
    }
}
if (isset($_POST['accept_request'])) {
    $requestId = $_POST['request_id'];
    $updateQuery = "UPDATE investmentrequest SET status = 'Accepted' WHERE id = $requestId";
    mysqli_query($conn, $updateQuery);
}

if (isset($_POST['reject_request'])) {
    $requestId = $_POST['request_id'];
    $updateQuery = "UPDATE investmentrequest SET status = 'Rejected' WHERE id = $requestId";
    mysqli_query($conn, $updateQuery);
}


// إحصائيات طلبات الاستثمار
$totalRequests = count($investmentRequests);
$pendingRequests = 0;
$reviewedRequests = 0;

foreach ($investmentRequests as $request) {
    if (empty($request['review'])) {
        $pendingRequests++;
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
    <title>لوحة تحكم صاحب الفكرة</title>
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
        
        /* ===== HEADER ===== */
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
        
        /* ===== PROJECTS TABLE ===== */
        .projects-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .projects-table th, .projects-table td {
            padding: 12px 15px;
            text-align: right;
            border-bottom: 1px solid #ddd;
        }
        
        .projects-table th {
            background-color: #f9f9f9;
            color: #333;
            font-weight: 600;
        }
        
        .projects-table tr:hover {
            background-color: #f5f5f5;
        }
        
        .projects-table .actions {
            display: flex;
            justify-content: flex-end;
        }
        
        .projects-table .actions button {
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
        
        .status-approved {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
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
            
            .projects-table {
                font-size: 14px;
            }
            
            .projects-table .actions {
                flex-direction: column;
            }
            
            .projects-table .actions button {
                margin-bottom: 5px;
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
        <h1 class="dashboard-title">لوحة تحكم صاحب الفكرة</h1>
        
        <?php if(!empty($successMessage)): ?>
            <div class="alert alert-success"><?php echo $successMessage; ?></div>
        <?php endif; ?>
        
        <?php if(!empty($errorMessage)): ?>
            <div class="alert alert-danger"><?php echo $errorMessage; ?></div>
        <?php endif; ?>
        
        <div class="statistics">
            <div class="stat-card">
                <h3>إجمالي المشاريع</h3>
                <div class="stat-value"><?php echo $totalProjects; ?></div>
            </div>
            <div class="stat-card">
                <h3>المشاريع قيد التنفيذ</h3>
                <div class="stat-value"><?php echo $inProgressProjects; ?></div>
            </div>
            <div class="stat-card">
                <h3>طلبات الاستثمار</h3>
                <div class="stat-value"><?php echo $totalRequests; ?></div>
            </div>
            <div class="stat-card">
                <h3>طلبات قيد الانتظار</h3>
                <div class="stat-value"><?php echo $pendingRequests; ?></div>
            </div>
        </div>
        
        <div class="tabs">
            <div class="tab active" data-tab="projects">مشاريعي</div>
            <div class="tab" data-tab="add-project">إضافة مشروع جديد</div>
            <div class="tab" data-tab="consultants">المستشارين</div>
            <div class="tab" data-tab="investment-requests">طلبات الاستثمار <?php if ($pendingRequests > 0): ?><span class="notification-badge"><?php echo $pendingRequests; ?></span><?php endif; ?></div>
            <div class="tab" data-tab="profile">الملف الشخصي</div>
        </div>
        
        <!-- قسم المشاريع -->
        <div class="tab-content active" id="projects-tab">
            <?php if(empty($projects)): ?>
                <div class="form-container">
                    <p>لا توجد مشاريع حالياً. قم بإضافة مشروع جديد من خلال تبويب "إضافة مشروع جديد".</p>
                </div>
            <?php else: ?>
                <table class="projects-table">
                    <thead>
                        <tr>
                            <th>اسم المشروع</th>
                            <th>المجال</th>
                            <th>الميزانية (ريال)</th>
                            <th>المدة (بالأشهر)</th>
                            <th>تاريخ الإنشاء</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($projects as $project): ?>
                            <tr>
                                <td><?php echo $project['project_name']; ?></td>
                                <td><?php echo $project['category']; ?></td>
                                <td><?php echo number_format($project['budget']); ?></td>
                                <td><?php echo $project['duration']; ?></td>
                                <td><?php echo date('Y-m-d', strtotime($project['created_at'])); ?></td>
                                <td>
                                    <?php 
                                        $statusClass = 'status-in-progress';
                                        $statusText = 'قيد التنفيذ';
                                        
                                        if($project['status'] === 'Completed') {
                                            $statusClass = 'status-completed';
                                            $statusText = 'مكتمل';
                                        } elseif($project['status'] === 'Closed') {
                                            $statusClass = 'status-closed';
                                            $statusText = 'مغلق';
                                        }
                                    ?>
                                    <span class="status-badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                                </td>
                                <td class="actions">
                                    <button onclick="viewProject(<?php echo htmlspecialchars(json_encode($project)); ?>)" class="btn-view">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button onclick="editProject(<?php echo htmlspecialchars(json_encode($project)); ?>)" class="btn-edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="confirmDelete(<?php echo $project['id']; ?>)" class="btn-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- قسم إضافة مشروع -->
        <div class="tab-content" id="add-project-tab">
            <div class="form-container">
                <h3>إضافة مشروع جديد</h3>
                <form id="addProjectForm" method="post" action="">
                    <div class="form-group">
                        <label for="project_name">اسم المشروع *</label>
                        <input type="text" id="project_name" name="project_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="project_description">وصف المشروع *</label>
                        <textarea id="project_description" name="project_description" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="project_category">مجال المشروع *</label>
                        <select id="project_category" name="project_category" required>
                            <option value="">اختر المجال</option>
                            <option value="تقنية">تقنية</option>
                            <option value="مطاعم وأغذية">مطاعم وأغذية</option>
                            <option value="عقارات">عقارات</option>
                            <option value="تعليم">تعليم</option>
                            <option value="رعاية صحية">رعاية صحية</option>
                            <option value="أخرى">أخرى</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="project_budget">الميزانية المطلوبة (ريال سعودي)</label>
                        <input type="number" id="project_budget" name="project_budget" min="0" step="1000" value="0">
                    </div>
                    
                    <div class="form-group">
                        <label for="project_duration">المدة المتوقعة (بالأشهر)</label>
                        <input type="number" id="project_duration" name="project_duration" min="1" max="60" value="1">
                    </div>
                    
                    <button type="submit" name="add_project">إضافة المشروع</button>
                </form>
            </div>
        </div>
        <!-- Add this tab content section -->
<div class="tab-content" id="consultants-tab">
    <div class="consultants-container">
        <h3>قائمة المستشارين المتاحين</h3>
        
        <?php if(empty($consultants)): ?>
            <p>لا يوجد مستشارين متاحين حاليًا.</p>
        <?php else: ?>
            <div class="consultants-list">
                <?php foreach($consultants as $consultant): ?>
                    <div class="consultant-card">
                        <h4><?php echo $consultant['name']; ?></h4>
                        <div class="consultant-info">
                            <p><strong>التخصص:</strong> <?php echo $consultant['specialization']; ?></p>
                            <p><strong>سنوات الخبرة:</strong> <?php echo $consultant['years_of_experience']; ?> سنة</p>
                        </div>
                        <div class="consultant-actions">
                            <button onclick="viewConsultantDetails(<?php echo htmlspecialchars(json_encode($consultant)); ?>)" class="btn-view">عرض التفاصيل</button>
                            <button onclick="openConsultationRequestModal(<?php echo $consultant['id']; ?>, '<?php echo addslashes($consultant['name']); ?>')" class="btn-request">طلب استشارة</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <h3>طلبات الاستشارة السابقة</h3>
        <?php if(empty($consultationRequests)): ?>
            <p>لا توجد طلبات استشارة سابقة.</p>
        <?php else: ?>
            <table class="consultation-requests-table">
                <thead>
                    <tr>
                        <th>المستشار</th>
                        <th>تفاصيل الطلب</th>
                        <th>الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($consultationRequests as $request): ?>
                        <tr>
                            <td><?php echo $request['consultant_name']; ?></td>
                            <td><?php echo $request['session_data']; ?></td>
                            <td>
                                <?php 
                                    $statusClass = '';
                                    $statusText = '';
                                    
                                    if($request['status'] === 'Pending') {
                                        $statusClass = 'status-pending';
                                        $statusText = 'قيد الانتظار';
                                    } elseif($request['status'] === 'active') {
                                        $statusClass = 'status-approved';
                                        $statusText = 'موافق عليه';
                                    } elseif($request['status'] === 'Rejected') {
                                        $statusClass = 'status-closed';
                                        $statusText = 'مرفوض';
                                    } elseif($request['status'] === 'Completed') {
                                        $statusClass = 'status-in-progress';
                                        $statusText = 'مكتمل';
                                    }
                                ?>
                                <span class="status-badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Add this Modal for viewing consultant details -->
<div id="viewConsultantModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3>تفاصيل المستشار</h3>
        <div id="consultantDetails"></div>
        <div class="modal-actions">
            <button id="requestConsultationBtn" class="btn-request">طلب استشارة</button>
        </div>
    </div>
</div>

<!-- Add this Modal for consultation request -->
<div id="consultationRequestModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3>طلب استشارة</h3>
        <p id="consultantInfo"></p>
        
        <form id="consultationRequestForm" method="post" action="">
            <input type="hidden" id="consultant_id" name="consultant_id">
            
            <div class="form-group">
                <label for="session_data">تفاصيل الاستشارة المطلوبة *</label>
                <textarea id="session_data" name="session_data" rows="5" required></textarea>
                <p class="hint">الرجاء وصف المشكلة أو الاستشارة التي تحتاجها بالتفصيل</p>
            </div>
            
            <button type="submit" name="send_consultation_request">إرسال الطلب</button>
        </form>
    </div>
</div>
        <!-- قسم طلبات الاستثمار -->
        <div class="tab-content" id="investment-requests-tab">
            <?php if(empty($investmentRequests)): ?>
                <div class="form-container">
                    <p>لا توجد طلبات استثمار حالياً.</p>
                </div>
            <?php else: ?>
                <div class="investment-filters">
                    <button class="filter-btn active" data-filter="all">الكل (<?php echo $totalRequests; ?>)</button>
                    <button class="filter-btn" data-filter="pending">قيد الانتظار (<?php echo $pendingRequests; ?>)</button>
                    <button class="filter-btn" data-filter="reviewed">تمت المراجعة (<?php echo $reviewedRequests; ?>)</button>
                </div>
                
                <table class="investment-requests-table">
                    <thead>
                        <tr>
                            <th>المشروع</th>
                            <th>المستثمر</th>
                            <th>المبلغ المطلوب (ريال)</th>
                            <th>تاريخ الطلب</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($investmentRequests as $request): ?>
                            <tr class="request-row <?php echo empty($request['review']) ? 'pending' : 'reviewed'; ?>">
                                <td><?php echo $request['project_name']; ?></td>
                                <td><?php echo $request['investor_name']; ?></td>
                                <td><?php echo number_format($request['amount_requested']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($request['created_at'])); ?></td>
                                <td>
                                    <?php if(empty($request['review'])): ?>
                                        <span class="status-badge status-pending">قيد الانتظار</span>
                                    <?php else: ?>
                                        <span class="status-badge status-approved">تمت المراجعة</span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <button onclick="viewInvestmentRequest(<?php echo htmlspecialchars(json_encode($request)); ?>)" class="btn-view">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if(empty($request['review'])): ?>
                                        <button onclick="respondToRequest(<?php echo $request['id']; ?>, '<?php echo addslashes($request['project_name']); ?>', '<?php echo addslashes($request['investor_name']); ?>')" class="btn-respond">
                                            <i class="fas fa-reply"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- قسم الملف الشخصي -->
        <div class="tab-content" id="profile-tab">
            <div class="profile-info">
                <h3>معلومات الحساب</h3>
                <p><span class="label">الاسم:</span> <?php echo isset($userInfo['name']) ? $userInfo['name'] : ''; ?></p>
                <p><span class="label">البريد الإلكتروني:</span> <?php echo isset($userInfo['email']) ? $userInfo['email'] : ''; ?></p>
                <p><span class="label">رقم الهاتف:</span> <?php echo isset($userInfo['phone']) ? $userInfo['phone'] : ''; ?></p>
                
                <h3>معلومات الفكرة</h3>
                <p><span class="label">وصف الفكرة:</span> <?php echo isset($userInfo['business_idea']) ? $userInfo['business_idea'] : ''; ?></p>
                <p><span class="label">المجال:</span> <?php echo isset($userInfo['idea_category']) ? $userInfo['idea_category'] : ''; ?></p>
            </div>
        </div>
        
        <!-- Modal لعرض المشروع -->
        <div id="viewProjectModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h3>تفاصيل المشروع</h3>
                <div id="projectDetails"></div>
            </div>
        </div>
        
        <!-- Modal لتعديل المشروع -->
        <div id="editProjectModal" class="modal">
            <div class="modal-content">
            <span class="close">&times;</span>
                <h3>تعديل المشروع</h3>
                <form id="editProjectForm" method="post" action="">
                    <input type="hidden" id="edit_project_id" name="project_id">
                    
                    <div class="form-group">
                        <label for="edit_project_name">اسم المشروع *</label>
                        <input type="text" id="edit_project_name" name="project_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_project_description">وصف المشروع *</label>
                        <textarea id="edit_project_description" name="project_description" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_project_category">مجال المشروع *</label>
                        <select id="edit_project_category" name="project_category" required>
                            <option value="">اختر المجال</option>
                            <option value="تقنية">تقنية</option>
                            <option value="مطاعم وأغذية">مطاعم وأغذية</option>
                            <option value="عقارات">عقارات</option>
                            <option value="تعليم">تعليم</option>
                            <option value="رعاية صحية">رعاية صحية</option>
                            <option value="أخرى">أخرى</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_project_budget">الميزانية المطلوبة (ريال سعودي)</label>
                        <input type="number" id="edit_project_budget" name="project_budget" min="0" step="1000">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_project_duration">المدة المتوقعة (بالأشهر)</label>
                        <input type="number" id="edit_project_duration" name="project_duration" min="1" max="60">
                    </div>
                    
                    <button type="submit" name="update_project">تحديث المشروع</button>
                </form>
            </div>
        </div>
        
        <!-- Modal لحذف المشروع -->
        <div id="deleteProjectModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h3>تأكيد الحذف</h3>
                <p>هل أنت متأكد من رغبتك في حذف هذا المشروع؟ لا يمكن التراجع عن هذه العملية.</p>
                
                <form id="deleteProjectForm" method="post" action="">
                    <input type="hidden" id="delete_project_id" name="project_id">
                    <div style="margin-top: 20px;">
                        <button type="button" class="close-modal">إلغاء</button>
                        <button type="submit" name="delete_project" class="btn-danger">حذف</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Modal لعرض تفاصيل المستشار -->
         
        <!-- Modal لعرض تفاصيل طلب الاستثمار -->
        <div id="viewInvestmentRequestModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h3>تفاصيل طلب الاستثمار</h3>
                <div id="investmentRequestDetails"></div>
            </div>
        </div>
        
        <!-- Modal للرد على طلب الاستثمار -->
        <div id="respondToRequestModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h3>الرد على طلب الاستثمار</h3>
                <p id="requestInfo"></p>
                
                <form id="respondForm" method="post" action="">
                    <input type="hidden" id="response_request_id" name="request_id">
                    
                    <div class="form-group">
                        <label for="review">الرد على الطلب *</label>
                        <textarea id="review" name="review" rows="5" required></textarea>
                    </div>
                    
                    <button type="submit" name="update_investment_request">إرسال الرد</button>
                </form>
            </div>
        </div>
    </div>
    <script>
        // التبديل بين التبويبات
        document.addEventListener('DOMContentLoaded', function() {
    // Tab switching functionality
    const tabs = document.querySelectorAll('.tab');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            const tabId = tab.getAttribute('data-tab');
            
            // Remove active class from all tabs and contents
            tabs.forEach(t => t.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));
            
            // Add active class to current tab and content
            tab.classList.add('active');
            document.getElementById(`${tabId}-tab`).classList.add('active');
        });
    });
    
    // Filter investment requests
    const filterButtons = document.querySelectorAll('.filter-btn');
    const requestRows = document.querySelectorAll('.request-row');
    
    filterButtons.forEach(button => {
        button.addEventListener('click', () => {
            const filter = button.getAttribute('data-filter');
            
            // Remove active class from all filter buttons
            filterButtons.forEach(btn => btn.classList.remove('active'));
            
            // Add active class to clicked button
            button.classList.add('active');
            
            // Show/hide requests based on filter
            requestRows.forEach(row => {
                if (filter === 'all') {
                    row.style.display = 'table-row';
                } else if (filter === 'pending' && row.classList.contains('pending')) {
                    row.style.display = 'table-row';
                } else if (filter === 'reviewed' && row.classList.contains('reviewed')) {
                    row.style.display = 'table-row';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });
    
    // Close modals when clicking on X or outside the modal
    const modals = document.querySelectorAll('.modal');
    const closeButtons = document.querySelectorAll('.close');
    const cancelButtons = document.querySelectorAll('.close-modal');
    
    closeButtons.forEach(button => {
        button.addEventListener('click', () => {
            modals.forEach(modal => {
                modal.style.display = 'none';
            });
        });
    });
    
    cancelButtons.forEach(button => {
        button.addEventListener('click', () => {
            modals.forEach(modal => {
                modal.style.display = 'none';
            });
        });
    });
    
    window.addEventListener('click', (e) => {
        modals.forEach(modal => {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });
    });
});

// View project details
function viewProject(project) {
    const modal = document.getElementById('viewProjectModal');
    const projectDetails = document.getElementById('projectDetails');
    
    let statusText = 'قيد التنفيذ';
    let statusClass = 'status-in-progress';
    
    if (project.status === 'Completed') {
        statusText = 'مكتمل';
        statusClass = 'status-completed';
    } else if (project.status === 'Closed') {
        statusText = 'مغلق';
        statusClass = 'status-closed';
    }
    
    projectDetails.innerHTML = `
        <div class="project-detail">
            <span class="label">اسم المشروع:</span>
            <span>${project.project_name}</span>
        </div>
        <div class="project-detail">
            <span class="label">وصف المشروع:</span>
            <p>${project.description}</p>
        </div>
        <div class="project-detail">
            <span class="label">المجال:</span>
            <span>${project.category}</span>
        </div>
        <div class="project-detail">
            <span class="label">الميزانية:</span>
            <span>${Number(project.budget).toLocaleString()} ريال</span>
        </div>
        <div class="project-detail">
            <span class="label">المدة المتوقعة:</span>
            <span>${project.duration} شهر</span>
        </div>
        <div class="project-detail">
            <span class="label">تاريخ الإنشاء:</span>
            <span>${new Date(project.created_at).toLocaleDateString()}</span>
        </div>
        <div class="project-detail">
            <span class="label">الحالة:</span>
            <span class="status-badge ${statusClass}">${statusText}</span>
        </div>
    `;
    
    modal.style.display = 'block';
}

// Edit project
function editProject(project) {
    const modal = document.getElementById('editProjectModal');
    
    document.getElementById('edit_project_id').value = project.id;
    document.getElementById('edit_project_name').value = project.project_name;
    document.getElementById('edit_project_description').value = project.description;
    document.getElementById('edit_project_category').value = project.category;
    document.getElementById('edit_project_budget').value = project.budget;
    document.getElementById('edit_project_duration').value = project.duration;
    
    modal.style.display = 'block';
}

// Confirm project deletion
function confirmDelete(projectId) {
    const modal = document.getElementById('deleteProjectModal');
    document.getElementById('delete_project_id').value = projectId;
    modal.style.display = 'block';
}
// Function to view consultant details
function viewConsultantDetails(consultant) {
    const modal = document.getElementById('viewConsultantModal');
    const consultantDetails = document.getElementById('consultantDetails');
    const requestBtn = document.getElementById('requestConsultationBtn');
    
    consultantDetails.innerHTML = `
        <div class="consultant-detail">
            <span class="label">الاسم:</span>
            <span>${consultant.name}</span>
        </div>
        <div class="consultant-detail">
            <span class="label">البريد الإلكتروني:</span>
            <span>${consultant.email}</span>
        </div>
        <div class="consultant-detail">
            <span class="label">رقم الهاتف:</span>
            <span>${consultant.phone}</span>
        </div>
        <div class="consultant-detail">
            <span class="label">التخصص:</span>
            <span>${consultant.specialization}</span>
        </div>
        <div class="consultant-detail">
            <span class="label">سنوات الخبرة:</span>
            <span>${consultant.years_of_experience} سنة</span>
        </div>
        <div class="consultant-detail">
            <span class="label">نبذة عن الخبرة:</span>
            <p>${consultant.experience}</p>
        </div>
    `;
    
    // Set up the request consultation button in the details modal
    requestBtn.onclick = function() {
        modal.style.display = 'none';
        openConsultationRequestModal(consultant.id, consultant.name);
    };
    
    modal.style.display = 'block';
}

// Function to open consultation request modal
function openConsultationRequestModal(consultantId, consultantName) {
    const modal = document.getElementById('consultationRequestModal');
    const consultantInfo = document.getElementById('consultantInfo');
    
    consultantInfo.textContent = `طلب استشارة من المستشار "${consultantName}"`;
    document.getElementById('consultant_id').value = consultantId;
    
    modal.style.display = 'block';
}

// View investment request details
function viewInvestmentRequest(request) {
    const modal = document.getElementById('viewInvestmentRequestModal');
    const requestDetails = document.getElementById('investmentRequestDetails');
    
    let statusText = 'قيد الانتظار';
    let statusClass = 'status-pending';
    
    if (request.review) {
        statusText = 'تمت المراجعة';
        statusClass = 'status-reviewed';
    }
    
    requestDetails.innerHTML = `
        <div class="request-detail">
            <span class="label">المشروع:</span>
            <span>${request.project_name}</span>
        </div>
        <div class="request-detail">
            <span class="label">المستثمر:</span>
            <span>${request.investor_name}</span>
        </div>
        <div class="request-detail">
            <span class="label">المبلغ المطلوب:</span>
            <span>${Number(request.amount_requested).toLocaleString()} ريال</span>
        </div>
        <div class="request-detail">
            <span class="label">تاريخ الطلب:</span>
            <span>${new Date(request.created_at).toLocaleDateString()}</span>
        </div>
        <div class="request-detail">
            <span class="label">تفاصيل الطلب:</span>
            <p>${request.project_description}</p>
        </div>
        <div class="request-detail">
            <span class="label">الحالة:</span>
            <span class="status-badge ${statusClass}">${statusText}</span>
        </div>
        ${request.review ? `
        <div class="request-detail">
            <span class="label">الرد:</span>
            <p>${request.review}</p>
        </div>
        ` : ''}
    `;
    
    modal.style.display = 'block';
}

// Respond to investment request
function respondToRequest(requestId, projectName, investorName) {
    const modal = document.getElementById('respondToRequestModal');
    const requestInfo = document.getElementById('requestInfo');
    
    requestInfo.textContent = `الرد على طلب المستثمر "${investorName}" للمشروع "${projectName}"`;
    document.getElementById('response_request_id').value = requestId;
    
    modal.style.display = 'block';
}
    </script>
</body>
</html>