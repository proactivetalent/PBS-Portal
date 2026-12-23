<?php

namespace App\Http\Controllers;

use App\Models\Property;
use GuzzleHttp\Client;

class BuildingProfileController extends Controller
{


    public function buildingProfiles()
    {
        $user = auth()->user();
        $user->load(['properties'=>function($query) {
            $query->withoutAll(['address']);
        }]);
        return view('portal.content.buildingProfiles', compact('user'));
    }
    public function singleBuildingProfile($buildingid)
    {
        $user = auth()->user();
        $user->load(['properties'=>function($query) use ($buildingid){
            $query->withoutAll(['address']);
        }]);
        $property = $user->properties->where('id',$buildingid)->first();
        if ($property)
        {
            // PLUTO building details from NYC's ArcGIS service. Cached for a day per
            // BBL and time-limited, so a slow or unavailable service can no longer
            // hang or break the profile page; the page shows blanks instead.
            $plutoProps = \Illuminate\Support\Facades\Cache::remember('pluto:bbl:' . $property->bbl, now()->addDay(), function () use ($property) {
                try {
                    $client = new Client(['timeout' => 6, 'connect_timeout' => 3]);
                    $url = 'https://services5.arcgis.com/GfwWNkhOj9bNBqoJ/arcgis/rest/services/MAPPLUTO/FeatureServer/0/query?where=bbl=' . urlencode((string) $property->bbl) . '&outFields=*&f=pgeojson';
                    $result = json_decode((string) $client->request('GET', $url)->getBody());
                    if ($result && !empty($result->features)) {
                        return (array) $result->features[0]->properties;
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('PLUTO lookup failed for BBL ' . $property->bbl . ': ' . $e->getMessage());
                    return null; // not cached as a miss: Cache::remember skips null
                }
                return [];
            });

            // Same shape the view always used: an object whose missing fields read as null.
            $features = new Property();
            foreach ((array) $plutoProps as $key => $value) {
                $features->setAttribute($key, $value);
            }


         return view('portal.content.singleBuildingProfile', compact('user', 'property', 'features'));
        }
        else
            return redirect()->route('buildingProfiles');


    }



}
