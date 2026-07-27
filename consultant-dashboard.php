<?php
// بدء الجلسة
session_start();

// التحقق من تسجيل الدخول وأن المستخدم من نوع مستشار
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'consultant') {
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

// معالجة تحديث معلومات المستشار
if (isset($_POST['update_profile'])) {
    $experience = sanitizeInput($conn, $_POST['experience']);
    $specialization = sanitizeInput($conn, $_POST['specialization']);
    $yearsOfExperience = intval($_POST['years_of_experience']);
    
    // التحقق من إدخال البيانات المطلوبة
    if (empty($experience) || empty($specialization) || $yearsOfExperience <= 0) {
        $errorMessage = "جميع الحقول المميزة بـ * مطلوبة";
    } else {
        // تحديث بيانات المستشار
        $sql = "UPDATE Consultant SET experience = ?, specialization = ?, years_of_experience = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssii", $experience, $specialization, $yearsOfExperience, $_SESSION['user_id']);
        
        if (mysqli_stmt_execute($stmt)) {
            $successMessage = "تم تحديث البيانات بنجاح";
        } else {
            $errorMessage = "حدث خطأ أثناء تحديث البيانات: " . mysqli_error($conn);
        }
        
        mysqli_stmt_close($stmt);
    }
}

// معالجة تحديث حالة الاستشارة
if (isset($_POST['update_consultation_status'])) {
    $consultationId = intval($_POST['consultation_id']);
    $status = sanitizeInput($conn, $_POST['status']);
    
    // التأكد من أن الاستشارة تخص المستشار الحالي
    $checkOwnership = "SELECT consultant_id FROM Consultation WHERE id = ? AND consultant_id = ?";
    $stmt = mysqli_prepare($conn, $checkOwnership);
    mysqli_stmt_bind_param($stmt, "ii", $consultationId, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        mysqli_stmt_close($stmt);
        
        // تحديث حالة الاستشارة
        $sql = "UPDATE Consultation SET status = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $status, $consultationId);
        
        if (mysqli_stmt_execute($stmt)) {
            $successMessage = "تم تحديث حالة الاستشارة بنجاح";
        } else {
            $errorMessage = "حدث خطأ أثناء تحديث حالة الاستشارة: " . mysqli_error($conn);
        }
        
        mysqli_stmt_close($stmt);
    } else {
        $errorMessage = "ليس لديك صلاحية تعديل هذه الاستشارة";
        mysqli_stmt_close($stmt);
    }
}

// معالجة تحديث بيانات جلسة الاستشارة
if (isset($_POST['update_session_data'])) {
    $consultationId = intval($_POST['consultation_id']);
    $sessionData = sanitizeInput($conn, $_POST['session_data']);
    
    // التأكد من أن الاستشارة تخص المستشار الحالي
    $checkOwnership = "SELECT consultant_id FROM Consultation WHERE id = ? AND consultant_id = ?";
    $stmt = mysqli_prepare($conn, $checkOwnership);
    mysqli_stmt_bind_param($stmt, "ii", $consultationId, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        mysqli_stmt_close($stmt);
        
        // تحديث بيانات الجلسة
        $sql = "UPDATE Consultation SET session_data = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $sessionData, $consultationId);
        
        if (mysqli_stmt_execute($stmt)) {
            $successMessage = "تم تحديث بيانات الجلسة بنجاح";
        } else {
            $errorMessage = "حدث خطأ أثناء تحديث بيانات الجلسة: " . mysqli_error($conn);
        }
        
        mysqli_stmt_close($stmt);
    } else {
        $errorMessage = "ليس لديك صلاحية تعديل هذه الاستشارة";
        mysqli_stmt_close($stmt);
    }
}

// جلب معلومات المستشار
$userInfo = [];
$sql = "SELECT u.name, u.email, u.phone, c.experience, c.specialization, c.years_of_experience 
        FROM User u 
        JOIN Consultant c ON u.id = c.id 
        WHERE u.id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($row = mysqli_fetch_assoc($result)) {
    $userInfo = $row;
}
mysqli_stmt_close($stmt);

// جلب الاستشارات الخاصة بالمستشار
$consultations = [];
$sql = "SELECT c.id, c.status, c.session_data, u.name as idea_owner_name, u.email as idea_owner_email, io.business_idea, io.idea_category
        FROM Consultation c
        JOIN IdeaOwner io ON c.ideaOwner_id = io.id
        JOIN User u ON io.id = u.id
        WHERE c.consultant_id = ?
        ORDER BY c.id DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($result)) {
    $consultations[] = $row;
}
mysqli_stmt_close($stmt);

// جلب طلبات الاستشارة الجديدة (التي لم يتم قبولها بعد)
$newConsultations = [];
$sql = "SELECT c.id, c.status, u.name as idea_owner_name, u.email as idea_owner_email, io.business_idea, io.idea_category
        FROM Consultation c
        JOIN IdeaOwner io ON c.ideaOwner_id = io.id
        JOIN User u ON io.id = u.id
        WHERE c.status = 'Pending'
        ORDER BY c.id DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($result)) {
    $newConsultations[] = $row;
}
mysqli_stmt_close($stmt);

// معالجة قبول طلب استشارة
if (isset($_POST['accept_consultation'])) {
    $consultationId = intval($_POST['consultation_id']);
    
    // تحديث حالة الاستشارة وإضافة المستشار إليها
    $sql = "UPDATE Consultation SET consultant_id = ?, status = 'pending' WHERE id = ? AND status = 'new'";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $_SESSION['user_id'], $consultationId);
    
    if (mysqli_stmt_execute($stmt)) {
        $successMessage = "تم قبول الاستشارة بنجاح";
        // إعادة تحميل الصفحة لتحديث البيانات
        echo "<script>window.location.href = window.location.pathname;</script>";
        exit;
    } else {
        $errorMessage = "حدث خطأ أثناء قبول الاستشارة: " . mysqli_error($conn);
    }
    
    mysqli_stmt_close($stmt);
}

// جلب معلومات المشاريع المرتبطة بأصحاب الأفكار الذين لديهم استشارات مع المستشار الحالي
$projects = [];
$sql = "SELECT p.*, u.name as owner_name, u.email as owner_email
        FROM Projects p
        JOIN User u ON p.owner_id = u.id
        WHERE p.owner_id IN (
            SELECT DISTINCT c.ideaOwner_id
            FROM Consultation c
            WHERE c.consultant_id = ?
        )
        ORDER BY p.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($result)) {
    $projects[] = $row;
}
mysqli_stmt_close($stmt);

// إحصائيات الاستشارات
$totalConsultations = count($consultations);
$pendingConsultations = 0;
$activeConsultations = 0;
$completedConsultations = 0;
$newConsultationsCount = count($newConsultations);

foreach ($consultations as $consultation) {
    if ($consultation['status'] === 'pending') {
        $pendingConsultations++;
    } elseif ($consultation['status'] === 'active') {
        $activeConsultations++;
    } elseif ($consultation['status'] === 'completed') {
        $completedConsultations++;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المستشار</title>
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
        
        .btn-success {
            background-color: #2ecc71;
        }
        
        .btn-success:hover {
            background-color: #27ae60;
        }
        
        .btn-warning {
            background-color: #f39c12;
        }
        
        .btn-warning:hover {
            background-color: #e67e22;
        }
        
        /* ===== CONSULTATIONS TABLE ===== */
        .consultations-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .consultations-table th, .consultations-table td {
            padding: 12px 15px;
            text-align: right;
            border-bottom: 1px solid #ddd;
        }
        
        .consultations-table th {
            background-color: #f9f9f9;
            color: #333;
            font-weight: 600;
        }
        
        .consultations-table tr:hover {
            background-color: #f5f5f5;
        }
        
        .consultations-table .actions {
            display: flex;
            justify-content: flex-end;
        }
        
        .consultations-table .actions button {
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
        
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-completed {
            background-color: #e8f4f8;
            color: #0c5460;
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
            
            .consultations-table {
                font-size: 14px;
            }
            
            .consultations-table .actions {
                flex-direction: column;
            }
            
            .consultations-table .actions button {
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
        <h1 class="dashboard-title">لوحة تحكم المستشار</h1>
        
        <?php if(!empty($successMessage)): ?>
            <div class="alert alert-success"><?php echo $successMessage; ?></div>
        <?php endif; ?>
        
        <?php if(!empty($errorMessage)): ?>
            <div class="alert alert-danger"><?php echo $errorMessage; ?></div>
        <?php endif; ?>
        
        <div class="statistics">
            <div class="stat-card">
                <h3>إجمالي الاستشارات</h3>
                <div class="stat-value"><?php echo $totalConsultations; ?></div>
            </div>
            <div class="stat-card">
                <h3>الاستشارات الجديدة</h3>
                <div class="stat-value"><?php echo $newConsultationsCount; ?></div>
            </div>
            <div class="stat-card">
                <h3>الاستشارات قيد الانتظار</h3>
                <div class="stat-value"><?php echo $pendingConsultations; ?></div>
            </div>
            <div class="stat-card">
                <h3>الاستشارات النشطة</h3>
                <div class="stat-value"><?php echo $activeConsultations; ?></div>
            </div>
            <div class="stat-card">
                <h3>الاستشارات المكتملة</h3>
                <div class="stat-value"><?php echo $completedConsultations; ?></div>
            </div>
        </div>
        
        <div class="tabs">
            <div class="tab active" data-tab="consultations">الاستشارات</div>
            <div class="tab" data-tab="projects">المشاريع</div>
            <div class="tab" data-tab="profile">الملف الشخصي</div>
        </div>

        <!-- قسم الاستشارات -->
        <div class="tab-content active" id="consultations-tab">
            <h3>الاستشارات المتاحة</h3>
            <?php if(empty($newConsultations)): ?>
                <div class="form-container">
                    <p>لا توجد استشارات جديدة متاحة حالياً.</p>
                </div>
            <?php else: ?>
                <table class="consultations-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>صاحب الفكرة</th>
                            <th>مجال الفكرة</th>
                            <th>وصف الفكرة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($newConsultations as $consultation): ?>
                            <tr>
                                <td><?php echo $consultation['id']; ?></td>
                                <td><?php echo $consultation['idea_owner_name']; ?></td>
                                <td><?php echo $consultation['idea_category']; ?></td>
                                <td><?php echo substr($consultation['business_idea'], 0, 50) . (strlen($consultation['business_idea']) > 50 ? '...' : ''); ?></td>
                                <td class="actions">
                                    <button onclick="viewConsultation(<?php echo htmlspecialchars(json_encode($consultation)); ?>)" class="btn-view">
                                        <i class="fas fa-eye"></i> عرض
                                    </button>
                                    <button onclick="acceptConsultation(<?php echo $consultation['id']; ?>)" class="btn-success">
                                        <i class="fas fa-check"></i> قبول
                                    </button>
                                    <button onclick="contactIdeaOwner('<?php echo $consultation['idea_owner_email']; ?>')">
                                        <i class="fas fa-envelope"></i> تواصل
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <h3 class="section-title" style="margin-top: 30px;">استشاراتي الحالية</h3>
            <?php if(empty($consultations)): ?>
                <div class="form-container">
                    <p>لا توجد استشارات حالية.</p>
                </div>
            <?php else: ?>
                <table class="consultations-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>صاحب الفكرة</th>
                            <th>مجال الفكرة</th>
                            <th>الحالة</th>
                            <th>بيانات الجلسة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($consultations as $consultation): ?>
                            <tr>
                                <td><?php echo $consultation['id']; ?></td>
                                <td><?php echo $consultation['idea_owner_name']; ?></td>
                                <td><?php echo $consultation['idea_category']; ?></td>
                                <td>
                                    <?php 
                                        $statusClass = 'status-pending';
                                        $statusText = 'قيد الانتظار';
                                        
                                        if($consultation['status'] === 'active') {
                                            $statusClass = 'status-active';
                                            $statusText = 'نشطة';
                                        } elseif($consultation['status'] === 'completed') {
                                            $statusClass = 'status-completed';
                                            $statusText = 'مكتملة';
                                        }
                                    ?>
                                    <span class="status-badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                                </td>
                                <td>
                                    <?php 
                                        if (!empty($consultation['session_data'])) {
                                            echo substr($consultation['session_data'], 0, 30) . (strlen($consultation['session_data']) > 30 ? '...' : '');
                                        } else {
                                            echo 'لا توجد بيانات';
                                        }
                                    ?>
                                </td>
                                <td class="actions">
                                    <button onclick="viewConsultation(<?php echo htmlspecialchars(json_encode($consultation)); ?>)" class="btn-view">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if($consultation['status'] === 'pending'): ?>
                                        <button onclick="activateConsultation(<?php echo $consultation['id']; ?>)" class="btn-success" title="بدء الاستشارة">
                                            <i class="fas fa-play"></i>
                                        </button>
                                    <?php elseif($consultation['status'] === 'active'): ?>
                                        <button onclick="completeConsultation(<?php echo $consultation['id']; ?>)" class="btn-success" title="إنهاء الاستشارة">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button onclick="updateSessionData(<?php echo $consultation['id']; ?>)" class="btn-warning" title="تحديث بيانات الجلسة">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button onclick="contactIdeaOwner('<?php echo $consultation['idea_owner_email']; ?>')" title="التواصل مع صاحب الفكرة">
                                        <i class="fas fa-envelope"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Modal لعرض تفاصيل الاستشارة -->
        <div id="viewConsultationModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h3>تفاصيل الاستشارة</h3>
                <div id="consultationDetails"></div>
            </div>
        </div>

        <!-- Modal لتحديث بيانات الجلسة -->
        <div id="updateSessionModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h3>تحديث بيانات جلسة الاستشارة</h3>
                <form id="sessionDataForm" method="post">
                    <div class="form-group">
                        <label for="session_data">بيانات الجلسة</label>
                        <textarea id="session_data" name="session_data" rows="10"></textarea>
                    </div>
                    <input type="hidden" id="update_session_id" name="consultation_id">
                    <input type="hidden" name="update_session_data" value="1">
                    <button type="submit" class="btn-success">حفظ التغييرات</button>
                </form>
            </div>
        </div>

        <!-- قسم المشاريع -->
        <div class="tab-content" id="projects-tab">
            <?php if(empty($projects)): ?>
                <div class="form-container">
                    <p>لا توجد مشاريع مرتبطة بأصحاب الأفكار الذين لديك استشارات معهم.</p>
                </div>
            <?php else: ?>
                <table class="projects-table">
                    <thead>
                        <tr>
                            <th>اسم المشروع</th>
                            <th>صاحب المشروع</th>
                            <th>التصنيف</th>
                            <th>الميزانية</th>
                            <th>المدة (بالأيام)</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($projects as $project): ?>
                            <tr>
                                <td><?php echo $project['project_name']; ?></td>
                                <td><?php echo $project['owner_name']; ?></td>
                                <td><?php echo $project['category']; ?></td>
                                <td><?php echo $project['budget']; ?></td>
                                <td><?php echo $project['duration']; ?></td>
                                <td>
                                    <?php 
                                        $statusClass = 'status-active';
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
                                    <button onclick="contactProjectOwner('<?php echo $project['owner_email']; ?>')">
                                        <i class="fas fa-envelope"></i>
                                    </button>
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
            </div>
            
            <div class="form-container">
                <h3>تحديث معلومات المستشار</h3>
                <form method="post">
                    <div class="form-group">
                        <label for="experience">الخبرات والمؤهلات *</label>
                        <textarea id="experience" name="experience" required><?php echo isset($userInfo['experience']) ? $userInfo['experience'] : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="specialization">التخصص *</label>
                        <select id="specialization" name="specialization" required>
                            <option value="">اختر التخصص</option>
                            <option value="إدارة أعمال" <?php echo (isset($userInfo['specialization']) && $userInfo['specialization'] === 'إدارة أعمال') ? 'selected' : ''; ?>>إدارة أعمال</option>
                            <option value="تسويق" <?php echo (isset($userInfo['specialization']) && $userInfo['specialization'] === 'تسويق') ? 'selected' : ''; ?>>تسويق</option>
                            <option value="تقنية معلومات" <?php echo (isset($userInfo['specialization']) && $userInfo['specialization'] === 'تقنية معلومات') ? 'selected' : ''; ?>>تقنية معلومات</option>
                            <option value="مالية" <?php echo (isset($userInfo['specialization']) && $userInfo['specialization'] === 'مالية') ? 'selected' : ''; ?>>مالية</option>
                            <option value="موارد بشرية" <?php echo (isset($userInfo['specialization']) && $userInfo['specialization'] === 'موارد بشرية') ? 'selected' : ''; ?>>موارد بشرية</option>
                            <option value="ريادة أعمال" <?php echo (isset($userInfo['specialization']) && $userInfo['specialization'] === 'ريادة أعمال') ? 'selected' : ''; ?>>ريادة أعمال</option>
                            <option value="أخرى" <?php echo (isset($userInfo['specialization']) && $userInfo['specialization'] === 'أخرى') ? 'selected' : ''; ?>>أخرى</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="years_of_experience">سنوات الخبرة *</label>
                        <input type="number" id="years_of_experience" name="years_of_experience" min="1" value="<?php echo isset($userInfo['years_of_experience']) ? $userInfo['years_of_experience'] : '1'; ?>" required>
                    </div>
                    
                    <button type="submit" name="update_profile">تحديث المعلومات</button>
                </form>
            </div>
        </div>
        
        <!-- Modal لعرض تفاصيل الاستشارة -->
        <div id="viewConsultationModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h3>تفاصيل الاستشارة</h3>
                <div id="consultationDetails"></div>
            </div>
        </div>

        <!-- Modal لعرض تفاصيل طلب الاستشارة -->
        <div id="viewRequestModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h3>تفاصيل طلب الاستشارة</h3>
                <div id="requestDetails"></div>
            </div>
        </div>

        <!-- Modal لعرض تفاصيل المشروع -->
        <div id="viewProjectModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h3>تفاصيل المشروع</h3>
                <div id="projectDetails"></div>
            </div>
        </div>
        
        <!-- نموذج لتحديث حالة الاستشارة (مخفي) -->
        <form id="updateStatusForm" method="post" style="display:none;">
            <input type="hidden" id="consultation_id" name="consultation_id">
            <input type="hidden" id="status" name="status">
            <input type="hidden" name="update_consultation_status" value="1">
        </form>

        <!-- نموذج لقبول طلب استشارة (مخفي) -->
        <form id="acceptRequestForm" method="post" style="display:none;">
            <input type="hidden" id="request_id" name="consultation_id">
            <input type="hidden" name="accept_request" value="1">
        </form>
    </div>
    
    <script>
        // التبديل بين التبويبات
        document.querySelectorAll('.tab').forEach(function(tab) {
            tab.addEventListener('click', function() {
                // إزالة الفئة النشطة من جميع التبويبات
                document.querySelectorAll('.tab').forEach(function(t) {
                    t.classList.remove('active');
                });
                
                // إزالة الفئة النشطة من جميع محتويات التبويبات
                document.querySelectorAll('.tab-content').forEach(function(content) {
                    content.classList.remove('active');
                });
                
                // إضافة الفئة النشطة للتبويب المحدد
                this.classList.add('active');
                
                // إظهار محتوى التبويب المناسب
                var tabId = this.getAttribute('data-tab') + '-tab';
                document.getElementById(tabId).classList.add('active');
            });
        });
        
        // وظائف Modal
        var viewModal = document.getElementById('viewConsultationModal');
        var requestModal = document.getElementById('viewRequestModal');
        var projectModal = document.getElementById('viewProjectModal');
        
        // إغلاق النوافذ عند النقر على X
        document.querySelectorAll('.close').forEach(function(closeBtn) {
            closeBtn.addEventListener('click', function() {
                viewModal.style.display = 'none';
                requestModal.style.display = 'none';
                projectModal.style.display = 'none';
            });
        });
        
        // إغلاق النوافذ عند النقر خارجها
        window.addEventListener('click', function(event) {
            if (event.target == viewModal) {
                viewModal.style.display = 'none';
            }
            if (event.target == requestModal) {
                requestModal.style.display = 'none';
            }
            if (event.target == projectModal) {
                projectModal.style.display = 'none';
            }
        });
        
// عرض تفاصيل طلب الاستشارة
function viewRequest(request) {
    // تجهيز محتوى التفاصيل
    let detailsHTML = `
        <div class="form-container">
            <div class="form-group">
                <label>صاحب الفكرة:</label>
                <p>${request.idea_owner_name}</p>
            </div>
            <div class="form-group">
                <label>البريد الإلكتروني:</label>
                <p>${request.idea_owner_email}</p>
            </div>
            <div class="form-group">
                <label>مجال الفكرة:</label>
                <p>${request.idea_category}</p>
            </div>
            <div class="form-group">
                <label>وصف الفكرة:</label>
                <p>${request.business_idea}</p>
            </div>
        </div>
        <div class="form-actions">
            <button onclick="acceptRequest(${request.id})" class="btn-success">قبول الطلب</button>
            <button onclick="contactIdeaOwner('${request.idea_owner_email}')" class="btn-primary">التواصل مع صاحب الفكرة</button>
        </div>
    `;
    
    // عرض التفاصيل في النافذة المنبثقة
    document.getElementById('requestDetails').innerHTML = detailsHTML;
    document.getElementById('viewRequestModal').style.display = 'block';
}
        // عرض تفاصيل المشروع
function viewProject(project) {
    let statusText = 'قيد التنفيذ';
    if (project.status === 'Completed') {
        statusText = 'مكتمل';
    } else if (project.status === 'Closed') {
        statusText = 'مغلق';
    }
    
    // تجهيز محتوى التفاصيل
    let detailsHTML = `
        <div class="form-container">
            <div class="form-group">
                <label>اسم المشروع:</label>
                <p>${project.project_name}</p>
            </div>
            <div class="form-group">
                <label>صاحب المشروع:</label>
                <p>${project.owner_name}</p>
            </div>
            <div class="form-group">
                <label>البريد الإلكتروني:</label>
                <p>${project.owner_email}</p>
            </div>
            <div class="form-group">
                <label>الوصف:</label>
                <p>${project.description}</p>
            </div>
            <div class="form-group">
                <label>التصنيف:</label>
                <p>${project.category}</p>
            </div>
            <div class="form-group">
                <label>الميزانية:</label>
                <p>${project.budget}</p>
            </div>
            <div class="form-group">
                <label>المدة (بالأيام):</label>
                <p>${project.duration}</p>
            </div>
            <div class="form-group">
                <label>الحالة:</label>
                <p>${statusText}</p>
            </div>
            <div class="form-group">
                <label>تاريخ الإنشاء:</label>
                <p>${new Date(project.created_at).toLocaleDateString('ar-SA')}</p>
            </div>
        </div>
        <button onclick="contactProjectOwner('${project.owner_email}')" class="btn-success">تواصل مع صاحب المشروع</button>
    `;
    
    // عرض التفاصيل في النافذة المنبثقة
    document.getElementById('projectDetails').innerHTML = detailsHTML;
    document.getElementById('viewProjectModal').style.display = 'block';
}

// قبول استشارة وتحديثها لتكون نشطة
function acceptConsultation(consultationId) {
    document.getElementById('consultation_id').value = consultationId;
    document.getElementById('status').value = 'active';
    document.getElementById('updateStatusForm').submit();
}

// إكمال استشارة وتحديثها لتكون مكتملة
function completeConsultation(consultationId) {
    document.getElementById('consultation_id').value = consultationId;
    document.getElementById('status').value = 'completed';
    document.getElementById('updateStatusForm').submit();
}

// قبول طلب استشارة جديد
function acceptRequest(requestId) {
    if (confirm("هل أنت متأكد من رغبتك في قبول هذا الطلب؟")) {
        document.getElementById('request_id').value = requestId;
        document.getElementById('acceptRequestForm').submit();
    }
}

// التواصل مع صاحب الفكرة عبر البريد الإلكتروني
function contactIdeaOwner(email) {
    window.location.href = `mailto:${email}?subject=بخصوص استشارتك في نظام ريادة الأعمال`;
}

// التواصل مع صاحب المشروع عبر البريد الإلكتروني
function contactProjectOwner(email) {
    window.location.href = `mailto:${email}?subject=بخصوص مشروعك في نظام ريادة الأعمال`;
}

// تنفيذ الكود عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function() {
    // عرض التبويب الأول افتراضياً
    document.querySelector('.tab[data-tab="consultations"]').click();
});
// عرض تفاصيل الاستشارة
function viewConsultation(consultation) {
    // تحديد حالة الاستشارة بالعربية
    let statusText = 'قيد الانتظار';
    if (consultation.status === 'active') {
        statusText = 'نشطة';
    } else if (consultation.status === 'completed') {
        statusText = 'مكتملة';
    }
    
    // تجهيز محتوى التفاصيل
    let detailsHTML = `
        <div class="form-container">
            <div class="form-group">
                <label>رقم الاستشارة:</label>
                <p>${consultation.id}</p>
            </div>
            <div class="form-group">
                <label>صاحب الفكرة:</label>
                <p>${consultation.idea_owner_name}</p>
            </div>
            <div class="form-group">
                <label>البريد الإلكتروني:</label>
                <p>${consultation.idea_owner_email}</p>
            </div>
            <div class="form-group">
                <label>مجال الفكرة:</label>
                <p>${consultation.idea_category}</p>
            </div>
            <div class="form-group">
                <label>وصف الفكرة:</label>
                <p>${consultation.business_idea}</p>
            </div>
            <div class="form-group">
                <label>الحالة:</label>
                <p>${statusText}</p>
            </div>
            <div class="form-group">
                <label>بيانات الجلسة:</label>
                <div style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background-color: #f9f9f9;">
                    <pre style="margin: 0; white-space: pre-wrap;">${consultation.session_data || 'لا توجد بيانات جلسة مسجلة'}</pre>
                </div>
            </div>
        </div>
    `;
    
    // إضافة أزرار الإجراءات حسب حالة الاستشارة
    detailsHTML += `<div class="form-actions">`;
    
    if (consultation.status === 'pending') {
        detailsHTML += `<button onclick="acceptConsultation(${consultation.id})" class="btn-success">بدء الاستشارة</button>`;
    } else if (consultation.status === 'active') {
        detailsHTML += `
            <button onclick="updateSessionData(${consultation.id}, '${consultation.session_data?.replace(/'/g, "\\'")}' || '')" class="btn-warning">تحديث بيانات الجلسة</button>
            <button onclick="completeConsultation(${consultation.id})" class="btn-success">إنهاء الاستشارة</button>
        `;
    }
    
    detailsHTML += `
        <button onclick="contactIdeaOwner('${consultation.idea_owner_email}')" class="btn-primary">التواصل مع صاحب الفكرة</button>
    </div>`;
    
    // عرض التفاصيل في النافذة المنبثقة
    document.getElementById('consultationDetails').innerHTML = detailsHTML;
    document.getElementById('viewConsultationModal').style.display = 'block';
}

// فتح نافذة تحديث بيانات الجلسة
function updateSessionData(consultationId, sessionData = '') {
    document.getElementById('update_session_id').value = consultationId;
    document.getElementById('session_data').value = sessionData;
    document.getElementById('updateSessionModal').style.display = 'block';
}

// إغلاق النوافذ عند النقر على X
document.querySelectorAll('.close').forEach(function(closeBtn) {
    closeBtn.addEventListener('click', function() {
        document.getElementById('viewConsultationModal').style.display = 'none';
        document.getElementById('viewRequestModal').style.display = 'none';
        document.getElementById('viewProjectModal').style.display = 'none';
        document.getElementById('updateSessionModal').style.display = 'none';
    });
});

// إغلاق النوافذ عند النقر خارجها
window.addEventListener('click', function(event) {
    if (event.target == document.getElementById('viewConsultationModal')) {
        document.getElementById('viewConsultationModal').style.display = 'none';
    }
    if (event.target == document.getElementById('viewRequestModal')) {
        document.getElementById('viewRequestModal').style.display = 'none';
    }
    if (event.target == document.getElementById('viewProjectModal')) {
        document.getElementById('viewProjectModal').style.display = 'none';
    }
    if (event.target == document.getElementById('updateSessionModal')) {
        document.getElementById('updateSessionModal').style.display = 'none';
    }
});
</script>
</body>
</html>