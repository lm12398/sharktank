<?php
// بدء الجلسة
session_start();

// حذف متغيرات الجلسة
$_SESSION = array();

// إذا كانت تستخدم كوكيز الجلسة، يتم حذفها أيضًا
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
/*<?php
session_start();
session_unset(); // إزالة جميع بيانات الجلسة
session_destroy(); // تدمير الجلسة

// إعادة التوجيه إلى صفحة تسجيل الدخول
header("Location: login.html");
exit;
?>*/
// حذف الجلسة

// إنهاء الجلسة
session_destroy();

// إعادة التوجيه إلى صفحة تسجيل الدخول
header("location: http://localhost/sharkWeb/login.php");
exit;
?>