<?php

require_once __DIR__ . '/../wp-load.php';

$config = require __DIR__ . '/amo-config.php';
$accessToken = $config['access_token'];
$domain      = $config['subdomain'] . '.amocrm.ru';
$siteName    = $config['site_name'];
$devEmails   = $config['dev_emails'];

$raw = file_get_contents('php://input');
parse_str($raw, $data);

// file_put_contents(__DIR__ . '/debug.txt', "=== " . date('c') . " ===\n" . var_export($data, true) . "\n\n", FILE_APPEND);

$formName = $data['fields']['form_name']['value'] ?? 'unknown_form';
$formLeads = [
    'form_callback'      => 'POPUP Обратный звонок',
    'form_zvonok'        => 'Обратный звонок',
    'form_zayavka'       => 'Заявка с сайта',
    'form_zayavkapopup'  => 'POPUP Заявка с сайта',
];
$formLabel = $formLeads[$formName] ?? 'Новая заявка с сайта';

$name         = $data['fields']['name']['value'] ?? 'Без имени';
$phone        = $data['fields']['telephon']['value'] ?? '';
$email        = $data['fields']['email']['value'] ?? '';
$pageTitle    = $data['fields']['page_title']['value'] ?? '-';
$pageUrl      = $data['fields']['page_url']['value'] ?? '-';

$utm_source   = $data['fields']['utm_source']['value'] ?? '';
$utm_medium   = $data['fields']['utm_medium']['value'] ?? '';
$utm_campaign = $data['fields']['utm_campaign']['value'] ?? '';
$utm_content  = $data['fields']['utm_content']['value'] ?? '';
$utm_term     = $data['fields']['utm_term']['value'] ?? '';

// Дополнительные поля формы (название => [id, отображаемое имя])
$customFormFields = [
    'weight'       => [727447, 'Вес груза'],
    'cargovolume'  => [727445, 'Объем груза'],
    'cargoprice'   => [726569, 'Стоимость груза'],
    'fromcountry'  => [725217, 'Город отправки'],
    'wherecountry' => [725219, 'Город получения'],
    'namegruz'     => [727435, 'Наименование груза'],
];

// UTM поля
$utmFields = [
    'utm_source'   => 650931,
    'utm_medium'   => 650933,
    'utm_campaign' => 650935,
    'utm_content'  => 650937,
    'utm_term'     => 650939,
];

try {
    // 1. Контакт
    $contactFields = [];
    if (!empty($phone)) {
        $contactFields[] = [
            'field_id' => 46867,
            'values'   => [['value' => $phone]],
        ];
    }
    if (!empty($email)) {
        $contactFields[] = [
            'field_id' => 46869,
            'values'   => [['value' => $email]],
        ];
    }

    $contactBody = [
        'name' => $name,
        'custom_fields_values' => $contactFields,
    ];

    $contactResp = amoRequest("/api/v4/contacts", $accessToken, [$contactBody]);
    $contactId   = $contactResp['_embedded']['contacts'][0]['id'] ?? null;

    if (!$contactId) {
        throw new \RuntimeException("AmoCRM contact error: " . json_encode($contactResp, JSON_UNESCAPED_UNICODE));
    }

    // 2. Сделка
    $leadFields = [];

    $leadFields[] = [
        'field_id' => 727429,
        'values'   => [['value' => '1Perevozimizevropy']],
    ];

    foreach ($utmFields as $fieldName => $fieldId) {
        $value = ${$fieldName};
        if (!empty($value)) {
            $leadFields[] = [
                'field_id' => $fieldId,
                'values'   => [['value' => $value]],
            ];
        }
    }

    foreach ($customFormFields as $fieldName => [$fieldId, $label]) {
        $value = $data['fields'][$fieldName]['value'] ?? '';
        if (!empty($value)) {
            $leadFields[] = [
                'field_id' => $fieldId,
                'values'   => [['value' => $value]],
            ];
        }
    }

    $leadTitle = implode(' - ', array_filter([
        '1ПеревозимизЕвропы',
        $formLabel,
        $data['fields']['fromcountry']['value'] ?? '',
        $data['fields']['wherecountry']['value'] ?? '',
        ($data['fields']['weight']['value'] ?? '') . ' кг',
        $data['fields']['namegruz']['value'] ?? '',
        ($data['fields']['cargovolume']['value'] ?? '') . ' м3',
        ($data['fields']['cargoprice']['value'] ?? '') . ' евро'
    ]));

    $leadBody = [[
        'name'        => $leadTitle,
        'pipeline_id' => 7677502,
        'status_id'   => 38770132,
        '_embedded'   => ['contacts' => [['id' => $contactId]]],
        'custom_fields_values' => $leadFields,
    ]];

    $retryErrors = [];
    $leadResp = amoRequestWithRetry("/api/v4/leads", $accessToken, $leadBody, $retryErrors);
    $leadId   = $leadResp['_embedded']['leads'][0]['id'] ?? null;

    if (!$leadId) {
        throw new \RuntimeException("AmoCRM lead error: " . json_encode($leadResp, JSON_UNESCAPED_UNICODE));
    }

    // Уведомление если были ошибки при первых попытках, но в итоге успешно
    if (!empty($retryErrors)) {
        sendAmoNotification(
            "[{$siteName}] AmoCRM: ошибки при создании сделки (исправлено)",
            "Сделка создана успешно, но первые попытки завершились с ошибками:\n\n" . implode("\n", $retryErrors),
            $data, $name, $phone, $email, $pageTitle, $pageUrl,
            $devEmails, $siteName
        );
    }

    // 3. Примечание
    $noteText = "Заголовок страницы: {$pageTitle}\n";
    $noteText .= "Адрес страницы: {$pageUrl}\n\n";
    $noteText .= "Имя: {$name}\n";
    $noteText .= "Телефон: ***\n";
    if (!empty($email)) {
        $noteText .= "Email: ***\n";
    }

    foreach ($customFormFields as $fieldName => [$fieldId, $label]) {
        $value = $data['fields'][$fieldName]['value'] ?? '';
        if (!empty($value)) {
            $noteText .= "{$label}: {$value}\n";
        }
    }

    $noteText .= "\n---\n";
    $noteText .= "Date: " . ($data['meta']['date']['value'] ?? '-') . "\n";
    $noteText .= "Time: " . ($data['meta']['time']['value'] ?? '-') . "\n";
    $noteText .= "Page URL: " . ($data['meta']['page_url']['value'] ?? '-') . "\n";
    $noteText .= "User Agent: " . ($data['meta']['user_agent']['value'] ?? '-') . "\n";
    $noteText .= "Remote IP: " . ($data['meta']['remote_ip']['value'] ?? '-') . "\n";

    if (!empty($utm_source) || !empty($utm_medium) || !empty($utm_campaign) || !empty($utm_content) || !empty($utm_term)) {
        $noteText .= "\n--- UTM-метки ---\n";
        if (!empty($utm_source))   $noteText .= "utm_source: {$utm_source}\n";
        if (!empty($utm_medium))   $noteText .= "utm_medium: {$utm_medium}\n";
        if (!empty($utm_campaign)) $noteText .= "utm_campaign: {$utm_campaign}\n";
        if (!empty($utm_content))  $noteText .= "utm_content: {$utm_content}\n";
        if (!empty($utm_term))     $noteText .= "utm_term: {$utm_term}\n";
    }

    amoRequest("/api/v4/leads/notes", $accessToken, [[
        "entity_id" => $leadId,
        "note_type" => "common",
        "params"    => ["text" => $noteText],
    ]]);

} catch (\Throwable $e) {
    sendAmoNotification(
        "[{$siteName}] Ошибка AmoCRM",
        "Ошибка: " . $e->getMessage(),
        $data, $name, $phone, $email, $pageTitle, $pageUrl,
        $devEmails, $siteName
    );
}

// ── Функции ─────────────────────────────────────────────────────────────────

function amoRequest(string $path, string $accessToken, array $body): array {
    global $domain;
    $curl = curl_init("https://{$domain}{$path}");
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => 'POST',
        CURLOPT_POSTFIELDS     => json_encode($body),
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
        ],
    ]);
    $result = curl_exec($curl);
    curl_close($curl);
    return json_decode($result, true) ?? [];
}

// Отправка с автоповтором: при ошибке валидации поля — удаляет проблемное поле и повторяет (до 5 попыток)
function amoRequestWithRetry(string $path, string $accessToken, array $body, array &$retryErrors = []): array {
    $maxRetries = 5;
    $resp = [];
    for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
        $resp = amoRequest($path, $accessToken, $body);

        if (isset($resp['_embedded'])) return $resp;

        $retryErrors[] = "Попытка " . ($attempt + 1) . ": " . json_encode($resp, JSON_UNESCAPED_UNICODE);

        $errors = $resp['validation-errors'][0]['errors'] ?? [];
        $removedIndex = null;
        foreach ($errors as $err) {
            if (preg_match('/^custom_fields_values\.(\d+)\./', $err['path'] ?? '', $m)) {
                $removedIndex = (int)$m[1];
                break;
            }
        }

        if ($removedIndex === null) break;

        foreach ($body as &$item) {
            if (isset($item['custom_fields_values'][$removedIndex])) {
                array_splice($item['custom_fields_values'], $removedIndex, 1);
            }
        }
        unset($item);
    }
    return $resp;
}

function sendAmoNotification(string $subject, string $details, array $data, string $name, string $phone, string $email, string $pageTitle, string $pageUrl, array $devEmails, string $siteName): void {
    $customFormFields = [
        'weight'       => 'Вес груза',
        'cargovolume'  => 'Объем груза',
        'cargoprice'   => 'Стоимость груза',
        'fromcountry'  => 'Город отправки',
        'wherecountry' => 'Город получения',
        'namegruz'     => 'Наименование груза',
    ];

    $body = "<b>" . nl2br(htmlspecialchars($details)) . "</b><br><br>";
    $body .= "<b>Данные заявки:</b><br>";
    $body .= "Имя: {$name}<br>";
    $body .= "Телефон: {$phone}<br>";
    if (!empty($email)) $body .= "Email: {$email}<br>";
    $body .= "Страница: {$pageTitle}<br>";
    $body .= "URL: {$pageUrl}<br><br>";

    foreach ($customFormFields as $fieldName => $label) {
        $value = $data['fields'][$fieldName]['value'] ?? '';
        if (!empty($value)) $body .= "{$label}: {$value}<br>";
    }

    $headers = [
        'Content-Type: text/html; charset=UTF-8',
        "From: {$siteName} <wordpress@{$siteName}>",
    ];

    foreach ($devEmails as $emailTo) {
        wp_mail($emailTo, $subject, $body, $headers);
    }
}