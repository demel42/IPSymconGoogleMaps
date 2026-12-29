<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/common.php';
require_once __DIR__ . '/../libs/local.php';

class GoogleMaps extends IPSModuleStrict
{
    use GoogleMaps\StubsCommonLib;
    use GoogleMapsLocalLib;

    private static $STATICMAP_URL_MAXLEN = 8192;

    public function __construct(int $InstanceID)
    {
        parent::__construct($InstanceID);

        $this->CommonConstruct(__DIR__);
    }

    public function __destruct()
    {
        $this->CommonDestruct();
    }

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyString('api_key', '');
        $this->RegisterPropertyString('api_key_server', '');
        $this->RegisterPropertyString('signing_secret', '');
        $this->RegisterPropertyBoolean('use_routes_api', true);

        $this->RegisterAttributeString('UpdateInfo', json_encode([]));
        $this->RegisterAttributeString('ModuleStats', json_encode([]));
    }

    // bestehende Instanz (Update auf v3.3): bleibt bei der Distance Matrix API, neue Instanzen nutzen die Routes API
    public function Migrate(string $JSONData): string
    {
        parent::Migrate($JSONData);

        $data = $this->MigrateDecode($JSONData);
        if ($data == false) {
            return '';
        }
        if (isset($data['configuration']['use_routes_api'])) {
            return '';
        }
        $data['configuration']['use_routes_api'] = false;
        return $this->MigrateEncode($data);
    }

    private function CheckModuleConfiguration()
    {
        $r = [];

        $api_key = $this->ReadPropertyString('api_key');
        if ($api_key == '') {
            $this->SendDebug(__FUNCTION__, '"api_key" is needed', 0);
            $r[] = $this->Translate('API-Key must be specified');
        }

        $signing_secret = $this->ReadPropertyString('signing_secret');
        if ($signing_secret != '' && $this->DecodeSigningSecret($signing_secret) == '') {
            $this->SendDebug(__FUNCTION__, '"signing_secret" is invalid', 0);
            $r[] = $this->Translate('URL signing secret is invalid');
        }

        return $r;
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        $this->MaintainReferences();

        if ($this->CheckPrerequisites() != false) {
            $this->MaintainStatus(self::$IS_INVALIDPREREQUISITES);
            return;
        }

        if ($this->CheckUpdate() != false) {
            $this->MaintainStatus(self::$IS_UPDATEUNCOMPLETED);
            return;
        }

        if ($this->CheckConfiguration() != false) {
            $this->MaintainStatus(self::$IS_INVALIDCONFIG);
            return;
        }

        $this->MaintainStatus(IS_ACTIVE);
    }

    private function GetFormElements()
    {
        $formElements = $this->GetCommonFormElements('Google Maps');

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            return $formElements;
        }

        $formElements[] = $this->GetSecretFormItem('api_key', 'API-Key', ['width' => '400px']);
        $formElements[] = $this->GetSecretFormItem('api_key_server', 'API-Key for server requests (optional)', ['width' => '400px']);
        $formElements[] = [
            'type'    => 'CheckBox',
            'name'    => 'use_routes_api',
            'caption' => 'Use Routes API (instead of the Distance Matrix API and Directions API, which can no longer be activated in new Google projects)',
        ];
        $formElements[] = $this->GetSecretFormItem('signing_secret', 'URL signing secret (Static Maps, optional)', ['width' => '400px']);
        $formElements[] = [
            'type'    => 'Label',
            'caption' => 'The API-Key is used in the browser (maps); restrict it in the Google Cloud Console to websites (e.g. the Connect address). Server requests (DistanceMatrix) cannot be restricted to websites; for this a second key can be specified, otherwise the first one is used.',
        ];
        $formElements[] = [
            'type'    => 'Label',
            'caption' => 'With the URL signing secret the static maps are signed; unsigned requests can then be blocked in the Google Cloud Console.',
        ];

        $formElements = array_merge($formElements, $this->GetLoggingDebugFormElements(true));

        return $formElements;
    }

    private function GetFormActions()
    {
        $formActions = [];

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            $formActions[] = $this->GetCompleteUpdateFormAction();

            $formActions[] = $this->GetInformationFormItem();
            $formActions[] = $this->GetReferencesFormAction();

            return $formActions;
        }

        $formActions[] = [
            'type'    => 'Button',
            'caption' => 'Verify Configuration',
            'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "VerifyConfiguration", "");',
        ];

        $formActions[] = $this->GetReferencesFormAction();

        return $formActions;
    }

    public function RequestAction(string $ident, mixed $value): void
    {
        if ($this->CommonRequestAction($ident, $value)) {
            return;
        }
        switch ($ident) {
            case 'VerifyConfiguration':
                $this->VerifyConfiguration();
                break;
            default:
                $this->SendDebug(__FUNCTION__, 'invalid ident ' . $ident, 0);
                break;
        }
    }

    private function VerifyConfiguration()
    {
        $this->SendDebug(__FUNCTION__, 'initial: status=' . $this->GetStatusText(), 0);
        if ($this->GetStatus() > self::$IS_INVALIDCONFIG) {
            $this->MaintainStatus(IS_ACTIVE);
            $this->SendDebug(__FUNCTION__, 'corrected: status=' . $this->GetStatusText(), 0);
        }

        $msg = $this->Translate('Status') . ':';

        // GenerateStaticMap
        $map = [
            'size' => '500x500',
        ];
        // die Prüfung läuft auf dem Server: Referrer der Connect-Adresse, damit ein auf Websites eingeschränkter Key passt
        $referer = $this->GetConnectUrl();
        if ($referer != '') {
            $referer = rtrim($referer, '/') . '/';
        }

        $url = $this->GenerateStaticMap(json_encode($map));
        $r = $url != '' ? $this->do_HttpRequest($url, $s, $referer) : false;
        $this->SendDebug(__FUNCTION__, 'GenerateStaticMap(): status=' . $this->GetStatusText(), 0);
        $msg .= "\n" . ' - StaticMap: ' . ($r ? 'ok' : 'fail');
        if ($this->ReadPropertyString('signing_secret') != '') {
            $msg .= ' (' . $this->Translate('signed') . ')';
        }

        // GenerateEmbededMap
        $map = [
            'origin'      => 'Rheinallee 1, 53173 Bonn, DE',
            'destination' => 'Barbarossaplatz 1, 50674 Köln, DE',
        ];
        $url = $this->GenerateEmbededMap(json_encode($map));
        $r = $url != '' ? $this->do_HttpRequest($url, $s, $referer) : false;
        $this->SendDebug(__FUNCTION__, 'GenerateEmbededMap(): status=' . $this->GetStatusText(), 0);
        $msg .= "\n" . ' - EmbededMap: ' . ($r ? 'ok' : 'fail');

        // GenerateDynamicMap
        $msg .= "\n" . ' - DynamicMap: ' . $this->Translate('no simple method to check avail');

        // GetDistanceMatrix
        $map = [
            'origin'      => 'Rheinallee 1, 53173 Bonn, DE',
            'destination' => 'Barbarossaplatz 1, 50674 Köln, DE',
        ];
        $s = $this->GetDistanceMatrix(json_encode($map));
        $this->SendDebug(__FUNCTION__, 'GetDistanceMatrix(): result=' . $s, 0);
        $this->SendDebug(__FUNCTION__, 'GetDistanceMatrix(): status=' . $this->GetStatusText(), 0);
        $api = $this->ReadPropertyBoolean('use_routes_api') ? 'Routes API' : 'Distance Matrix API';
        $jdata = @json_decode($s, true);
        if ($jdata != false) {
            $status = (string) ($jdata['status'] ?? '');
            $el_status = (string) $this->GetArrayElem($jdata, 'rows.0.elements.0.status', '');
            if ($status == 'OK' && $el_status == 'OK') {
                $msg .= "\n" . ' - DistanceMatrix (' . $api . '): ok';
            } else {
                $err = (string) ($jdata['error_message'] ?? '');
                $msg .= "\n" . ' - DistanceMatrix (' . $api . '): ' . ($status == 'OK' ? $el_status : $status) . ($err != '' ? ' (' . $err . ')' : '');
            }
        } else {
            $msg .= "\n" . ' - DistanceMatrix (' . $api . '): fail';
        }

        $this->SendDebug(__FUNCTION__, 'final: status =' . $this->GetStatusText(), 0);
        $this->PopupMessage($msg);
    }

    private function do_HttpRequest($url, &$result, string $referer = '', ?string $postdata = null, array $headers = [])
    {
        $this->SendDebug(__FUNCTION__, 'http-' . ($postdata === null ? 'get' : 'post') . ': url=' . $this->MaskApiKey($url) . ($referer != '' ? ', referer=' . $referer : ''), 0);
        if ($postdata !== null) {
            $this->SendDebug(__FUNCTION__, '    headers=' . $this->MaskApiKey(print_r($headers, true)), 0);
            $this->SendDebug(__FUNCTION__, '    postdata=' . $postdata, 0);
        }
        $time_start = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        if ($referer != '') {
            curl_setopt($ch, CURLOPT_REFERER, $referer);
        }
        if ($postdata !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
        }
        if ($headers != []) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $cdata = curl_exec($ch);
        $cerrno = curl_errno($ch);
        $cerror = $cerrno ? curl_error($ch) : '';
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, ' => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);

        $result = $cdata;
        $statuscode = 0;
        $err = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } elseif ($httpcode != 200) {
            if ($httpcode == 403) {
                $err = 'got http-code ' . $httpcode . ' (forbidden)';
                $statuscode = self::$IS_FORBIDDEN;
            } elseif ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } else {
                $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
                $statuscode = self::$IS_HTTPERROR;
            }
        }

        if ($statuscode) {
            $this->SendDebug(__FUNCTION__, ' => statuscode=' . $statuscode . ', err=' . $err, 0);
            $this->MaintainStatus($statuscode);
            return false;
        }

        if ($this->CheckStatus() == self::$STATUS_RETRYABLE) {
            $this->SendDebug(__FUNCTION__, 'request succeeded, reset status ' . $this->GetStatusText(), 0);
            $this->MaintainStatus(IS_ACTIVE);
        }

        return true;
    }

    private function MaskApiKey(string $s)
    {
        return $this->MaskSecrets($s, [$this->ReadPropertyString('api_key'), $this->ReadPropertyString('api_key_server'), $this->ReadPropertyString('signing_secret')]);
    }

    // Signatur-Geheimnis der Google Cloud Console (base64url); liefert die Rohdaten oder '' bei ungültigem Wert
    private function DecodeSigningSecret(string $secret): string
    {
        $secret = trim($secret);
        if (preg_match('/^[A-Za-z0-9_-]+={0,2}$/', $secret) !== 1) {
            return '';
        }
        $raw = base64_decode(strtr($secret, '-_', '+/'), true);
        return $raw === false ? '' : $raw;
    }

    // URL-Signierung (HMAC-SHA1 über Pfad und Query, base64url), siehe https://developers.google.com/maps/documentation/maps-static/digital-signature
    private function SignUrl(string $url): string
    {
        $signing_secret = $this->ReadPropertyString('signing_secret');
        if ($signing_secret == '') {
            return $url;
        }
        $secret = $this->DecodeSigningSecret($signing_secret);
        if ($secret == '') {
            $this->SendDebug(__FUNCTION__, 'invalid signing secret, url not signed', 0);
            return $url;
        }
        $parts = parse_url($url);
        $to_sign = ($parts['path'] ?? '') . '?' . ($parts['query'] ?? '');
        $signature = strtr(base64_encode(hash_hmac('sha1', $to_sign, $secret, true)), '+/', '-_');
        return $url . '&signature=' . $signature;
    }

    // Key für Abfragen, die der Server selbst macht (ohne Referrer); ohne eigenen Server-Key der allgemeine Key
    private function GetServerApiKey(): string
    {
        $api_key = $this->ReadPropertyString('api_key_server');
        if ($api_key == '') {
            $api_key = $this->ReadPropertyString('api_key');
        }
        return $api_key;
    }

    private function DecodeMapData(string $func, string $data)
    {
        if ($data == '') {
            return [];
        }
        $map = @json_decode($data, true);
        if (is_array($map) == false) {
            $this->SendDebug($func, 'invalid json-data: ' . $data, 0);
            $this->LogMessage($func . ': invalid json-data', KL_WARNING);
            return false;
        }
        return $map;
    }

    private function GetMyLocation()
    {
        $loc = $this->GetSystemLocation();
        return ['lng' => $loc['longitude'], 'lat' => $loc['latitude']];
    }

    public function GenerateDynamicMap(string $data): string
    {
        $api_key = $this->ReadPropertyString('api_key');
        if ($api_key == '') {
            $this->LogMessage(__FUNCTION__ . ': a valid API-Key is required', KL_WARNING);
            return '';
        }

        $map = $this->DecodeMapData(__FUNCTION__, $data);
        if ($map === false) {
            return '';
        }
        $center = $map['center'] ?? $this->GetMyLocation();
        $map_options = $map['map_options'] ?? '';
        $infowindow_options = $map['infowindow_options'] ?? '';
        $markers = $map['markers'] ?? '';
        $paths = $map['paths'] ?? '';
        $directions = $map['directions'] ?? '';
        $layers = $map['layers'] ?? '';

        // Kopf
        $html = '
<html>
    <head>
        <meta name="viewport" content="initial-scale=1.0, user-scalable=no"/>
        <meta http-equiv="content-type" content="text/html; charset=UTF-8"/>

        <style type="text/css">
            html { height: 100% }
            body { height: 100%; margin: 0; padding: 0 }
            #map-canvas { height: 100% }
        </style>
    </head>
    <body>
        <div id="map-canvas"></div>

        <script type="text/javascript">
            function initialize() {
';
        $lng = (float) $this->format_float((float) $center['lng'], 6);
        $lat = (float) $this->format_float((float) $center['lat'], 6);
        $loc = ['lng' => $lng, 'lat' => $lat];
        $html .= '
                var center = new google.maps.LatLng(' . json_encode($loc) . ');
                var mapOptions = ' . json_encode($map_options) . ';
                mapOptions.center = center;
                var map = new google.maps.Map(document.getElementById("map-canvas"), mapOptions);

                var infowindowOptions = ' . json_encode($infowindow_options) . ';
                if (infowindowOptions == "")
                    infowindowOptions = {};
                var infowindow = new google.maps.InfoWindow();
';
        // Karte mit Punkten
        if ($markers != '') {
            foreach ($markers as $marker) {
                $marker_points = $marker['points'] ?? [];
                if ($marker_points == []) {
                    continue;
                }
                $locs = [];
                foreach ($marker_points as $marker_point) {
                    $lng = (float) $this->format_float((float) $marker_point['lng'], 6);
                    $lat = (float) $this->format_float((float) $marker_point['lat'], 6);
                    $loc = ['lng' => $lng, 'lat' => $lat];
                    if (isset($marker_point['marker_options'])) {
                        $loc['marker_options'] = $marker_point['marker_options'];
                    }
                    if (isset($marker_point['info'])) {
                        $loc['info'] = $marker_point['info'];
                    }
                    $locs[] = $loc;
                }
                $marker_options = $marker['marker_options'] ?? '';
                $html .= '
                var markerLocations = ' . json_encode($locs) . ';
                for(i = 0; i < markerLocations.length; i++) {
                    var position = new google.maps.LatLng(markerLocations[i]);
                    var markerOptions = ' . json_encode($marker_options) . ';
                    if (markerLocations[i]["marker_options"])
                        markerOptions = markerLocations[i]["marker_options"];
                    if (markerOptions == "")
                        markerOptions = {};
                    markerOptions.position = position;
                    markerOptions.map = map;
                    var marker = new google.maps.Marker(markerOptions);
                    google.maps.event.addListener(marker, "click", (function(marker, i) {
                            return function() {
                                if (markerLocations[i]["info"]) {
                                    infowindow.setContent(markerLocations[i]["info"]);
                                    infowindow.setOptions(infowindowOptions);
                                    infowindow.open(map, marker);
                                }
                            }
                        }) (marker, i));
                }
';
            }
        }

        // Karte mit verbundenen Punkten
        if ($paths != '') {
            foreach ($paths as $path) {
                $path_points = $path['points'] ?? [];
                if ($path_points == []) {
                    continue;
                }
                $locs = [];
                foreach ($path_points as $path_point) {
                    $lng = (float) $this->format_float((float) $path_point['lng'], 6);
                    $lat = (float) $this->format_float((float) $path_point['lat'], 6);
                    $locs[] = ['lng' => $lng, 'lat' => $lat];
                }
                $polyline_options = $path['polyline_options'] ?? '';
                $html .= '
                var polylineOptions = ' . json_encode($polyline_options) . ';
                if (polylineOptions == "")
                    polylineOptions = {};
                polylineOptions.path = ' . json_encode($locs) . ';
                var polyline = new google.maps.Polyline(polylineOptions);
                polyline.setMap(map);
';
            }
        }

        // Karte mit Routen über die Routes API (Route.computeRoutes())
        if ($directions != '' && $this->ReadPropertyBoolean('use_routes_api')) {
            $html .= $this->DynamicMapRoutesJS($directions);
            $directions = '';
        }

        // Karte mit Routen über die Directions API (DirectionsService)
        if ($directions != '') {
            $request = [];
            if (isset($directions['origin'])) {
                if (isset($directions['origin']['lat']) && isset($directions['origin']['lng'])) {
                    $lat = $this->format_float((float) $directions['origin']['lat'], 6);
                    $lng = $this->format_float((float) $directions['origin']['lng'], 6);
                    $origin = $lat . ',' . $lng;
                } else {
                    $origin = $directions['origin'];
                }
                $request['origin'] = $origin;
            }
            if (isset($directions['destination'])) {
                if (isset($directions['destination']['lat']) && isset($directions['destination']['lng'])) {
                    $lat = $this->format_float((float) $directions['destination']['lat'], 6);
                    $lng = $this->format_float((float) $directions['destination']['lng'], 6);
                    $destination = $lat . ',' . $lng;
                } else {
                    $destination = $directions['destination'];
                }
                $request['destination'] = $destination;
            }

            $travelMode = strtoupper($this->GetArrayElem($directions, 'travelMode', 'DRIVING'));
            if (in_array($travelMode, ['DRIVING', 'BICYCLING', 'TRANSIT', 'WALKING']) == false) {
                $this->LogMessage(__FUNCTION__ . ': unknown travelMode "' . $travelMode . '"', KL_WARNING);
                $travelMode = 'DRIVING';
            }
            $request['travelMode'] = $travelMode;

            if (isset($directions['waypoints'])) {
                $request['waypoints'] = $directions['waypoints'];
                if (isset($directions['optimizeWaypoints'])) {
                    $request['optimizeWaypoints'] = $directions['optimizeWaypoints'];
                }
            }

            $request['provideRouteAlternatives'] = (bool) $this->GetArrayElem($directions, 'provideRouteAlternatives', false);

            $request['avoidTolls'] = (bool) $this->GetArrayElem($directions, 'avoidTolls', false);
            $request['avoidFerries'] = (bool) $this->GetArrayElem($directions, 'avoidFerries', false);
            $request['avoidHighways'] = (bool) $this->GetArrayElem($directions, 'avoidHighways', false);

            if ($travelMode == 'DRIVING' && isset($directions['drivingOptions'])) {
                $o = $directions['drivingOptions'];
                if (isset($o['departureTime'])) {
                    if (is_numeric($o['departureTime'])) {
                        $t = $o['departureTime'];
                        $o['departureTime'] = date('r', $t);
                    }
                } else {
                    $o['departureTime'] = date('r');
                }
                $request['drivingOptions'] = $o;
            }
            if ($travelMode == 'TRANSIT' && isset($directions['transitOptions'])) {
                $o = $directions['transitOptions'];
                if (isset($o['arrivalTime'])) {
                    if (is_numeric($o['arrivalTime'])) {
                        $t = $o['arrivalTime'];
                        $o['arrivalTime'] = date('r', $t);
                    }
                } elseif (isset($o['departureTime'])) {
                    if (is_numeric($o['departureTime'])) {
                        $t = $o['departureTime'];
                        $o['departureTime'] = date('r', $t);
                    }
                } else {
                    $o['departureTime'] = date('r');
                }
                if (isset($o['modes'])) {
                    $md = [];
                    foreach ($o['modes'] as $m) {
                        $md[] = strtoupper($m);
                    }
                    $o['modes'] = $md;
                }
                if (isset($o['routingPreference'])) {
                    $o['routingPreference'] = strtoupper($o['routingPreference']);
                }
                $request['transitOptions'] = $o;
            }

            $html .= '
            var directionsService = new google.maps.DirectionsService();
            var directionsRenderer = new google.maps.DirectionsRenderer();
            directionsRenderer.setMap(map);
            var request = ' . json_encode($request) . ';';
            if (isset($request['drivingOptions']['departureTime'])) {
                $html .= '
            request["drivingOptions"]["departureTime"] = new Date(' . json_encode((string) $request['drivingOptions']['departureTime']) . ');';
            }
            if (isset($request['transitOptions']['arrivalTime'])) {
                $html .= '
            request["transitOptions"]["arrivalTime"] = new Date(' . json_encode((string) $request['transitOptions']['arrivalTime']) . ');';
            }
            if (isset($request['transitOptions']['departureTime'])) {
                $html .= '
            request["transitOptions"]["departureTime"] = new Date(' . json_encode((string) $request['transitOptions']['departureTime']) . ');';
            }
            $html .= '
            directionsService.route(request, function(result, status) {
                if (status == "OK") {
                    directionsRenderer.setDirections(result);
                }
            });
';
        }

        if ($layers != '') {
            foreach ($layers as $layer) {
                switch ($layer) {
                    case 'traffic':
                        $html .= '
                var trafficLayer = new google.maps.TrafficLayer();
                trafficLayer.setMap(map);
';
                        break;
                    case 'transit':
                        $html .= '
                var transitLayer = new google.maps.TransitLayer();
                transitLayer.setMap(map);
';
                        break;

                    case 'bike':
                        $html .= '
                var bikeLayer = new google.maps.BicyclingLayer();
                bikeLayer.setMap(map);
';
                        break;
                    default:
                        break;
                }
            }
        }

        // Fussbereich
        $html .= '
            }
        </script>
        <script async defer src="https://maps.googleapis.com/maps/api/js?key=' . $api_key . '&callback=initialize"></script>
    </body>
</html>
';

        return $html;
    }

    public function GenerateStaticMap(string $data): string
    {
        $url_maxlen = self::$STATICMAP_URL_MAXLEN;
        if ($this->ReadPropertyString('signing_secret') != '') {
            // Platz für '&signature=' und 28 Zeichen Signatur
            $url_maxlen -= 39;
        }

        $url = 'https://maps.googleapis.com/maps/api/staticmap?key=';

        $api_key = $this->ReadPropertyString('api_key');
        if ($api_key != '') {
            $url .= $api_key;
        }

        $map = $this->DecodeMapData(__FUNCTION__, $data);
        if ($map === false) {
            return '';
        }
        $this->SendDebug(__FUNCTION__, 'map=' . print_r($map, true), 0);

        $msg = '';

        $center = $map['center'] ?? $this->GetMyLocation();
        $lat = $this->format_float((float) $center['lat'], 6);
        $lng = $this->format_float((float) $center['lng'], 6);
        $url .= '&center=' . rawurlencode($lat . ',' . $lng);

        foreach (['zoom', 'size', 'scale', 'maptype'] as $key) {
            if (isset($map[$key])) {
                $url .= '&' . $key . '=' . rawurlencode((string) $map[$key]);
            }
        }

        if (isset($map['styles']) && is_array($map['styles'])) {
            $styles = $map['styles'];
            foreach ($styles as $style) {
                $s = '';
                foreach (['feature', 'color'] as $key) {
                    if (isset($style[$key])) {
                        if ($s != '') {
                            $s .= '|';
                        }
                        $s .= $key . ':' . $style[$key];
                    }
                }
                $url .= '&style=' . rawurlencode($s);
            }
            $msg .= ($msg != '' ? ', ' : '') . 'n_styles=' . count($styles);
        }

        if (isset($map['markers']) && is_array($map['markers'])) {
            $markers = $map['markers'];
            foreach ($markers as $marker) {
                $s = '';
                foreach (['color', 'label', 'size'] as $key) {
                    if (isset($marker[$key])) {
                        if ($s != '') {
                            $s .= '|';
                        }
                        $s .= $key . ':' . $marker[$key];
                    }
                }
                if (isset($marker['points'])) {
                    $points = $marker['points'];
                    foreach ($points as $point) {
                        $lat = $this->format_float((float) $point['lat'], 6);
                        $lng = $this->format_float((float) $point['lng'], 6);
                        if ($s != '') {
                            $s .= '|';
                        }
                        $s .= $lat . ',' . $lng;
                    }
                }
                $url .= '&markers=' . rawurlencode($s);
            }
            $msg .= ($msg != '' ? ', ' : '') . 'n_markers=' . count($markers);
        }

        if (isset($map['paths']) && is_array($map['paths'])) {
            $paths = $map['paths'];
            $restrict_points = (bool) ($map['restrict_points'] ?? false);
            $skip_points = max(1, (int) ($map['skip_points'] ?? 1));
            $total_points = 0;
            $used_points = 0;
            foreach ($paths as $path) {
                $l_url = strlen($url) + strlen('&path=');
                $s = '';
                foreach (['color', 'weight'] as $key) {
                    if (isset($path[$key])) {
                        if ($s != '') {
                            $s .= '|';
                        }
                        $s .= $key . ':' . $path[$key];
                    }
                }
                $l_s = strlen(rawurlencode($s));
                if ($restrict_points && (($l_url + $l_s) > $url_maxlen)) {
                    continue;
                }
                if (isset($path['points']) && is_array($path['points'])) {
                    $points = $path['points'];
                    $total_points += count($points);
                    $n = 0;
                    foreach ($points as $point) {
                        if ($n++ % $skip_points) {
                            continue;
                        }
                        $used_points++;
                        $lat = $this->format_float((float) $point['lat'], 6);
                        $lng = $this->format_float((float) $point['lng'], 6);
                        $r = ($s != '' ? '|' : '') . $lat . ',' . $lng;
                        if ($restrict_points && (($l_url + $l_s + strlen(rawurlencode($r))) > $url_maxlen)) {
                            break;
                        }
                        $s .= $r;
                        $l_s = strlen(rawurlencode($s));
                    }
                }
                $url .= '&path=' . rawurlencode($s);
            }
            $msg .= ($msg != '' ? ', ' : '') . 'n_paths=' . count($paths) . ', n_points=' . $total_points;
            if ($total_points != $used_points) {
                $msg .= '(used=' . $used_points . ')';
            }
        }
        $this->SendDebug(__FUNCTION__, $msg, 0);
        $l_url = strlen($url);
        if ($l_url > $url_maxlen) {
            $this->SendDebug(__FUNCTION__, 'size of url=' . $l_url . ' exceeded, max=' . $url_maxlen . ', url=' . $this->MaskApiKey($url), 0);
            $this->LogMessage(__FUNCTION__ . ': size of url=' . $l_url . ' exceeded, max=' . $url_maxlen, KL_WARNING);
            $url = '';
        } else {
            $url = $this->SignUrl($url);
            $this->SendDebug(__FUNCTION__, 'size of url=' . strlen($url) . ', url=' . $this->MaskApiKey($url), 0);
        }

        return $url;
    }

    public function GenerateEmbededMap(string $data): string
    {
        $api_key = $this->ReadPropertyString('api_key');
        if ($api_key == '') {
            $this->LogMessage(__FUNCTION__ . ': a valid API-Key is required', KL_WARNING);
            return '';
        }

        $map = $this->DecodeMapData(__FUNCTION__, $data);
        if ($map === false) {
            return '';
        }

        // basic_mode: directions, place, search, view, streetview
        $basic_mode = (string) ($map['basic_mode'] ?? 'directions');

        $url = 'https://www.google.com/maps/embed/v1/' . $basic_mode . '?key=' . $api_key;

        if ($basic_mode == 'directions') {
            if (isset($map['origin'])) {
                if (isset($map['origin']['lat']) && isset($map['origin']['lng'])) {
                    $lat = $this->format_float((float) $map['origin']['lat'], 6);
                    $lng = $this->format_float((float) $map['origin']['lng'], 6);
                    $origin = $lat . ',' . $lng;
                } else {
                    $origin = $map['origin'];
                }
                $url .= '&origin=' . rawurlencode($origin);
            }

            if (isset($map['destination'])) {
                if (isset($map['destination']['lat']) && isset($map['destination']['lng'])) {
                    $lat = $this->format_float((float) $map['destination']['lat'], 6);
                    $lng = $this->format_float((float) $map['destination']['lng'], 6);
                    $destination = $lat . ',' . $lng;
                } else {
                    $destination = $map['destination'];
                }
                $url .= '&destination=' . rawurlencode($destination);
            }

            // avoid : tolls, ferries, highways
            $avoid = $map['avoid'] ?? '';
            if ($avoid != '' && $avoid != []) {
                $url .= '&avoid=' . rawurlencode(implode('|', (array) $avoid));
            }

            // mode : driving, walking, bicycling, transit, flying
            if (isset($map['mode'])) {
                $url .= '&mode=' . rawurlencode((string) $map['mode']);
            }
        } else {
            $this->LogMessage(__FUNCTION__ . ': unsupported basic-mode "' . $basic_mode . '"', KL_WARNING);
            $url = '';
        }

        return $url;
    }

    public function GetDistanceMatrix(string $data): string
    {
        $api_key = $this->GetServerApiKey();
        if ($api_key == '') {
            $this->LogMessage(__FUNCTION__ . ': a valid API-Key is required', KL_WARNING);
            return '';
        }

        $map = $this->DecodeMapData(__FUNCTION__, $data);
        if ($map === false) {
            return '';
        }

        if ($this->ReadPropertyBoolean('use_routes_api')) {
            return $this->RouteMatrix2DistanceMatrix($map, $this->CallRouteMatrix($map, $api_key));
        }

        $url = 'https://maps.googleapis.com/maps/api/distancematrix/json?key=' . $api_key;

        // language: en, de, ...
        $url .= '&language=de';

        // units: imperial, metric
        $url .= '&units=metric';

        if (isset($map['origin'])) {
            if (isset($map['origin']['lat']) && isset($map['origin']['lng'])) {
                $lat = $this->format_float((float) $map['origin']['lat'], 6);
                $lng = $this->format_float((float) $map['origin']['lng'], 6);
                $origin = $lat . ',' . $lng;
            } else {
                $origin = $map['origin'];
            }
            $url .= '&origins=' . rawurlencode($origin);
        }

        if (isset($map['destination'])) {
            if (isset($map['destination']['lat']) && isset($map['destination']['lng'])) {
                $lat = $this->format_float((float) $map['destination']['lat'], 6);
                $lng = $this->format_float((float) $map['destination']['lng'], 6);
                $destination = $lat . ',' . $lng;
            } else {
                $destination = $map['destination'];
            }
            $url .= '&destinations=' . rawurlencode($destination);
        }

        // avoid : tolls, ferries, highways
        $avoid = $map['avoid'] ?? '';
        if ($avoid != '' && $avoid != []) {
            $url .= '&avoid=' . rawurlencode(implode('|', (array) $avoid));
        }

        // mode : driving, walking, bicycling, transit, flying
        if (isset($map['mode'])) {
            $url .= '&mode=' . rawurlencode((string) $map['mode']);
        }

        // arrival_time: unix-timestamp UTC
        if (isset($map['arrival_time'])) {
            $url .= '&arrival_time=' . rawurlencode((string) $map['arrival_time']);
        }

        // departure_time: unix-timestamp UTC
        if (isset($map['departure_time'])) {
            $url .= '&departure_time=' . rawurlencode((string) $map['departure_time']);
        }

        // traffic_model: best_guess, pessimistic, optimistic
        if (isset($map['traffic_model'])) {
            $url .= '&traffic_model=' . rawurlencode((string) $map['traffic_model']);
        }

        // transit_mode: bus, subway, train, tram, rail
        $transit_mode = $map['transit_mode'] ?? '';
        if ($transit_mode != '' && $transit_mode != []) {
            $url .= '&transit_mode=' . rawurlencode(implode('|', (array) $transit_mode));
        }

        // transit_routing_preference: less_walking, fewer_transfers
        $transit_routing_preference = $map['transit_routing_preference'] ?? '';
        if ($transit_routing_preference != '' && $transit_routing_preference != []) {
            $url .= '&transit_routing_preference=' . rawurlencode(implode('|', (array) $transit_routing_preference));
        }

        if ($this->do_HttpRequest($url, $result) == false) {
            return '';
        }
        return (string) $result;
    }
    // wie GetDistanceMatrix(), aber über die Routes API und mit deren unveränderter Antwort (JSON-Liste der Elemente)
    public function GetRouteMatrix(string $data): string
    {
        $api_key = $this->GetServerApiKey();
        if ($api_key == '') {
            $this->LogMessage(__FUNCTION__ . ': a valid API-Key is required', KL_WARNING);
            return '';
        }

        $map = $this->DecodeMapData(__FUNCTION__, $data);
        if ($map === false) {
            return '';
        }

        $r = $this->CallRouteMatrix($map, $api_key);
        return $r['ok'] ? $r['body'] : '';
    }

    private function RouteMatrixWaypoint($point)
    {
        if (is_array($point) && isset($point['lat']) && isset($point['lng'])) {
            return [
                'location' => [
                    'latLng' => [
                        'latitude'  => (float) $point['lat'],
                        'longitude' => (float) $point['lng'],
                    ],
                ],
            ];
        }
        return ['address' => (string) $point];
    }

    private function RouteMatrixPoint2String($point)
    {
        if (is_array($point) && isset($point['lat']) && isset($point['lng'])) {
            return $this->format_float((float) $point['lat'], 6) . ',' . $this->format_float((float) $point['lng'], 6);
        }
        return (string) $point;
    }

    // Abfrage computeRouteMatrix der Routes API; die Angaben in $map entsprechen denen von GetDistanceMatrix()
    //   Ergebnis: ['ok' => bool, 'traffic' => bool, 'body' => Antwort (JSON)]
    private function CallRouteMatrix(array $map, string $api_key)
    {
        $modes = [
            'driving'   => 'DRIVE',
            'walking'   => 'WALK',
            'bicycling' => 'BICYCLE',
            'transit'   => 'TRANSIT',
        ];
        $mode = strtolower((string) ($map['mode'] ?? 'driving'));
        $travelMode = $modes[$mode] ?? 'DRIVE';

        $origin = ['waypoint' => $this->RouteMatrixWaypoint($map['origin'] ?? '')];
        $modifiers = [];
        foreach ((array) ($map['avoid'] ?? []) as $avoid) {
            switch ($avoid) {
                case 'tolls':
                    $modifiers['avoidTolls'] = true;
                    break;
                case 'highways':
                    $modifiers['avoidHighways'] = true;
                    break;
                case 'ferries':
                    $modifiers['avoidFerries'] = true;
                    break;
            }
        }
        if ($modifiers != []) {
            $origin['routeModifiers'] = $modifiers;
        }

        $request = [
            'origins'      => [$origin],
            'destinations' => [
                ['waypoint' => $this->RouteMatrixWaypoint($map['destination'] ?? '')],
            ],
            'travelMode'   => $travelMode,
            'languageCode' => 'de',
            'units'        => 'METRIC',
        ];

        $traffic = false;
        $departure_time = $map['departure_time'] ?? '';
        if ($departure_time != '') {
            $ts = $departure_time == 'now' ? time() : (int) $departure_time;
            if ($travelMode == 'DRIVE') {
                // verkehrsabhängige Reisedauer (entspricht duration_in_traffic der Distance Matrix API)
                $traffic = true;
                if (isset($map['traffic_model'])) {
                    $request['routingPreference'] = 'TRAFFIC_AWARE_OPTIMAL';
                    $request['trafficModel'] = strtoupper((string) $map['traffic_model']);
                } else {
                    $request['routingPreference'] = 'TRAFFIC_AWARE';
                }
            }
            if ($ts > time() || $travelMode == 'TRANSIT') {
                $request['departureTime'] = gmdate('Y-m-d\TH:i:s\Z', $ts);
            }
        }

        if ($travelMode == 'TRANSIT') {
            if (isset($map['arrival_time']) && isset($request['departureTime']) == false) {
                $request['arrivalTime'] = gmdate('Y-m-d\TH:i:s\Z', (int) $map['arrival_time']);
            }
            $transit_modes = [
                'bus'    => 'BUS',
                'subway' => 'SUBWAY',
                'train'  => 'TRAIN',
                'tram'   => 'LIGHT_RAIL',
                'rail'   => 'RAIL',
            ];
            $prefs = [];
            foreach ((array) ($map['transit_mode'] ?? []) as $tm) {
                if (isset($transit_modes[$tm])) {
                    $prefs['allowedTravelModes'][] = $transit_modes[$tm];
                }
            }
            $trp = (string) ($map['transit_routing_preference'] ?? '');
            if ($trp != '') {
                $prefs['routingPreference'] = strtoupper($trp);
            }
            if ($prefs != []) {
                $request['transitPreferences'] = $prefs;
            }
        } elseif (isset($map['arrival_time'])) {
            $this->SendDebug(__FUNCTION__, '"arrival_time" is only supported with mode "transit", ignored', 0);
        }

        $url = 'https://routes.googleapis.com/distanceMatrix/v2:computeRouteMatrix';
        $headers = [
            'Content-Type: application/json',
            'X-Goog-Api-Key: ' . $api_key,
            'X-Goog-FieldMask: originIndex,destinationIndex,status,condition,distanceMeters,duration,staticDuration,localizedValues',
        ];
        $ok = $this->do_HttpRequest($url, $result, '', (string) json_encode($request), $headers);
        $this->SendDebug(__FUNCTION__, 'result=' . $result, 0);

        return [
            'ok'      => $ok,
            'traffic' => $traffic,
            'body'    => (string) $result,
        ];
    }

    // Antwort der Routes API in das Format der Distance Matrix API umsetzen, damit bestehende Scripte weiterlaufen
    private function RouteMatrix2DistanceMatrix(array $map, array $r)
    {
        $jdata = @json_decode($r['body'], true);

        if ($r['ok'] == false || is_array($jdata) == false || isset($jdata['error'])) {
            $states = [
                'PERMISSION_DENIED'  => 'REQUEST_DENIED',
                'UNAUTHENTICATED'    => 'REQUEST_DENIED',
                'INVALID_ARGUMENT'   => 'INVALID_REQUEST',
                'RESOURCE_EXHAUSTED' => 'OVER_QUERY_LIMIT',
            ];
            $err_status = (string) $this->GetArrayElem($jdata, 'error.status', '');
            $err_message = (string) $this->GetArrayElem($jdata, 'error.message', '');
            if ($err_status == '' && $err_message == '') {
                return '';
            }
            $ret = [
                'destination_addresses' => [],
                'origin_addresses'      => [],
                'rows'                  => [],
                'status'                => $states[$err_status] ?? 'UNKNOWN_ERROR',
                'error_message'         => $err_message,
            ];
            return (string) json_encode($ret, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $secs = function ($s)
        {
            return (int) round((float) rtrim((string) $s, 's'));
        };

        $element = ['status' => 'NOT_FOUND'];
        foreach ($jdata as $e) {
            if ((int) ($e['originIndex'] ?? 0) != 0 || (int) ($e['destinationIndex'] ?? 0) != 0) {
                continue;
            }
            $condition = (string) ($e['condition'] ?? '');
            if ($condition == 'ROUTE_EXISTS') {
                $element = [
                    'distance' => [
                        'text'  => (string) $this->GetArrayElem($e, 'localizedValues.distance.text', ''),
                        'value' => (int) ($e['distanceMeters'] ?? 0),
                    ],
                    'duration' => [
                        'text'  => (string) $this->GetArrayElem($e, 'localizedValues.staticDuration.text', ''),
                        'value' => $secs($e['staticDuration'] ?? ($e['duration'] ?? '0s')),
                    ],
                ];
                if ($r['traffic']) {
                    $element['duration_in_traffic'] = [
                        'text'  => (string) $this->GetArrayElem($e, 'localizedValues.duration.text', ''),
                        'value' => $secs($e['duration'] ?? '0s'),
                    ];
                }
                $element['status'] = 'OK';
            } elseif ($condition == 'ROUTE_NOT_FOUND') {
                $element = ['status' => 'ZERO_RESULTS'];
            } else {
                $element = ['status' => 'NOT_FOUND'];
                $msg = (string) $this->GetArrayElem($e, 'status.message', '');
                if ($msg != '') {
                    $element['error_message'] = $msg;
                }
            }
        }

        $ret = [
            // die Routes API liefert keine aufgelösten Adressen, daher die Angaben der Anfrage
            'destination_addresses' => [$this->RouteMatrixPoint2String($map['destination'] ?? '')],
            'origin_addresses'      => [$this->RouteMatrixPoint2String($map['origin'] ?? '')],
            'rows'                  => [
                ['elements' => [$element]],
            ],
            'status'                => 'OK',
        ];
        return (string) json_encode($ret, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    // Punkt der dynamischen Karte: Adresse (string) oder ['lat' => ..., 'lng' => ...] (LatLngLiteral)
    private function DynamicMapPoint($point)
    {
        if (is_array($point) && isset($point['lat']) && isset($point['lng'])) {
            return [
                'lat' => (float) $this->format_float((float) $point['lat'], 6),
                'lng' => (float) $this->format_float((float) $point['lng'], 6),
            ];
        }
        return (string) $point;
    }

    // JavaScript für eine Route in der dynamischen Karte über die Routes API; die Angaben in $directions entsprechen
    //   denen der Directions API (DirectionsRequest) und werden auf ComputeRoutesRequest umgesetzt
    private function DynamicMapRoutesJS(array $directions)
    {
        $request = [];
        $request['origin'] = $this->DynamicMapPoint($directions['origin'] ?? '');
        $request['destination'] = $this->DynamicMapPoint($directions['destination'] ?? '');

        $travelMode = strtoupper((string) $this->GetArrayElem($directions, 'travelMode', 'DRIVING'));
        if (in_array($travelMode, ['DRIVING', 'BICYCLING', 'TRANSIT', 'WALKING']) == false) {
            $this->LogMessage(__FUNCTION__ . ': unknown travelMode "' . $travelMode . '"', KL_WARNING);
            $travelMode = 'DRIVING';
        }
        $request['travelMode'] = $travelMode;

        $fields = ['path', 'legs', 'viewport'];

        $intermediates = [];
        foreach ((array) ($directions['waypoints'] ?? []) as $waypoint) {
            $intermediates[] = [
                'location' => $this->DynamicMapPoint($waypoint['location'] ?? ''),
                'via'      => (bool) ($waypoint['stopover'] ?? true) == false,
            ];
        }
        if ($intermediates != []) {
            $request['intermediates'] = $intermediates;
            if ((bool) ($directions['optimizeWaypoints'] ?? false)) {
                $request['optimizeWaypointOrder'] = true;
                $fields[] = 'optimizedIntermediateWaypointIndices';
            }
        } elseif ((bool) $this->GetArrayElem($directions, 'provideRouteAlternatives', false)) {
            $request['computeAlternativeRoutes'] = true;
        }

        $dates = [];
        $traffic_model = '';
        if ($travelMode == 'DRIVING') {
            $modifiers = [];
            foreach (['avoidTolls', 'avoidFerries', 'avoidHighways'] as $key) {
                if ((bool) $this->GetArrayElem($directions, $key, false)) {
                    $modifiers[$key] = true;
                }
            }
            if ($modifiers != []) {
                $request['routeModifiers'] = $modifiers;
            }
            if (isset($directions['drivingOptions'])) {
                $o = $directions['drivingOptions'];
                $request['routingPreference'] = 'TRAFFIC_AWARE';
                if (isset($o['trafficModel'])) {
                    $models = [
                        'bestguess'   => 'BEST_GUESS',
                        'best_guess'  => 'BEST_GUESS',
                        'pessimistic' => 'PESSIMISTIC',
                        'optimistic'  => 'OPTIMISTIC',
                    ];
                    $model = $models[strtolower((string) $o['trafficModel'])] ?? '';
                    if ($model != '') {
                        $request['routingPreference'] = 'TRAFFIC_AWARE_OPTIMAL';
                        // der Wert wird im Browser über die Konstante google.maps.TrafficModel gesetzt (siehe unten)
                        $traffic_model = $model;
                    }
                }
                // eine Abfahrtszeit in der Vergangenheit lehnt die Routes API ab, ohne Angabe gilt "jetzt"
                if (isset($o['departureTime']) && is_numeric($o['departureTime']) && (int) $o['departureTime'] > time() + 60) {
                    $dates['departureTime'] = (int) $o['departureTime'];
                }
            }
        }
        if ($travelMode == 'TRANSIT' && isset($directions['transitOptions'])) {
            $o = $directions['transitOptions'];
            if (isset($o['arrivalTime']) && is_numeric($o['arrivalTime'])) {
                $dates['arrivalTime'] = (int) $o['arrivalTime'];
            } elseif (isset($o['departureTime']) && is_numeric($o['departureTime'])) {
                $dates['departureTime'] = (int) $o['departureTime'];
            }
            $pref = [];
            $modes = [
                'bus'    => 'BUS',
                'rail'   => 'RAIL',
                'subway' => 'SUBWAY',
                'train'  => 'TRAIN',
                'tram'   => 'LIGHT_RAIL',
            ];
            foreach ((array) ($o['modes'] ?? []) as $m) {
                $m = $modes[strtolower((string) $m)] ?? '';
                if ($m != '') {
                    $pref['allowedTransitModes'][] = $m;
                }
            }
            if (isset($o['routingPreference'])) {
                $pref['routingPreference'] = strtoupper((string) $o['routingPreference']);
            }
            if ($pref != []) {
                $request['transitPreference'] = $pref;
            }
        }

        $request['fields'] = $fields;

        $polyline_options = $directions['polyline_options'] ?? [];
        if (is_array($polyline_options) == false || $polyline_options == []) {
            $polyline_options = new stdClass();
        }

        $this->SendDebug(__FUNCTION__, 'request=' . json_encode($request) . ', dates=' . json_encode($dates), 0);

        $js = '
            google.maps.importLibrary("routes").then(function(lib) {
                var request = ' . json_encode($request) . ';';
        foreach ($dates as $key => $ts) {
            $js .= '
                request["' . $key . '"] = new Date(' . ($ts * 1000) . ');';
        }
        if ($traffic_model != '') {
            $js .= '
                request["trafficModel"] = (google.maps.TrafficModel && google.maps.TrafficModel[' . json_encode($traffic_model) . ']) || ' . json_encode($traffic_model) . ';';
        }
        $js .= '
                return lib.Route.computeRoutes(request);
            }).then(function(result) {
                var routes = result.routes || [];
                if (routes.length == 0) {
                    console.warn("computeRoutes: no route found");
                    return;
                }
                var polylineOptions = ' . json_encode($polyline_options) . ';
                // Alternativen blasser, die eigentliche Route zuletzt (liegt oben)
                for (var r = routes.length - 1; r >= 0; r--) {
                    var opts = Object.assign({}, polylineOptions);
                    if (r > 0) {
                        opts.strokeOpacity = 0.4;
                    }
                    routes[r].createPolylines({ polylineOptions: opts }).forEach(function(polyline) {
                        polyline.setMap(map);
                    });
                }
                var route = routes[0];
                var coord = function(p) {
                    return {
                        lat: typeof p.lat == "function" ? p.lat() : p.lat,
                        lng: typeof p.lng == "function" ? p.lng() : p.lng
                    };
                };
                // Markierungen A, B, ... am Start, an den Zwischenzielen und am Ziel
                var points = [];
                (route.legs || []).forEach(function(leg, i) {
                    if (leg.path && leg.path.length) {
                        if (i == 0) {
                            points.push(leg.path[0]);
                        }
                        points.push(leg.path[leg.path.length - 1]);
                    }
                });
                if (points.length == 0 && route.path && route.path.length) {
                    points.push(route.path[0]);
                    points.push(route.path[route.path.length - 1]);
                }
                points.forEach(function(p, i) {
                    new google.maps.Marker({ position: coord(p), map: map, label: String.fromCharCode(65 + i) });
                });
                if (route.viewport) {
                    map.fitBounds(route.viewport);
                } else if (route.path && route.path.length) {
                    var bounds = new google.maps.LatLngBounds();
                    route.path.forEach(function(p) {
                        bounds.extend(coord(p));
                    });
                    map.fitBounds(bounds);
                }
            }).catch(function(e) {
                console.error("computeRoutes failed", e);
                // Hinweis in der Karte, sonst bleibt die Karte ohne erkennbaren Grund ohne Route
                var div = document.createElement("div");
                div.style.cssText = "background:#fff;color:#c00;font:13px sans-serif;padding:4px 8px;margin:8px;border-radius:4px;box-shadow:0 1px 4px rgba(0,0,0,.3)";
                div.textContent = "Route: " + ((e && e.message) ? e.message : String(e));
                map.controls[google.maps.ControlPosition.TOP_CENTER].push(div);
            });
';
        return $js;
    }
}
