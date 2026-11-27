# RESKYO Cloudflare Tunnel - Auto-restart wrapper
$logFile = "C:\Users\admin\Downloads\cloudflared_output.log"

# Kill any existing instances
Stop-Process -Name cloudflared -Force -ErrorAction SilentlyContinue
Start-Sleep -Seconds 2

Write-Output "[$(Get-Date)] Starting cloudflare tunnel..." | Out-File $logFile

while ($true) {
    Write-Output "[$(Get-Date)] Launching cloudflared..." | Out-File $logFile -Append
    $proc = Start-Process -FilePath "C:\Users\admin\Downloads\cloudflared.exe" `
        -ArgumentList "tunnel","--url","http://localhost:8000" `
        -NoNewWindow -PassThru

    Start-Sleep -Seconds 8
    Write-Output "[$(Get-Date)] cloudflared running (PID: $($proc.Id))" | Out-File $logFile -Append

    $proc.WaitForExit()
    Write-Output "[$(Get-Date)] cloudflared exited with code $($proc.ExitCode). Restarting in 5s..." | Out-File $logFile -Append
    Start-Sleep -Seconds 5
}
