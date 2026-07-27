<!DOCTYPE html>
<html lang="ar">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="main.css">
    <link rel="stylesheet" href="enrichment.css">
    <script src="script.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <title>المواد الإثرائية</title>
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

    <section class="hero">
        <div class="content">
            <h1>مرحبًا بك في قسم الإثراء</h1>
            <p>
                هنا تجد محتوى مختارًا بعناية لتوسيع معارفك وتعزيز رحلتك الريادية.
                <br>
                استمتع بمقاطع تعليمية ملهمة، ونصائح عملية من الخبراء، وقصص نجاح ملهمة تساعدك على تحقيق أهدافك
            </p>
        </div>
    </section>

    <main>
        <div class="videos-container">
            <?php
            // Database connection
            $servername = "localhost"; // Change according to your configuration
            $username = "root";        // Change according to your configuration
            $password = "lames";            // Change according to your configuration
            $dbname = "sharktank";    // Change according to your configuration

            try {
                $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Fetch videos from database
                $stmt = $conn->prepare("SELECT id, title, url FROM video ORDER BY id");
                $stmt->execute();
                $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Generate video cards dynamically
                $stepNumber = 1;
                foreach ($videos as $video) {
                    $videoDescription = '';
                    
                    // Set description based on step number
                    switch ($stepNumber) {
                        case 1:
                            $videoDescription = "تعرف على أساسيات البدء في ريادة الأعمال وكيفية تحديد فكرة مشروعك المثالية.";
                            break;
                        case 2:
                            $videoDescription = "استكشف طرق تطوير خطة عمل قوية واستراتيجيات التسويق الفعالة لمشروعك.";
                            break;
                        case 3:
                            $videoDescription = "تعلم كيفية جذب التمويل وإدارة الجوانب المالية لمشروعك بنجاح.";
                            break;
                        default:
                            $videoDescription = "اكتشف المزيد من المعلومات القيمة لتطوير مشروعك.";
                    }
    // تحديد مسار الصورة بناءً على رقم الخطوة
    if ($stepNumber == 1) {
        $imagePath = "images/1.png"; // مسار مخصص للفيديو الثالث
    }
    elseif ($stepNumber == 2) {
        $imagePath = "images/2.png"; // مسار مخصص للفيديو الثالث
    }
    elseif ($stepNumber == 3) {
        $imagePath = "images/3.png"; // مسار مخصص للفيديو الثالث
    }
    
    
    echo '
    <div class="video-card" data-video="' . htmlspecialchars($video['url']) . '">
        <div class="video-thumbnail">
            <img src="' . $imagePath . '" alt="صورة الفيديو ' . $stepNumber . '">
            <button class="play-button">▶</button>
        </div>
        <div class="video-info">
            <div class="step-title">
                <span class="step-number">' . $stepNumber . '</span>
                <h3>' . htmlspecialchars($video['title']) . '</h3>
            </div>
            <p>' . $videoDescription . '</p>
            <button class="video-button">شاهد الفيديو</button>
        </div>
    </div>';
    
    $stepNumber++;
}
                
            } catch(PDOException $e) {
                echo '<div class="error-message">عذراً، حدث خطأ في الاتصال بقاعدة البيانات</div>';
                // For debugging: echo "Error: " . $e->getMessage();
            }
            
            // Close connection
            $conn = null;
            ?>
        </div>

        <!-- مشغل الفيديو المنبثق -->
        <div class="modal" id="videoModal">
            <div class="modal-content">
                <button class="close-button">&times;</button>
                <iframe id="videoFrame" src="" frameborder="0" allowfullscreen></iframe>
            </div>
        </div>
    </main>

    <script>
        // عرض الفيديو المنبثق
        const videoCards = document.querySelectorAll('.video-card');
        const modal = document.getElementById('videoModal');
        const videoFrame = document.getElementById('videoFrame');
        const closeButton = document.querySelector('.close-button');
        
        // فتح المشغل المنبثق عند النقر على زر التشغيل أو زر شاهد الفيديو
        videoCards.forEach(card => {
            const playButton = card.querySelector('.play-button');
            const watchButton = card.querySelector('.video-button');
            const videoUrl = card.getAttribute('data-video');
            
            playButton.addEventListener('click', () => {
                openModal(videoUrl);
            });
            
            watchButton.addEventListener('click', () => {
                openModal(videoUrl);
            });
        });
        
        // إغلاق المشغل المنبثق
        closeButton.addEventListener('click', closeModal);
        
        // إغلاق المشغل المنبثق عند النقر خارج المحتوى
        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });
        
        // فتح المشغل المنبثق
        function openModal(videoUrl) {
            videoFrame.src = videoUrl;
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden'; // منع التمرير في الخلفية
        }
        
        // إغلاق المشغل المنبثق
        function closeModal() {
            videoFrame.src = '';
            modal.style.display = 'none';
            document.body.style.overflow = 'auto'; // السماح بالتمرير مرة أخرى
        }
        
        // إغلاق المشغل المنبثق بضغطة ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.style.display === 'flex') {
                closeModal();
            }
        });
    </script>
</body>
</html>