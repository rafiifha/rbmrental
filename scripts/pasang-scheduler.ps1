# Memasang task "RentWheels Scheduler" di Windows Task Scheduler:
# menjalankan `php artisan schedule:run` setiap menit, diam-diam di belakang.
#   Pasang : powershell -ExecutionPolicy Bypass -File scripts\pasang-scheduler.ps1
#   Hapus  : schtasks /Delete /TN "RentWheels Scheduler" /F
param([string]$Php = (Get-Command php -ErrorAction Stop).Source)

$vbs = Join-Path $PSScriptRoot 'scheduler-windows.vbs'
$nama = 'RentWheels Scheduler'

$aksi = New-ScheduledTaskAction -Execute 'wscript.exe' -Argument "`"$vbs`" `"$Php`""
$pemicu = New-ScheduledTaskTrigger -Once -At (Get-Date).Date -RepetitionInterval (New-TimeSpan -Minutes 1)
$atur = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable `
    -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 10)

Register-ScheduledTask -TaskName $nama -Action $aksi -Trigger $pemicu -Settings $atur `
    -Description 'Laravel schedule:run untuk Rent Wheels (pengingat email).' -Force | Out-Null

Write-Host "Task '$nama' terpasang. PHP: $Php"
