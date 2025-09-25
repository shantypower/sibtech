<?php
require_once 'Bitrix24API.php';

// Настройки
$webhook_url = 'https://b24-pw8drf.bitrix24.ru/rest/1/22hpqjpvxj0fkqx0/';

try {
    // Создаем экземпляр класса
    $bitrix = new Bitrix24API($webhook_url);

    // Создаем 5 контактов
    $contact_ids = [];
    for ($i = 0; $i < 5; $i++) {
        $name_data = Bitrix24API::generateName();
        $phone = Bitrix24API::generatePhone();
        $email = Bitrix24API::generateEmail($name_data['NAME'], $name_data['LAST_NAME']);

        $contact_data = [
            'NAME' => $name_data['NAME'],
            'LAST_NAME' => $name_data['LAST_NAME'],
            'SECOND_NAME' => $name_data['SECOND_NAME'],
            'PHONE' => [['VALUE' => $phone, 'VALUE_TYPE' => 'WORK']],
            'EMAIL' => [['VALUE' => $email, 'VALUE_TYPE' => 'WORK']]
        ];

        $result = $bitrix->createContact($contact_data);

        if (isset($result['result'])) {
            $contact_ids[] = $result['result'];
            echo "✓ Создан контакт ID: " . $result['result'] . " ({$name_data['NAME']} {$name_data['LAST_NAME']})<br>";
        } else {
            echo "✗ Ошибка создания контакта: " . print_r($result, true) . "<br>";
        }
    }

    // Создаем 15 сделок
    for ($i = 0; $i < 15; $i++) {
        $random_contact_id = $contact_ids[array_rand($contact_ids)];

        $deal_data = [
            'TITLE' => "Тестовая сделка " . ($i + 1),
            'CONTACT_ID' => $random_contact_id,
            'OPPORTUNITY' => rand(1000, 50000),
            'CURRENCY_ID' => 'RUB'
        ];

        $result = $bitrix->createDeal($deal_data);

        if (isset($result['result'])) {
            echo "✓ Создана сделка ID: " . $result['result'] . " для контакта $random_contact_id<br>";
        } else {
            echo "✗ Ошибка создания сделки: " . print_r($result, true) . "<br>";
        }
    }

    echo "<br>✅ Готово! Создано контактов: " . count($contact_ids) . ", сделок: 15";
} catch (Exception $e) {
    echo "❌ Ошибка: " . $e->getMessage();
}
