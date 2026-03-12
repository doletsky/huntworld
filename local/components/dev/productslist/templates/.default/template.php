<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

use Bitrix\Main\Localization\Loc;

$this->setFrameMode(true);
?>
<div class="products-list">
    <div class="products-list__sorting">
        <span><?= Loc::getMessage('DEV_PRODUCTS_LIST_SORT_LABEL') ?>:</span>
        <a href="<?= htmlspecialcharsbx($arResult['SORT_URLS']['asc']) ?>"<?= $arResult['SORT']['ORDER'] === 'asc' ? ' class="is-active"' : '' ?>>
            <?= Loc::getMessage('DEV_PRODUCTS_LIST_SORT_ASC') ?>
        </a>
        <a href="<?= htmlspecialcharsbx($arResult['SORT_URLS']['desc']) ?>"<?= $arResult['SORT']['ORDER'] === 'desc' ? ' class="is-active"' : '' ?>>
            <?= Loc::getMessage('DEV_PRODUCTS_LIST_SORT_DESC') ?>
        </a>
    </div>

    <?php if (empty($arResult['ITEMS'])): ?>
        <p><?= Loc::getMessage('DEV_PRODUCTS_LIST_EMPTY') ?></p>
    <?php else: ?>
        <table class="products-list__table">
            <thead>
            <tr>
                <th><?= Loc::getMessage('DEV_PRODUCTS_LIST_COL_NAME') ?></th>
                <th><?= Loc::getMessage('DEV_PRODUCTS_LIST_COL_PRICE') ?></th>
                <th><?= Loc::getMessage('DEV_PRODUCTS_LIST_COL_QUANTITY') ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($arResult['ITEMS'] as $item): ?>
                <tr>
                    <td><?= htmlspecialcharsbx($item['NAME']) ?></td>
                    <td>
                        <?php if ($item['PRICE'] !== null): ?>
                            <?= number_format((float)$item['PRICE'], 2, '.', ' ') ?>
                            <?= htmlspecialcharsbx((string)$item['CURRENCY']) ?>
                        <?php else: ?>
                            <?= Loc::getMessage('DEV_PRODUCTS_LIST_NO_PRICE') ?>
                        <?php endif; ?>
                    </td>
                    <td><?= number_format((float)$item['QUANTITY'], 0, '.', ' ') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
