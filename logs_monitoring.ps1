param(
    [int]$Lines = 50,
    [switch]$Follow,
    [switch]$Clear,
    [switch]$All
)

$logFiles = @(
    @{
        Name = "PHP Errors"
        Path = "C:\Users\Lucas\Desktop\CODE\STAGE CDA\architect-portfolio-cms\logs\php_errors.log"
        Color = "Red"
    },
    @{
        Name = "Application"
        Path = "C:\Users\Lucas\Desktop\CODE\STAGE CDA\architect-portfolio-cms\logs\app.log"
        Color = "Green"
    }
)

function Show-LogFile {
    param($LogFile, $Lines, $Follow)

    Write-Host "=== $($LogFile.Name) LOGS ===" -ForegroundColor $LogFile.Color
    Write-Host "Fichier: $($LogFile.Path)" -ForegroundColor Yellow

    if (-not (Test-Path $LogFile.Path)) {
        Write-Host "Fichier de log introuvable!" -ForegroundColor Red
        return
    }

    if ($Follow) {
        Write-Host "Affichage des $Lines dernières lignes puis suivi en temps réel" -ForegroundColor Cyan
        Write-Host "=== Dernières $Lines lignes ===" -ForegroundColor Magenta
        Get-Content $LogFile.Path -Tail $Lines
        Write-Host ""
        Write-Host "=== Suivi en temps réel ===" -ForegroundColor Magenta
        Get-Content $LogFile.Path -Wait -Tail 0
    } else {
        Write-Host "Affichage des $Lines dernières lignes" -ForegroundColor Cyan
        Write-Host ""
        Get-Content $LogFile.Path -Tail $Lines -ErrorAction SilentlyContinue
    }
}

if ($Clear) {
    Write-Host "Vidage de tous les fichiers de log..." -ForegroundColor Red
    foreach ($logFile in $logFiles) {
        if (Test-Path $logFile.Path) {
            Clear-Content $logFile.Path -ErrorAction SilentlyContinue
            Write-Host "Vidé: $($logFile.Name)" -ForegroundColor Yellow
        }
    }
    Write-Host "Tous les fichiers vidés!" -ForegroundColor Green
    return
}

if ($All) {
    # Afficher tous les logs côte à côte
    foreach ($logFile in $logFiles) {
        Show-LogFile -LogFile $logFile -Lines $Lines -Follow:$false
        Write-Host "`n" + ("="*80) + "`n"
    }
} elseif ($Follow) {
    # Mode suivi : surveiller tous les fichiers en temps réel
    Write-Host "Mode suivi de TOUS LES LOGS activé - Appuyez sur Ctrl+C pour arrêter" -ForegroundColor Cyan

    # Afficher d'abord les dernières lignes de chaque fichier
    foreach ($logFile in $logFiles) {
        if (Test-Path $logFile.Path) {
            Write-Host "`n=== $($logFile.Name) - Dernières $Lines lignes ===" -ForegroundColor $logFile.Color
            Get-Content $logFile.Path -Tail $Lines -ErrorAction SilentlyContinue
        }
    }

    Write-Host "`n=== SUIVI EN TEMPS RÉEL (tous les logs mélangés) ===" -ForegroundColor Magenta

    # Créer des jobs pour surveiller chaque fichier
    $jobs = @()
    foreach ($logFile in $logFiles) {
        if (Test-Path $logFile.Path) {
            $job = Start-Job -ScriptBlock {
                param($Path, $Name, $Color)
                Get-Content $Path -Wait -Tail 0 | ForEach-Object {
                    "[$Name] $_"
                }
            } -ArgumentList $logFile.Path, $logFile.Name, $logFile.Color
            $jobs += $job
        }
    }

    # Recevoir les résultats de tous les jobs
    try {
        while ($true) {
            foreach ($job in $jobs) {
                $results = Receive-Job $job -ErrorAction SilentlyContinue
                if ($results) {
                    foreach ($result in $results) {
                        if ($result -match "^\[PHP Errors\]") {
                            Write-Host $result -ForegroundColor Red
                        } elseif ($result -match "^\[Application\]") {
                            Write-Host $result -ForegroundColor Green
                        } else {
                            Write-Host $result -ForegroundColor White
                        }
                    }
                }
            }
            Start-Sleep -Milliseconds 100
        }
    } finally {
        # Nettoyer les jobs
        $jobs | Remove-Job -Force
    }
} else {
    # Affichage normal : par défaut, afficher les logs PHP
    $defaultLog = $logFiles[0]  # PHP Errors par défaut
    Show-LogFile -LogFile $defaultLog -Lines $Lines -Follow:$false
}