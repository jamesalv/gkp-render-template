<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Exception;

class QrCodeService
{
    /**
     * Generate and store QR code for member
     */
    public function generateAndStore(string $memberId, ?string $memberName = null): ?string
    {
        try {
            // --- 1) Generate the raw QR PNG (binary) ---
            $qrSize   = 300; // px
            $qrMargin = 2;   // modules margin in the QR lib
            $rawQrPng = QrCode::format('png')
                ->size($qrSize)
                ->errorCorrection('H')
                ->margin($qrMargin)
                ->generate($memberId);

            // --- 2) If name provided, wrap with label via Imagick ---
            $finalPng = $memberName
                ? $this->wrapWithLabel($rawQrPng, $memberName, $qrSize)
                : $rawQrPng;

            Log::debug("QR Code generated successfully. Size: " . strlen($finalPng) . " bytes.");

            // --- 3) Store to the default filesystem disk ---
            $diskName = config('filesystems.default');
            $disk     = Storage::disk($diskName);

            $safeName = $this->sanitizeFilename($memberName ?: 'member');
            $fileName = "{$safeName}_{$memberId}.png";

            Log::debug("Attempting to store QR code on disk: {$diskName} at path: {$fileName}");

            $stored = $disk->put($fileName, $finalPng);
            if ($stored) {
                return Storage::url($fileName); // return public URL
            }

            return null;
        } catch (Exception $e) {
            Log::error('QR Code generation failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Compose the QR PNG with a centered text label below using Imagick.
     *
     * @param string $qrPng    Binary PNG of the QR
     * @param string $name     The label to draw
     * @param int    $qrTarget Intended QR size (used for font fit logic)
     * @return string          Binary PNG (final image)
     */
    private function wrapWithLabel(string $qrPng, string $name, int $qrTarget): string
    {
        // Pick a font path that exists on your server:
        // Linux common: /usr/share/fonts/truetype/dejavu/DejaVuSans.ttf
        // Or bundle one under /public/fonts and reference via public_path('fonts/Inter.ttf')
        $fontPathCandidates = [
            public_path('fonts/Arial.ttf'),
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
        ];
        $fontPath = null;
        foreach ($fontPathCandidates as $cand) {
            if (is_readable($cand)) { $fontPath = $cand; break; }
        }
        if (!$fontPath) {
            throw new Exception('No readable TTF font found for Imagick text rendering. Please set $fontPath.');
        }

        $qr = new \Imagick();
        $qr->readImageBlob($qrPng);
        $qr->setImageFormat('png');
        $qr->setImageAlphaChannel(\Imagick::ALPHACHANNEL_SET);

        // Normalize actual QR size (ensure expected size)
        $qr->resizeImage($qrTarget, $qrTarget, \Imagick::FILTER_LANCZOS, 1, true);

        // Padding & layout
        $sidePadding   = 24; // px left/right
        $topPadding    = 24; // px top
        $gap           = 16; // px between QR and text
        $bottomPadding = 24; // px bottom
        $maxCanvasW    = $qr->getImageWidth() + ($sidePadding * 2);

        // Auto-fit font size to canvas width
        $draw = new \ImagickDraw();
        $draw->setFont($fontPath);
        $draw->setFillColor('black');
        $draw->setTextAlignment(\Imagick::ALIGN_CENTER);
        $fontSize = $this->autoFontSize($name); // start guess
        $minFont  = 10;
        $maxFont  = 36;

        // Increase/decrease to fit width
        $fitWidth = function(int $trialSize) use ($draw, $name, $maxCanvasW) {
            $draw->setFontSize($trialSize);
            $metrics = (new \Imagick())->queryFontMetrics($draw, $name);
            return $metrics['textWidth'] <= ($maxCanvasW - 16); // small margin
        };

        // Binary-like search to fit width nicely
        $lo = $minFont; $hi = $maxFont; $best = $fontSize;
        while ($lo <= $hi) {
            $mid = intdiv($lo + $hi, 2);
            if ($fitWidth($mid)) { $best = $mid; $lo = $mid + 1; }
            else { $hi = $mid - 1; }
        }
        $draw->setFontSize($best);

        // Measure final text box
        $metrics     = (new \Imagick())->queryFontMetrics($draw, $name);
        $textHeight  = (int)ceil($metrics['textHeight']);
        $ascender    = (int)ceil($metrics['ascender']);

        // Final canvas size
        $canvasW = $maxCanvasW;
        $canvasH = $topPadding + $qr->getImageHeight() + $gap + $textHeight + $bottomPadding;

        // Create canvas (white background to keep QR readable)
        $canvas = new \Imagick();
        $canvas->newImage($canvasW, $canvasH, 'white', 'png');
        $canvas->setImageAlphaChannel(\Imagick::ALPHACHANNEL_SET);

        // Composite QR centered on top
        $qrX = (int)(($canvasW - $qr->getImageWidth()) / 2);
        $qrY = $topPadding;
        $canvas->compositeImage($qr, \Imagick::COMPOSITE_OVER, $qrX, $qrY);

        // Draw text centered
        // Baseline y = top + qrHeight + gap + ascender
        $textX = (int)($canvasW / 2);
        $textY = (int)($topPadding + $qr->getImageHeight() + $gap + $ascender);
        $canvas->annotateImage($draw, $textX, $textY, 0, $name);

        $canvas->setImageFormat('png');
        $result = $canvas->getImagesBlob();

        // Cleanup
        $qr->clear(); $qr->destroy();
        $canvas->clear(); $canvas->destroy();

        return $result;
    }

    /**
     * Simple heuristic start size; final size is fitted to width.
     */
    private function autoFontSize(string $name): int
    {
        $len = mb_strlen($name);
        if ($len > 36) return 14;
        if ($len > 24) return 18;
        return 24;
    }

    /**
     * Sanitize a string for filenames (ASCII-ish slug).
     */
    private function sanitizeFilename(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/[^\pL\pN\-_\. ]+/u', '', $name) ?: 'member';
        $name = preg_replace('/\s+/', '_', $name);
        return mb_strtolower($name);
    }

    /**
     * Delete QR code file
     */
    public function deleteQrCode(?string $qrCodePath): bool
    {
        if (!$qrCodePath) return true;

        try {
            $fileName = $this->extractFileNameFromUrl($qrCodePath);
            if ($fileName && Storage::disk(config('filesystems.default'))->exists($fileName)) {
                return Storage::disk(config('filesystems.default'))->delete($fileName);
            }
            return true;
        } catch (Exception $e) {
            Log::error('QR Code deletion failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Extract filename from storage URL
     */
    private function extractFileNameFromUrl(string $url): ?string
    {
        if (strpos($url, 'storage.googleapis.com') !== false) {
            $parts = explode('/', $url);
            $bucketIndex = array_search(config('filesystems.disks.gcs.bucket'), $parts);
            if ($bucketIndex !== false && isset($parts[$bucketIndex + 1])) {
                return implode('/', array_slice($parts, $bucketIndex + 1));
            }
        }

        if (strpos($url, '/storage/') !== false) {
            return str_replace('/storage/', '', parse_url($url, PHP_URL_PATH));
        }

        return null;
    }

    /**
     * Generate QR code for scanning/testing purposes
     */
    public function generateForDisplay(string $memberId): string
    {
        return QrCode::format('png')->size(200)->generate($memberId);
    }
}
