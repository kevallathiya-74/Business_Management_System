$ErrorActionPreference = 'Stop'

function Invoke-GateStep {
    param(
        [string]$Label,
        [scriptblock]$Command
    )

    Write-Host "`n==> $Label" -ForegroundColor Cyan
    & $Command
    if ($LASTEXITCODE -ne 0) {
        Write-Host "`n[BLOCKED] $Label failed (exit code $LASTEXITCODE)." -ForegroundColor Red
        exit $LASTEXITCODE
    }
}

Invoke-GateStep '1/9 PHP syntax check' {
    $phpFiles = Get-ChildItem -Path app, bootstrap, config, database, routes, tests -Filter *.php -Recurse
    foreach ($file in $phpFiles) {
        $null = php -l $file.FullName
        if ($LASTEXITCODE -ne 0) {
            Write-Host "Syntax error in $($file.FullName)" -ForegroundColor Red
            exit 1
        }
    }
    Write-Host "Checked $($phpFiles.Count) PHP files: 0 syntax errors."
}

Invoke-GateStep '2/9 Composer manifest validation' {
    composer validate --no-check-publish
}

Invoke-GateStep '3/9 Composer security audit' {
    composer audit --locked --no-interaction
}

Invoke-GateStep '4/9 Laravel Pint code style check' {
    & vendor\bin\pint.bat --test
}

Invoke-GateStep '5/9 ESLint (zero warnings allowed)' {
    npx eslint . --max-warnings 0
}

Invoke-GateStep '6/9 Prettier formatting check' {
    npx prettier --check resources/js resources/css eslint.config.js .prettierrc package.json vite.config.js
}

Invoke-GateStep '7/9 NPM security audit (zero vulnerabilities)' {
    npm audit --audit-level=low
}

Invoke-GateStep '8/9 Vite production build' {
    npm run build
}

Invoke-GateStep '9/9 PHPUnit test suite' {
    php artisan test
}

Write-Host "`n[PASS] All 9 quality and security checks passed with zero issues." -ForegroundColor Green
exit 0
