<?php

namespace App\Services;

class BarcodeService
{
    /**
     * Code 128B Patterns (values 0 to 106)
     */
    protected const CODE128_PATTERNS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '23311120'
    ];

    /**
     * Generate pure SVG string for a Code-128 barcode.
     */
    public function generateCode128Svg(string $text, int $barWidth = 2, int $height = 50): string
    {
        $code = trim($text);
        if ($code === '') {
            $code = 'EMPTY';
        }

        // Start Code B index is 104
        $values = [104];
        $checksum = 104;

        for ($i = 0, $len = strlen($code); $i < $len; $i++) {
            $val = ord($code[$i]) - 32;
            $val = max(0, min(95, $val));
            $values[] = $val;
            $checksum += $val * ($i + 1);
        }

        $values[] = $checksum % 103; // Checksum symbol
        $values[] = 106;             // Stop code

        // Convert values to bar sequence
        $pattern = '';
        foreach ($values as $val) {
            $pattern .= self::CODE128_PATTERNS[$val] ?? '212222';
        }

        $totalWidth = 0;
        for ($i = 0, $len = strlen($pattern); $i < $len; $i++) {
            $totalWidth += (int) $pattern[$i] * $barWidth;
        }

        // Render SVG elements
        $x = 0;
        $rects = '';
        for ($i = 0, $len = strlen($pattern); $i < $len; $i++) {
            $w = (int) $pattern[$i] * $barWidth;
            if ($i % 2 === 0) { // Bar
                $rects .= "<rect x=\"{$x}\" y=\"0\" width=\"{$w}\" height=\"{$height}\" fill=\"#000000\"/>";
            }
            $x += $w;
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$totalWidth} {$height}\" width=\"100%\" height=\"{$height}\" preserveAspectRatio=\"none\">{$rects}</svg>";
    }

    /**
     * Generate pure inline SVG for QR code using external vector generator.
     */
    public function generateQrCodeUrl(string $data, int $size = 120): string
    {
        return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&data=' . urlencode($data);
    }
}