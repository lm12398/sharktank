<!DOCTYPE html>
<html lang="ar">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نبذه عنا</title>
    <link rel="stylesheet" href="main.css">
    <script src="script.js" defer></script>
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
        <div style="color: aliceblue; ">
            <div class="content">
                <h1>من نحن ؟</h1>
                <p style="line-height:1.8;font-size:25px;">نحن منصة مبتكرة رواد الأعمال في مراحلهم الأولى , من خلال توفير الإرشاد التحفيز والاستشارات
                    <br>
                    ,بالإضافة الى ربطهم بالمسنثمرين والخبراء . نساعدالمشاريع الناشئة على تجاوز التحديات وتحقيق النجاح
                    <br>
                    من خلال بيئة داعمة وشبكة قوية من العلاقات.
                </p>
            </div>
        </div>
    </section>

    <section class="services-section">
        <div class="about-container">
            <div class="abouts-item">
                <!-- <img src="images/eye.png" alt="رؤيتنا"> -->
                <span class="icons">
                    <i class="fas fa-eye fa-4x"></i>
                </span>
                <h2>رؤيتنا</h2>
                <p>أن تكون المنصة الرائدة التي تُمكن رواد الأعمال من تحويل أفكارهم إلى مشاريع ناجحة ومستدامة، وتعزيز بيئة
                    ريادة الأعمال في العالم العربي.</p>
            </div>
            <div class="abouts-item">
                <span class="icons">
                    <i class="fas fa-handshake fa-4x"></i>
                </span>
                <h2>رسالتنا</h2>
                <p>تقديم الدعم الشامل لرواد الأعمال من خلال التوجيه، الموارد، والتواصل مع المستثمرين، لضمان نمو مشاريعهم
                    واستمراريتها في سوق الأعمال.</p>
            </div>
            <div class="abouts-item">
                <span class="icons">
                    <i class="fas fa-gem fa-4x"></i>
                </span>
                <h2>قيمنا</h2>
                <p>التمكين، الابتكار، التعاون، الشفافية، الاستدامة.</p>
            </div>
            <div class="abouts-item">
                <span class="icons">
                    <i class="fas fa-bullseye fa-4x"></i>
                </span>
                <h2>هدفنا</h2>
                <ul>
                    <li>تمكين رواد الأعمال بالمعرفة والأدوات اللازمة للنجاح.</li>
                    <li>توفير بيئة داعمة تسهل التواصل مع المستثمرين والخبراء.</li>
                    <li>الحد من فشل المشاريع الناشئة بسبب نقص التوجيه والدعم.</li>
                </ul>
            </div>
        </div>
    </section>

    <script src="script.js"></script>
</body>

</html>