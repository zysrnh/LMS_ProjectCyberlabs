param([string]$SourcePath, [string]$PdfPath)

$ErrorActionPreference = 'Stop'
$word = New-Object -ComObject Word.Application
try {
    $word.Visible = $false
    $word.DisplayAlerts = 0
    $word.AutomationSecurity = 3
    $previousLinks = $word.Options.UpdateLinksAtOpen
    $word.Options.UpdateLinksAtOpen = $false
    $document = $word.Documents.Open([ref]$SourcePath, [ref]$false, [ref]$true, [ref]$false, [ref]'no-interactive-password')
    try {
        $document.ExportAsFixedFormat($PdfPath, 17)
    } finally {
        $document.Close([ref]0)
    }
} finally {
    if ($null -ne $previousLinks) { $word.Options.UpdateLinksAtOpen = $previousLinks }
    $word.Quit([ref]0)
}
