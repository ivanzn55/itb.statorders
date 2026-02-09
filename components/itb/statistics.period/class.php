<?php

use \Bitrix\Main\Context,
    \Bitrix\Currency\CurrencyManager,
    \Bitrix\Main\Loader,
    \Bitrix\Main\Engine\Contract\Controllerable,
    \Bitrix\Main\Engine\ActionFilter,
    \Bitrix\Main\Engine\CurrentUser,
    \Bitrix\Main\Localization\Loc,
    \Itb\Statorders\Statistic,
    \Bitrix\Main\Type\DateTime;


Loc::loadMessages(__FILE__);

if(!Loader::includeModule('itb.statorders')) {
    ShowError(Loc::getMessage('ITB_STATISTIC_ORDER_MODULE_ERROR'));
    return;
}

class ItbStatisticPeriodComponent extends \CBitrixComponent implements Controllerable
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
        unset($arrFilter["=AVAILABLE"]);

        $this->arResult['FILTER'] = $arrFilter;

        $this->includeComponentTemplate();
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
     * @return array
     */
    public function sendFormAction()
    {
        try {

            $params = $this->request->getPostList()->toArray();
            $this->arParams = unserialize(base64_decode($params['PARAMS']));
            $arrFilter = unserialize(base64_decode($params['FILTER']));

            if(!$arrFilter){
                $arrFilter = [];
            }

            if(!$params['datestart'] || !$params['dateend']){
                throw new \Exception('Неверно указана начальная или конечная дата');
            }

            $dateStart = new DateTime($params['datestart'],"d.m.Y");
            $dateEnd = new DateTime($params['dateend'],"d.m.Y");


            if($dateStart->getTimestamp() > $dateEnd->getTimestamp()){
                throw new \Exception('Начальная дата не может быть больше конечной даты');
            }

            $result = Statistic::getForPeriod(
                $params['datestart'],
                $params['dateend'],
                $this->arParams['IBLOCK_ID'],
                $this->arParams['SECTION_ID'],
                $arrFilter
            );

            return [
                'error'   => false,
                'success' => true,
                'result' => $result
            ];

        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }


}
