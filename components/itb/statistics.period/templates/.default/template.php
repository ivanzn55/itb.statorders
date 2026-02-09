<? if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();?>
<div class="product-info-period js-period-form" >

    <form >

        <div class="product-info-period__filter">
            <input type="hidden" name="PARAMS" value="<?=base64_encode(serialize($arParams))?>">
            <input type="hidden" name="FILTER" value="<?=base64_encode(serialize($arResult['FILTER']))?>">
            <div class="product-info-period__date-start">
                <span class="product-info-period__label">От</span>
                <input class="product-info-period__input"
                       type="text" value="<?=date("d.m.Y")?>" name="datestart"
                       onclick="BX.calendar({node: this, field: this, bTime: false});" readonly>
            </div>
            <div class="product-info-period__date-end">
                <span class="product-info-period__label">До</span>
                <input class="product-info-period__input"
                       type="text" value="<?=date("d.m.Y")?>" name="dateend"
                       onclick="BX.calendar({node: this, field: this, bTime: false});" readonly>
            </div>
        </div>

        <div class="product-info-period__buttons">
            <button type="button" class="product-info-period__btn js-period-form__send">Обновить</button>
        </div>

    </form>

    <table class="product-info-period__table">
        <tr>
            <td class="product-info-period__day">Период</td>
            <td class="product-info-period__buyed">Продано<br>товаров</td>
            <td class="product-info-period__store">На складе</td>
        </tr>

        <tr>
            <td class="product-info-period__day js-day-period">-</td>
            <td class="product-info-period__buyed js-buyed-period">-</td>
            <td class="product-info-period__store js-store-period">-</td>
        </tr>

    </table>


</div>