// Halaman cetak General Consent: tombol Cetak membuka dialog print browser.
document.addEventListener('DOMContentLoaded', function () {
    const button = document.getElementById('ButtonPrint');
    if (button) {
        button.addEventListener('click', function () {
            window.print();
        });
    }
});
