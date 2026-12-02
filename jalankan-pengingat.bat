@echo off
REM Menjalankan penjadwal Laravel: mengecek dan mengirim email pengingat setiap 10 menit.
REM Biarkan jendela ini tetap terbuka selama aplikasi dipakai.
cd /d "%~dp0"
echo Penjadwal pengingat email Rent Wheels berjalan. Tutup jendela ini untuk berhenti.
php artisan schedule:work
