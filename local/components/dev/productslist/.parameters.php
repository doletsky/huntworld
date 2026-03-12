<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

if (!Loader::includeModule('iblock'))
{
    return;
}

$iblocks = [];
$iblockRows = CIBlock::GetList(['SORT' => 'ASC', 'NAME' => 'ASC']);
while ($iblock = $iblockRows->Fetch())
{
    $iblocks[(int)$iblock['ID']] = '[' . $iblock['ID'] . '] ' . $iblock['NAME'];
}

$priceTypes = [];
if (Loader::includeModule('catalog'))
{
    $priceTypeRows = CCatalogGroup::GetList(['SORT' => 'ASC'], []);
    while ($priceType = $priceTypeRows->Fetch())
    {
        $priceTypes[(int)$priceType['ID']] = '[' . $priceType['ID'] . '] ' . $priceType['NAME'];
    }
}

$arComponentParameters = [
    'PARAMETERS' => [
        'IBLOCK_ID' => [
            'PARENT' => 'BASE',
            'NAME' => Loc::getMessage('DEV_PRODUCTS_LIST_PARAM_IBLOCK_ID'),
            'TYPE' => 'LIST',
            'VALUES' => $iblocks,
            'REFRESH' => 'Y',
        ],
        'ITEMS_COUNT' => [
            'PARENT' => 'BASE',
            'NAME' => Loc::getMessage('DEV_PRODUCTS_LIST_PARAM_ITEMS_COUNT'),
            'TYPE' => 'STRING',
            'DEFAULT' => '20',
        ],
        'PRICE_TYPE_ID' => [
            'PARENT' => 'BASE',
            'NAME' => Loc::getMessage('DEV_PRODUCTS_LIST_PARAM_PRICE_TYPE_ID'),
            'TYPE' => 'LIST',
            'VALUES' => $priceTypes,
            'DEFAULT' => '1',
        ],
        'DEFAULT_SORT_ORDER' => [
            'PARENT' => 'ADDITIONAL_SETTINGS',
            'NAME' => Loc::getMessage('DEV_PRODUCTS_LIST_PARAM_DEFAULT_SORT_ORDER'),
            'TYPE' => 'LIST',
            'VALUES' => [
                'asc' => Loc::getMessage('DEV_PRODUCTS_LIST_SORT_ASC'),
                'desc' => Loc::getMessage('DEV_PRODUCTS_LIST_SORT_DESC'),
            ],
            'DEFAULT' => 'asc',
        ],
        'CACHE_TYPE' => ['DEFAULT' => 'A'],
        'CACHE_TIME' => ['DEFAULT' => 3600],
    ],
];