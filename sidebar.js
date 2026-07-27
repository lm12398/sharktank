document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const body = document.body;

    if (sidebar && sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            if (sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                body.classList.remove('sidebar-open');
                setTimeout(() => {
                    sidebar.style.visibility = 'hidden';
                }, 300);
            } else {
                sidebar.style.visibility = 'visible';
                sidebar.classList.add('active');
                body.classList.add('sidebar-open');
            }
        });

        // ✅ إغلاق الشريط عند النقر خارجًا
        document.addEventListener('click', function(event) {
            if (!sidebar.contains(event.target) && !sidebarToggle.contains(event.target) && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                body.classList.remove('sidebar-open');
                setTimeout(() => {
                    sidebar.style.visibility = 'hidden';
                }, 300);
            }
        });
    }
});