<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	
    <title>تواصل معنا</title>
    <link rel="stylesheet" href="main.css">
    <script src="script.js" defer></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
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

        <div class="auth-buttons">
    <?php 
    session_start();
    
    // Debugging information
    echo "<!-- Debug info: ";
    echo "Session status: " . (isset($_SESSION) ? "Session exists" : "No session");
    echo ", User type: " . (isset($_SESSION['user_type']) ? $_SESSION['user_type'] : "Not set");
    echo " -->";
    
    if (isset($_SESSION['user_type']) && !empty($_SESSION['user_type'])) {
        $user_type = $_SESSION['user_type'];
        
        // Display appropriate dashboard link based on user type
        if ($user_type == 'investor') {
            echo '<a href="investor-dashboard.php" class="profile-btn">لوحة المستثمر</a>';
        } elseif ($user_type == 'ideaOwner') {
            echo '<a href="idea-owner-dashboard.php" class="profile-btn">لوحة صاحب المشروع</a>';
        } elseif ($user_type == 'consultant') {
            echo '<a href="consultant-dashboard.php" class="profile-btn">لوحة المستشار</a>';
        } else {
            echo "<!-- Unknown user type: $user_type -->";
        }
        
    } else { 
        // Display login and register buttons for non-logged in users
    ?>
        <a href="login.php" class="login-btn">تسجيل دخول</a> 
        <a href="register.php" class="register-btn">إنشاء حساب</a>
    <?php } ?>
</div>
    </div>
</header>
    <section class="hero">
        <div class="container">
            <h1>تواصل معنا</h1>
            <p>لا تتردد في إرسال استفساراتك، نحن هنا لمساعدتك.</p>
        </div>
    </section>
<section class="contact">
    
    
    <div class="contact-container">
        <!-- نموذج التواصل -->
        <form action="send_message.php" method="post">
            <input type="text" name="name" placeholder="الاسم الكامل" required>
            <input type="email" name="email" placeholder="البريد الإلكتروني" required>
            <textarea name="message" placeholder="اكتب رسالتك هنا..." required></textarea>
            <button type="submit">إرسال</button>
        </form>
        
        <!-- معلومات الاتصال -->
        <div class="contact-info">
            <h3>معلومات التواصل</h3>
            <p><i class="fas fa-envelope"></i> contact@sharktank.com</p>
            <p><i class="fas fa-phone"></i> +966 123 456 789</p>
            <p><i class="fas fa-map-marker-alt"></i> الرياض، المملكة العربية السعودية</p>
            
            <!-- أيقونات التواصل الاجتماعي -->
            <div class="social-icons">
                <a href="#"><i class="fab fa-facebook"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-linkedin"></i></a>
            </div>
        </div>
    </div>

    <!-- تضمين خريطة الموقع -->
        <!-- تضمين خريطة الموقع لجامعة الأميرة نورة -->
    <div class="map-container">
        <iframe 
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3623.663995038458!2d46.71449631500337!3d24.852985984057108!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3e2ee41fdfb77b0b%3A0x3fa44b9e2eb1ef17!2z2KfZhNmF2YbYqSDYp9mE2YXYsdmK2Kkg2KjYp9mE2YXZg9mK2KfYjCDZhdit2KjZg9ip!5e0!3m2!1sar!2ssa!4v1625768898795!5m2!1sar!2ssa" 
            width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy">
        </iframe>
    </div>

</section>

</body>
</html>
