<?php

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Localization\Loc as Loc;

Loc::loadMessages(__FILE__);

$arComponentDescription = array(
    "NAME" => Loc::getMessage('ITB_STATISTIC_ORDER_DESCRIPTION_NAME'),
    "DESCRIPTION" => Loc::getMessage('ITB_STATISTIC_ORDER_DESCRIPTION_DESCRIPTION'),
    "SORT" => 20,
    "PATH" => array (
        "ID" => "itbstatic",
        "NAME" => GetMessage("ITB_STATISTIC_ORDER_DESCRIPTION_NAME"),
        "SORT" => 1,
    ),
);