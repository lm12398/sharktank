<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> تسجيل الدخول</title>
    <style>
        body {
            font-family: 'Tajawal', sans-serif;
            margin: 0;
            padding: 0;
            background-image: url('images/hero.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            background-color: rgba(0, 0, 0, 0.5);
            background-blend-mode: overlay;
        }
        
        /* ===== HEADER ===== */
        header {
            background-color: #1a365d;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            padding: 10px 20px;
            position: fixed;
            width: 1200px; /* حجم ثابت للهيدر */
            max-width: 90%; /* تجنب تجاوزه على الشاشات الصغيرة */
            top: 10px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1000;
            border-radius: 15px; /* إضافة حواف دائرية */
        }

        .header-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%; /* ضمان توزيع العناصر داخل الهيدر */
            max-width: 1200px;
            margin: 0 auto;
        }

        .logo-class {
            display: flex;
            align-items: center;
        }

        .logo-class img {
            height: 45px;
            margin-right: 15px;
        }

        nav {
            flex: 1;
            display: flex;
            justify-content: center;
        }

        nav ul {
            display: flex;
            list-style: none;
            align-items: center;
            padding: 0;
            margin: 0;
        }

        nav ul li {
            margin: 0 20px;
        }

        nav ul li a {
            color: #fff;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            font-size: 16px;
            position: relative;
        }

        nav ul li a:hover {
            color: #c9a87a;
        }

        nav ul li a::after {
            content: '';
            position: absolute;
            bottom: -3px;
            left: 0;
            width: 0%;
            height: 2px;
            background-color: #c9a87a;
            transition: width 0.3s ease;
        }

        nav ul li a:hover::after {
            width: 100%;
        }

        .login-class {
            margin-left: 20px;
        }

        .login-class a {
            background-color: #3498db;
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            transition: background-color 0.3s ease;
        }

        .login-class a:hover {
            background-color: #2980b9;
        }

        .auth-buttons {
            display: flex;
            align-items: center;
            gap: 10px; /* يضمن وجود مسافات بين الأزرار */
        }

        .login-btn, .register-btn {
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
            margin-left: 10px;
        }

        .login-btn {
            background-color: #3498db;
            color: white;
        }

        .login-btn:hover {
            background-color: #2980b9;
        }

        .register-btn {
            background-color: transparent;
            color: white;
            border: 1px solid white;
        }

        .register-btn:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        /* ===== القائمة المنسدلة المبسطة جدًا ===== */
        .dropdown {
            position: relative;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background-color: #1a365d;
            min-width: 150px;
            z-index: 1;
            right: 0;
            top: 100%;
            border-radius: 4px;
        }

        .dropdown:hover .dropdown-content {
            display: block;
        }

        .dropdown-content a {
            color: white;
            padding: 8px 12px;
            display: block;
        }

        .dropdown-content a:hover {
            background-color: #2c4a7b;
        }
        
        /* Main content styles */
        .main-content {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 80px 0 20px;
        }
        
        .container {
            width: 100%;
            max-width: 400px;
            padding: 30px;
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo img {
            width: 120px;
        }
        
        h1 {
            text-align: center;
            color: #0066cc;
            margin-bottom: 30px;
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
        
        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input:focus {
            border-color: #0066cc;
            outline: none;
        }
        
        .user-type {
            margin-bottom: 20px;
        }
        
        .user-type-options {
            display: flex;
            justify-content: space-between;
        }
        
        .user-type-option {
            flex: 1;
            text-align: center;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            margin: 0 5px;
        }
        
        .user-type-option:hover {
            background-color: #f0f8ff;
        }
        
        .user-type-option.active {
            background-color: #0066cc;
            color: white;
            border-color: #0066cc;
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
        }
        
        button:hover {
            background-color: #004c99;
        }
        
        .links {
            margin-top: 20px;
            text-align: center;
        }
        
        .links a {
            color: #0066cc;
            text-decoration: none;
            margin: 0 10px;
        }
        
        .links a:hover {
            text-decoration: underline;
        }
        
        .alert {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
            display: none;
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
        
        .loader {
            display: none;
            text-align: center;
            margin: 10px 0;
        }
        
        .loader span {
            display: inline-block;
            width: 10px;
            height: 10px;
            margin: 0 3px;
            background-color: #0066cc;
            border-radius: 50%;
            animation: loader 1s infinite ease-in-out both;
        }
        
        .loader span:nth-child(2) {
            animation-delay: 0.1s;
        }
        
        .loader span:nth-child(3) {
            animation-delay: 0.2s;
        }
        
        @keyframes loader {
            0%, 80%, 100% { transform: scale(0); }
            40% { transform: scale(1); }
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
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


    </div>
</header>
    <div class="main-content">
        <div class="container">
            <div class="logo">
                <img src="images/logo.jpg" alt="شعار المنصة">
            </div>
            <h1>مرحباً بك في منصة SharkTank</h1>
            
            <!-- إضافة عنصر لعرض الرسائل -->
            <div id="alert" class="alert"></div>
            
            <form id="loginForm">
                <div class="form-group">
                    <label for="email">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="user-type">
                    <label>نوع المستخدم</label>
                    <div class="user-type-options">
                        <div class="user-type-option" id="investor" data-type="investor">مستثمر</div>
                        <div class="user-type-option" id="ideaOwner" data-type="ideaOwner">صاحب فكرة</div>
                        <div class="user-type-option" id="consultant" data-type="consultant">مستشار</div>
                    </div>
                    <!-- إضافة حقل مخفي لنوع المستخدم -->
                    <input type="hidden" id="userTypeInput" name="userType" value="">
                </div>
                
                <button type="submit">تسجيل الدخول</button>
            </form>
            
            <!-- إضافة مؤشر التحميل -->
            <div class="loader" id="loader">
                <span></span>
                <span></span>
                <span></span>
            </div>
            
            <div class="links">
                <a href="http://localhost/sharkWeb/register.php">إنشاء حساب جديد</a>
                <a href="#">نسيت كلمة المرور؟</a>
            </div>
        </div>
    </div>
    
    <script>
        // تحديد نوع المستخدم
        const userTypes = document.querySelectorAll('.user-type-option');
        const userTypeInput = document.getElementById('userTypeInput');
        
        userTypes.forEach(type => {
            type.addEventListener('click', function() {
                userTypes.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                // تحديث قيمة الحقل المخفي
                userTypeInput.value = this.getAttribute('data-type');
            });
        });
        
        // معالجة تسجيل الدخول
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const userType = userTypeInput.value;
            
            if (!userType) {
                showAlert('الرجاء اختيار نوع المستخدم', 'danger');
                return;
            }
            
            // إظهار مؤشر التحميل
            document.getElementById('loader').style.display = 'block';
            
            // إنشاء كائن FormData لإرسال البيانات
            const formData = new FormData();
            formData.append('email', email);
            formData.append('password', password);
            formData.append('userType', userType);
            
            // إرسال البيانات باستخدام Fetch API
            fetch("http://localhost/sharkWeb/login1.php", {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                // إخفاء مؤشر التحميل
                document.getElementById('loader').style.display = 'none';
                
                if (data.status === 'success') {
                    showAlert(data.message, 'success');
                    // الانتظار قليلاً قبل التوجيه
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 1500);
                } else {
                    showAlert(data.message, 'danger');
                }
            })
            .catch(error => {
                // إخفاء مؤشر التحميل
                document.getElementById('loader').style.display = 'none';
                showAlert('حدث خطأ في الاتصال بالخادم', 'danger');
                console.error('Error:', error);
            });
        });
        
        // دالة لعرض التنبيهات
        function showAlert(message, type) {
            const alertElement = document.getElementById('alert');
            alertElement.innerHTML = message;
            alertElement.className = 'alert alert-' + type;
            alertElement.style.display = 'block';
            
            // إخفاء التنبيه بعد 5 ثوانٍ إذا كان خطأً
            if (type === 'danger') {
                setTimeout(() => {
                    alertElement.style.display = 'none';
                }, 5000);
            }
        }
    </script>
</body>
</html>