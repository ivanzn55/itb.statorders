<?php

namespace Itb\Statorders\Product;

use Bitrix\Main\Type\DateTime as BitrixDateTime;
use Bitrix\Iblock\Elements;
use Bitrix\Main\Loader;
use Itb\Statorders\Orm\HistoryLabelTable;

class Label
{
    public static function saveToday(): string
    {
        Loader::includeModule('iblock');

        $date = new BitrixDateTime(date('d.m.Y'), "d.m.Y");

        $dbHistoryLabelTable = HistoryLabelTable::getList(array(
            'select' => array('PRODUCT'),
            'filter' => array("=DATE" => $date),
            'limit'  => 1
        ));

        if(!$dbHistoryLabelTable->fetch()){

            $elements = Elements\ElementCatalogTable::getList([
                'select' => ['ID', 'NEW', 'RASPRODAJA','PRODUCT_LASTEST', 'SALE', 'XIT'],
                'filter' => [
                    'ACTIVE' => 'Y',
                    [
                        'LOGIC' => 'OR',
                        ['SALE.VALUE'        => 1],
                        ['XIT.VALUE'         => 1],
                        ['NEW.VALUE'         => 1],
                        ['RASPRODAJA.VALUE'  => 1],
                        ['!PRODUCT_LASTEST.VALUE'    => false],
                    ]
                ]
            ])->fetchCollection();

            $cnt = 0;
            $rows = [];

            foreach($elements as $element){

                ++$cnt;

                $id = $element->getId();
                $rows[$id] = [];

                $rows[$id]['PRODUCT'] = $id;

                $salesProp = $element->getSale();
                if($salesProp){
                    $sales = $salesProp->getValue();
                }else{
                    $sales = false;
                }

                $rows[$id]['SALE'] = $sales ? 1 : 0;

                $hitProp = $element->getXit();
                if($hitProp){
                    $hit = $hitProp->getValue();
                }else{
                    $hit = false;
                }

                $rows[$id]['XIT'] = $hit ? 1 : 0;

                $rasprodajaProp = $element->getRasprodaja();
                if($rasprodajaProp){
                    $rasprodaja = $rasprodajaProp->getValue();
                }else{
                    $rasprodaja = false;
                }

                $rows[$id]['RASPRODAJA'] = $rasprodaja ? 1 : 0;

                $newProp = $element->getNew();
                if($newProp){
                    $new = $newProp->getValue();
                }else{
                    $new = false;
                }

                $rows[$id]['NEW'] = $new ? 1 : 0;

                $lastestProp = $element->getProductLastest();
                if($lastestProp){
                    $lastest = $lastestProp->getValue();
                }else{
                    $lastest = false;
                }

                $rows[$id]['LASTEST'] = $lastest ? 1 : 0;

                //$rows[$id]['DATE'] = $date;

                if($cnt == 1000){
                    HistoryLabelTable::addMulti($rows, true);
                    $rows = [];
                    $cnt = 0;
                }

            }

            if($rows){
                HistoryLabelTable::addMulti($rows, true);
            }

        }

        return self::class . '::saveToday();';
    }
}