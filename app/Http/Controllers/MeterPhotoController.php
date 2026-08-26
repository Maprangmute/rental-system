<?php

namespace App\Http\Controllers;

use App\Models\MeterReading;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class MeterPhotoController extends Controller
{
    public function show(MeterReading $meterReading): Response
    {
        abort_unless($meterReading->meter_photo_path && Storage::disk('local')->exists($meterReading->meter_photo_path), 404);

        return response(Storage::disk('local')->get($meterReading->meter_photo_path), 200, [
            'Content-Type' => Storage::disk('local')->mimeType($meterReading->meter_photo_path) ?: 'application/octet-stream',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
