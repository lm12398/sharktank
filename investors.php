<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مستثمرونا</title>
    <link rel="stylesheet" href="main.css">
    <link rel="stylesheet" href="investors.css">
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

        
    </div>
</header>
    
    <section class="hero">
        <div class="container">
            <h1>مستثمرون جاهزون لتمويل أفكارك</h1>
            <p>تواصل مع المستثمرين المهتمين بمجال عملك وابدأ رحلة نجاح مشروعك. يمتلك مستثمرونا الخبرة والموارد اللازمة لدعم مشاريع واعدة في مختلف المجالات.</p>
        </div>
    </section>
    
    <div class="container">
        <div class="search-filter">
            <form id="filter-form">
                <input type="text" id="search" placeholder="البحث حسب الاسم أو مجال الاستثمار">
                <select id="specialty">
                    <option value="">جميع مجالات الاستثمار</option>
                    <option value="العقارات">العقارات</option>
                    <option value="التكنولوجيا">التكنولوجيا</option>
                    <option value="الصحة">الصحة</option>
                    <option value="التعليم">التعليم</option>
                    <option value="البيئة">البيئة</option>
                    <option value="التجارة الإلكترونية">التجارة الإلكترونية</option>
                    <option value="المطاعم">المطاعم</option>
                    <option value="الترفيه">الترفيه</option>
                </select>
                <select id="experience">
                    <option value="">جميع مستويات الاستثمار</option>
                    <option value="1-3">1-3 سنوات خبرة</option>
                    <option value="4-7">4-7 سنوات خبرة</option>
                    <option value="10+">10+ سنوات خبرة</option>
                </select>
                <button type="submit">بحث</button>
            </form>
        </div>
        
        <div id="loading" class="loading-spinner">
            <i class="fas fa-spinner fa-spin"></i> جاري تحميل البيانات...
        </div>
        
        <div id="investors-container" class="investors-grid">
            <!-- سيتم تحميل المستثمرين هنا -->
        </div>
        
        <div class="pagination" id="pagination">
            <!-- سيتم إنشاء أزرار التنقل هنا -->
        </div>
    </div>
    
    <!-- النافذة المنبثقة لعرض تفاصيل المستثمر -->
    <div id="investorModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <div id="investorDetails" class="investor-details">
                <!-- سيتم تحميل تفاصيل المستثمر هنا -->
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
        let filteredInvestors = [];
        let allInvestors = []; // لتخزين جميع بيانات المستثمرين
        
        // دالة للتحقق من حالة تسجيل الدخول وعرض الأزرار المناسبة
        function checkAuthStatus() {
            const authButtons = document.querySelector('.auth-buttons');
            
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
                    <a href="login.html" class="login-btn">تسجيل دخول</a> 
                    <a href="register.html" class="register-btn">إنشاء حساب</a>
                `;
            });
        }
        
        // دالة لجلب المستثمرين من الخادم
        function fetchInvestors() {
            const searchTerm = document.getElementById('search').value;
            const specialty = document.getElementById('specialty').value;
            const experience = document.getElementById('experience').value;
            
            // إظهار مؤشر التحميل
            document.getElementById('loading').style.display = 'block';
            document.getElementById('investors-container').innerHTML = '';
            
            // بناء رابط الطلب مع معلمات التصفية
            let url = 'investors1.php?';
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
                    filteredInvestors = data.investors;
                    allInvestors = data.investors; // تخزين البيانات الكاملة
                    currentPage = 1;
                    displayInvestors(filteredInvestors, currentPage);
                } else {
                    // عرض رسالة الخطأ
                    document.getElementById('investors-container').innerHTML = `
                        <div class="error-message">
                            <i class="fas fa-exclamation-circle"></i>
                            حدث خطأ: ${data.message || 'لا يمكن جلب بيانات المستثمرين'}
                        </div>
                    `;
                }
            })
            .catch(error => {
                // إخفاء مؤشر التحميل وعرض رسالة الخطأ
                document.getElementById('loading').style.display = 'none';
                document.getElementById('investors-container').innerHTML = `
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        حدث خطأ في الاتصال بالخادم. يرجى المحاولة مرة أخرى.
                    </div>
                `;
                console.error('Error fetching investors:', error);
            });
        }
        
        // دالة لعرض المستثمرين
        function displayInvestors(investors, page = 1) {
            const container = document.getElementById('investors-container');
            container.innerHTML = '';
            
            // حساب الترقيم
            const start = (page - 1) * itemsPerPage;
            const end = start + itemsPerPage;
            const paginatedInvestors = investors.slice(start, end);
            
            if (paginatedInvestors.length === 0) {
                container.innerHTML = '<div class="no-results">لم يتم العثور على مستثمرين مطابقين لمعايير البحث.</div>';
                // إخفاء أزرار التنقل
                document.getElementById('pagination').innerHTML = '';
                return;
            }
            
            paginatedInvestors.forEach(investor => {
                const card = document.createElement('div');
                card.className = 'investor-card';
                
                card.innerHTML = `
                    <div class="consultant-image">
                        <img src="${investor.image}" alt="${investor.name}">
                    </div>
                    <div class="consultant-info">
                        <h3>${investor.name}</h3>
                        <div class="specialty">${investor.interests}</div>
                        <div class="contact-details">
                            <p><i class="fas fa-envelope"></i> ${investor.email}</p>
                            <p><i class="fas fa-phone"></i> ${investor.phone || 'غير متوفر'}</p>
                        </div>
                        <div class="stats">
                            <span>ميزانية الاستثمار: ${investor.budget}</span>
                            <span>المشاريع الممولة: ${investor.funded_projects}</span>
                        </div>
                        <button class="contact-btn" onclick="showInvestorDetails(${investor.id})">مزيد من المعلومات</button>
                    </div>
                `;
                
                container.appendChild(card);
            });
            
            // تحديث أزرار التنقل
            updatePagination(investors.length);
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
                    displayInvestors(filteredInvestors, currentPage);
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
                    displayInvestors(filteredInvestors, currentPage);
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
                    displayInvestors(filteredInvestors, currentPage);
                }
            });
            paginationContainer.appendChild(nextButton);
        }
        
        // دالة لعرض تفاصيل المستثمر
        function showInvestorDetails(investorId) {
            // البحث عن المستثمر في البيانات المخزنة
            const investor = allInvestors.find(i => i.id === investorId);
            
            if (!investor) {
                alert('لم يتم العثور على معلومات المستثمر');
                return;
            }
            
            // سجل التصحيح - عرض بيانات المستثمر في وحدة التحكم
            console.log('بيانات المستثمر:', investor);
            
            // تحديد النبذة المهنية استنادًا إلى البيانات المتاحة
            let investorBio = 'لا توجد معلومات متاحة';
            
            // محاولة استخدام الحقول المحتملة للنبذة المهنية
            if (investor.bio && typeof investor.bio === 'string') {
                investorBio = investor.bio;
            } else if (investor.description && typeof investor.description === 'string') {
                investorBio = investor.description;
            }
            
            const detailsContainer = document.getElementById('investorDetails');
            
            // تحديث محتوى النافذة المنبثقة
            detailsContainer.innerHTML = `
                <h2>معلومات المستثمر</h2>
                <div class="profile-header">
                    <img src="${investor.image}" alt="${investor.name}" class="profile-image">
                    <div class="profile-info">
                        <h3>${investor.name}</h3>
                        <div class="specialty">${investor.interests}</div>
                    </div>
                </div>
                
                <div class="detail-section">
                    <h4>نبذة عن المستثمر</h4>
                    <p>${investorBio}</p>
                </div>
                
                <div class="detail-section">
                    <h4>خبرات استثمارية</h4>
                    <p>ميزانية الاستثمار: ${investor.budget}</p>
                    <p>عدد المشاريع الممولة: ${investor.funded_projects || 'لا توجد معلومات'}</p>
                    <p>معدل نجاح المشاريع: ${investor.success_rate || 'لا توجد معلومات'}</p>
                </div>
                
                <div class="detail-section">
                    <h4>متطلبات الاستثمار</h4>
                    <p>${investor.requirements || 'لا توجد متطلبات محددة'}</p>
                </div>
                
                <div class="contact-section">
                    <div class="contact-info">
                        <p><i class="fas fa-envelope"></i> ${investor.email}</p>
                        ${investor.phone ? `<p><i class="fas fa-phone"></i> ${investor.phone}</p>` : ''}
                        ${investor.website ? `<p><i class="fas fa-globe"></i> ${investor.website}</p>` : ''}
                        ${investor.location ? `<p><i class="fas fa-map-marker-alt"></i> ${investor.location}</p>` : ''}
                    </div>
                </div>
                
                <a href="contact_investor.php?id=${investor.id}" class="contact-button">تواصل مع المستثمر</a>
            `;
            
            // عرض النافذة المنبثقة
            document.getElementById('investorModal').style.display = 'block';
        }
        
        // إغلاق النافذة المنبثقة عند النقر على زر الإغلاق
        document.querySelector('.close-btn').addEventListener('click', function() {
            document.getElementById('investorModal').style.display = 'none';
        });
        
        // إغلاق النافذة المنبثقة عند النقر خارجها
        window.addEventListener('click', function(event) {
            if (event.target === document.getElementById('investorModal')) {
                document.getElementById('investorModal').style.display = 'none';
            }
        });
        
        // عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            // التحقق من حالة تسجيل الدخول
            checkAuthStatus();
            
            // جلب المستثمرين
            fetchInvestors();
            
            // إضافة معالج حدث للنموذج
            document.getElementById('filter-form').addEventListener('submit', function(e) {
                e.preventDefault();
                fetchInvestors();
            });
        });
    </script>
</body>
</html>
