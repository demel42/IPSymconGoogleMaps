<?php

declare(strict_types=1);

// allgemeine Angaben zur Karte
$map = [];

// Startpunkt der Route der Karte
$map['origin'] = 'Rheinallee 1, 53173 Bonn, DE';
// $map['origin'] = [ 'lat' => 50.685676, 'lng' => 7.157836 ];
$map['destination'] = 'Barbarossaplatz 1, 50674 Köln, DE';

// meiden von (optional): tolls, ferries, highways
$map['avoid'] = ['ferries', 'tolls'];

// geplante Ankunft (optional, mit der Routes API nur bei 'mode' == 'transit') - Auswirkung bei der Berechnung der Reisedauer
// $map['arrival_time'] = strtotime('tomorrow 08:00');

// geplante Abreise (optional) - Auswirkung bei der Berechnung der Reisedauer; bei 'driving' zusätzlich 'duration_in_traffic' (höher abgerechnet)
// $map['departure_time'] = strtotime('tomorrow 06:00');

// Berechnung der Reisedauer (optional): best_guess (default), pessimistic, optimistic
// $map['traffic_model'] = 'best_guess';

// Art der Fortbewegung (optional): driving (default), walking, bicycling, transit
// $map['mode'] = 'driving';

// Verkehrsmittel (nur wenn 'mode' == 'transit'): bus, subway, train, tram, rail
// $map['transit_mode'] = [ 'bus', 'subway' ];

// Präferenz des Transfers (nur wenn 'mode' == 'transit'): less_walking, fewer_transfers
// $map['transit_routing_preference'] = 'fewer_transfers';

$r = GoogleMaps_GetDistanceMatrix(4711 /*[GoogleMaps]*/, json_encode($map));
// unveränderte Antwort der Routes API:
// $r = GoogleMaps_GetRouteMatrix(4711 /*[GoogleMaps]*/, json_encode($map));

echo $r . PHP_EOL;

// Auswertung
$jdata = @json_decode($r, true);
if ($jdata == false) {
    echo 'Abfrage fehlgeschlagen' . PHP_EOL;
    return;
}
if ($jdata['status'] != 'OK') {
    echo 'Fehler: ' . $jdata['status'] . (isset($jdata['error_message']) ? ' (' . $jdata['error_message'] . ')' : '') . PHP_EOL;
    return;
}
$element = $jdata['rows'][0]['elements'][0];
if ($element['status'] != 'OK') {
    echo 'keine Route gefunden (' . $element['status'] . ')' . PHP_EOL;
    return;
}
echo 'von ' . $jdata['origin_addresses'][0] . ' nach ' . $jdata['destination_addresses'][0] . PHP_EOL;

// Entfernung: 'value' in Metern, 'text' fertig formatiert
$distance_km = $element['distance']['value'] / 1000;
echo 'Entfernung: ' . $element['distance']['text'] . ' (' . number_format($distance_km, 1, ',', '') . ' km)' . PHP_EOL;

// Reisedauer ohne Verkehr: 'value' in Sekunden
$duration_min = round($element['duration']['value'] / 60);
echo 'Dauer: ' . $element['duration']['text'] . ' (' . $duration_min . ' min)' . PHP_EOL;

// Reisedauer mit Verkehr: nur bei 'mode' == 'driving' und angegebener 'departure_time'
if (isset($element['duration_in_traffic'])) {
    $traffic_min = round($element['duration_in_traffic']['value'] / 60);
    echo 'Dauer mit Verkehr: ' . $element['duration_in_traffic']['text'] . ' (' . $traffic_min . ' min, ' . ($traffic_min - $duration_min) . ' min Verzögerung)' . PHP_EOL;
}
