<?php

define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', 'lames');
define('DB_NAME', 'sharktank');

$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);


/*if($conn === false){
    die("خطأ: لم يتم الاتصال بقاعدة البيانات. " . mysqli_connect_error());
}else {
    echo "تم الاتصال بقاعدة البيانات بنجاح.";
}*/

mysqli_set_charset($conn, "utf8");
?>