<#
.SYNOPSIS
Writes the item materials of a Paper version to resources/data/materials.json.
.EXAMPLE
./scripts/update-materials.ps1 -PaperApi "$HOME\.m2\repository\io\papermc\paper\paper-api\<version>\paper-api-<version>.jar"
#>
param([Parameter(Mandatory)][string] $PaperApi)

$ErrorActionPreference = 'Stop'
if (-not (Test-Path $PaperApi)) { throw "No such file: $PaperApi" }

# ItemType has only the materials that can be an item. Cities reads the names with Material.
function Get-Constants([string] $class) {
    $lines = & javap -cp $PaperApi $class
    if ($LASTEXITCODE -ne 0) { throw "javap could not read $class" }
    $lines | ForEach-Object { if ($_ -cmatch 'static final .* ([A-Z][A-Z0-9_]+);') { $Matches[1] } }
}

$materials = Get-Constants 'org.bukkit.Material'
$items = Get-Constants 'org.bukkit.inventory.ItemType' | Where-Object { $_ -ne 'AIR' -and $materials -ccontains $_ } | Sort-Object
if ($items.Count -lt 1000) { throw "Found only $($items.Count) materials" }

$json = "[`n" + (($items | ForEach-Object { "    `"$_`"" }) -join ",`n") + "`n]`n"
[IO.File]::WriteAllText((Join-Path $PSScriptRoot '../resources/data/materials.json'), $json)
Write-Output "$($items.Count) materials"
