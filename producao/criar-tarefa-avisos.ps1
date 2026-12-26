# Cria (ou recria) a tarefa "\Claude\Bom Bocado - Avisos", que envia os avisos do app a cada 10 minutos.
# Arquivo em ASCII puro (ver LICOES.md). Uso: powershell -File producao\criar-tarefa-avisos.ps1 -Para EMAIL [-Desligada]
# O script vai para C:\Receitas-producao\tarefas, fora das pastas que os conteineres alcancam: quem invadisse o
# app nao consegue trocar o que o Windows executa. Mudou o enviar-avisos.sh: rode isto de novo, da pasta do projeto.
# Interactive: o Outlook so responde com o Sergio logado na tela do notebook.
param([Parameter(Mandatory)][ValidatePattern('^[^@\s"]+@[^@\s"]+$')][string]$Para, [switch]$Desligada)
$ErrorActionPreference = 'Stop'
if ($PSScriptRoot -like 'C:\Receitas-producao\*') { throw 'Rode da pasta do projeto, nao da copia de producao.' }
$tarefas = 'C:\Receitas-producao\tarefas'
New-Item -ItemType Directory -Force $tarefas | Out-Null
Copy-Item (Join-Path $PSScriptRoot 'enviar-avisos.sh') $tarefas -Force
$acao = New-ScheduledTaskAction -Execute 'conhost.exe' -Argument "--headless `"C:\Program Files\Git\bin\bash.exe`" -l /c/Receitas-producao/tarefas/enviar-avisos.sh $Para"
$gatilho = New-ScheduledTaskTrigger -Once -At (Get-Date).Date -RepetitionInterval (New-TimeSpan -Minutes 10)
$quem = New-ScheduledTaskPrincipal -UserId ([Security.Principal.WindowsIdentity]::GetCurrent().Name) -LogonType Interactive -RunLevel Limited
$ajustes = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Hours 1)
if ($Desligada) { $ajustes.Enabled = $false }
Register-ScheduledTask -TaskPath '\Claude\' -TaskName 'Bom Bocado - Avisos' -Action $acao -Trigger $gatilho -Principal $quem -Settings $ajustes -Force |
  Select-Object TaskPath, TaskName, State
