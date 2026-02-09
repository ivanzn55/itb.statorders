<?php

use \Bitrix\Main\Context,
    \Bitrix\Currency\CurrencyManager,
    \Bitrix\Main\Loader,
    \Bitrix\Main\Engine\Contract\Controllerable,
    \Bitrix\Main\Engine\ActionFilter,
    \Bitrix\Main\Engine\CurrentUser,
    \Bitrix\Main\Localization\Loc,
    \Itb\Statorders\Statistic;


Loc::loadMessages(__FILE__);

if(!Loader::includeModule('itb.statorders')) {
    ShowError(Loc::getMessage('ITB_STATISTIC_ORDER_MODULE_ERROR'));
    return;
}

class ItbStatisticComponent extends \CBitrixComponent implements Controllerable
{

    public function onPrepareComponentParams($params)
    {
        $result = array(
            'IBLOCK_TYPE' => trim($params['IBLOCK_TYPE']),
            'FILTER_NAME' => trim($params['FILTER_NAME']),
            'IBLOCK_ID' => intval($params['IBLOCK_ID']),
            'IBLOCK_CODE' => trim($params['IBLOCK_CODE']),
            'SECTION_ID' => intval($params['SECTION_ID']),
            'CACHE_TIME' => intval($params['CACHE_TIME']) > 0 ? intval($params['CACHE_TIME']) : 3600,
            //'AJAX' => $params['AJAX'] == 'N' ? 'N' : $_REQUEST['AJAX'] == 'Y' ? 'Y' : 'N',
            'CACHE_FILTER' => $params['CACHE_FILTER'] == 'Y' ? 'Y' : 'N',

        );
        return $result;
    }


    /**
     * @return void
     */
    public function executeComponent()
    {

        $this->getResult();
        $this->includeComponentTemplate();
    }


    protected function getResult()
    {

        $arrFilter = [];
        if (!empty($this->arParams["FILTER_NAME"]) && preg_match("/^[A-Za-z_][A-Za-z01-9_]*$/", $this->arParams["FILTER_NAME"]))
        {
            $arrFilter = $GLOBALS[$this->arParams["FILTER_NAME"]] ?? [];
            if (!is_array($arrFilter))
            {
                $arrFilter = [];
            }
        }

        unset($arrFilter["!PREVIEW_PICTURE"]);

        if(!$this->arParams["CACHE_FILTER"] && count($arrFilter)>0)
            $this->arParams["CACHE_TIME"] = 0;


        // если нет валидного кеша, получаем данные из БД
        if ($this->startResultCache(false, $arrFilter)) {

            if(count($arrFilter) == 0){
                $this->arResult['ITEMS'] = Statistic::getForCategory($this->arParams['SECTION_ID'], $this->arParams['IBLOCK_ID']);

            }elseif($this->arParams['SECTION_ID']){
                $this->arResult['ITEMS'] = Statistic::getForCategoryFilteredNew($this->arParams['SECTION_ID'], $this->arParams['IBLOCK_ID'], $arrFilter);

            }elseif($arrFilter['=ID']){
                $this->arResult['ITEMS'] = Statistic::getForSearch($arrFilter);

            } elseif(count($arrFilter)){
                $this->arResult['ITEMS'] = Statistic::getForCategoryFilteredNew($this->arParams['SECTION_ID'], $this->arParams['IBLOCK_ID'], $arrFilter);
            }


            // кэш не затронет весь код ниже, он будут выполняться на каждом хите, здесь работаем с другим $arResult, будут доступны только те ключи массива, которые перечислены в вызове SetResultCacheKeys()
            if (isset($this->arResult)) {
                // ключи $arResult перечисленные при вызове этого метода, будут доступны в component_epilog.php и ниже по коду, обратите внимание там будет другой $arResult
                $this->SetResultCacheKeys(
                    array()
                );
                // подключаем шаблон и сохраняем кеш
                //$this->IncludeComponentTemplate();
            } else { // если выяснилось что кешировать данные не требуется, прерываем кеширование и выдаем сообщение «Страница не найдена»
                $this->AbortResultCache();
                /*\Bitrix\Iblock\Component\Tools::process404(
                    Loc::getMessage('PAGE_NOT_FOUND'),
                    true,
                    true
                );*/
            }
        }
    }


    /**
     * @return array[]
     */
    public function configureActions(): array
    {
        return [
            'sendForm' => [
                'prefilters' => [],
            ],
        ];
    }



    /**
     * Обработчик для формы с результатами
     * @param $requestData
     * @return array
     */
    public function sendFormAction($requestData)
    {
        try {
            $params = [];
            parse_str(urldecode($requestData), $params);


            return [];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }


}
