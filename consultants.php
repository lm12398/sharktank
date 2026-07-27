<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مستشارونا</title>
    <link rel="stylesheet" href="main.css">
    <link rel="stylesheet" href="consultants.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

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
            <h1>استشاريون خبراء في خدمتك</h1>
            <p>اعثر على المستشار المناسب لمساعدة أعمالك على النمو والتغلب على التحديات. يتمتع فريقنا من المحترفين بسنوات من الخبرة في مختلف القطاعات.</p>
        </div>
    </section>
    
    <div class="container">
        <div class="search-filter">
            <form id="filter-form">
                <input type="text" id="search" placeholder="البحث حسب الاسم أو الكلمة الرئيسية">
                <select id="specialty">
                    <option value="">جميع التخصصات</option>
                    <option value="محلل بيانات">محلل بيانات</option>
                    <option value="محلل أعمال">محلل أعمال</option>
                    <option value="مستشار مالي">مستشار مالي</option>
                    <option value="محاسب">محاسب</option>
                    <option value="مطور برمجيات">مطور برمجيات</option>
                    <option value="مستشار قانوني">مستشار قانوني</option>
                    <option value="مستشار تسويق">مستشار تسويق</option>
                    <option value="مطور مشاريع">مطور مشاريع</option>
                </select>
                <select id="experience">
                    <option value="">جميع مستويات الخبرة</option>
                    <option value="1-3">1-3 سنة</option>
                    <option value="4-7">4-7 سنة</option>
                    <option value="10+">10+ سنة</option>
                </select>
                <button type="submit">بحث</button>
            </form>
        </div>
        
        <div id="loading" class="loading-spinner">
            <i class="fas fa-spinner fa-spin"></i> جاري تحميل البيانات...
        </div>
        
        <div id="consultants-container" class="consultants-grid">
            <!-- سيتم تحميل المستشارين هنا -->
        </div>
        
        <div class="pagination" id="pagination">
            <!-- سيتم إنشاء أزرار التنقل هنا -->
        </div>
    </div>
    
    <!-- النافذة المنبثقة لعرض تفاصيل المستشار -->
    <div id="consultantModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <div id="consultantDetails" class="consultant-details">
                <!-- سيتم تحميل تفاصيل المستشار هنا -->
            </div>
        </div>
    </div>
    
    <footer>
        <div class="container">
            <p>&copy; 2025 ConsultPro. جميع الحقوق محفوظة.</p>
        </div>
    </footer>

    <script>
        // متغيرات للترقيم
        let currentPage = 1;
        const itemsPerPage = 3;
        let filteredConsultants = [];
        let allConsultants = []; // لتخزين جميع بيانات المستشارين
        
        // دالة للتحقق من حالة تسجيل الدخول وعرض الأزرار المناسبة
        function checkAuthStatus() {
            const authButtons = document.getElementById('auth-buttons');
            
            // التحقق مما إذا كان المستخدم قد سجل الدخول (من خلال وجود بيانات الجلسة)
            fetch('check_auth.php')
            .then(response => response.json())
            .then(data => {
                if (data.isLoggedIn) {
                    // إذا كان المستخدم مسجل الدخول
                    authButtons.innerHTML = `
                        <span class="welcome-msg">مرحبًا، ${data.userName}</span>
                        <a href="profile.html" class="profile-btn">الملف الشخصي</a>
                        <a href="logout.php" class="logout-btn">تسجيل خروج</a>
                    `;
                } else {
                    // إذا لم يكن المستخدم مسجل الدخول
                    authButtons.innerHTML = `
                        <a href="login.html" class="login-btn">تسجيل دخول</a> 
                        <a href="register.html" class="register-btn">إنشاء حساب</a>
                    `;
                }
            })
            .catch(error => {
                console.error('Error checking auth status:', error);
                // في حالة حدوث خطأ، عرض أزرار تسجيل الدخول الافتراضية
                authButtons.innerHTML = `
                    <a href="login.php" class="login-btn">تسجيل دخول</a> 
                    <a href="register.php" class="register-btn">إنشاء حساب</a>
                `;
            });
        }
        
        // دالة لجلب المستشارين من الخادم
        function fetchConsultants() {
            const searchTerm = document.getElementById('search').value;
            const specialty = document.getElementById('specialty').value;
            const experience = document.getElementById('experience').value;
            
            // إظهار مؤشر التحميل
            document.getElementById('loading').style.display = 'block';
            document.getElementById('consultants-container').innerHTML = '';
            
            // بناء رابط الطلب مع معلمات التصفية
            let url = 'consultants1.php?';
            if (searchTerm) url += `search=${encodeURIComponent(searchTerm)}&`;
            if (specialty) url += `specialty=${encodeURIComponent(specialty)}&`;
            if (experience) url += `experience=${encodeURIComponent(experience)}&`;
            
            // إضافة معلمة للحصول على كافة المعلومات
            url += `include_all_details=true`;
            
            // إرسال طلب للحصول على البيانات
            fetch(url)
            .then(response => response.json())
            .then(data => {
                // إخفاء مؤشر التحميل
                document.getElementById('loading').style.display = 'none';
                
                if (data.status === 'success') {
                    // تخزين البيانات للاستخدام في الترقيم وعرض التفاصيل
                    filteredConsultants = data.consultants;
                    allConsultants = data.consultants; // تخزين البيانات الكاملة
                    currentPage = 1;
                    displayConsultants(filteredConsultants, currentPage);
                } else {
                    // عرض رسالة الخطأ
                    document.getElementById('consultants-container').innerHTML = `
                        <div class="error-message">
                            <i class="fas fa-exclamation-circle"></i>
                            حدث خطأ: ${data.message || 'لا يمكن جلب بيانات المستشارين'}
                        </div>
                    `;
                }
            })
            .catch(error => {
                // إخفاء مؤشر التحميل وعرض رسالة الخطأ
                document.getElementById('loading').style.display = 'none';
                document.getElementById('consultants-container').innerHTML = `
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        حدث خطأ في الاتصال بالخادم. يرجى المحاولة مرة أخرى.
                    </div>
                `;
                console.error('Error fetching consultants:', error);
            });
        }
        
        // دالة لعرض المستشارين
        function displayConsultants(consultants, page = 1) {
            const container = document.getElementById('consultants-container');
            container.innerHTML = '';
            
            // حساب الترقيم
            const start = (page - 1) * itemsPerPage;
            const end = start + itemsPerPage;
            const paginatedConsultants = consultants.slice(start, end);
            
            if (paginatedConsultants.length === 0) {
                container.innerHTML = '<div class="no-results">لم يتم العثور على مستشارين مطابقين لمعايير البحث.</div>';
                // إخفاء أزرار التنقل
                document.getElementById('pagination').innerHTML = '';
                return;
            }
            
            paginatedConsultants.forEach(consultant => {
                const card = document.createElement('div');
                card.className = 'consultant-card';
                
                card.innerHTML = `
                    <div class="consultant-image">
                        <img src="${consultant.image}" alt="${consultant.name}">
                    </div>
                    <div class="consultant-info">
                        <h3>${consultant.name}</h3>
                        <div class="specialty">${consultant.specialty}</div>
                        <div class="contact-details">
                            <p><i class="fas fa-envelope"></i> ${consultant.email}</p>
                            <p><i class="fas fa-phone"></i> ${consultant.phone}</p>
                        </div>
                        <div class="stats">
                            <span>خبرة: ${consultant.experience}</span>
                            <span>تقييم: ${consultant.rating}/5</span>
                        </div>
                        <button class="contact-btn" onclick="showConsultantDetails(${consultant.id})">مزيد من المعلومات</button>
                    </div>
                `;
                
                container.appendChild(card);
            });
            
            // تحديث أزرار التنقل
            updatePagination(consultants.length);
        }
        
        // دالة لتحديث أزرار التنقل
        function updatePagination(totalItems) {
            const paginationContainer = document.getElementById('pagination');
            paginationContainer.innerHTML = '';
            
            const totalPages = Math.ceil(totalItems / itemsPerPage);
            
            if (totalPages <= 1) {
                return;
            }
            
            // زر الصفحة السابقة
            const prevButton = document.createElement('button');
            prevButton.innerHTML = '&raquo;'; // استخدام الرمز المناسب للغة العربية (التوجيه من اليمين إلى اليسار)
            prevButton.disabled = currentPage === 1;
            prevButton.addEventListener('click', () => {
                if (currentPage > 1) {
                    currentPage--;
                    displayConsultants(filteredConsultants, currentPage);
                }
            });
            paginationContainer.appendChild(prevButton);
            
            // أزرار الصفحات
            for (let i = 1; i <= totalPages; i++) {
                const pageButton = document.createElement('button');
                pageButton.textContent = i;
                pageButton.className = i === currentPage ? 'active' : '';
                pageButton.addEventListener('click', () => {
                    currentPage = i;
                    displayConsultants(filteredConsultants, currentPage);
                });
                paginationContainer.appendChild(pageButton);
            }
            
            // زر الصفحة التالية
            const nextButton = document.createElement('button');
            nextButton.innerHTML = '&laquo;'; // استخدام الرمز المناسب للغة العربية (التوجيه من اليمين إلى اليسار)
            nextButton.disabled = currentPage === totalPages;
            nextButton.addEventListener('click', () => {
                if (currentPage < totalPages) {
                    currentPage++;
                    displayConsultants(filteredConsultants, currentPage);
                }
            });
            paginationContainer.appendChild(nextButton);
        }
        
// دالة لعرض تفاصيل المستشار
function showConsultantDetails(consultantId) {
    // البحث عن المستشار في البيانات المخزنة
    const consultant = allConsultants.find(c => c.id === consultantId);
    
    if (!consultant) {
        alert('لم يتم العثور على معلومات المستشار');
        return;
    }
    
    // سجل التصحيح - عرض بيانات المستشار في وحدة التحكم
    console.log('بيانات المستشار:', consultant);
    
    // تحديد النبذة المهنية استنادًا إلى البيانات المتاحة
    let professionalBio = 'لا توجد معلومات متاحة';
    
    // محاولة استخدام الحقول المحتملة للنبذة المهنية
    if (consultant.experience_details && typeof consultant.experience_details === 'string') {
        professionalBio = consultant.experience_details;
    } else if (consultant.experience && typeof consultant.experience === 'string') {
        professionalBio = consultant.experience;
    } else if (consultant.bio && typeof consultant.bio === 'string') {
        professionalBio = consultant.bio;
    }
    
    const detailsContainer = document.getElementById('consultantDetails');
    
    // تحديث محتوى النافذة المنبثقة
    detailsContainer.innerHTML = `
        <h2>معلومات المستشار</h2>
        <div class="profile-header">
            <img src="${consultant.image}" alt="${consultant.name}" class="profile-image">
            <div class="profile-info">
                <h3>${consultant.name}</h3>
                <div class="specialty">${consultant.specialty}</div>
                <div class="rating">
                    ${'★'.repeat(Math.round(consultant.rating))}${'☆'.repeat(5 - Math.round(consultant.rating))}
                    <span>(${consultant.rating})</span>
                </div>
            </div>
        </div>
        
        <div class="detail-section">
            <h4>نبذة مهنية</h4>
            <p>${professionalBio}</p>
        </div>
        
        <div class="detail-section">
            <h4>الخبرات</h4>
            <p>${consultant.experience || 'لا توجد معلومات متاحة'}</p>
        </div>
        
        <div class="detail-section">
            <h4>مجالات التخصص</h4>
            <p>${consultant.specialization || consultant.specialty || 'لا توجد معلومات متاحة'}</p>
        </div>
        
        <div class="contact-section">
            <div class="contact-info">
                <p><i class="fas fa-envelope"></i> ${consultant.email}</p>
                <p><i class="fas fa-phone"></i> ${consultant.phone}</p>
                ${consultant.website ? `<p><i class="fas fa-globe"></i> ${consultant.website}</p>` : ''}
                ${consultant.location ? `<p><i class="fas fa-map-marker-alt"></i> ${consultant.location}</p>` : ''}
            </div>
        </div>
        
        <a href="contact_consultant.php?id=${consultant.id}" class="contact-button">تواصل مع المستشار</a>
    `;
    
    // عرض النافذة المنبثقة
    document.getElementById('consultantModal').style.display = 'block';
}
        
        // إغلاق النافذة المنبثقة عند النقر على زر الإغلاق
        document.querySelector('.close-btn').addEventListener('click', function() {
            document.getElementById('consultantModal').style.display = 'none';
        });
        
        // إغلاق النافذة المنبثقة عند النقر خارجها
        window.addEventListener('click', function(event) {
            if (event.target === document.getElementById('consultantModal')) {
                document.getElementById('consultantModal').style.display = 'none';
            }
        });
        
        // عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            // التحقق من حالة تسجيل الدخول
            checkAuthStatus();
            
            // جلب المستشارين
            fetchConsultants();
            
            // إضافة معالج حدث للنموذج
            document.getElementById('filter-form').addEventListener('submit', function(e) {
                e.preventDefault();
                fetchConsultants();
            });
        });
    </script>
</body>
</html>