@echo off
setlocal

REM Pasta alvo
set "folder=J:\Servidores\MINECRAFT 1.20.1 FORGE"

REM Arquivo de saída
set "outfile=C:\wamp64\www\pmine\folder_size.txt"

REM Calcula tamanho da pasta em GB com 2 casas decimais e ponto decimal
for /f "tokens=*" %%A in (
    'powershell -NoLogo -NoProfile -Command ^
    "[System.Globalization.CultureInfo]::InvariantCulture.NumberFormat.NumberDecimalSeparator='.'; [math]::Round(((Get-ChildItem '%folder%' -Recurse -File -ErrorAction SilentlyContinue | Measure-Object Length -Sum).Sum / 1GB),2).ToString([System.Globalization.CultureInfo]::InvariantCulture)"'
) do set folderGB=%%A

REM Calcula tamanho total do disco J: em GB com 2 casas decimais e ponto decimal
for /f "tokens=*" %%A in (
    'powershell -NoLogo -NoProfile -Command ^
    "[System.Globalization.CultureInfo]::InvariantCulture.NumberFormat.NumberDecimalSeparator='.'; [math]::Round(((Get-PSDrive J).Used/1GB + (Get-PSDrive J).Free/1GB),2).ToString([System.Globalization.CultureInfo]::InvariantCulture)"'
) do set totalGB=%%A

REM Grava no TXT (duas linhas: folderGB e totalGB)
echo %folderGB% > "%outfile%"
echo %totalGB% >> "%outfile%"

endlocal