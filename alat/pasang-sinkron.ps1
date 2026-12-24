param([string]$Php='C:\xampp\php\php.exe')
$ErrorActionPreference='Stop'
$nama='Sinkron SIMRS Absensi Dokter'
$skrip=Join-Path $PSScriptRoot 'sinkron.php'
if (!(Test-Path -LiteralPath $Php -PathType Leaf)) { throw 'PHP CLI tidak ditemukan.' }
if (Get-ScheduledTask -TaskName $nama -ErrorAction SilentlyContinue) { throw 'Task sudah terdaftar.' }
& $Php $skrip --cek-aktif
if ($LASTEXITCODE) { throw 'Pratinjau gagal.' }
$aksi=New-ScheduledTaskAction -Execute $Php -Argument ('"'+$skrip+'" --terapkan') -WorkingDirectory $PSScriptRoot
$trigger=New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 5)
$aturan=New-ScheduledTaskSettingsSet -StartWhenAvailable -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 4)
Register-ScheduledTask -TaskName $nama -Action $aksi -Trigger $trigger -Settings $aturan | Out-Null
Get-ScheduledTask -TaskName $nama
