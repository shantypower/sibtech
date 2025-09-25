<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;
use Bitrix\Iblock\Elements\ElementNewsTable; // Замените News на символьный код API вашего инфоблока

class CustomNewsList extends CBitrixComponent implements \Bitrix\Main\Engine\Contract\Controllerable
{
    public function configureActions()
    {
        return [
            'applyFilter' => [
                'prefilters' => [],
            ],
        ];
    }

    public function applyFilterAction($search = '', $cost = '', $dateFilter = 'all', $iblockId = 0)
    {
        $request = \Bitrix\Main\Application::getInstance()->getContext()->getRequest();
        // Устанавливаем лимит времени выполнения для AJAX
        set_time_limit(120);

        $search = $request->get('search');
        $cost = $request->get('cost');
        $dateFilter = $request->get('dateFilter');
        $iblockId = $request->get('iblockId');

        // Проверяем, что модуль iblock загружен
        if (!Loader::includeModule('iblock')) {
            return '<p>Ошибка: модуль инфоблоков не доступен</p>';
        }

        if ($iblockId <= 0) {
            return '<p>Ошибка: не указан инфоблок</p>';
        }

        try {
            // Подготавливаем фильтр
            $filter = $this->prepareFilter($search, $cost, $dateFilter, $iblockId);

            // Получаем данные
            //$this->arResult['ITEMS'] = $this->getNewsList($filter);
            $items = $this->getNewsList($filter);
            // Рендерим результат
            ob_start();
            foreach ($items as $item) {
                echo "<div class='news-item'>";
                echo "<h3>{$item['NAME']}</h3>";
                echo "<p>Дата: {$item['ACTIVE_FROM']}</p>";
                echo "<p>Стоимость: {$item['PROPERTY_COST_VALUE']}</p>";
                echo "<p>Особенность: {$item['PROPERTY_FEATURE_VALUE']}</p>";
                echo "</div>";
            }
            $html = ob_get_clean();

            return $html;
        } catch (\Exception $e) {
            // Логируем ошибку
            AddMessage2Log("Ошибка в applyFilterAction: " . $e->getMessage());
            return '<p>Произошла ошибка при фильтрации</p>';
        }
    }


    private function prepareFilter($search, $cost, $dateFilter, $iblockId)
    {
        $filter = [
            '=IBLOCK_ID' => $iblockId,
            '=ACTIVE' => 'Y'
        ];

        if (!empty($search)) {
            $filter['%NAME'] = $search;
        }

        if (!empty($cost) && is_numeric($cost)) {
            $filter['=COST_VALUE'] = (float)$cost;
        }

        // Фильтрация по дате с использованием D7 DateTime
        switch ($dateFilter) {
            case 'month':
                $firstDay = DateTime::createFromPhp(new \DateTime('first day of this month 00:00:00'));
                $lastDay = DateTime::createFromPhp(new \DateTime('last day of this month 23:59:59'));
                $filter['>=ACTIVE_FROM'] = $firstDay;
                $filter['<=ACTIVE_FROM'] = $lastDay;
                break;

            case 'week':
                $monday = DateTime::createFromPhp(new \DateTime('monday this week 00:00:00'));
                $sunday = DateTime::createFromPhp(new \DateTime('sunday this week 23:59:59'));
                $filter['>=ACTIVE_FROM'] = $monday;
                $filter['<=ACTIVE_FROM'] = $sunday;
                break;
        }
        return $filter;
    }

    public function executeComponent()
    {
        if (!Loader::includeModule('iblock')) {
            ShowError('Модуль iblock не установлен');
            return;
        }

        $this->arResult['ITEMS'] = $this->getNewsList([
            '=IBLOCK_ID' => $this->arParams['IBLOCK_ID'],
            '=ACTIVE' => 'Y'
        ]);

        $this->IncludeComponentTemplate();
    }

    private function getNewsList($filter)
    {
        $items = [];

        $entityClass = ElementNewsTable::class;

        $result = $entityClass::getList([
            'select' => [
                'ID',
                'NAME',
                'ACTIVE_FROM',
                'COST_VALUE' => 'COST.VALUE',
                'FEATURE_VALUE' => 'FEATURE.VALUE'
            ],
            'filter' => $filter,
            'order' => ['ACTIVE_FROM' => 'DESC']
        ]);

        while ($item = $result->fetch()) {
            $items[] = [
                'ID' => $item['ID'],
                'NAME' => $item['NAME'],
                'ACTIVE_FROM' => $item['ACTIVE_FROM'] ? $item['ACTIVE_FROM']->format('d.m.Y') : '',
                'PROPERTY_COST_VALUE' => $item['COST_VALUE'] ?? '',
                'PROPERTY_FEATURE_VALUE' => $item['FEATURE_VALUE'] ?? ''
            ];
        }

        return $items;
    }
}
