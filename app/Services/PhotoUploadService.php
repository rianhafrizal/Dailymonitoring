<?php
// app/Services/PhotoUploadService.php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PhotoUploadService
{
    /**
     * Upload multiple photos
     */
    public function uploadPhotos(array $photos, $actualId)
    {
        $uploaded = [];

        foreach ($photos as $index => $photo) {
            $uploaded[] = $this->uploadPhoto($photo, $actualId, $index === 0);
        }

        return $uploaded;
    }

    /**
     * Upload single photo
     */
    public function uploadPhoto(UploadedFile $photo, $actualId, $isPrimary = false)
    {
        // Generate filename
        $filename = $this->generateFilename($photo, $actualId);

        // Store file
        $path = $photo->storeAs('public/reports/' . date('Y/m'), $filename);
        $url = Storage::url($path);

        // Get metadata
        $metadata = $this->extractMetadata($photo);

        // Save to database
        $photoId = DB::table('report_photos')->insertGetId([
            'daily_actual_id' => $actualId,
            'file_name' => $filename,
            'file_path' => $url,
            'file_size' => $photo->getSize(),
            'mime_type' => $photo->getMimeType(),
            'is_primary' => $isPrimary,
            'metadata' => $metadata ? json_encode($metadata) : null,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return [
            'id' => $photoId,
            'filename' => $filename,
            'url' => $url,
            'is_primary' => $isPrimary
        ];
    }

    /**
     * Generate unique filename
     */
    private function generateFilename(UploadedFile $photo, $actualId)
    {
        $extension = $photo->getClientOriginalExtension();
        $timestamp = time();
        $random = Str::random(10);

        return "report_{$actualId}_{$timestamp}_{$random}.{$extension}";
    }

    /**
     * Extract metadata from photo
     */
    private function extractMetadata(UploadedFile $photo)
    {
        $metadata = [];

        if ($photo->getMimeType() == 'image/jpeg') {
            $exif = @exif_read_data($photo->path());
            if ($exif) {
                $metadata['datetime'] = $exif['DateTimeOriginal'] ?? null;
                $metadata['make'] = $exif['Make'] ?? null;
                $metadata['model'] = $exif['Model'] ?? null;

                if (isset($exif['GPSLatitude'])) {
                    $metadata['gps'] = [
                        'lat' => $this->convertGPSToDecimal($exif['GPSLatitude'], $exif['GPSLatitudeRef']),
                        'lng' => $this->convertGPSToDecimal($exif['GPSLongitude'], $exif['GPSLongitudeRef'])
                    ];
                }
            }
        }

        return $metadata;
    }

    /**
     * Convert GPS to decimal
     */
    private function convertGPSToDecimal($gps, $ref)
    {
        // Implementation similar to previous method
        // ...
    }
}
