# Jalankan dengan -Perbarui untuk mengganti task milik instalasi ini.
param([string]$Php = 'C:\xampp\php\php.exe', [switch]$Perbarui)
$ErrorActionPreference = 'Stop'
$nama = 'Backup Absensi Dokter'
$skrip = Join-Path $PSScriptRoot 'backup.php'
foreach ($item in @($Php, $skrip)) {
    if (-not (Test-Path -LiteralPath $item -PathType Leaf)) { throw "File tidak ditemukan: $item" }
}
$Php = (Resolve-Path -LiteralPath $Php).ProviderPath
$lama = Get-ScheduledTask -TaskName $nama -TaskPath '\' -ErrorAction SilentlyContinue
if ($lama -and (-not $Perbarui -or -not $lama.Actions.Arguments.Contains($skrip))) {
    throw "Task sudah ada. Periksa pemiliknya dan gunakan -Perbarui hanya untuk instalasi yang sama."
}
$aksi = New-ScheduledTaskAction -Execute $Php -Argument ('"' + $skrip + '"') -WorkingDirectory $PSScriptRoot
$pemicu = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Hours 1)
$aturan = New-ScheduledTaskSettingsSet -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 30)
Register-ScheduledTask -TaskName $nama -Action $aksi -Trigger $pemicu -Settings $aturan -Description 'Backup database absensi dokter tiap jam' -Force:$Perbarui | Out-Null
$hasil = Get-ScheduledTask -TaskName $nama -TaskPath '\'
if ($hasil.Actions.Execute -ne $Php -or $hasil.Actions.Arguments -ne $aksi.Arguments) { throw 'Verifikasi task gagal.' }
'Backup terpasang setiap jam selama pengguna Windows ini login.'
