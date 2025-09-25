<?php
require_once 'Bitrix24API.php';

// Настройки
$webhook_url = 'https://b24-pw8drf.bitrix24.ru/rest/1/22hpqjpvxj0fkqx0/';

try {
    // Создаем экземпляр класса
    $bitrix = new Bitrix24API($webhook_url);
    
    // Получаем контакты
    $contacts_result = $bitrix->getContacts();
    
    if (!isset($contacts_result['result'])) {
        throw new Exception('Ошибка получения контактов из Bitrix24');
    }
    
    $contacts_data = [];
    
    // Обрабатываем каждый контакт
    foreach ($contacts_result['result'] as $contact) {
        // Получаем сделки контакта
        $deals_result = $bitrix->getContactDeals($contact['ID']);
        
        $deal_ids = [];
        if (isset($deals_result['result'])) {
            foreach ($deals_result['result'] as $deal) {
                $deal_ids[] = $deal['ID'];
            }
        }
        
        // Форматируем телефон и email
        $phone = '';
        if (!empty($contact['PHONE']) && is_array($contact['PHONE'])) {
            $first_phone = reset($contact['PHONE']);
            $phone = is_array($first_phone) ? ($first_phone['VALUE'] ?? '') : $first_phone;
        }
        
        $email = '';
        if (!empty($contact['EMAIL']) && is_array($contact['EMAIL'])) {
            $first_email = reset($contact['EMAIL']);
            $email = is_array($first_email) ? ($first_email['VALUE'] ?? '') : $first_email;
        }
        
        // Формируем данные контакта
        $contacts_data[] = [
            'id' => $contact['ID'],
            'full_name' => trim($contact['LAST_NAME'] . ' ' . $contact['NAME'] . ' ' . ($contact['SECOND_NAME'] ?? '')),
            'last_name' => $contact['LAST_NAME'] ?? '',
            'first_name' => $contact['NAME'] ?? '',
            'middle_name' => $contact['SECOND_NAME'] ?? '',
            'phone' => $phone,
            'email' => $email,
            'deals_count' => count($deal_ids),
            'deal_ids' => $deal_ids
        ];
    }
    
    // Устанавливаем заголовок и выводим JSON
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($contacts_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>