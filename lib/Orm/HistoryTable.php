<?php
namespace Itb\Statorders\Orm;

use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\FloatField;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type;

Loc::loadMessages(__FILE__);

class HistoryTable extends DataManager
{
    /**
     * Returns DB table name for entity.
     *
     * @return string
     */
    public static function getTableName()
    {
        return 'itb_statorder_history';
    }

    /**
     * Returns entity map definition.
     *
     * @return array
     */
    public static function getMap()
    {
        return [
            new IntegerField(
                'ID',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ENTITY_ID_FIELD'),
                ]
            ),
            new IntegerField(
                'PRODUCT',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ENTITY_PRODUCT_FIELD'),
                ]
            ),
            new IntegerField(
                'PARENT',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ENTITY_PARENT_FIELD'),
                ]
            ),
            new FloatField(
                'QUANTITY',
                [
                    'required' => true,
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ENTITY_QUANTITY_FIELD'),
                ]
            ),
            new IntegerField(
                'CATEGORY',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ENTITY_CATEGORY_FIELD'),
                ]
            ),
            new DatetimeField(
                'DATE',
                [
                    'required' => true,
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ENTITY_DATE_FIELD'),
                    'default_value' => new Type\DateTime
                ]
            ),
            new IntegerField(
                'DAYS',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ENTITY_DAYS_FIELD'),
                ]
            ),
        ];
    }
}