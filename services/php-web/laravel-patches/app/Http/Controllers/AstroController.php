<?php

namespace App\Http\Controllers;

use App\Http\Requests\AstroEventsRequest;

class AstroController extends Controller
{
    public function events(AstroEventsRequest $r)
    {
        $v = $r->validated();
        $lat  = (float) ($v['lat'] ?? 55.7558);
        $lon  = (float) ($v['lon'] ?? 37.6176);
        $days = (int) ($v['days'] ?? 7);

        $appId  = env('ASTRO_APP_ID', '');
        $secret = env('ASTRO_APP_SECRET', '');
        if ($appId === '' || $secret === '') {
            return response()->json(['error' => 'Missing ASTRO_APP_ID/ASTRO_APP_SECRET'], 500);
        }

        // Astronomy API использует Basic Authentication
        $authString = base64_encode("{$appId}:{$secret}");
        
        // Получаем события для Sun и Moon (поддерживаемые тела)
        $now = now('UTC');
        $fromDate = $now->toDateString();
        $toDate = $now->copy()->addDays($days)->toDateString();
        $time = $now->format('H:i:s');
        $elevation = 0; // по умолчанию 0 метров
        
        $allEvents = [];
        $bodies = ['sun', 'moon'];
        
        foreach ($bodies as $body) {
            // Используем /bodies/positions вместо /bodies/events, так как он возвращает данные
            $url = "https://api.astronomyapi.com/api/v2/bodies/positions/{$body}?" . http_build_query([
            'latitude'  => $lat,
            'longitude' => $lon,
                'elevation' => $elevation,
                'from_date' => $fromDate,
                'to_date'   => $toDate,
                'time'      => $time,
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                    'Authorization: Basic ' . $authString,
            ],
            CURLOPT_TIMEOUT        => 25,
        ]);
            $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE) ?: 0;
            $err = curl_error($ch);
        curl_close($ch);

            if ($raw && $code === 200) {
                $json = json_decode($raw, true);
                if ($json) {
                    // Astronomy API возвращает: data.table.rows с entry и cells
                    if (isset($json['data']['table']['rows'])) {
                        foreach ($json['data']['table']['rows'] as $row) {
                            $bodyName = $row['entry']['name'] ?? $body;
                            // Если есть cells с позициями - создаем события из них
                            if (isset($row['cells']) && is_array($row['cells']) && !empty($row['cells'])) {
                                foreach ($row['cells'] as $cell) {
                                    if (is_array($cell)) {
                                        // Извлекаем информацию для события
                                        $date = $cell['date'] ?? '';
                                        $altitude = $cell['position']['horizontal']['altitude']['degrees'] ?? null;
                                        $azimuth = $cell['position']['horizontal']['azimuth']['degrees'] ?? null;
                                        $phase = $cell['extraInfo']['phase']['string'] ?? '';
                                        $magnitude = $cell['extraInfo']['magnitude'] ?? '';
                                        $constellation = $cell['position']['constellation']['name'] ?? '';
                                        
                                        // Формируем описание события
                                        $extraParts = [];
                                        if ($phase) $extraParts[] = 'Фаза: ' . $phase;
                                        if ($magnitude !== '') $extraParts[] = 'Блеск: ' . number_format($magnitude, 2);
                                        if ($constellation) $extraParts[] = 'Созвездие: ' . $constellation;
                                        if ($altitude !== null) $extraParts[] = 'Высота: ' . number_format((float)$altitude, 2) . '°';
                                        if ($azimuth !== null) $extraParts[] = 'Азимут: ' . number_format((float)$azimuth, 2) . '°';
                                        
                                        $allEvents[] = [
                                            'name' => $bodyName,
                                            'type' => 'position',
                                            'when' => $date,
                                            'extra' => implode(', ', $extraParts),
                                        ];
                                    }
                                }
                            } elseif (empty($row['cells']) && isset($row['entry'])) {
                                // Если cells пуст - сообщение
                                $allEvents[] = [
                                    'name' => $bodyName,
                                    'type' => 'info',
                                    'when' => '',
                                    'extra' => 'Нет данных для указанного периода',
                                ];
                            }
                        }
                    } elseif (isset($json['data']['rows'])) {
                        $allEvents = array_merge($allEvents, $json['data']['rows']);
                    } elseif (isset($json['data']['events'])) {
                        $allEvents = array_merge($allEvents, $json['data']['events']);
                    }
                }
            } elseif ($raw) {
                // Сохраняем ответ даже при ошибке для отладки
        $json = json_decode($raw, true);
                if ($json) {
                    $allEvents['_debug_' . $body] = [
                        'code' => $code,
                        'error' => $err,
                        'response' => $json,
                    ];
                }
            }
        }
        
        // События уже в нормализованном формате, возвращаем их
        if (!empty($allEvents)) {
            return response()->json([
                'data' => [
                    'rows' => $allEvents,
                ],
            ]);
        }
        
        // Если событий нет, но есть отладочная информация - возвращаем её
        if (!empty($allEvents) && isset($allEvents['_debug_sun'])) {
            return response()->json([
                'data' => [
                    'rows' => [],
                ],
                'debug' => $allEvents,
                'message' => 'Структура ответа API не распознана. Проверьте debug.',
            ], 200);
        }
        
        // Если событий нет, возвращаем пустой массив
        return response()->json([
            'data' => [
                'rows' => [],
            ],
            'message' => 'События не найдены для указанного периода',
        ], 200);
    }
}
