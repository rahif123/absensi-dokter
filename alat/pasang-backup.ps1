# Daftarkan backup otomatis tiap jam di Task Scheduler Windows (untuk pengguna yang sedang login).
#   powershell -ExecutionPolicy Bypass -File alat\pasang-backup.ps1
# Menghapusnya: Unregister-ScheduledTask -TaskName "Backup Absensi Dokter"
param([string]$Php = 'C:\xampp\php\php.exe')
$ErrorActionPreference = 'Stop'
if (-not (Test-Path $Php)) { throw "PHP tidak ditemukan di $Php. Pakai -Php untuk menunjukkan lokasinya." }
$skrip = Join-Path $PSScriptRoot 'backup.php'

# conhost --headless: berjalan tanpa memunculkan jendela
$aksi    = New-ScheduledTaskAction -Execute "$env:SystemRoot\System32\conhost.exe" -Argument "--headless `"$Php`" `"$skrip`""
$pemicu  = New-ScheduledTaskTrigger -Once -At (Get-Date).Date -RepetitionInterval (New-TimeSpan -Hours 1)
$aturan  = New-ScheduledTaskSettingsSet -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -ExecutionTimeLimit (New-TimeSpan -Minutes 10)
Register-ScheduledTask -TaskName 'Backup Absensi Dokter' -Action $aksi -Trigger $pemicu -Settings $aturan -Description 'Backup database absensi dokter tiap jam' -Force | Out-Null
'Backup otomatis terpasang, berjalan tiap jam selama Anda login di Windows.'
