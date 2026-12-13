<?php

namespace App\Http\Controllers\Api;

use App\Clients\NominatimClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    //
    public function getOurLocation(Request $request)
    {
        // Validate the request data
        $request->validate([
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
        ]);

        // Nominatim 反向地理編碼 API
        $lat = $request->input('lat'); // latitude
        $lng = $request->input('lng'); // longitude

        $location = (new NominatimClient)->getLocationFromCoordinates($lat, $lng);
        if ($location === null) {
            return response()->json(['error' => 'Unable to fetch location data'], 404);
        }

        return response()->json([
            'location' => $location,
        ]);
    }
}
