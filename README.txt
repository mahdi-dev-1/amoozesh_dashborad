راه‌اندازی روی XAMPP
1) Apache و MySQL را در XAMPP روشن کنید.
2) در phpMyAdmin یک پایگاه داده به نام clg_project بسازید، سپس فایل database.sql را در آن ایمپورت کنید.
3) پوشه amoozesh را داخل C:\xampp\htdocs کپی کنید.
4) در مرورگر باز کنید: http://localhost/amoozesh/
   (اگر نام پایگاه داده یا رمز MySQL شما فرق دارد، بالای فایل config.php را تغییر دهید.)

ورود
- دانشجو: نام کاربری = شماره دانشجویی ، رمز = کد ملی
- استاد : نام کاربری = کد پرسنلی ، رمز = کد ملی

ساختار فایل‌ها
index.php          صفحه ورود
config.php         اتصال به پایگاه داده
functions.php      توابع کمکی (از جمله بررسی قوانین انتخاب واحد)
includes/          سربرگ و پایین صفحه
student/           پنل دانشجو (index، register، transcript)
teacher/           پنل استاد (index، students، schedule)
assets/            style.css و script.js
