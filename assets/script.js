// پرسیدن تأیید قبل از ارسال فرم‌هایی که کلاس confirm دارند (مثل حذف درس)
document.querySelectorAll('form.confirm').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// جستجو در جدول انتخاب واحد
var search = document.getElementById('search');
if (search) {
    search.addEventListener('input', function () {
        var word = search.value.trim();
        document.querySelectorAll('#sections tr').forEach(function (row, index) {
            if (index === 0) return; // ردیف عنوان
            row.style.display = row.textContent.indexOf(word) === -1 ? 'none' : '';
        });
    });
}
