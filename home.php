<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shark Tank</title>
    <link rel="stylesheet" href="main.css">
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

<!-- Rest of the page content remains the same -->
    <section class="hero" >
        <div class="content">
            <h1>رحلتك الريادية تبدأ هنا!</h1>
            <p>دعم، إرشاد، وتواصل يضعك على طريق النجاح.</p>
			<a href="register.php" class="btn">ابدأ الآن</a>  		 
        </div>
    </section>

    <section class="about"id="section2">
       
        <div class="text-container">
            <p>
                نؤمن بأن كل فكرة عظيمة تستحق الدعم لتنمو وتزدهر. 
                نوفر لك الإرشاد، التحفيز والتواصل مع الخبراء والمستثمرين، 
                لتجاوز التحديات وبناء مشروع ناجح. 
                انطلق بثقة، فنحن معك في كل خطوة!
            </p>
			
           	<a href="about_as.php" class="a_about">نبذة عنا</a>
       
			
        </div>
        <div class="image-container">
            <img src="images/work.jpg" alt="Business Meeting">
        </div>
    </section>

<section class="services-section" id="section3">
    <div class="service_c">
        <h2 class="section-title">خدماتنا</h2>
   
    
    </div>
    <div class="services-container">
        <div class="service-item">
		<a href="enrichment.php">
            <img src="images/icon1.png" alt="معاينة المواد الإثرائية" class="clickable-img">
        </a>
            <p>معاينة المواد الإثرائية</p>
        </div>
        <div class="service-item">
        <a href="consultants.php">
            <img src="images/icon2.png" alt="استشارات من محترفين">
        </a>
            <p>استشارات من محترفين</p>
        </div>
        <div class="service-item">
        <a href="investors.php">
            <img src="images/icon3.png" alt="تواصل مع مستثمرين">
        </a>
            <p>تواصل مع مستثمرين</p>
        </div>
      
    </div>
    
    
</section>
    <script src="script.js"></script>
    <script src="sidebar.js"></script>
</body>
</html>