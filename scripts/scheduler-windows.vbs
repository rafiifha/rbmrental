' Menjalankan scheduler Laravel (pengingat email, dll) tanpa memunculkan jendela.
' Dipanggil Windows Task Scheduler setiap menit, lihat scripts\pasang-scheduler.ps1.
Set fso = CreateObject("Scripting.FileSystemObject")
proyek = fso.GetParentFolderName(fso.GetParentFolderName(WScript.ScriptFullName))
php = "php"
If WScript.Arguments.Count > 0 Then php = WScript.Arguments(0)

Set sh = CreateObject("WScript.Shell")
sh.CurrentDirectory = proyek
sh.Run """" & php & """ artisan schedule:run", 0, True
