<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WeatherController extends Controller
{
    public function index(String $name)
    {
        $locationName = $name ?: '高雄市';
        $weatherClient = new \App\Clients\WeatherClient();
        $result = $weatherClient->getWeather($locationName);

        if (!is_array($result)) {
            return response()->json(['error' => '無法取得天氣資訊'], 500);
        }

        return response()->json(['result' => [
            'location' => $locationName,
            'weatherInfo' => $result["weatherInfo"],
            'comfortIndex' => $result["comfortIndex"],
            'rainyProbability' => $result["rainyProbability"]."%",
        ]]);
    }
}
