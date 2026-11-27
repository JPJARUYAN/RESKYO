# RESKYO — Phase 4 brand icon generator
# Renders the official RESKYO shield-pin mark procedurally (GDI+) to PNG
# at every size required by the Laravel dashboard and the Flutter app.
#
# Outputs:
#   app-icon-512.png        Play Store listing icon (white tile + mark)
#   app-icon-192.png        Web manifest icon
#   app-icon-108.png        Android adaptive-icon safe zone (108x108 dp)
#   app-icon-432.png        Android adaptive-icon full canvas (108dp x 4)
#   apple-touch-icon-180.png
#   favicon-32.png / favicon-16.png   plain mark on transparent
#   ic_launcher-{mdpi,hdpi,xhdpi,xxhdpi,xxxhdpi}.png  Android legacy launcher
#
# Brand colors (Phase 0 / official):
#   red  #E01D25   navy #011A38   white outline

Add-Type -AssemblyName System.Drawing

$ErrorActionPreference = 'Stop'

# ---------------------------------------------------------------------------
# Paths
# ---------------------------------------------------------------------------
$root   = Split-Path -Parent $PSScriptRoot
$outDir = Join-Path $root 'assets\brand'
New-Item -ItemType Directory -Force -Path $outDir | Out-Null

# ---------------------------------------------------------------------------
# Color helpers
# ---------------------------------------------------------------------------
function HexColor([string]$hex) {
    $hex = $hex.TrimStart('#')
    $r = [Convert]::ToInt32($hex.Substring(0, 2), 16)
    $g = [Convert]::ToInt32($hex.Substring(2, 2), 16)
    $b = [Convert]::ToInt32($hex.Substring(4, 2), 16)
    return [System.Drawing.Color]::FromArgb(255, $r, $g, $b)
}

# ---------------------------------------------------------------------------
# Shape builders (normalized 0..100 space, matching reskyo-logo.svg)
# ---------------------------------------------------------------------------
function New-ShieldPath {
    $p = New-Object System.Drawing.Drawing2D.GraphicsPath
    $p.StartFigure()
    $p.AddLines([System.Drawing.PointF[]]@(
        (New-Object System.Drawing.PointF(50, 6)),
        (New-Object System.Drawing.PointF(90, 16)),
        (New-Object System.Drawing.PointF(90, 54))
    ))
    $p.AddBezier(
        (New-Object System.Drawing.PointF(90, 54)),
        (New-Object System.Drawing.PointF(90, 72.667)),
        (New-Object System.Drawing.PointF(76.667, 86)),
        (New-Object System.Drawing.PointF(50, 94))
    )
    $p.AddBezier(
        (New-Object System.Drawing.PointF(50, 94)),
        (New-Object System.Drawing.PointF(23.333, 86)),
        (New-Object System.Drawing.PointF(10, 72.667)),
        (New-Object System.Drawing.PointF(10, 54))
    )
    $p.AddLine((New-Object System.Drawing.PointF(10, 16)), (New-Object System.Drawing.PointF(50, 6)))
    $p.CloseFigure()
    return $p
}

function New-PinPath {
    $p = New-Object System.Drawing.Drawing2D.GraphicsPath
    $p.StartFigure()
    $p.AddBezier(
        (New-Object System.Drawing.PointF(50, 36)),
        (New-Object System.Drawing.PointF(38.9, 36)),
        (New-Object System.Drawing.PointF(30, 44.9)),
        (New-Object System.Drawing.PointF(30, 56))
    )
    $p.AddBezier(
        (New-Object System.Drawing.PointF(30, 56)),
        (New-Object System.Drawing.PointF(30, 68.6)),
        (New-Object System.Drawing.PointF(46.2, 82.6)),
        (New-Object System.Drawing.PointF(50, 85.6))
    )
    $p.AddBezier(
        (New-Object System.Drawing.PointF(50, 85.6)),
        (New-Object System.Drawing.PointF(53.8, 82.6)),
        (New-Object System.Drawing.PointF(70, 68.6)),
        (New-Object System.Drawing.PointF(70, 56))
    )
    $p.AddBezier(
        (New-Object System.Drawing.PointF(70, 56)),
        (New-Object System.Drawing.PointF(70, 44.9)),
        (New-Object System.Drawing.PointF(61.1, 36)),
        (New-Object System.Drawing.PointF(50, 36))
    )
    $p.CloseFigure()
    return $p
}

# ---------------------------------------------------------------------------
# Renderer
# ---------------------------------------------------------------------------
function New-LogoBitmap {
    param(
        [int]$Size,
        [bool]$WithTile = $false,
        [double]$MarkFill = 0.92,     # mark-to-canvas ratio for plain logos
        [double]$MarkFillTile = 0.70  # mark-to-canvas ratio for tiled app icons
    )

    $bmp = New-Object System.Drawing.Bitmap($Size, $Size)
    $g   = [System.Drawing.Graphics]::FromImage($bmp)
    $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $g.Clear([System.Drawing.Color]::Transparent)

    # Figure out mark scale/offset in normalized 0..100 coordinates.
    if ($WithTile) {
        $g.Clear([System.Drawing.Color]::White)
        # White rounded-square tile
        $corner = [double]$Size * 0.203   # rx ~104/512
        $tilePath = New-Object System.Drawing.Drawing2D.GraphicsPath
        $d = $corner * 2
        $r = [System.Drawing.RectangleF]::new(0, 0, $Size, $Size)
        $tilePath.AddArc($r.X, $r.Y, $d, $d, 180, 90)
        $tilePath.AddArc($r.Right - $d, $r.Y, $d, $d, 270, 90)
        $tilePath.AddArc($r.Right - $d, $r.Bottom - $d, $d, $d, 0, 90)
        $tilePath.AddArc($r.X, $r.Bottom - $d, $d, $d, 90, 90)
        $tilePath.CloseFigure()
        $g.FillPath([System.Drawing.Brushes]::White, $tilePath)

        $scale = $MarkFillTile * $Size / 100.0
        $offset = ($Size - 100.0 * $scale) / 2.0
    } else {
        $scale = $MarkFill * $Size / 100.0
        $offset = ($Size - 100.0 * $scale) / 2.0
    }

    $g.TranslateTransform($offset, $offset)
    $g.ScaleTransform($scale, $scale)

    $red   = HexColor 'E01D25'
    $navy  = HexColor '011A38'
    $white = [System.Drawing.Color]::White

    $shield = New-ShieldPath
    $pin    = New-PinPath

    # Shield halves: fill left red, right navy, clipped to the shield.
    $g.SetClip($shield, [System.Drawing.Drawing2D.CombineMode]::Replace)
    $g.FillRectangle((New-Object System.Drawing.SolidBrush($red)), 0, 0, 50, 100)
    $g.FillRectangle((New-Object System.Drawing.SolidBrush($navy)), 50, 0, 50, 100)
    $g.ResetClip()

    # White outline around the whole shield
    $outlinePen = New-Object System.Drawing.Pen($white, 2.5)
    $outlinePen.LineJoin = [System.Drawing.Drawing2D.LineJoin]::Round
    $g.DrawPath($outlinePen, $shield)

    # GPS pin: red with white outline + white dot
    $pinPen = New-Object System.Drawing.Pen($white, 2.0)
    $pinPen.LineJoin = [System.Drawing.Drawing2D.LineJoin]::Round
    $g.FillPath((New-Object System.Drawing.SolidBrush($red)), $pin)
    $g.DrawPath($pinPen, $pin)
    $g.FillEllipse((New-Object System.Drawing.SolidBrush($white)), 44.5, 49.5, 11, 11)

    $g.Dispose()
    return $bmp
}

# ---------------------------------------------------------------------------
# Emit all icons
# ---------------------------------------------------------------------------
function Save-Png([System.Drawing.Bitmap]$bmp, [string]$name) {
    $path = Join-Path $outDir $name
    $bmp.Save($path, [System.Drawing.Imaging.ImageFormat]::Png)
    Write-Host "generated $path ($($bmp.Width)x$($bmp.Height))"
    $bmp.Dispose()
}

Save-Png (New-LogoBitmap -Size 512 -WithTile $true)  'app-icon-512.png'
Save-Png (New-LogoBitmap -Size 192 -WithTile $true)  'app-icon-192.png'
Save-Png (New-LogoBitmap -Size 108 -WithTile $true)  'app-icon-108.png'
Save-Png (New-LogoBitmap -Size 432 -WithTile $true)  'app-icon-432.png'
Save-Png (New-LogoBitmap -Size 180 -WithTile $true)  'apple-touch-icon-180.png'
Save-Png (New-LogoBitmap -Size 32  -WithTile $false) 'favicon-32.png'
Save-Png (New-LogoBitmap -Size 16  -WithTile $false) 'favicon-16.png'

# Android legacy launcher icons (white tile + mark), same image at each density.
Save-Png (New-LogoBitmap -Size 48  -WithTile $true)  'ic_launcher-mdpi.png'
Save-Png (New-LogoBitmap -Size 72  -WithTile $true)  'ic_launcher-hdpi.png'
Save-Png (New-LogoBitmap -Size 96  -WithTile $true)  'ic_launcher-xhdpi.png'
Save-Png (New-LogoBitmap -Size 144 -WithTile $true)  'ic_launcher-xxhdpi.png'
Save-Png (New-LogoBitmap -Size 192 -WithTile $true)  'ic_launcher-xxxhdpi.png'

Write-Host "All icons written to $outDir"
