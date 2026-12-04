<?php

namespace App\Services;

class OfficeGeofence
{
    public function distanceInMeters(float $latitude, float $longitude): float
    {
        $earthRadiusMeters = 6371000;
        $officeLatitude = deg2rad((float) config('attendance.office.latitude'));
        $officeLongitude = deg2rad((float) config('attendance.office.longitude'));
        $studentLatitude = deg2rad($latitude);
        $studentLongitude = deg2rad($longitude);
        $latitudeDifference = $studentLatitude - $officeLatitude;
        $longitudeDifference = $studentLongitude - $officeLongitude;

        $haversine = min(1.0, sin($latitudeDifference / 2) ** 2
            + cos($officeLatitude) * cos($studentLatitude) * sin($longitudeDifference / 2) ** 2);
        $centralAngle = 2 * atan2(sqrt($haversine), sqrt(1 - $haversine));

        return $earthRadiusMeters * $centralAngle;
    }
}
