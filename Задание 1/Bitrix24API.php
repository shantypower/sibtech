<?php
class Bitrix24API
{
    private $webhook_url;

    public function __construct($webhook_url)
    {
        $this->webhook_url = $webhook_url;
    }

    /**
     * Вызов метода Bitrix24 REST API
     */
    private function call($method, $params = [])
    {
        $query_url = $this->webhook_url . $method;
        $query_data = http_build_query($params);

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_POST => 1,
            CURLOPT_HEADER => 0,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_URL => $query_url,
            CURLOPT_POSTFIELDS => $query_data,
        ]);

        $result = curl_exec($curl);
        curl_close($curl);

        return json_decode($result, true);
    }

    /**
     * Создание контакта
     */
    public function createContact($contactData)
    {
        return $this->call('crm.contact.add', ['fields' => $contactData]);
    }

    /**
     * Создание сделки
     */
    public function createDeal($dealData)
    {
        return $this->call('crm.deal.add', ['fields' => $dealData]);
    }

    /**
     * Получение списка контактов
     */
    public function getContacts($select = ['ID', 'NAME', 'LAST_NAME', 'SECOND_NAME', 'PHONE', 'EMAIL'])
    {
        return $this->call('crm.contact.list', [
            'select' => $select,
            'order' => ['ID' => 'ASC']
        ]);
    }

    /**
     * Получение сделок по ID контакта
     */
    public function getContactDeals($contactId)
    {
        return $this->call('crm.deal.list', [
            'filter' => ['CONTACT_ID' => $contactId],
            'select' => ['ID']
        ]);
    }

    /**
     * Генератор случайных имен
     */
    public static function generateName()
    {
        $names = ['Алексей', 'Иван', 'Марк', 'Семен', 'Дмитрий', 'Олег', 'Сергей', 'Анатолий', 'Андрей', 'Евгений'];
        $surnames = ['Иванов', 'Петров', 'Сидоров', 'Смирнов', 'Кузнецов', 'Попов', 'Васильев', 'Новиков'];
        $lastnames = ['Алексеевич', 'Иванович', 'Петрович', 'Сергеевич', 'Дмитриевич', 'Андреевич', 'Олегович'];

        return [
            'NAME' => $names[array_rand($names)],
            'LAST_NAME' => $surnames[array_rand($surnames)],
            'SECOND_NAME' => $lastnames[array_rand($lastnames)]
        ];
    }

    /**
     * Генератор случайных телефонов
     */
    public static function generatePhone()
    {
        return '+7' . rand(900, 999) . rand(1000000, 9999999);
    }

    /**
     * Генератор случайных email
     */
    public static function generateEmail($name, $last_name)
    {
        $domains = ['mail.ru', 'yandex.ru', 'gmail.com'];
        $translit = [
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e', 'ж' => 'zh',
            'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o',
            'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'c',
            'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu',
            'я' => 'ya'
        ];

        $name_lat = strtr(mb_strtolower($name), $translit);
        $last_name_lat = strtr(mb_strtolower($last_name), $translit);

        return $name_lat . '.' . $last_name_lat . rand(1, 99) . '@' . $domains[array_rand($domains)];
    }
}
