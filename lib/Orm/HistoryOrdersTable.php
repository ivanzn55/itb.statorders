<?php
namespace Itb\Statorders\Orm;

use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DateField;
use Bitrix\Main\Entity\StringField;
use Bitrix\Main\ORM\Fields\FloatField;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ORM\Query\Query;
use Bitrix\Main\Type;

Loc::loadMessages(__FILE__);

class HistoryOrdersTable extends DataManager
{
    /**
     * Returns DB table name for entity.
     *
     * @return string
     */
    public static function getTableName()
    {
        return 'itb_statorder_history_orders';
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
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ORDERS_ENTITY_ID_FIELD'),
                ]
            ),
            new IntegerField(
                'OFFER_ID',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ORDERS_ENTITY_OFFER_ID_FIELD'),
                ]
            ),
            new IntegerField(
                'PRODUCT_ID',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ORDERS_ENTITY_PRODUCT_ID_FIELD'),
                ]
            ),
            new IntegerField(
                'CATEGORY_ID',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ORDERS_ENTITY_CATEGORY_ID_FIELD'),
                ]
            ),
            new FloatField(
                'QUANTITY',
                [
                    'required' => true,
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ORDERS_ENTITY_QUANTITY_FIELD'),
                ]
            ),
            new DateField(
                'DATE',
                [
                    'required' => true,
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ORDERS_ENTITY_DATE_FIELD'),
                ]
            ),
            new FloatField(
                'SUM',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ORDERS_ENTITY_SUM_FIELD'),
                ]
            ),
            new StringField(
                'CURRENCY',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ORDERS_ENTITY_CURRENCY_FIELD')
                ]

            ),
            new IntegerField(
                'USER_GROUP',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ORDERS_ENTITY_USER_GROUP_FIELD'),
                ]
            ),
            new IntegerField(
                'ORDER_ID',
                [
                    'title' => Loc::getMessage('ITB_ORDER_HISTORY_ORDERS_ENTITY_ORDER_ID_FIELD'),
                ]
            ),
        ];
    }

    /**
     * Удаляет записи по фильтру
     *
     * @param array $filter Фильтр в формате ORM Битрикс
     * @return void
     */
    public static function deleteByFilter(array $filter)
    {
        $entity = static::getEntity();
        $connection = $entity->getConnection();

        // Получаем SQL-условие из фильтра
        $where = Query::buildFilterSql($entity, $filter);

        if ($where !== '') {
            $sql = 'DELETE FROM ' . $entity->getDBTableName() . ' WHERE ' . $where;
            $connection->queryExecute($sql);
        }
    }
}