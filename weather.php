<?php
/**
 * 心斋 · 侧栏当地天气（同源接口，避免前端跨域/跨境接口不稳定）
 * 访客 IP 定位城市 → Open-Meteo 当前天气；失败时回退遵义；结果做本地缓存。
 */
date_default_timezone_set('Asia/Shanghai');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=300');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function xz_weather_http($url, $timeout = 4) {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => 'XinzhaiWeather/1.0 (+https://www.xinzhai.work/)',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ));
        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($raw !== false && $code >= 200 && $code < 300) ? $raw : null;
    }
    $ctx = stream_context_create(array(
        'http' => array('timeout' => $timeout, 'header' => "User-Agent: XinzhaiWeather/1.0\r\n"),
        'ssl' => array('verify_peer' => true, 'verify_peer_name' => true),
    ));
    $raw = @file_get_contents($url, false, $ctx);
    return $raw !== false ? $raw : null;
}

function xz_weather_json($url, $timeout = 4) {
    $raw = xz_weather_http($url, $timeout);
    if ($raw === null) return null;
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
}

function xz_weather_cache_dir() {
    $dir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'xinzhai_weather';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    return is_dir($dir) && is_writable($dir) ? $dir : '';
}

function xz_weather_cache_read($name) {
    $dir = xz_weather_cache_dir();
    if ($dir === '') return null;
    $file = $dir . DIRECTORY_SEPARATOR . sha1($name) . '.json';
    if (!is_file($file)) return null;
    $data = json_decode(@file_get_contents($file), true);
    return is_array($data) && isset($data['ts'], $data['data']) ? $data : null;
}

function xz_weather_cache_write($name, $data) {
    $dir = xz_weather_cache_dir();
    if ($dir === '') return;
    $file = $dir . DIRECTORY_SEPARATOR . sha1($name) . '.json';
    @file_put_contents($file, json_encode(array('ts' => time(), 'data' => $data), JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function xz_valid_public_ip($ip) {
    if (!is_string($ip) || $ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) return false;
    return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
}

function xz_client_ip() {
    $remote = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    if (xz_valid_public_ip($remote)) return $remote;
    foreach (array('HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR') as $key) {
        if (empty($_SERVER[$key])) continue;
        foreach (explode(',', $_SERVER[$key]) as $part) {
            $ip = trim($part);
            if (xz_valid_public_ip($ip)) return $ip;
        }
    }
    return '';
}

function xz_weather_map($code, $isDay = 1) {
    $code = (int) $code;
    if ($code === 0) return array($isDay ? '晴' : '晴夜', $isDay ? 'sun' : 'moon');
    if ($code === 1) return array('晴间多云', 'cloud-sun');
    if ($code === 2) return array('多云', 'cloud-sun');
    if ($code === 3) return array('阴', 'cloud');
    if ($code === 45 || $code === 48) return array('有雾', 'fog');
    if (in_array($code, array(51, 53, 55), true)) return array('毛毛雨', 'rain');
    if (in_array($code, array(56, 57), true)) return array('冻毛毛雨', 'rain');
    if (in_array($code, array(61, 63), true)) return array('小雨', 'rain');
    if ($code === 65) return array('大雨', 'rain');
    if (in_array($code, array(66, 67), true)) return array('冻雨', 'rain');
    if ($code === 71 || $code === 73) return array('降雪', 'snow');
    if ($code === 75) return array('大雪', 'snow');
    if ($code === 77) return array('雪粒', 'snow');
    if (in_array($code, array(80, 81), true)) return array('阵雨', 'rain');
    if ($code === 82) return array('强阵雨', 'rain');
    if (in_array($code, array(85, 86), true)) return array('阵雪', 'snow');
    if ($code === 95) return array('雷阵雨', 'storm');
    if ($code === 96 || $code === 99) return array('雷雨冰雹', 'storm');
    return array('多云', 'cloud');
}

function xz_weather_response($payload) {
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$fallback = array('city' => '遵义', 'region' => '贵州', 'lat' => 27.725, 'lon' => 106.927);
$geo = null;

/* 1. 设备定位（前端 Geolocation 取得的经纬度）优先：坐标反查城市名 */
$latParam = isset($_GET['lat']) ? trim((string) $_GET['lat']) : '';
$lonParam = isset($_GET['lon']) ? trim((string) $_GET['lon']) : '';
if ($latParam !== '' && $lonParam !== '' && is_numeric($latParam) && is_numeric($lonParam)) {
    $gLat = (float) $latParam;
    $gLon = (float) $lonParam;
    if ($gLat >= -90 && $gLat <= 90 && $gLon >= -180 && $gLon <= 180) {
        $gLat = round($gLat, 2);
        $gLon = round($gLon, 2);
        $revKey = 'rev:' . $gLat . ',' . $gLon;
        $cachedRev = xz_weather_cache_read($revKey);
        if ($cachedRev && (time() - $cachedRev['ts']) < 604800) {
            $geo = $cachedRev['data'];
        } else {
            $r = xz_weather_json('https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=' . rawurlencode((string) $gLat) . '&longitude=' . rawurlencode((string) $gLon) . '&localityLanguage=zh', 4);
            if (is_array($r)) {
                $rcity = trim((string) (!empty($r['city']) ? $r['city'] : ''));
                $rlocal = trim((string) (!empty($r['locality']) ? $r['locality'] : ''));
                $rregion = trim((string) (!empty($r['principalSubdivision']) ? $r['principalSubdivision'] : ''));
                $rname = $rcity !== '' ? $rcity : ($rlocal !== '' ? $rlocal : ($rregion !== '' ? $rregion : '当前位置'));
                $geo = array(
                    'city' => $rname,
                    'region' => $rregion,
                    'lat' => $gLat,
                    'lon' => $gLon,
                );
                xz_weather_cache_write($revKey, $geo);
            } elseif ($cachedRev) {
                $geo = $cachedRev['data'];
            } else {
                $geo = array('city' => '当前位置', 'region' => '', 'lat' => $gLat, 'lon' => $gLon);
            }
        }
    }
}

/* 2. 后台「天气城市」指定城市时按城市名地理编码（设备未授权定位时的回退） */
$cityParam = isset($_GET['city']) ? trim((string) $_GET['city']) : '';
if (!$geo && $cityParam !== '' && strtolower($cityParam) !== 'auto') {
    $cityParam = function_exists('mb_substr') ? mb_substr($cityParam, 0, 30, 'UTF-8') : substr($cityParam, 0, 90);
    $cityKey = 'city:' . strtolower($cityParam);
    $cachedCity = xz_weather_cache_read($cityKey);
    if ($cachedCity && (time() - $cachedCity['ts']) < 604800) {
        $geo = $cachedCity['data'];
    } else {
        $tryNames = array($cityParam);
        if (!preg_match('/[市县区旗]$/u', $cityParam)) $tryNames[] = $cityParam . '市';
        foreach ($tryNames as $tryName) {
            $g = xz_weather_json('https://geocoding-api.open-meteo.com/v1/search?name=' . rawurlencode($tryName) . '&count=1&language=zh&format=json', 4);
            if (is_array($g) && !empty($g['results'][0]) && is_array($g['results'][0])) {
                $r = $g['results'][0];
                if (isset($r['latitude'], $r['longitude']) && is_numeric($r['latitude']) && is_numeric($r['longitude'])) {
                    $geo = array(
                        'city' => trim((string) (!empty($r['name']) ? $r['name'] : $tryName)),
                        'region' => trim((string) (!empty($r['admin1']) ? $r['admin1'] : '')),
                        'lat' => (float) $r['latitude'],
                        'lon' => (float) $r['longitude'],
                    );
                    break;
                }
            }
        }
        if ($geo) xz_weather_cache_write($cityKey, $geo);
        elseif ($cachedCity) $geo = $cachedCity['data'];
    }
    if (!$geo) $geo = $fallback;
}

$ip = $geo ? '' : xz_client_ip();
if (!$geo && $ip !== '') {
    $geoKey = 'geo:' . $ip;
    $cachedGeo = xz_weather_cache_read($geoKey);
    if ($cachedGeo && (time() - $cachedGeo['ts']) < 21600) {
        $geo = $cachedGeo['data'];
    } else {
        $d = xz_weather_json('http://ip-api.com/json/' . rawurlencode($ip) . '?lang=zh-CN&fields=status,country,regionName,city,lat,lon', 3);
        if (is_array($d) && isset($d['status']) && $d['status'] === 'success' && isset($d['lat'], $d['lon']) && is_numeric($d['lat']) && is_numeric($d['lon'])) {
            $geo = array(
                'city' => trim((string) (!empty($d['city']) ? $d['city'] : (!empty($d['regionName']) ? $d['regionName'] : '当地'))),
                'region' => trim((string) (!empty($d['regionName']) ? $d['regionName'] : '')),
                'lat' => (float) $d['lat'],
                'lon' => (float) $d['lon'],
            );
        } else {
            $d = xz_weather_json('https://ipwho.is/' . rawurlencode($ip), 3);
            if (is_array($d) && !empty($d['success']) && isset($d['latitude'], $d['longitude']) && is_numeric($d['latitude']) && is_numeric($d['longitude'])) {
                $city = trim((string) (!empty($d['city']) ? $d['city'] : (!empty($d['region']) ? $d['region'] : '当地')));
                $geo = array(
                    'city' => $city,
                    'region' => trim((string) (!empty($d['region']) ? $d['region'] : '')),
                    'lat' => (float) $d['latitude'],
                    'lon' => (float) $d['longitude'],
                );
            }
        }
        if ($geo) xz_weather_cache_write($geoKey, $geo);
        elseif ($cachedGeo) $geo = $cachedGeo['data'];
    }
}
if (!$geo) $geo = $fallback;

$lat = round((float) $geo['lat'], 3);
$lon = round((float) $geo['lon'], 3);
$weatherKey = 'weather:' . $lat . ',' . $lon;
$cachedWeather = xz_weather_cache_read($weatherKey);
$weather = ($cachedWeather && (time() - $cachedWeather['ts']) < 1800) ? $cachedWeather['data'] : null;

if (!$weather) {
    $url = 'https://api.open-meteo.com/v1/forecast?latitude=' . rawurlencode((string) $lat)
        . '&longitude=' . rawurlencode((string) $lon)
        . '&current=temperature_2m,relative_humidity_2m,apparent_temperature,weather_code,wind_speed_10m,is_day'
        . '&daily=temperature_2m_max,temperature_2m_min&timezone=auto&forecast_days=1';
    $w = xz_weather_json($url, 5);
    if (is_array($w) && isset($w['current']) && is_array($w['current']) && isset($w['current']['temperature_2m'], $w['current']['weather_code'])) {
        $cur = $w['current'];
        $daily = isset($w['daily']) && is_array($w['daily']) ? $w['daily'] : array();
        $isDay = isset($cur['is_day']) ? (int) $cur['is_day'] : 1;
        $mapped = xz_weather_map($cur['weather_code'], $isDay);
        $weather = array(
            'temp' => (int) round((float) $cur['temperature_2m']),
            'feels' => isset($cur['apparent_temperature']) ? (int) round((float) $cur['apparent_temperature']) : null,
            'high' => (isset($daily['temperature_2m_max'][0]) && is_numeric($daily['temperature_2m_max'][0])) ? (int) round((float) $daily['temperature_2m_max'][0]) : null,
            'low' => (isset($daily['temperature_2m_min'][0]) && is_numeric($daily['temperature_2m_min'][0])) ? (int) round((float) $daily['temperature_2m_min'][0]) : null,
            'humidity' => isset($cur['relative_humidity_2m']) ? (int) round((float) $cur['relative_humidity_2m']) : null,
            'wind' => isset($cur['wind_speed_10m']) ? (int) round((float) $cur['wind_speed_10m']) : null,
            'code' => (int) $cur['weather_code'],
            'text' => $mapped[0],
            'icon' => $mapped[1],
            'updated' => date('H:i'),
        );
        xz_weather_cache_write($weatherKey, $weather);
    } elseif ($cachedWeather) {
        $weather = $cachedWeather['data'];
    }
}

if (!$weather) {
    xz_weather_response(array('ok' => false, 'error' => 'weather_unavailable'));
}

xz_weather_response(array(
    'ok' => true,
    'city' => $geo['city'],
    'region' => $geo['region'],
    'temp' => $weather['temp'],
    'feels' => $weather['feels'],
    'high' => $weather['high'],
    'low' => $weather['low'],
    'humidity' => $weather['humidity'],
    'wind' => $weather['wind'],
    'code' => $weather['code'],
    'text' => $weather['text'],
    'icon' => $weather['icon'],
    'updated' => $weather['updated'],
));
