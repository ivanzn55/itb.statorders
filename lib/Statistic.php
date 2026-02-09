<?php

namespace Itb\Statorders;

use \Bitrix\Main\Type\Date;
use \Bitrix\Main\Type\DateTime;
use \Bitrix\Iblock\Elements;
use \Bitrix\Main\Loader;
use \Bitrix\Main\Application;
use \Bitrix\Main\Entity;
use Itb\Statorders\Orm\HistoryTable;
use Itb\Statorders\Orm\QuantityTable;
use Itb\Statorders\Orm\SectionTable;
use Itb\Statorders\Orm\HistoryLabelTable;
use Itb\Statorders\Orm\HistoryOrdersTable;
use \Bitrix\Main\ORM\Fields\ExpressionField;
use \Bitrix\Highloadblock\HighloadBlockTable;
use \Bitrix\Sale\Order;
use Bitrix\Main\ORM\Query\Query;

class Statistic
{
    const DAYS = [1, 7, 30, 90];
    const HLOADBLOCK_QUANTITY = 5;
    const GROUP_OPT_SMALL = 12;
    const GROUP_OPT_BIG = 6;


    public static function getOrderForDays(int $days) : array
    {
        $myDate = new Date();
        $myDate->add('-'.$days.' day');

        Loader::includeModule('iblock');
        Loader::includeModule('sale');

        $dbRes = \Bitrix\Sale\Order::getList([
            'select' => ['ID', 'BASKET.PRODUCT_ID', 'BASKET.QUANTITY'],
            'filter' => [
                ">=DATE_INSERT" => $myDate,
                '!STATUS_ID' => "LO"
            ],
            'order' => ['ID' => 'DESC'],
            'cache' => [
                'ttl' => 3600
            ],
        ]);

        $products = [];

        while ($order = $dbRes->fetch()) {

            if(!isset($products[$order["SALE_INTERNALS_ORDER_BASKET_PRODUCT_ID"]])){
                $products[$order["SALE_INTERNALS_ORDER_BASKET_PRODUCT_ID"]]['QUANTITY'] = 0;
            }

            $products[$order["SALE_INTERNALS_ORDER_BASKET_PRODUCT_ID"]]['QUANTITY'] += $order["SALE_INTERNALS_ORDER_BASKET_QUANTITY"];
			$products[$order["SALE_INTERNALS_ORDER_BASKET_PRODUCT_ID"]]['SECTION_ID'] = 0;

        }

        $offers = Elements\ElementOffersTable::getList([
            //'select' => ['ID','SECTION_ID' => 'ELEMENT.IBLOCK_SECTION_ID'],
            'select' => ['ID','CML2_LINK.ELEMENT'],
            'filter' => [
                'ID' => array_keys($products)
            ],
            /*
            'runtime' => [
                'ELEMENT' => [
                    'data_type' => Elements\ElementCatalogTable::class,
                    'reference' => [
                        '=this.CML2_LINK.VALUE' => 'ref.ID'
                    ],
                    'join_type' => 'left'
                ],
            ]*/
        ])->fetchCollection();

        foreach ($offers as $offer) {

            $id = $offer->getId();

            if($products[$id]){

                $item = $offer->getCml2Link()->getElement();
                $products[$id]['SECTION_ID'] = $item->getIblockSectionId();
                $products[$id]['PARENT'] = $item->getId();

                /*$db_groups = \CIBlockElement::GetElementGroups($item->getId(), true, ['ID']);
                while($ar_group = $db_groups->Fetch())
                    $products[$id]['SECTIONS'][] = $ar_group["ID"];*/

            }
        }

        return $products;
    }

    public static function getOrderForPeriod($start, $end) : array
    {

        $myDate1 = new DateTime($start, "d.m.Y");
        $myDate2 = new DateTime($end, "d.m.Y");
        $myDate2->add("1 day - 1 seconds");

        Loader::includeModule('iblock');
        Loader::includeModule('sale');

        $dbRes = \Bitrix\Sale\Order::getList([
            'select' => ['ID', 'BASKET.PRODUCT_ID', 'BASKET.QUANTITY'],
            'filter' => [
                ">=DATE_INSERT" => $myDate1,
                "<=DATE_INSERT" => $myDate2,
                '!STATUS_ID' => "LO"
            ],
            'order' => ['ID' => 'DESC'],
            'cache' => [
                'ttl' => 3600
            ],
        ]);

        $products = [];

        while ($order = $dbRes->fetch()) {

            if(!isset($products[$order["SALE_INTERNALS_ORDER_BASKET_PRODUCT_ID"]])){
                $products[$order["SALE_INTERNALS_ORDER_BASKET_PRODUCT_ID"]]['QUANTITY'] = 0;
            }

            $products[$order["SALE_INTERNALS_ORDER_BASKET_PRODUCT_ID"]]['QUANTITY'] += $order["SALE_INTERNALS_ORDER_BASKET_QUANTITY"];
            $products[$order["SALE_INTERNALS_ORDER_BASKET_PRODUCT_ID"]]['SECTION_ID'] = 0;

        }

        $offers = Elements\ElementOffersTable::getList([
            'select' => ['ID','CML2_LINK.ELEMENT'],
            'filter' => [
                'ID' => array_keys($products)
            ],
        ])->fetchCollection();

        foreach ($offers as $offer) {

            $id = $offer->getId();

            if($products[$id]){

                $item = $offer->getCml2Link()->getElement();
                $products[$id]['SECTION_ID'] = $item->getIblockSectionId();
                $products[$id]['PARENT'] = $item->getId();

            }
        }

        return $products;
    }

    public static function getOrderSumForPeriodGroup(string $start, string $end, array $productsId, int $group) : array
    {

        $myDate1 = new DateTime($start, "d.m.Y");
        $myDate2 = new DateTime($end, "d.m.Y");
        $myDate2->add("1 day - 1 seconds");

        Loader::includeModule('iblock');
        Loader::includeModule('sale');


        //$connection = Bitrix\Main\Application::getConnection();
        //$tracker = $connection->startTracker();

        $dbRes = \Bitrix\Sale\Order::getList([
            'select' => ['USER.GROUP_ID', 'SUM'],
            'filter' => [
                ">=DATE_INSERT"      => $myDate1,
                "<=DATE_INSERT"      => $myDate2,
                '!STATUS_ID'         => "LO",
                '=USER.GROUP_ID'     => $group,
                '=BASKET.PRODUCT_ID' => $productsId
            ],
            'group' => array('USER.GROUP_ID'),
            'runtime' => [
                'USER' => [
                    'data_type' => \Bitrix\Main\UserGroupTable::class,
                    'reference' => [
                        '=this.USER_ID' => 'ref.USER_ID',
                    ],
                    'join_type' => 'left'
                ],
                new ExpressionField('SUM', 'SUM(%s * %s)', array('BASKET.QUANTITY', 'BASKET.PRICE'))
            ],

        ]);

        //$connection->stopTracker();

        //foreach ($tracker->getQueries() as $query) {
        //    var_dump($query->getSql());
        //   var_dump($query->getTime());
        //}

        $items = $dbRes->fetchAll();

        $result = [];

        if($items){
            foreach($items as $item){
                $result[$item["SALE_INTERNALS_ORDER_USER_GROUP_ID"]] = $item["SUM"];
            }
        }

        return $result;
    }

    public static function updateProductsQuantity() : void
    {

        Loader::includeModule('iblock');

        $offers = Elements\ElementOffersTable::getList([
            'select' => ['ID','CML2_LINK.ELEMENT'],
            'filter' => ['!CML2_LINK.VALUE' => false]
        ])->fetchCollection();

        $products = [];

        foreach ($offers as $offer) {

            $id = $offer->getId();

            $item = $offer->getCml2Link()->getElement();
            $products[$id]['SECTION_ID'] = $item->getIblockSectionId();
            $products[$id]['PARENT'] = $item->getId();

            $db_groups = \CIBlockElement::GetElementGroups($item->getId(), true, ['ID']);
            while($ar_group = $db_groups->Fetch())
                $products[$id]['SECTIONS'][] = $ar_group["ID"];

        }

        $arAllOffersId = array_keys($products);

        Loader::includeModule('highloadblock');
        $hlblock = HighloadBlockTable::getById(self::HLOADBLOCK_QUANTITY)->fetch();
        $entity = HighloadBlockTable::compileEntity($hlblock);
        $entity_data_class = $entity->getDataClass();

        $filter =  [
            "=UF_PRODUCT_ID" => $arAllOffersId
        ];

        $filterDays = ["LOGIC" => "OR"];

        foreach(self::DAYS as $days){
            $filterDays[] = ['=UF_DATE' => date("d.m.Y", strtotime("-{$days} day", MakeTimeStamp(date("d.m.Y"))))];
        }

        $filter[] = $filterDays;


        $rsData = $entity_data_class::getList([
            'select' => ['*'],
            'filter' => $filter,
        ]);

        while($arData = $rsData->fetch()) {

            $nDaysAgo = (new \DateTime(date("d.m.Y")))->diff(new \DateTime($arData['UF_DATE']->toString()))->format("%a");


            if(isset($products[$arData['UF_PRODUCT_ID']])){
                $products[$arData['UF_PRODUCT_ID']]['QUANTITY'][$nDaysAgo] = $arData['UF_QUANTITY']  ?: 0;
                $products[$arData['UF_PRODUCT_ID']]['DATE'][$nDaysAgo] = $arData['UF_DATE'];
            }
        }


        foreach($products as $id => $product) {

            $rows = [];

            foreach($product['QUANTITY'] as $days => $quantity){

                $rows[] = [
                    'PRODUCT' => $id,
                    'PARENT' => $product['PARENT'],
                    'QUANTITY' => $quantity,
                    'CATEGORY' => $product['SECTION_ID'],
                    'DAYS' => $days,
                    'DATE' => $product['DATE'][$days]
                ];
            }

			if($rows){
				QuantityTable::addMulti($rows, true);
			}
            

            if ($product['SECTIONS']) {

                $rows = [];
                foreach ($product['SECTIONS'] as $section) {
                    $rows[] = [
                        'PRODUCT' => $id,
                        'CATEGORY' => $section
                    ];
                }
				
				if($rows){
					 SectionTable::addMulti($rows, true);
				}
               

            }

        }
    }

    public static function update() : string
    {

        Loader::includeModule('iblock');

        $connection = Application::getConnection();
        $connection->truncateTable(HistoryTable::getTableName());
        $connection->truncateTable(SectionTable::getTableName());
        $connection->truncateTable(QuantityTable::getTableName());

        $days = self::DAYS;

        self::updateProductsQuantity();

        foreach($days as $count){
            $products = self::getOrderForDays($count);
            self::save($products, $count);
        }

        return self::class . '::update();';
    }

    public static function save($products, $days){
        foreach($products as $id => $product){

            $result = HistoryTable::add(array(
                'PRODUCT' => $id,
                'PARENT' => $product['PARENT'],
                'QUANTITY' => $product['QUANTITY'],
                'CATEGORY' => $product['SECTION_ID'],
                'DAYS' => $days,
                //DATE
            ));

           /* if($product['SECTIONS']){

                $rows = [];
                foreach($product['SECTIONS'] as $section){


                    $rows[] = [
                        'PRODUCT' => $id,
                        'CATEGORY' => $section
                    ];
                }

                SectionTable::addMulti($rows, true);

            }*/


            /*
            if ($result->isSuccess())
            {
                $id = $result->getId();
            }*/

        }
    }

    public static function getForCategory($section, $iblock){

        Loader::includeModule('iblock');

        $sections = [$section];

        $entity = \Bitrix\Iblock\Model\Section::compileEntityByIblock($iblock);
        $dbParentSect = $entity::getList([
            "select" => ["ID", "LEFT_MARGIN","RIGHT_MARGIN", "DEPTH_LEVEL"],
            "filter" => ['ID' => $section]
        ]);

        if ($arParentSection = $dbParentSect->fetch()) {

            $dbSect = $entity::getList([
                "select" => ["ID"], // пользовательские поля
                "filter" => [
                    '>LEFT_MARGIN' => $arParentSection['LEFT_MARGIN'],
                    '<RIGHT_MARGIN' => $arParentSection['RIGHT_MARGIN'],
                    '>DEPTH_LEVEL' => $arParentSection['DEPTH_LEVEL']
                ]
            ]);

            while($arSection = $dbSect->fetch()){
                $sections[] = $arSection['ID'];
            }

        }

        $subQuery = SectionTable::query()
            ->setSelect(['PRODUCT'])
            ->whereIn('CATEGORY', $sections);


        $dbHistory = HistoryTable::getList(array(
            'select' => array('SUM', 'DAYS'),
            'filter' => \Bitrix\Main\ORM\Query\Query::filter()
                ->whereIn('PRODUCT', $subQuery)->where("QUANTITY", ">", 0),
            'group' => array('DAYS'),
            'runtime' => array(
                new ExpressionField('SUM', 'SUM(QUANTITY)')
            )
        ));

        $history = $dbHistory->fetchAll();

        $result = [];

        $sales = self::getSalesProductInfo($iblock, $section);

        foreach(self::DAYS as $days){
            $result[$days] = [
                'DAYS'           => $days,
                'SUM'            => 0,
                'QUANTITY_STORE' => 0,
                'QUANTITY_SALES' => $sales[$days]['QUANTITY'] ?? 0,
                'QUANTITY_SALES_STORE' => $sales[$days]['QUANTITY_STORE'] ?? 0
            ];
        }


        foreach($history as $item){
            if( isset($result[$item['DAYS']]) ){
                $result[$item['DAYS']]['SUM'] = $item['SUM'];
            }
        }

        $dbQuantity = QuantityTable::getList(array(
            'select' => array('SUM', 'DAYS'),
            'filter' => \Bitrix\Main\ORM\Query\Query::filter()
                ->whereIn('PRODUCT', $subQuery)->where("QUANTITY", ">", 0),
            'group' => array('DAYS'),
            'runtime' => array(
                new ExpressionField('SUM', 'SUM(QUANTITY)')
            )
        ));

        $quantity = $dbQuantity->fetchAll();

        foreach($quantity as $item){
            if( isset($result[$item['DAYS']]) ){
                $result[$item['DAYS']]['QUANTITY_STORE'] = $item['SUM'];
            }
        }

        return $result;

        //days category quantity


    }

    protected static function getParentsItemsByFilter(int $iblock, $section = false,  array $filter = []) : array
    {
        Loader::includeModule('iblock');

        $filter['IBLOCK_ID'] = $iblock;

        if($section){
            $filter['SECTION_ID'] = $section;
            $filter['INCLUDE_SUBSECTIONS'] = 'Y';
        }

        $filterIds = [];

        $res = \CIBlockElement::GetList([], $filter, false, false, ["ID"]);

        while($arItem = $res->fetch())
        {
            $filterIds[$arItem['ID']] = $arItem['ID'];
        }

        return $filterIds;
    }

    protected static function getItemsByFilter(int $iblock, $section = false,  array $filter = []) : array
    {
        Loader::includeModule('iblock');

        $filter['IBLOCK_ID'] = $iblock;

        if($section){
            $filter['SECTION_ID'] = $section;
            $filter['INCLUDE_SUBSECTIONS'] = 'Y';
        }

        //$filter['ACTIVE'] = 'Y';
        //$filter['SECTION_GLOBAL_ACTIVE'] = 'Y';

        $filterIds = [];
        //unset($filter['NAME']);


        $res = \CIBlockElement::GetList([], $filter, false, false, ["ID"]);

        while($arItem = $res->fetch())
        {
            $filterIds[$arItem['ID']] = $arItem['ID'];
        }

        $mxResult = \CCatalogSKU::GetInfoByProductIBlock(
            $iblock
        );


        if($filter["OFFERS"]){
            $filter2 = $filter["OFFERS"];
        }

        $productIds = [];

        if($filterIds){

            $filter2['PROPERTY_'.$mxResult["SKU_PROPERTY_ID"]] = $filterIds;
            $filter2['IBLOCK_ID'] = $mxResult['IBLOCK_ID'];
            //$filter2['ACTIVE'] = 'Y';

            $res = \CIBlockElement::GetList([], $filter2, false, false, ["ID"]);

            while($arItem = $res->fetch())
            {
                $productIds[] = $arItem['ID'];
            }
        }

        return $productIds;
    }

    public static function getSalesProductInfo(int $iblock, $section = false,  array $filter = [], $productsIds = []) : array
    {
        if(!$productsIds){
            $productsIds = Statistic::getParentsItemsByFilter($iblock, $section, $filter);

            if($filter["OFFERS"]){
                $filter2 = $filter["OFFERS"];
            }

            $filter2['PROPERTY_CML2_LINK'] = $productsIds;
            $filter2['IBLOCK_ID'] = \Itb\Product::IBLOCK_OFFERS_ID;
            $filter2['ACTIVE'] = 'Y';

            $res = \CIBlockElement::GetList([], $filter2, false, false, ["ID"]);

            while($arItem = $res->fetch())
            {
                $offersId[] = $arItem['ID'];
            }

        }else{
            $offersId = $productsIds;
        }



        $connection = \Bitrix\Main\Application::getConnection();

        $arResult = [];

        foreach(self::DAYS as $days){

            $arResult[$days] = [
                'QUANTITY' => 0,
                'QUANTITY_STORE' => 0
            ];

            if(!$offersId)
                continue;

            $dateStart = new Date();
            $dateStart->add('-'.$days.' day');
            $dateEnd = new Date();

            $queryOrdersCnt = "SELECT                            
                            SUM(orders.QUANTITY) as quantitySum                           
                        FROM itb_statorder_history_orders orders
                        INNER JOIN itb_statorder_history_label labels 
                            ON orders.PRODUCT_ID = labels.PRODUCT 
                            AND orders.DATE = labels.DATE 
                        WHERE 
                            labels.RASPRODAJA = 1
                            AND orders.OFFER_ID IN (".implode(',', $offersId).")
                            AND orders.DATE >= '{$dateStart->format("Y-m-d")}'
                            AND orders.DATE <= '{$dateEnd->format("Y-m-d")}'
                            ";

            $resultOrders = $connection->query($queryOrdersCnt);
            if($ordersQuantity = $resultOrders->fetch())
            {
                $arResult[$days]['QUANTITY'] = $ordersQuantity['quantitySum'] ?: 0;
            }

            $queryStoreCnt = "SELECT 
                    SUM(quantity.QUANTITY) as quantitySum
                FROM itb_statorder_quantity quantity
                INNER JOIN itb_statorder_history_label labels 
                    ON quantity.PARENT = labels.PRODUCT 
                    AND quantity.DATE = labels.DATE 
                WHERE
                    quantity.DAYS = $days
                    AND quantity.PRODUCT IN (".implode(',', $offersId).")
                    AND labels.RASPRODAJA = 1 
                    AND quantity.QUANTITY > 0";

            $resultStore = $connection->query($queryStoreCnt);
            if($storeQuantity = $resultStore->fetch())
            {
                $arResult[$days]['QUANTITY_STORE'] = $storeQuantity['quantitySum'] ?: 0;
            }
        }

        return $arResult;

    }


    public static function getForPeriod($start, $end, $iblock, $section = false,  $filter = []){


        $productIds = static::getItemsByFilter($iblock, $section,  $filter);

        $result = [
            'PERIOD'          => $start.' - ' .$end,
            'SUM'             => 0,
            'QUANTITY_STORE'  => 0,
            'GROUP_OPT_SMALL' => 0,
            'GROUP_OPT_BIG'   => 0
        ];


        if(!$productIds)
            return $result;


        Loader::includeModule('highloadblock');
        $hlblock = HighloadBlockTable::getById(self::HLOADBLOCK_QUANTITY)->fetch();
        $entity = HighloadBlockTable::compileEntity($hlblock);
        $entity_data_class = $entity->getDataClass();


        $dbHistory = $entity_data_class::getList(array(
            'select' => array('SUM', 'UF_DATE'),
            'filter' => array(
                '=UF_PRODUCT_ID' => $productIds,
                '=UF_DATE' => new \Bitrix\Main\Type\DateTime($start,"d.m.Y"),
                ">UF_QUANTITY" => 0
            ),
            'group' => array('UF_DATE'),
            'runtime' => array(
                new ExpressionField('SUM', 'SUM(UF_QUANTITY)')
            )
        ));

        $history = $dbHistory->fetch();

        if($history){
            $result['QUANTITY_STORE'] = $history['SUM'];
        }

        $orderItems = self::getOrderForPeriod($start, $end);

        foreach($orderItems as $id => $item){

            if(in_array($id, $productIds)){
                $result['SUM'] += $item["QUANTITY"];
            }

        }

        $resultSm = static::getOrderSumForPeriodGroup($start,  $end, $productIds, self::GROUP_OPT_SMALL);

        if($resultSm && $resultSm[self::GROUP_OPT_SMALL]){
            $result['GROUP_OPT_SMALL'] = \CCurrencyLang::CurrencyFormat($resultSm[self::GROUP_OPT_SMALL],'RUB', true);
        }

        $resultBig = static::getOrderSumForPeriodGroup($start,  $end, $productIds, self::GROUP_OPT_BIG);

        if($resultBig && $resultBig[self::GROUP_OPT_BIG]){
            $result['GROUP_OPT_BIG'] = \CCurrencyLang::CurrencyFormat($resultBig[self::GROUP_OPT_BIG],'RUB', true);;
        }

        return $result;

    }

    public static function getOffersIdsByFilter($section, $iblock, $filter){

        Loader::includeModule('iblock');

        $filter['IBLOCK_ID'] = $iblock;

        if($section){
            $filter['SECTION_ID'] = $section;
            $filter['INCLUDE_SUBSECTIONS'] = 'Y';
        }

        $filter['ACTIVE'] = 'Y';
        $filter['SECTION_GLOBAL_ACTIVE'] = 'Y';

        $filterIds = [];

        $res = \CIBlockElement::GetList([], $filter, false, false, ["ID"]);

        while($arItem = $res->fetch())
        {
            $filterIds[$arItem['ID']] = $arItem['ID'];
        }

        $mxResult = \CCatalogSKU::GetInfoByProductIBlock(
            $iblock
        );


        if($filter["OFFERS"]){
            $filter2 = $filter["OFFERS"];
        }

        $productIds = [];


        if($filterIds){

            $filter2['PROPERTY_'.$mxResult["SKU_PROPERTY_ID"]] = $filterIds;
            $filter2['IBLOCK_ID'] = $mxResult['IBLOCK_ID'];
            $filter2['ACTIVE'] = 'Y';

            $res = \CIBlockElement::GetList([], $filter2, false, false, ["ID"]);

            while($arItem = $res->fetch())
            {
                $productIds[] = $arItem['ID'];
            }
        }

        return $productIds;

    }

    public static function getForCategoryFilteredNew($section, $iblock, $filter){

        $productIds = self::getOffersIdsByFilter($section, $iblock, $filter);

        $sales = self::getSalesProductInfo($iblock, $section ,  $filter, $productIds);

        $result = [];

        if(!$productIds)
            return $result;

        foreach(self::DAYS as $days){
            $result[$days] = [
                'DAYS'           => $days,
                'SUM'            => 0,
                'QUANTITY_STORE' => 0,
                'QUANTITY_SALES' => $sales[$days]['QUANTITY'] ?? 0,
                'QUANTITY_SALES_STORE' => $sales[$days]['QUANTITY_STORE'] ?? 0
            ];
        }


        $dbHistory = HistoryTable::getList(array(
            'select' => array('SUM', 'DAYS'),
            'filter' => array('PRODUCT' => $productIds, '>QUANTITY' => 0),
            'group' => array('DAYS'),
            'runtime' => array(
                new ExpressionField('SUM', 'SUM(QUANTITY)')
            )
        ));

        $history = $dbHistory->fetchAll();

        foreach($history as $item){
            if( isset($result[$item['DAYS']]) ){
                $result[$item['DAYS']]['SUM'] = $item['SUM'];
            }
        }

        $dbQuantity = QuantityTable::getList(array(
            'select' => array('SUM', 'DAYS'),
            'filter' => array('PRODUCT' => $productIds, '>QUANTITY' => 0),
            'group' => array('DAYS'),
            'runtime' => array(
                new ExpressionField('SUM', 'SUM(QUANTITY)')
            )
        ));

        $quantity = $dbQuantity->fetchAll();

        foreach($quantity as $item){
            if( isset($result[$item['DAYS']]) ){
                $result[$item['DAYS']]['QUANTITY_STORE'] = $item['SUM'];
            }
        }



        return $result;

    }


    public static function getForCategoryFiltered($section, $iblock, $filter){

        Loader::includeModule('iblock');

        $result = [];

        $sections = [$section];

        $entity = \Bitrix\Iblock\Model\Section::compileEntityByIblock($iblock);
        $dbParentSect = $entity::getList([
            "select" => ["ID", "LEFT_MARGIN","RIGHT_MARGIN", "DEPTH_LEVEL"], // пользовательские поля
            "filter" => ['ID' => $section]
        ]);

        if ($arParentSection = $dbParentSect->fetch()) {

            $dbSect = $entity::getList([
                "select" => ["ID"], // пользовательские поля
                "filter" => [
                    '>LEFT_MARGIN' => $arParentSection['LEFT_MARGIN'],
                    '<RIGHT_MARGIN' => $arParentSection['RIGHT_MARGIN'],
                    '>DEPTH_LEVEL' => $arParentSection['DEPTH_LEVEL']
                ]
            ]);

            while($arSection = $dbSect->fetch()){
                $sections[] = $arSection['ID'];
            }

        }

        $subQuery = SectionTable::query()
            ->setSelect(['PRODUCT'])
            ->whereIn('CATEGORY', $sections);


        $dbHistoryFilter = HistoryTable::getList(array(
            'select' => array('PRODUCT', 'PARENT'),
            'filter' => \Bitrix\Main\ORM\Query\Query::filter()
                ->whereIn('PRODUCT', $subQuery),
            'group' => array('PRODUCT'),
        ));


        $products = [];
        $filterIds = [];

        while($row = $dbHistoryFilter->fetch()){
            $products[$row['PARENT']][$row['PRODUCT']] = $row['PRODUCT'];
        }

        $ids = array_keys($products);

        if($ids){
            $filter['ID'] = $ids;
            $filter['IBLOCK_ID'] = $iblock;

            $res = \CIBlockElement::GetList([], $filter, false, false, ["ID"]);

            while($arItem = $res->fetch())
            {
                $filterIds[$arItem['ID']] = $arItem['ID'];
            }
        }

        foreach(self::DAYS as $days){
            $result[$days] = [
                'DAYS'           => $days,
                'SUM'            => 0,
                'QUANTITY_STORE' => 0
            ];
        }


        if($filterIds){
            $resFilter = [];
            foreach($filterIds as $id){
                if($products[$id]){
                    $resFilter = array_merge($resFilter, $products[$id]);
                }
            }

            //RAZMER


            if($resFilter){

                if($filter["OFFERS"]){

                    $mxResult = \CCatalogSKU::GetInfoByProductIBlock(
                        $iblock
                    );

                    $filter2 = $filter["OFFERS"];
                    $filter2['ID'] = $resFilter;
                    $filter2['IBLOCK_ID'] = $mxResult['IBLOCK_ID'];

                    $res = \CIBlockElement::GetList([], $filter2, false, false, ["ID"]);

                    $newResFilter = [];

                    while($arItem = $res->fetch())
                    {
                        $newResFilter[] = $arItem['ID'];
                    }

                    $resFilter = $newResFilter;

                }

                if(!$resFilter){
                    return $result;
                }

                $dbHistory = HistoryTable::getList(array(
                    'select' => array('SUM', 'DAYS'),
                    'filter' => array('PRODUCT' => $resFilter, '>QUANTITY' => 0),
                    'group' => array('DAYS'),
                    'runtime' => array(
                        new ExpressionField('SUM', 'SUM(QUANTITY)')
                    )
                ));

                $history = $dbHistory->fetchAll();

                foreach($history as $item){
                    if( isset($result[$item['DAYS']]) ){
                        $result[$item['DAYS']]['SUM'] = $item['SUM'];
                    }
                }

                $dbQuantity = QuantityTable::getList(array(
                    'select' => array('SUM', 'DAYS'),
                    'filter' => array('PRODUCT' => $resFilter, '>QUANTITY' => 0),
                    'group' => array('DAYS'),
                    'runtime' => array(
                        new ExpressionField('SUM', 'SUM(QUANTITY)')
                    )
                ));

                $quantity = $dbQuantity->fetchAll();

                foreach($quantity as $item){
                    if( isset($result[$item['DAYS']]) ){
                        $result[$item['DAYS']]['QUANTITY_STORE'] = $item['SUM'];
                    }
                }


            }

        }


        return $result;

    }


    public static function getForSearch($filter){

        $result = [];

        if($filter['=ID']) {
            $filter['=ID'] = array_filter($filter['=ID'], function ($var) {
                return is_numeric($var);
            });
        }

        foreach(self::DAYS as $days){
            $result[$days] = [
                'DAYS'           => $days,
                'SUM'            => 0,
                'QUANTITY_STORE' => 0
            ];
        }


        if($filter['=ID']){

            $sales = self::getSalesProductInfo(\Itb\Product::IBLOCK_ID, false , [], $filter['=ID']);

            foreach(self::DAYS as $days){
                $result[$days] = [
                    'DAYS'           => $days,
                    'SUM'            => 0,
                    'QUANTITY_STORE' => 0,
                    'QUANTITY_SALES' => $sales[$days]['QUANTITY'] ?? 0,
                    'QUANTITY_SALES_STORE' => $sales[$days]['QUANTITY_STORE'] ?? 0
                ];
            }

            $dbHistory = HistoryTable::getList(array(
                'select' => array('SUM', 'DAYS'),
                'filter' => array('=PARENT' => $filter['=ID'], '>QUANTITY' => 0),
                'group' => array('DAYS'),
                'runtime' => array(
                    new ExpressionField('SUM', 'SUM(QUANTITY)')
                )
            ));

            $history = $dbHistory->fetchAll();


            foreach($history as $item){
                if( isset($result[$item['DAYS']]) ){
                    $result[$item['DAYS']]['SUM'] = $item['SUM'];
                }
            }

            $dbQuantity = QuantityTable::getList(array(
                'select' => array('SUM', 'DAYS'),
                'filter' => array('=PARENT' => $filter['=ID'], '>QUANTITY' => 0),
                'group' => array('DAYS'),
                'runtime' => array(
                    new ExpressionField('SUM', 'SUM(QUANTITY)')
                )
            ));

            $quantity = $dbQuantity->fetchAll();

            foreach($quantity as $item){
                if( isset($result[$item['DAYS']]) ){
                    $result[$item['DAYS']]['QUANTITY_STORE'] = $item['SUM'];
                }
            }

        }

        return $result;
    }

    public static function updateHistoryOrdersAll(): string
    {
        self::updateHistoryOrders(self::GROUP_OPT_SMALL);
        self::updateHistoryOrders(self::GROUP_OPT_BIG);

        self::refreshHistoryOrdersAll();
        return __CLASS__.'::updateHistoryOrdersAll();';
    }

    public static function updateHistoryOrders($group, $limit = 1000): int
    {

        Loader::includeModule('iblock');
        Loader::includeModule('sale');

        $orderHistoryDb = HistoryOrdersTable::getList([
            'select' => ['ORDER_ID'],
            'order'  => ['ORDER_ID' => 'DESC'],
            'limit'  => 1
        ]);


        if($rowOrder = $orderHistoryDb->fetch()){

            $orderStart = $rowOrder['ORDER_ID'];

        }else{

            $myDate = new Date();
            $period = '-24M';
            $myDate->add($period);

            $dbRes = Order::getList([
                'select' => ['ID'],
                'filter' => [
                    ">=DATE_INSERT" => $myDate,
                    '!STATUS_ID' => "LO"
                ],
                'order' => ['ID' => 'ASC'],
                'limit' => 1
            ]);

            if($order = $dbRes->fetch()){
                $orderStart = $order['ID'];
            }

        }

        if(!$orderStart)
            return 0;

        $dbRes = Order::getList([

            'select' => [
                'ID',
                'USER.GROUP_ID',
                'BASKET.PRODUCT_ID',
                'BASKET.QUANTITY',
                "DATE_INSERT",
                "BASKET.PRICE",
                "BASKET.CURRENCY"
            ],

            'filter' => [
                ">ID"            => $orderStart,
                "<=ID"           => $orderStart + $limit,
                '!STATUS_ID'     => "LO",
                '=USER.GROUP_ID' => $group
            ],

            'order' => ['ID' => 'ASC'],

            'runtime' => [
                'USER' => [
                    'data_type' => \Bitrix\Main\UserGroupTable::class,
                    'reference' => [
                        '=this.USER_ID' => 'ref.USER_ID',
                    ],
                    'join_type' => 'left'
                ],
            ],

        ]);

        $ids = [];

        $items = [];

        while ($order = $dbRes->fetch()) {

            $ids[$order["SALE_INTERNALS_ORDER_BASKET_PRODUCT_ID"]] = $order["SALE_INTERNALS_ORDER_BASKET_PRODUCT_ID"];
            $items[] = $order;

        }

        $products = [];


        $offers = Elements\ElementOffersTable::getList([
            'select' => ['ID','CML2_LINK.ELEMENT'],
            'filter' => [
                'ID' => $ids
            ],
        ])->fetchCollection();

        foreach ($offers as $offer) {

            $id = $offer->getId();
            $item = $offer->getCml2Link()->getElement();
            $products[$id]['SECTION_ID'] = $item->getIblockSectionId();
            $products[$id]['PARENT'] = $item->getId();

        }

        $rows = [];
        $cnt = 1;

        $lastOrder = 0;

        foreach($items as $item){

            $product = $products[$item["SALE_INTERNALS_ORDER_BASKET_PRODUCT_ID"]];
            $rows[] = [
                'OFFER_ID'    => $item["SALE_INTERNALS_ORDER_BASKET_PRODUCT_ID"],
                'PRODUCT_ID'  => $product['PARENT'],
                'CATEGORY_ID' => $product['SECTION_ID'],
                'QUANTITY'    => $item['SALE_INTERNALS_ORDER_BASKET_QUANTITY'],
                'DATE'        => $item['DATE_INSERT'],
                'SUM'         => $item['SALE_INTERNALS_ORDER_BASKET_PRICE'] * $item['SALE_INTERNALS_ORDER_BASKET_QUANTITY'],
                'USER_GROUP'  => $group,
                'ORDER_ID'    => $item['ID'],
                'CURRENCY'    => $item["SALE_INTERNALS_ORDER_BASKET_CURRENCY"]
            ];
            $cnt++;


            if($cnt == 100){
                HistoryOrdersTable::addMulti($rows, true);
                $cnt = 1;
                $rows = [];
            }

            $lastOrder = $item['ID'];

        }

        if($rows){
            HistoryOrdersTable::addMulti($rows, true);
        }

        return $lastOrder;
    }

    public static function refreshHistoryOrdersAll(): string
    {
        self::refreshHistoryOrders(self::GROUP_OPT_SMALL, '-1M');
        self::refreshHistoryOrders(self::GROUP_OPT_BIG, '-1M');
        return __CLASS__.'::refreshHistoryOrdersAll();';
    }

    public static function refreshHistoryOrders(int $group, string $period = '-1M'): int
    {

        Loader::includeModule('iblock');
        Loader::includeModule('sale');

        $connection = Application::getInstance()->getConnection();
        $tableName = HistoryOrdersTable::getTableName();
        $lastOrder = 0;

        $myDate = new Date();
        $myDate->add($period);

        // Получаем агрегированные данные из истории заказов
        $orderHistoryDb = HistoryOrdersTable::getList([
            'select' => [
                'ORDER_ID',
                'SUMALL' => new ExpressionField('SUMALL', 'SUM(%s)', ['SUM'])
            ],
            'filter' => [
                '>=DATE' => $myDate,
                '=USER_GROUP' => $group
            ],
            'group' => ['ORDER_ID'],
            'order' => ['ORDER_ID' => 'DESC']
        ]);

        $ordersSum = [];

        while ($rowOrder = $orderHistoryDb->fetch()) {
            $ordersSum[$rowOrder['ORDER_ID']] = $rowOrder['SUMALL'];
        }

        // Получаем актуальные данные заказов
        $orders = [];
        $dbRes = Order::getList([

            'select' => [
                'ID',
                'STATUS_ID',
                'USER.GROUP_ID',
                'BASKET.PRODUCT_ID',
                'BASKET.QUANTITY',
                "DATE_INSERT",
                "BASKET.PRICE",
                "BASKET.CURRENCY"
            ],

            'filter' => [
                '=USER.GROUP_ID' => $group,
                '>=DATE_INSERT' => $myDate,
                '!STATUS_ID'     => "LO",
            ],

            'order' => ['ID' => 'ASC'],

            'runtime' => [
                'USER' => [
                    'data_type' => \Bitrix\Main\UserGroupTable::class,
                    'reference' => [
                        '=this.USER_ID' => 'ref.USER_ID',
                    ],
                    'join_type' => 'left'
                ],
            ],

        ]);

        while ($order = $dbRes->fetch()) {
            $orders[$order['ID']][] = $order;
        }

        if (!$orders) {
            // Если нет заказов, удаляем все записи за период
            $connection->queryExecute("
            DELETE FROM {$tableName} 
            WHERE USER_GROUP = {$group} 
            AND DATE >= '" . $myDate->format('Y-m-d H:i:s') . "'
        ");
            return 0;
        }

        // Определяем какие заказы нужно добавить, обновить или удалить
        $deleteOrders = [];
        $updateOrders = [];
        $newOrders = [];

        foreach ($orders as $orderId => $items) {
            if (!isset($ordersSum[$orderId])) {
                $newOrders[] = $orderId;
            } else {
                $sum = 0;
                foreach ($items as $item) {
                    $sum += $item['SALE_INTERNALS_ORDER_BASKET_PRICE'] * $item['SALE_INTERNALS_ORDER_BASKET_QUANTITY'];
                }
                if (abs($sum - $ordersSum[$orderId]) > 1) {
                    $updateOrders[] = $orderId;
                }
            }
        }

        // Заказы которые есть в истории но отсутствуют в актуальных данных
        foreach (array_keys($ordersSum) as $orderId) {
            if (!isset($orders[$orderId])) {
                $deleteOrders[] = $orderId;
            }
        }


        /*echo "<pre>";
        var_dump($deleteOrders);
        var_dump($updateOrders);
        var_dump($newOrders);
        echo "</pre>";
        return 0;*/

        // Удаляем ненужные записи
        if ($deleteOrders) {
            HistoryOrdersTable::deleteByFilter(['@ORDER_ID' => $deleteOrders]);
        }

        // Обновляем записи (удаляем старые, добавим новые)
        if ($updateOrders) {
            HistoryOrdersTable::deleteByFilter(['@ORDER_ID' => $updateOrders]);
            $newOrders = array_merge($newOrders, $updateOrders);
        }


        // Добавляем новые записи
        if ($newOrders) {
            $offerIds = [];
            $itemsToInsert = [];

            // Собираем все товары из новых заказов
            foreach ($newOrders as $orderId) {
                if (isset($orders[$orderId])) {
                    foreach ($orders[$orderId] as $item) {
                        $offerId = $item['SALE_INTERNALS_ORDER_BASKET_PRODUCT_ID'];
                        $offerIds[$offerId] = $offerId;
                        $itemsToInsert[] = [
                            'offer_id' => $offerId,
                            'order_item' => $item,
                            'order_id' => $orderId
                        ];
                    }
                }
            }

            // Получаем информацию о товарах
            $productsInfo = [];
            if (!empty($offerIds)) {
                $offers = Elements\ElementOffersTable::getList([
                    'select' => ['ID', 'CML2_LINK.ELEMENT'],
                    'filter' => ['ID' => $offerIds],
                ])->fetchCollection();

                foreach ($offers as $offer) {
                    $element = $offer->getCml2Link()->getElement();
                    $productsInfo[$offer->getId()] = [
                        'SECTION_ID' => $element->getIblockSectionId(),
                        'PARENT' => $element->getId()
                    ];
                }
            }

            // Формируем данные для вставки
            $rows = [];
            foreach ($itemsToInsert as $itemData) {
                $item = $itemData['order_item'];
                $offerId = $itemData['offer_id'];

                if (!isset($productsInfo[$offerId])) {
                    continue;
                }

                $productInfo = $productsInfo[$offerId];
                $rows[] = [
                    'OFFER_ID' => $offerId,
                    'PRODUCT_ID' => $productInfo['PARENT'],
                    'CATEGORY_ID' => $productInfo['SECTION_ID'],
                    'QUANTITY' => $item['SALE_INTERNALS_ORDER_BASKET_QUANTITY'],
                    'DATE' => $item['DATE_INSERT'],
                    'SUM' => $item['SALE_INTERNALS_ORDER_BASKET_PRICE'] * $item['SALE_INTERNALS_ORDER_BASKET_QUANTITY'],
                    'USER_GROUP' => $group,
                    'ORDER_ID' => $itemData['order_id'],
                    'CURRENCY' => $item['SALE_INTERNALS_ORDER_BASKET_CURRENCY']
                ];

                $lastOrder = $itemData['order_id'];
            }

            // Вставляем данные пачками по 100 записей
            foreach (array_chunk($rows, 100) as $chunk) {
                HistoryOrdersTable::addMulti($chunk, true);
            }
        }


        return $lastOrder;
    }
}