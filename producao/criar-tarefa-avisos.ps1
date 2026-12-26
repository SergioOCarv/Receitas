# Cria (ou recria) a tarefa "\Claude\Bom Bocado - Avisos", que envia os avisos do app a cada 10 minutos.
# Arquivo em ASCII puro (ver LICOES.md). Uso: powershell -File producao\criar-tarefa-avisos.ps1 -Para EMAIL [-Desligada]
# Interactive: o Outlook so responde com o Sergio logado na tela do notebook.
param([Parameter(Mandatory)][ValidatePattern('^[^@\s"]+@[^@\s"]+$')][string]$Para, [switch]$Desligada)
$ErrorActionPreference = 'Stop'
$acao = New-ScheduledTaskAction -Execute 'conhost.exe' -Argument "--headless `"C:\Program Files\Git\bin\bash.exe`" -l /c/Receitas-producao/codigo/producao/enviar-avisos.sh $Para"
$gatilho = New-ScheduledTaskTrigger -Once -At (Get-Date).Date -RepetitionInterval (New-TimeSpan -Minutes 10)
$quem = New-ScheduledTaskPrincipal -UserId ([Security.Principal.WindowsIdentity]::GetCurrent().Name) -LogonType Interactive -RunLevel Limited
$ajustes = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Hours 1)
if ($Desligada) { $ajustes.Enabled = $false }
Register-ScheduledTask -TaskPath '\Claude\' -TaskName 'Bom Bocado - Avisos' -Action $acao -Trigger $gatilho -Principal $quem -Settings $ajustes -Force |
  Select-Object TaskPath, TaskName, State
