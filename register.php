<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب جديد</title>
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
            max-width: 600px;
            padding: 30px;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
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
        
        .user-type {
            margin-bottom: 25px;
        }
        
        .user-type-options {
            display: flex;
            justify-content: space-between;
        }
        
        .user-type-option {
            flex: 1;
            text-align: center;
            padding: 15px;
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
        
        .conditional-fields {
            display: none;
            background-color: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin-top: 15px;
            border: 1px solid #eee;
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
        
        .links {
            margin-top: 20px;
            text-align: center;
        }
        
        .links a {
            color: #0066cc;
            text-decoration: none;
        }
        
        .links a:hover {
            text-decoration: underline;
        }
        
        .password-requirements {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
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
        <h1>إنشاء حساب جديد</h1>
        
        <!-- إضافة عنصر لعرض الرسائل -->
        <div id="alert" class="alert"></div>
        
        <form id="registerForm">
            <div class="user-type">
                <label>نوع الحساب</label>
                <div class="user-type-options">
                    <div class="user-type-option" id="investor" data-type="investor">مستثمر</div>
                    <div class="user-type-option" id="ideaOwner" data-type="ideaOwner">صاحب فكرة</div>
                    <div class="user-type-option" id="consultant" data-type="consultant">مستشار</div>
                </div>
                <!-- إضافة حقل مخفي لنوع المستخدم -->
                <input type="hidden" id="userTypeInput" name="userType" value="">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="name">الاسم الكامل</label>
                    <input type="text" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="email">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" required>
                </div>
            </div>
            
            <!-- إضافة قسم رقم الهاتف -->
            <div class="form-group">
                <label for="phone">رقم الهاتف</label>
                <input type="tel" id="phone" name="phone" required placeholder="05xxxxxxxx" pattern="[0-9]{10}">
                <div class="password-requirements">يرجى إدخال رقم هاتف صحيح مكون من 10 أرقام يبدأ بـ 05</div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <input type="password" id="password" name="password" required>
                    <div class="password-requirements">يجب أن تحتوي على 8 أحرف على الأقل مع حرف كبير وحرف صغير ورقم ورمز خاص</div>
                </div>
                
                <div class="form-group">
                    <label for="confirmPassword">تأكيد كلمة المرور</label>
                    <input type="password" id="confirmPassword" name="confirmPassword" required>
                </div>
            </div>
            
            <!-- حقول المستثمر -->
            <div id="investorFields" class="conditional-fields">
                <div class="form-group">
                    <label for="budget">الميزانية الاستثمارية (ريال سعودي)</label>
                    <input type="number" id="budget" name="budget" min="0" step="1000">
                </div>
                <div class="form-group">
                    <label for="investmentInterests">مجالات الاستثمار المفضلة</label>
                    <select id="investmentInterests" name="investmentInterests[]" multiple>
                        <option value="tech">تقنية</option>
                        <option value="food">مطاعم وأغذية</option>
                        <option value="real_estate">عقارات</option>
                        <option value="education">تعليم</option>
                        <option value="healthcare">رعاية صحية</option>
                        <option value="other">أخرى</option>
                    </select>
                </div>
            </div>
            
            <!-- حقول صاحب الفكرة -->
            <div id="ideaOwnerFields" class="conditional-fields">
                <div class="form-group">
                    <label for="businessIdea">وصف فكرتك التجارية</label>
                    <textarea id="businessIdea" name="businessIdea" placeholder="اشرح فكرتك بإيجاز..."></textarea>
                </div>
                <div class="form-group">
                    <label for="ideaCategory">مجال الفكرة</label>
                    <select id="ideaCategory" name="ideaCategory">
                        <option value="">اختر المجال</option>
                        <option value="tech">تقنية</option>
                        <option value="food">مطاعم وأغذية</option>
                        <option value="real_estate">عقارات</option>
                        <option value="education">تعليم</option>
                        <option value="healthcare">رعاية صحية</option>
                        <option value="other">أخرى</option>
                    </select>
                </div>
            </div>
            
            <!-- حقول المستشار -->
            <div id="consultantFields" class="conditional-fields">
                <div class="form-group">
                    <label for="experience">الخبرات السابقة</label>
                    <textarea id="experience" name="experience" placeholder="اذكر خبراتك في مجال الاستشارات..."></textarea>
                </div>
                <div class="form-group">
                    <label for="specialization">مجال التخصص</label>
                    <select id="specialization" name="specialization">
                        <option value="">اختر التخصص</option>
                        <option value="business_strategy">استراتيجية الأعمال</option>
                        <option value="marketing">تسويق</option>
                        <option value="finance">تمويل</option>
                        <option value="operations">عمليات</option>
                        <option value="legal">قانوني</option>
                        <option value="other">أخرى</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="yearsOfExperience">سنوات الخبرة</label>
                    <input type="number" id="yearsOfExperience" name="yearsOfExperience" min="0" max="50">
                </div>
            </div>
            
            <!-- إضافة مؤشر التحميل -->
            <div class="loader" id="loader">
                <span></span>
                <span></span>
                <span></span>
            </div>
            
            <button type="submit">إنشاء الحساب</button>
        </form>
        
        <div class="links">
            <a href="http://localhost/sharkWeb/login.php">لديك حساب بالفعل؟ تسجيل الدخول</a>
        </div>
    </div>
</div>
    <script>
        // تحديد نوع المستخدم وإظهار الحقول المناسبة
        const userTypes = document.querySelectorAll('.user-type-option');
        const userTypeInput = document.getElementById('userTypeInput');
        const investorFields = document.getElementById('investorFields');
        const ideaOwnerFields = document.getElementById('ideaOwnerFields');
        const consultantFields = document.getElementById('consultantFields');
        
        // إخفاء جميع الحقول الشرطية في البداية
        const hideAllFields = () => {
            investorFields.style.display = 'none';
            ideaOwnerFields.style.display = 'none';
            consultantFields.style.display = 'none';
        };
        
        hideAllFields();
        
        userTypes.forEach(type => {
            type.addEventListener('click', function() {
                userTypes.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                // تحديث قيمة الحقل المخفي
                userTypeInput.value = this.getAttribute('data-type');
                
                // إظهار الحقول المناسبة بناءً على نوع المستخدم
                hideAllFields();
                
                const userType = this.getAttribute('data-type');
                if (userType === 'investor') {
                    investorFields.style.display = 'block';
                } else if (userType === 'ideaOwner') {
                    ideaOwnerFields.style.display = 'block';
                } else if (userType === 'consultant') {
                    consultantFields.style.display = 'block';
                }
            });
        });
        
        // التحقق من تطابق كلمات المرور وإرسال النموذج
        const form = document.getElementById('registerForm');
        
        form.addEventListener('submit', function(e) {
            e.preventDefault(); // منع السلوك الافتراضي للنموذج لضمان استخدام AJAX فقط
            
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (password !== confirmPassword) {
                showAlert('كلمات المرور غير متطابقة', 'danger');
                return false;
            }
            
            // التحقق من اختيار نوع المستخدم
            const selectedType = userTypeInput.value;
            
            if (!selectedType) {
                showAlert('الرجاء اختيار نوع الحساب', 'danger');
                return;
            }
            
            // التحقق من قوة كلمة المرور
            const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^\da-zA-Z]).{8,}$/;
            if (!passwordRegex.test(password)) {
                showAlert('كلمة المرور يجب أن تحتوي على 8 أحرف على الأقل مع حرف كبير وحرف صغير ورقم ورمز خاص', 'danger');
                return;
            }
            
            // إظهار مؤشر التحميل
            document.getElementById('loader').style.display = 'block';
            
            // إرسال البيانات باستخدام AJAX
            const formData = new FormData(this);
            
            fetch("http://localhost/sharkWeb/register1.php", {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('حدث خطأ في الاتصال بالخادم');
                }
                return response.json();
            })
            .then(data => {
                document.getElementById('loader').style.display = 'none';
                if(data.status === 'success') {
                    showAlert(data.message, 'success');
                    // تحويل المستخدم إلى صفحة تسجيل الدخول أو لوحة التحكم بعد 3 ثوانٍ
                    setTimeout(() => {
                        window.location.href = data.redirect || 'login.html';
                    }, 3000);
                } else {
                    showAlert(data.message, 'danger');
                }
            })
            .catch(error => {
                document.getElementById('loader').style.display = 'none';
                showAlert('حدث خطأ في الاتصال بالخادم: ' + error.message, 'danger');
                console.error(error);
            });
        });
        
        // دالة لإظهار التنبيهات
        function showAlert(message, type) {
            const alert = document.getElementById('alert');
            alert.className = 'alert alert-' + type;
            alert.innerText = message;
            alert.style.display = 'block';
            
            // إخفاء التنبيه بعد 5 ثوانٍ
            setTimeout(() => {
                alert.style.display = 'none';
            }, 5000);
        }
        
        // استخدام تنسيق خاص لحقل الاختيار المتعدد (يمكن استبداله بمكتبة مثل Select2)
        const multiSelects = document.querySelectorAll('select[multiple]');
        multiSelects.forEach(select => {
            select.style.height = '100px';
        });
        
        // التحقق من صحة البريد الإلكتروني
        const emailInput = document.getElementById('email');
        emailInput.addEventListener('blur', function() {
            const email = this.value;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (email && !emailRegex.test(email)) {
                showAlert('الرجاء إدخال بريد إلكتروني صحيح', 'danger');
                this.focus();
            }
        });
        
        // التحقق من صحة رقم الهاتف
        const phoneInput = document.getElementById('phone');
        phoneInput.addEventListener('blur', function() {
            const phone = this.value;
            const phoneRegex = /^[0-9]{10}$/;
            
            if (phone && !phoneRegex.test(phone)) {
                showAlert('الرجاء إدخال رقم هاتف صحيح مكون من 10 أرقام', 'danger');
                this.focus();
            }
        });

        // التحقق من أن رقم الهاتف يبدأ بـ 05
        phoneInput.addEventListener('input', function() {
            const phone = this.value;
            if (phone.length >= 2 && phone.substring(0, 2) !== '05') {
                showAlert('يجب أن يبدأ رقم الهاتف بـ 05', 'danger');
            }
        });
        
        // إضافة التحقق من الإدخال لحقول الأرقام
        const budgetInput = document.getElementById('budget');
        budgetInput.addEventListener('input', function() {
            if (parseInt(this.value) < 0) {
                this.value = 0;
            }
        });
        
        const yearsInput = document.getElementById('yearsOfExperience');
        yearsInput.addEventListener('input', function() {
            if (parseInt(this.value) < 0) {
                this.value = 0;
            } else if (parseInt(this.value) > 50) {
                this.value = 50;
            }
        });
    </script>
</body>
</html>