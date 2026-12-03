$ErrorActionPreference = 'Stop'
$docx = 'D:\PhPLabs\lab9\_captures\lab9.docx'
$pdf = 'D:\PhPLabs\lab9\_captures\lab9-preview.pdf'
$word = New-Object -ComObject Word.Application
$word.Visible = $false
$word.DisplayAlerts = 0
$doc = $word.Documents.Open($docx, $false, $true)
$pages = $doc.ComputeStatistics(2)
$words = $doc.ComputeStatistics(0)
Write-Output "pages=$pages words=$words"
$doc.ExportAsFixedFormat($pdf, 17)
$doc.Close($false)
$word.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($word) | Out-Null
Write-Output "pdf=$pdf"
