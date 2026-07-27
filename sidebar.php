<?php session_start(); ?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الشريط الجانبي</title>
    <link rel="stylesheet" href="sidebar.css">
    <script defer src="sidebar.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>

<!-- ✅ الشريط الجانبي -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="user-profile">
            <div class="user-avatar">
                <img src="images/user-avatar.png" alt="صورة المستخدم">
            </div>
            <div class="user-info">
                <h3 class="user-name">
                    <?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'مرحباً بك'; ?>
                </h3>
                <p class="user-role">
                    <?php 
                    if(isset($_SESSION['user_type'])) {
                        switch($_SESSION['user_type']) {
                            case 'investor': echo 'مستثمر'; break;
                            case 'ideaOwner': echo 'صاحب فكرة'; break;
                            case 'consultant': echo 'مستشار'; break;
                            default: echo 'زائر';
                        }
                    } else {
                        echo 'زائر';
                    }
                    ?>
                </p>
            </div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <ul>
            <li><a href="home.html"><i class="fas fa-home"></i> الرئيسية</a></li>
            <li><a href="about_as.html"><i class="fas fa-info-circle"></i> نبذة عنا</a></li>
            <?php if(isset($_SESSION['user_id'])): ?>
                <li><a href="profile.php"><i class="fas fa-user"></i> الملف الشخصي</a></li>
                <?php if($_SESSION['user_type'] === 'investor'): ?>
                    <li><a href="browse_ideas.php"><i class="fas fa-lightbulb"></i> استعراض الأفكار</a></li>
                <?php elseif($_SESSION['user_type'] === 'ideaOwner'): ?>
                    <li><a href="my_ideas.php"><i class="fas fa-briefcase"></i> أفكاري</a></li>
                <?php elseif($_SESSION['user_type'] === 'consultant'): ?>
                    <li><a href="consultations.php"><i class="fas fa-comments"></i> الاستشارات</a></li>
                <?php endif; ?>
                <li><a href="enrichment.html"><i class="fas fa-book"></i> مقاطع إثرائية</a></li>
            <?php else: ?>
                <li><a href="login.html"><i class="fas fa-sign-in-alt"></i> تسجيل الدخول</a></li>
                <li><a href="register.html"><i class="fas fa-user-plus"></i> إنشاء حساب</a></li>
            <?php endif; ?>
            <li><a href="contactUs.html"><i class="fas fa-envelope"></i> تواصل معنا</a></li>
        </ul>
    </nav>
    <div class="sidebar-footer">
        <p>جميع الحقوق محفوظة &copy; SharkTank <?php echo date('Y'); ?></p>
    </div>
</div>

<!-- ✅ زر التحكم في الشريط الجانبي -->
<div class="sidebar-toggle" id="sidebarToggle">
    <i class="fas fa-bars"></i>
</div>

</body>
</html>
<div class="user-info">
                <span>مرحباً، <?php echo isset($_SESSION['user_name']) ? $_SESSION['user_name'] : ''; ?></span>
                <a href="logout.php" class="logout-btn">تسجيل الخروج</a>
            </div>