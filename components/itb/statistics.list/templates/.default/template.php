<? if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

//echo "<pre>"; var_dump($arResult); echo "</pre>";
?>
<?if($arResult["ITEMS"]){?>
<div class="order-product-section">
    <table class="order-product-section__table">
        <tr>
            <td class="order-product-section__day">Кол-во<br> дней</td>
            <td class="order-product-section__quantity">Продано<br>товаров</td>
            <td class="order-product-section__quantity">На складе</td>
        </tr>
    <?php
    foreach($arResult["ITEMS"] as $arItem){
    ?>
        <tr>
            <td class="order-product-section__day"><?=$arItem["DAYS"]?></td>
            <td class="order-product-section__quantity"><?=$arItem["SUM"]?></td>
            <td class="order-product-section__store"><?=$arItem["QUANTITY_STORE"]?></td>
        </tr>
    <?
    }
    ?>
    </table>
</div>
<?}