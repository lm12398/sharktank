<?php
// تنظيف أي مخلفات قد تؤثر على الإخراج
ob_start();

// بدء الجلسة
session_start();

// تضمين ملف الاتصال بقاعدة البيانات
require_once 'config.php';

// التحقق من تسجيل دخول المستخدم
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

// استعلام بيانات المستخدم من قاعدة البيانات
$userId = $_SESSION['user_id'];
$userType = $_SESSION['user_type'];

// استعلام البيانات الأساسية للمستخدم
$sql = "SELECT * FROM User WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$userResult = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($userResult);

// استعلام البيانات الخاصة حسب نوع المستخدم
$specialData = [];
if ($userType === 'investor') {
    $sql = "SELECT * FROM Investor WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $specialData = mysqli_fetch_assoc($result);
    
    // تحويل سلسلة المجالات المفضلة إلى مصفوفة
    $interests = !empty($specialData['investment_interests']) ? explode(',', $specialData['investment_interests']) : [];
} elseif ($userType === 'ideaOwner') {
    $sql = "SELECT * FROM IdeaOwner WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $specialData = mysqli_fetch_assoc($result);
} elseif ($userType === 'consultant') {
    $sql = "SELECT * FROM Consultant WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $specialData = mysqli_fetch_assoc($result);
}

// دالة لتنظيف وفحص المدخلات
function sanitizeInput($conn, $input) {
    return trim(mysqli_real_escape_string($conn, $input));
}

// معالجة تحديث الملف الشخصي
$updateMessage = '';
$updateStatus = '';

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_profile'])) {
    try {
        // تحديث البيانات الأساسية
        $name = sanitizeInput($conn, $_POST['name'] ?? '');
        $email = sanitizeInput($conn, $_POST['email'] ?? '');
        
        // التحقق من اكتمال البيانات الأساسية
        if (empty($name) || empty($email)) {
            throw new Exception('الاسم والبريد الإلكتروني مطلوبان');
        }

        // التحقق من تغيير البريد الإلكتروني
        if ($email !== $user['email']) {
            // التحقق من صحة البريد الإلكتروني
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('البريد الإلكتروني غير صالح');
            }

            // التحقق من وجود البريد الإلكتروني في قاعدة البيانات
            $checkEmail = "SELECT id FROM User WHERE email = ? AND id != ?";
            $stmt = mysqli_prepare($conn, $checkEmail);
            mysqli_stmt_bind_param($stmt, "si", $email, $userId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);

            if (mysqli_stmt_num_rows($stmt) > 0) {
                throw new Exception('البريد الإلكتروني مستخدم بالفعل');
            }
        }
        $phone = sanitizeInput($conn, $_POST['phone'] ?? '');
        
// التحقق من اكتمال البيانات الأساسية
if (empty($name) || empty($email) || empty($phone)) {
    throw new Exception('الاسم والبريد الإلكتروني ورقم الهاتف مطلوبان');
}

// التحقق من صحة رقم الهاتف
if (!preg_match('/^[0-9+\-\s]{8,15}$/', $phone)) {
    throw new Exception('رقم الهاتف غير صالح');
}

        // تحديث كلمة المرور إذا تم إدخالها
        $passwordUpdate = "";
        if (!empty($_POST['new_password']) && !empty($_POST['confirm_password'])) {
            $newPassword = trim($_POST['new_password']);
            $confirmPassword = trim($_POST['confirm_password']);
            
            // التحقق من تطابق كلمات المرور
            if ($newPassword !== $confirmPassword) {
                throw new Exception('كلمات المرور غير متطابقة');
            }
            
            // التحقق من قوة كلمة المرور
            if (strlen($newPassword) < 8 || 
                !preg_match('/[A-Z]/', $newPassword) || 
                !preg_match('/[a-z]/', $newPassword) || 
                !preg_match('/[0-9]/', $newPassword) || 
                !preg_match('/[^A-Za-z0-9]/', $newPassword)) {
                throw new Exception('كلمة المرور يجب أن تحتوي على 8 أحرف على الأقل مع حرف كبير وحرف صغير ورقم ورمز خاص');
            }
            
            // تشفير كلمة المرور الجديدة
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $passwordUpdate = ", password = '$hashedPassword'";
        }

        // بدء معاملة لضمان تحديث البيانات بشكل صحيح
        mysqli_begin_transaction($conn);

        // تحديث البيانات الأساسية للمستخدم
        $sql = "UPDATE User SET name = ?, email = ?, phone = ? $passwordUpdate WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssi", $name, $email, $phone, $userId);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("خطأ في تحديث البيانات الأساسية: " . mysqli_error($conn));
        }

        // تحديث البيانات الخاصة حسب نوع المستخدم
        if ($userType === 'investor') {
            $budget = isset($_POST['budget']) ? floatval($_POST['budget']) : 0;
            $interests = isset($_POST['investmentInterests']) ? $_POST['investmentInterests'] : [];
            $interestsStr = !empty($interests) ? implode(',', array_map(fn($item) => sanitizeInput($conn, $item), $interests)) : '';

            $sql = "UPDATE Investor SET budget = ?, investment_interests = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "dsi", $budget, $interestsStr, $userId);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("خطأ في تحديث بيانات المستثمر: " . mysqli_error($conn));
            }
        } elseif ($userType === 'ideaOwner') {
            $businessIdea = sanitizeInput($conn, $_POST['businessIdea'] ?? '');
            $ideaCategory = sanitizeInput($conn, $_POST['ideaCategory'] ?? '');

            $sql = "UPDATE IdeaOwner SET business_idea = ?, idea_category = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssi", $businessIdea, $ideaCategory, $userId);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("خطأ في تحديث بيانات صاحب الفكرة: " . mysqli_error($conn));
            }
        } elseif ($userType === 'consultant') {
            $experience = sanitizeInput($conn, $_POST['experience'] ?? '');
            $specialization = sanitizeInput($conn, $_POST['specialization'] ?? '');
            $yearsOfExperience = isset($_POST['yearsOfExperience']) ? intval($_POST['yearsOfExperience']) : 0;

            $sql = "UPDATE Consultant SET experience = ?, specialization = ?, years_of_experience = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssii", $experience, $specialization, $yearsOfExperience, $userId);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("خطأ في تحديث بيانات المستشار: " . mysqli_error($conn));
            }
        }

        // تأكيد المعاملة
        mysqli_commit($conn);

        // تحديث بيانات الجلسة
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;

        $updateStatus = 'success';
        $updateMessage = 'تم تحديث بيانات الملف الشخصي بنجاح!';
        
        // إعادة تحميل بيانات المستخدم
        $sql = "SELECT * FROM User WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $userId);
        mysqli_stmt_execute($stmt);
        $userResult = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($userResult);
        
        // إعادة تحميل البيانات الخاصة
        if ($userType === 'investor') {
            $sql = "SELECT * FROM Investor WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $userId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $specialData = mysqli_fetch_assoc($result);
            $interests = !empty($specialData['investment_interests']) ? explode(',', $specialData['investment_interests']) : [];
        } elseif ($userType === 'ideaOwner') {
            $sql = "SELECT * FROM IdeaOwner WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $userId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $specialData = mysqli_fetch_assoc($result);
        } elseif ($userType === 'consultant') {
            $sql = "SELECT * FROM Consultant WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $userId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $specialData = mysqli_fetch_assoc($result);
        }

    } catch (Exception $e) {
        // التراجع عن المعاملة في حالة حدوث خطأ
        mysqli_rollback($conn);
        $updateStatus = 'danger';
        $updateMessage = $e->getMessage();
    } finally {
        if (isset($stmt)) {
            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منصة استثمار الأفكار - الملف الشخصي</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <script src="script.js" defer></script>

    <style>
        body {
            font-family: 'Tajawal', sans-serif;
            margin: 0;
            padding: 20px 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-image: url('images/hero.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            background-color: rgba(0, 0, 0, 0.5);
            background-blend-mode: overlay;
        }
        
        .container {
            width: 100%;
            max-width: 800px;
            padding: 30px;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }
        
        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .user-info {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-size: 24px;
            font-weight: 700;
            color: #0066cc;
            margin: 0;
        }
        
        .user-type {
            font-size: 16px;
            color: #666;
            margin-top: 5px;
        }
        
        .logout-button {
            padding: 8px 15px;
            background-color: #f8f9fa;
            color: #333;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .logout-button:hover {
            background-color: #f2f2f2;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .logo img {
            width: 100px;
        }
        
        h1 {
            text-align: center;
            color: #0066cc;
            margin-bottom: 25px;
            font-size: 24px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        input, textarea, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
            font-family: 'Tajawal', sans-serif;
        }
        
        input:focus, textarea:focus, select:focus {
            border-color: #0066cc;
            outline: none;
        }
        
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .section-title {
            font-size: 18px;
            color: #0066cc;
            padding-bottom: 10px;
            margin-top: 25px;
            margin-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        button {
            width: 100%;
            padding: 14px;
            background-color: #0066cc;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-top: 10px;
        }
        
        button:hover {
            background-color: #004c99;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        @media (max-width: 600px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .user-info {
                margin-bottom: 15px;
            }
        }
        
        .alert {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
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
        
        .password-requirements {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .nav-links {
            display: flex;
            justify-content: center;
            margin-top: 30px;
            gap: 15px;
        }
        
        .nav-links a {
            padding: 10px 15px;
            background-color: #f0f0f0;
            color: #333;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .nav-links a:hover {
            background-color: #e0e0e0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <img src="images/logo.jpg" alt="شعار المنصة">
        </div>
        
        <div class="profile-header">
            <div class="user-info">
                <h2 class="user-name"><?php echo htmlspecialchars($user['name']); ?></h2>
                <span class="user-type">
                    <?php 
                    switch($userType) {
                        case 'investor':
                            echo 'مستثمر';
                            break;
                        case 'ideaOwner':
                            echo 'صاحب فكرة';
                            break;
                        case 'consultant':
                            echo 'مستشار';
                            break;
                    }
                    ?>
                </span>
            </div>
            <a href="logout.php" class="logout-button">تسجيل الخروج</a>
        </div>
        
        <h1>الملف الشخصي</h1>
        
        <?php if (!empty($updateMessage)): ?>
        <div class="alert alert-<?php echo $updateStatus; ?>">
            <?php echo $updateMessage; ?>
        </div>
        <?php endif; ?>
        
        <form id="profileForm" method="POST" action="">
            <h3 class="section-title">المعلومات الأساسية</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="name">الاسم الكامل</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
            </div>
            <div class="form-group">
    <label for="phone">رقم الهاتف</label>
    <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
</div> 
            
            <h3 class="section-title">تغيير كلمة المرور</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="new_password">كلمة المرور الجديدة</label>
                    <input type="password" id="new_password" name="new_password">
                    <div class="password-requirements">اترك الحقل فارغاً إذا كنت لا ترغب في تغيير كلمة المرور</div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">تأكيد كلمة المرور الجديدة</label>
                    <input type="password" id="confirm_password" name="confirm_password">
                </div>
            </div>
            
            <?php if ($userType === 'investor'): ?>
            <!-- حقول المستثمر -->
            <h3 class="section-title">معلومات المستثمر</h3>
            <div class="form-group">
                <label for="budget">الميزانية الاستثمارية (ريال سعودي)</label>
                <input type="number" id="budget" name="budget" min="0" step="1000" value="<?php echo htmlspecialchars($specialData['budget']); ?>">
            </div>
            <div class="form-group">
                <label for="investmentInterests">مجالات الاستثمار المفضلة</label>
                <select id="investmentInterests" name="investmentInterests[]" multiple style="height: 100px;">
                    <option value="tech" <?php echo in_array('tech', $interests) ? 'selected' : ''; ?>>تقنية</option>
                    <option value="food" <?php echo in_array('food', $interests) ? 'selected' : ''; ?>>مطاعم وأغذية</option>
                    <option value="real_estate" <?php echo in_array('real_estate', $interests) ? 'selected' : ''; ?>>عقارات</option>
                    <option value="education" <?php echo in_array('education', $interests) ? 'selected' : ''; ?>>تعليم</option>
                    <option value="healthcare" <?php echo in_array('healthcare', $interests) ? 'selected' : ''; ?>>رعاية صحية</option>
                    <option value="other" <?php echo in_array('other', $interests) ? 'selected' : ''; ?>>أخرى</option>
                </select>
            </div>
            <?php elseif ($userType === 'ideaOwner'): ?>
            <!-- حقول صاحب الفكرة -->
            <h3 class="section-title">معلومات صاحب الفكرة</h3>
            <div class="form-group">
                <label for="businessIdea">وصف فكرتك التجارية</label>
                <textarea id="businessIdea" name="businessIdea" placeholder="اشرح فكرتك بإيجاز..."><?php echo htmlspecialchars($specialData['business_idea']); ?></textarea>
            </div>
            <div class="form-group">
                <label for="ideaCategory">مجال الفكرة</label>
                <select id="ideaCategory" name="ideaCategory">
                    <option value="">اختر المجال</option>
                    <option value="tech" <?php echo $specialData['idea_category'] === 'tech' ? 'selected' : ''; ?>>تقنية</option>
                    <option value="food" <?php echo $specialData['idea_category'] === 'food' ? 'selected' : ''; ?>>مطاعم وأغذية</option>
                    <option value="real_estate" <?php echo $specialData['idea_category'] === 'real_estate' ? 'selected' : ''; ?>>عقارات</option>
                    <option value="education" <?php echo $specialData['idea_category'] === 'education' ? 'selected' : ''; ?>>تعليم</option>
                    <option value="healthcare" <?php echo $specialData['idea_category'] === 'healthcare' ? 'selected' : ''; ?>>رعاية صحية</option>
                    <option value="other" <?php echo $specialData['idea_category'] === 'other' ? 'selected' : ''; ?>>أخرى</option>
                </select>
            </div>
            <?php elseif ($userType === 'consultant'): ?>
            <!-- حقول المستشار -->
            <h3 class="section-title">معلومات المستشار</h3>
            <div class="form-group">
                <label for="experience">الخبرات السابقة</label>
                <textarea id="experience" name="experience" placeholder="اذكر خبراتك في مجال الاستشارات..."><?php echo htmlspecialchars($specialData['experience']); ?></textarea>
            </div>
            <div class="form-group">
                <label for="specialization">مجال التخصص</label>
                <select id="specialization" name="specialization">
                    <option value="">اختر التخصص</option>
                    <option value="business_strategy" <?php echo $specialData['specialization'] === 'business_strategy' ? 'selected' : ''; ?>>استراتيجية الأعمال</option>
                    <option value="marketing" <?php echo $specialData['specialization'] === 'marketing' ? 'selected' : ''; ?>>تسويق</option>
                    <option value="finance" <?php echo $specialData['specialization'] === 'finance' ? 'selected' : ''; ?>>تمويل</option>
                    <option value="operations" <?php echo $specialData['specialization'] === 'operations' ? 'selected' : ''; ?>>عمليات</option>
                    <option value="legal" <?php echo $specialData['specialization'] === 'legal' ? 'selected' : ''; ?>>قانوني</option>
                    <option value="other" <?php echo $specialData['specialization'] === 'other' ? 'selected' : ''; ?>>أخرى</option>
                </select>
            </div>
            <div class="form-group">
                <label for="yearsOfExperience">سنوات الخبرة</label>
                <input type="number" id="yearsOfExperience" name="yearsOfExperience" min="0" max="50" value="<?php echo htmlspecialchars($specialData['years_of_experience']); ?>">
            </div>
            <?php endif; ?>
            
            <button type="submit" name="update_profile" value="1">تحديث الملف الشخصي</button>
        </form>
        
        <div class="nav-links">
            <a href="dashboard.php">لوحة التحكم</a>
            <?php if ($userType === 'investor'): ?>
            <a href="browse_ideas.php">استعراض الأفكار</a>
            <?php elseif ($userType === 'ideaOwner'): ?>
            <a href="my_ideas.php">أفكاري</a>
            <?php elseif ($userType === 'consultant'): ?>
            <a href="consultations.php">الاستشارات</a>
            <?php endif; ?>
            <a href="enrichment.html">مقاطع إثرائية</a>
        </div>
    </div>
    
    <script>
        // التحقق من تطابق كلمات المرور
        const form = document.getElementById('profileForm');
        const newPasswordInput = document.getElementById('new_password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        
        form.addEventListener('submit', function(e) {
            // التحقق من كلمات المرور فقط إذا تم إدخال كلمة مرور جديدة
            if (newPasswordInput.value.trim() !== '') {
                if (newPasswordInput.value !== confirmPasswordInput.value) {
                    e.preventDefault();
                    alert('كلمات المرور غير متطابقة');
                    return false;
                }
                
                // التحقق من قوة كلمة المرور
                const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^\da-zA-Z]).{8,}$/;
                if (!passwordRegex.test(newPasswordInput.value)) {
                    e.preventDefault();
                    alert('كلمة المرور يجب أن تحتوي على 8 أحرف على الأقل مع حرف كبير وحرف صغير ورقم ورمز خاص');
                    return false;
                }
            }
        });
        
        // التحقق من صحة البريد الإلكتروني
        const emailInput = document.getElementById('email');
        emailInput.addEventListener('blur', function() {
            const email = this.value;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (email && !emailRegex.test(email)) {
                alert('الرجاء إدخال بريد إلكتروني صحيح');
                this.focus();
            }
        });
       // التحقق من صحة رقم الهاتف
        const phoneInput = document.getElementById('phone');
      phoneInput.addEventListener('blur', function() {
       const phone = this.value;
      const phoneRegex = /^[0-9+\-\s]{8,15}$/;
    
    if (phone && !phoneRegex.test(phone)) {
        alert('الرجاء إدخال رقم هاتف صحيح');
        this.focus();
    }
});
        
        // إضافة التحقق من الإدخال لحقول الأرقام
        <?php if ($userType === 'investor'): ?>
        const budgetInput = document.getElementById('budget');
        budgetInput.addEventListener('input', function() {
            if (parseInt(this.value) < 0) {
                this.value = 0;
            }
        });
        <?php elseif ($userType === 'consultant'): ?>
        const yearsInput = document.getElementById('yearsOfExperience');
        yearsInput.addEventListener('input', function() {
            if (parseInt(this.value) < 0) {
                this.value = 0;
            } else if (parseInt(this.value) > 50) {
                this.value = 50;
            }
        });
        <?php endif; ?>
        
    </script>
</body>
</html>