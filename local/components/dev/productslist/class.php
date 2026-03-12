<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

use Bitrix\Catalog\PriceTable;
use Bitrix\Catalog\ProductTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\SystemException;
use Bitrix\Iblock\ElementTable;

Loc::loadMessages(__FILE__);

class DevProductsListComponent extends CBitrixComponent
{
    protected function onPrepareComponentParams($arParams)
    {
        $arParams['IBLOCK_ID'] = (int)($arParams['IBLOCK_ID'] ?? 0);
        $arParams['ITEMS_COUNT'] = max(1, (int)($arParams['ITEMS_COUNT'] ?? 20));
        $arParams['PRICE_TYPE_ID'] = max(1, (int)($arParams['PRICE_TYPE_ID'] ?? 1));
        $arParams['DEFAULT_SORT_ORDER'] = mb_strtolower((string)($arParams['DEFAULT_SORT_ORDER'] ?? 'asc')) === 'desc'
            ? 'desc'
            : 'asc';
        $arParams['CACHE_TYPE'] = (string)($arParams['CACHE_TYPE'] ?? 'A');
        $arParams['CACHE_TIME'] = (int)($arParams['CACHE_TIME'] ?? 3600);

        return $arParams;
    }

    public function executeComponent()
    {
        try
        {
            $this->checkModules();
            $sort = $this->resolveSort();

            if ($this->startResultCache(false, [$sort['ORDER']]))
            {
                $this->arResult['SORT'] = $sort;
                $this->arResult['ITEMS'] = $this->getItems($sort['ORDER']);
                $this->arResult['SORT_URLS'] = $this->buildSortUrls();

                $this->includeComponentTemplate();
            }
        }
        catch (\Throwable $exception)
        {
            $this->abortResultCache();
            ShowError($exception->getMessage());
        }
    }

    protected function checkModules(): void
    {
        if (!Loader::includeModule('iblock'))
        {
            throw new SystemException(Loc::getMessage('DEV_PRODUCTS_LIST_IBLOCK_MODULE_REQUIRED'));
        }

        if (!Loader::includeModule('catalog'))
        {
            throw new SystemException(Loc::getMessage('DEV_PRODUCTS_LIST_CATALOG_MODULE_REQUIRED'));
        }

        if ($this->arParams['IBLOCK_ID'] <= 0)
        {
            throw new SystemException(Loc::getMessage('DEV_PRODUCTS_LIST_IBLOCK_ID_REQUIRED'));
        }
    }

    protected function resolveSort(): array
    {
        $requestedOrder = mb_strtolower((string)($this->request->get('sort_price') ?? ''));
        $order = in_array($requestedOrder, ['asc', 'desc'], true)
            ? $requestedOrder
            : $this->arParams['DEFAULT_SORT_ORDER'];

        return [
            'FIELD' => 'PRICE',
            'ORDER' => $order,
        ];
    }

    protected function getItems(string $priceOrder): array
    {
        $items = [];
        $elementIds = [];

        $elements = ElementTable::getList([
            'select' => ['ID', 'NAME', 'SORT'],
            'filter' => [
                '=IBLOCK_ID' => $this->arParams['IBLOCK_ID'],
                '=ACTIVE' => 'Y',
            ],
            'order' => [
                'SORT' => 'ASC',
                'ID' => 'DESC',
            ],
        ]);

        while ($element = $elements->fetch())
        {
            $elementId = (int)$element['ID'];
            $elementIds[] = $elementId;
            $items[$elementId] = [
                'ID' => $elementId,
                'NAME' => (string)$element['NAME'],
                'SORT' => (int)$element['SORT'],
                'PRICE' => null,
                'CURRENCY' => null,
                'QUANTITY' => 0,
            ];
        }

        if (empty($elementIds))
        {
            return [];
        }

        $this->fillPrices($items, $elementIds);
        $this->fillQuantities($items, $elementIds);

        $items = array_values($items);
        usort($items, static function (array $left, array $right) use ($priceOrder): int {
            $leftPrice = $left['PRICE'] ?? PHP_FLOAT_MAX;
            $rightPrice = $right['PRICE'] ?? PHP_FLOAT_MAX;

            if ((float)$leftPrice === (float)$rightPrice)
            {
                if ($left['SORT'] === $right['SORT'])
                {
                    return $left['ID'] <=> $right['ID'];
                }

                return $left['SORT'] <=> $right['SORT'];
            }

            return $priceOrder === 'desc'
                ? $rightPrice <=> $leftPrice
                : $leftPrice <=> $rightPrice;
        });

        return array_slice($items, 0, $this->arParams['ITEMS_COUNT']);
    }

    protected function fillPrices(array &$items, array $elementIds): void
    {
        $priceRows = PriceTable::getList([
            'select' => ['PRODUCT_ID', 'PRICE', 'CURRENCY'],
            'filter' => [
                '@PRODUCT_ID' => $elementIds,
                '=CATALOG_GROUP_ID' => $this->arParams['PRICE_TYPE_ID'],
            ],
        ]);

        while ($price = $priceRows->fetch())
        {
            $productId = (int)$price['PRODUCT_ID'];
            if (!isset($items[$productId]))
            {
                continue;
            }

            $items[$productId]['PRICE'] = (float)$price['PRICE'];
            $items[$productId]['CURRENCY'] = (string)$price['CURRENCY'];
        }
    }

    protected function fillQuantities(array &$items, array $elementIds): void
    {
        $productRows = ProductTable::getList([
            'select' => ['ID', 'QUANTITY'],
            'filter' => [
                '@ID' => $elementIds,
            ],
        ]);

        while ($product = $productRows->fetch())
        {
            $productId = (int)$product['ID'];
            if (!isset($items[$productId]))
            {
                continue;
            }

            $items[$productId]['QUANTITY'] = (float)$product['QUANTITY'];
        }
    }

    protected function buildSortUrls(): array
    {
        global $APPLICATION;

        return [
            'asc' => $APPLICATION->GetCurPageParam('sort_price=asc', ['sort_price']),
            'desc' => $APPLICATION->GetCurPageParam('sort_price=desc', ['sort_price']),
        ];
    }
}