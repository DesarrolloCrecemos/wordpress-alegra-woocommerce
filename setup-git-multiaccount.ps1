#!/usr/bin/env powershell
<#
.SYNOPSIS
Script para configurar Git con múltiples cuentas (personal y laboral)

.DESCRIPTION
Automatiza la configuración de Git con SSH keys para usar múltiples cuentas
de GitHub/GitLab en el mismo equipo.

.EXAMPLE
.\setup-git-multiaccount.ps1

.NOTES
Requiere PowerShell 5.0+
Requiere Git instalado
Requiere acceso administrativo para crear SSH keys
#>

Write-Host "`n================================" -ForegroundColor Cyan
Write-Host "Configurador de Git Multi-Cuenta" -ForegroundColor Cyan
Write-Host "================================`n" -ForegroundColor Cyan

# ============================================================
# MENU PRINCIPAL
# ============================================================

function Show-Menu {
    Write-Host "`nSelecciona una opción:" -ForegroundColor Green
    Write-Host "1. Generar nueva SSH key para cuenta laboral"
    Write-Host "2. Configurar Git para proyecto actual (cuenta laboral)"
    Write-Host "3. Configurar Git para proyecto actual (cuenta personal)"
    Write-Host "4. Ver configuración actual"
    Write-Host "5. Probar conexión SSH"
    Write-Host "6. Configurar remote origin con SSH"
    Write-Host "7. Salir"
    Write-Host ""
}

function Generate-SSHKey {
    Write-Host "`n--- Generar Nueva SSH Key ---`n" -ForegroundColor Yellow
    
    $email = Read-Host "Email de la cuenta laboral"
    $keyName = Read-Host "Nombre para la clave (ej: id_ed25519_laboral)"
    
    $sshPath = "$env:USERPROFILE\.ssh"
    if (-not (Test-Path $sshPath)) {
        New-Item -ItemType Directory -Path $sshPath -Force | Out-Null
        Write-Host "✓ Carpeta .ssh creada" -ForegroundColor Green
    }
    
    $keyPath = "$sshPath\$keyName"
    
    if (Test-Path $keyPath) {
        Write-Host "⚠ La clave ya existe. Por favor, usa otro nombre." -ForegroundColor Yellow
        return
    }
    
    Write-Host "Generando SSH key... (presiona Enter sin escribir passphrase para mayor facilidad)" -ForegroundColor Cyan
    
    ssh-keygen -t ed25519 -C $email -f $keyPath -N ""
    
    if ($LASTEXITCODE -eq 0) {
        Write-Host "`n✓ SSH key generada exitosamente" -ForegroundColor Green
        Write-Host "Clave privada: $keyPath"
        Write-Host "Clave pública: $keyPath.pub"
        
        Write-Host "`n📋 Clave pública (cópiala a GitHub):" -ForegroundColor Cyan
        Write-Host "================================" -ForegroundColor Cyan
        Get-Content "$keyPath.pub"
        Write-Host "================================" -ForegroundColor Cyan
        
        Write-Host "`n1. Ve a GitHub Settings > SSH and GPG keys" -ForegroundColor Cyan
        Write-Host "2. Haz clic en 'New SSH key'"
        Write-Host "3. Pega el contenido anterior"
        Write-Host "4. Guarda"
    } else {
        Write-Host "✗ Error al generar SSH key" -ForegroundColor Red
    }
}

function Configure-SSHConfig {
    Write-Host "`n--- Configurar SSH Config ---`n" -ForegroundColor Yellow
    
    $sshPath = "$env:USERPROFILE\.ssh"
    $configPath = "$sshPath\config"
    
    if (-not (Test-Path $sshPath)) {
        New-Item -ItemType Directory -Path $sshPath -Force | Out-Null
    }
    
    # Crear config si no existe
    if (-not (Test-Path $configPath)) {
        Write-Host "Creando archivo SSH config..." -ForegroundColor Cyan
        
        $sshConfig = @"
# Cuenta Personal
Host github.com-personal
    HostName github.com
    User git
    IdentityFile ~/.ssh/id_ed25519

# Cuenta Laboral
Host github.com-laboral
    HostName github.com
    User git
    IdentityFile ~/.ssh/id_ed25519_laboral
"@
        
        Set-Content -Path $configPath -Value $sshConfig
        Write-Host "✓ SSH config creado en $configPath" -ForegroundColor Green
    } else {
        Write-Host "ℹ SSH config ya existe en $configPath" -ForegroundColor Cyan
    }
    
    Write-Host "`nEdita el archivo según tus claves SSH."
    Write-Host "Ruta: $configPath" -ForegroundColor Green
}

function Configure-LocalGit {
    param(
        [string]$Account
    )
    
    Write-Host "`n--- Configurar Git para proyecto actual ($Account) ---`n" -ForegroundColor Yellow
    
    if ($Account -eq "laboral") {
        $name = Read-Host "Nombre completo (ej: Juan Pérez)"
        $email = Read-Host "Email laboral (ej: juan@empresa.com)"
        $sshKey = Read-Host "Path de SSH key (ej: ~/.ssh/id_ed25519_laboral)"
    } else {
        $name = Read-Host "Nombre completo (ej: Tu Nombre)"
        $email = Read-Host "Email personal (ej: tu-email@gmail.com)"
        $sshKey = Read-Host "Path de SSH key (ej: ~/.ssh/id_ed25519)"
    }
    
    # Verificar que se está en un repositorio git
    git rev-parse --git-dir 2>$null | Out-Null
    
    if ($LASTEXITCODE -ne 0) {
        Write-Host "✗ No estás en un repositorio Git" -ForegroundColor Red
        Write-Host "Ejecuta 'git init' primero" -ForegroundColor Yellow
        return
    }
    
    # Configurar Git local
    git config --local user.name $name
    git config --local user.email $email
    git config --local core.sshCommand "ssh -i $sshKey"
    
    Write-Host "`n✓ Configuración local completada:" -ForegroundColor Green
    Write-Host "  Nombre: $name"
    Write-Host "  Email: $email"
    Write-Host "  SSH Key: $sshKey"
}

function Show-Configuration {
    Write-Host "`n--- Configuración Actual ---`n" -ForegroundColor Yellow
    
    git rev-parse --git-dir 2>$null | Out-Null
    
    if ($LASTEXITCODE -eq 0) {
        Write-Host "Configuración Local (este proyecto):" -ForegroundColor Cyan
        git config --local --list | Where-Object { $_ -match "user\.|core\.ssh" }
        
        Write-Host "`nConfiguración Global (todos los proyectos):" -ForegroundColor Cyan
        git config --global --list | Where-Object { $_ -match "user\.|core\.ssh" }
    } else {
        Write-Host "No estás en un repositorio Git" -ForegroundColor Yellow
    }
}

function Test-SSHConnection {
    Write-Host "`n--- Probar Conexión SSH ---`n" -ForegroundColor Yellow
    
    Write-Host "Probando conexión a GitHub (personal)..." -ForegroundColor Cyan
    ssh -T git@github.com-personal 2>&1
    
    Write-Host "`nProbando conexión a GitHub (laboral)..." -ForegroundColor Cyan
    ssh -T git@github.com-laboral 2>&1
}

function Setup-Remote {
    Write-Host "`n--- Configurar Remote Origin ---`n" -ForegroundColor Yellow
    
    git rev-parse --git-dir 2>$null | Out-Null
    
    if ($LASTEXITCODE -ne 0) {
        Write-Host "✗ No estás en un repositorio Git" -ForegroundColor Red
        return
    }
    
    $url = Read-Host "URL del repositorio (ej: git@github.com-laboral:usuario/repo.git)"
    
    # Verificar si remote ya existe
    if (git remote | Where-Object { $_ -eq "origin" }) {
        Write-Host "⚠ Remote 'origin' ya existe" -ForegroundColor Yellow
        $replace = Read-Host "¿Reemplazar? (s/n)"
        
        if ($replace -eq "s") {
            git remote remove origin
        } else {
            return
        }
    }
    
    git remote add origin $url
    
    Write-Host "`n✓ Remote origin configurado:" -ForegroundColor Green
    git remote -v
}

# ============================================================
# LOOP PRINCIPAL
# ============================================================

do {
    Show-Menu
    $choice = Read-Host "Opción"
    
    switch ($choice) {
        "1" { Generate-SSHKey }
        "2" { Configure-LocalGit -Account "laboral" }
        "3" { Configure-LocalGit -Account "personal" }
        "4" { Show-Configuration }
        "5" { Test-SSHConnection }
        "6" { Setup-Remote }
        "7" { 
            Write-Host "`n¡Hasta luego!" -ForegroundColor Green
            exit
        }
        default { 
            Write-Host "`n✗ Opción no válida" -ForegroundColor Red
        }
    }
} while ($true)
