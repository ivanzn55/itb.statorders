<?php
namespace Itb\Statorders\Orm;

use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\FloatField;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type;

Loc::loadMessages(__FILE__);

class HistoryLabelTable extends DataManager
{
    /**
     * Returns DB table name for entity.
     *
     * @return string
     */
    public static function getTableName()
    {
        return 'itb_statorder_history_label';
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
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_LABEL_ENTITY_ID_FIELD'),
                ]
            ),
            new IntegerField(
                'PRODUCT',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_LABEL_ENTITY_PRODUCT_FIELD'),
                ]
            ),
            new IntegerField(
                'SALE',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_LABEL_ENTITY_SALE_FIELD'),
                ]
            ),
            new IntegerField(
                'XIT',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_LABEL_ENTITY_XIT_FIELD'),
                ]
            ),

            new IntegerField(
                'RASPRODAJA',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_LABEL_ENTITY_RASPRODAJA_FIELD'),
                ]
            ),

            new IntegerField(
                'NEW',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_LABEL_ENTITY_NEW_FIELD'),
                ]
            ),

            new IntegerField(
                'LASTEST',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_LABEL_ENTITY_LASTEST_FIELD'),
                ]
            ),

            new DatetimeField(
                'DATE',
                [
                    'required' => true,
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_LABEL_ENTITY_DATE_FIELD'),
                    'default_value' => new Type\Date
                ]
            )
        ];
    }
}