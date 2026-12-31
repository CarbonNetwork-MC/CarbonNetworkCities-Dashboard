<#
.SYNOPSIS
Writes the item materials of a Paper version to resources/data/materials.json, and which of them are blocks to blocks.json.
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

# These blocks exist as an item too, so water, air and fire are not in the list.
$blockTypes = Get-Constants 'org.bukkit.block.BlockType'
$blocks = $items | Where-Object { $blockTypes -ccontains $_ }
if ($blocks.Count -lt 500) { throw "Found only $($blocks.Count) blocks" }

foreach ($list in @{ materials = $items; blocks = $blocks }.GetEnumerator()) {
    $json = "[`n" + (($list.Value | ForEach-Object { "    `"$_`"" }) -join ",`n") + "`n]`n"
    [IO.File]::WriteAllText((Join-Path $PSScriptRoot "../resources/data/$($list.Key).json"), $json)
}
Write-Output "$($items.Count) materials, $($blocks.Count) blocks"
