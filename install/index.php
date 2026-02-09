<?
defined('B_PROLOG_INCLUDED') and (B_PROLOG_INCLUDED === true) or die();

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;
use Itb\Statorders\Orm\HistoryTable;
use Itb\Statorders\Orm\SectionTable;
use Itb\Statorders\Orm\QuantityTable;

Loc::loadMessages(__FILE__);

Class itb_statorders extends CModule
{
    /** @var string */
    public $MODULE_ID = "itb.statorders";
    /** @var string */
    public $MODULE_VERSION;
    /** @var string */
    public $MODULE_VERSION_DATE;
    /** @var string */
    public $MODULE_NAME;
    /** @var string */
    public $MODULE_DESCRIPTION;
    /** @var string */
    public $MODULE_GROUP_RIGHTS;
    /** @var string */
    public $PARTNER_NAME;
    /** @var string */
    public $PARTNER_URI;

    public function __construct()
    {

        $arModuleVersion = array();

        include __DIR__ . '/version.php';
        if (is_array($arModuleVersion) && array_key_exists('VERSION', $arModuleVersion)) {
            $this->MODULE_VERSION = $arModuleVersion['VERSION'];
            $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        }
        $this->MODULE_ID = "itb.statorders";
        $this->MODULE_NAME = Loc::getMessage('ITB_STATISTIC_ORDER_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('ITB_STATISTIC_ORDER_MODULE_DESCRIPTION');
        $this->MODULE_GROUP_RIGHTS = 'Y';
        $this->PARTNER_NAME = "ITB";
        $this->PARTNER_URI = "";
    }

    public function getPageLocal($page)
    {
        return str_replace('index.php', $page, Loader::getLocal('modules/'.$this->MODULE_ID.'/install/index.php'));
    }

    public function InstallDB($arParams = array())
    {

        if (Loader::includeModule($this->MODULE_ID)) {
            HistoryTable::getEntity()->createDbTable();
            SectionTable::getEntity()->createDbTable();
            QuantityTable::getEntity()->createDbTable();
        }

        \CAgent::AddAgent( "\\Itb\\Statorders\\Statistic::update();", $this->MODULE_ID, "N",  3600, "", "Y");

        return true;
    }

    public function UnInstallDB($arParams = array())
    {
        if (!$_REQUEST['savedata']) {
            if (Loader::includeModule('itb.multidomains')) {
                $connection = Application::getInstance()->getConnection();
                $connection->dropTable(HistoryTable::getTableName());
                $connection->dropTable(SectionTable::getTableName());
                $connection->dropTable(QuantityTable::getTableName());
            }
        }

        \CAgent::RemoveModuleAgents($this->MODULE_ID);

        return true;
    }

    public function InstallEvents()
    {

        //$eventManager = \Bitrix\Main\EventManager::getInstance();
        //$eventManager->registerEventHandler("main", "OnBeforeEndBufferContent", $this->MODULE_ID, "\Itb\Stat\Event", "OnBeforeEndBufferContent", 1000);

        return true;
    }

    public function UnInstallEvents()
    {
        //$eventManager = \Bitrix\Main\EventManager::getInstance();
        //$eventManager->unRegisterEventHandler('main', 'OnBeforeEndBufferContent', $this->MODULE_ID);

        return true;
    }

    public function InstallFiles($arParams = array())
    {
        /*
       CopyDirFiles(__DIR__."/admin", $_SERVER["DOCUMENT_ROOT"] . "/bitrix/admin", true, true);
       CopyDirFiles(__DIR__."/public", $_SERVER["DOCUMENT_ROOT"], true, true);
       */
       if (!CopyDirFiles(__DIR__."/components", $_SERVER["DOCUMENT_ROOT"] . "/bitrix/components", true, true)) {
           CAdminMessage::ShowMessage(Loc::getMessage("ERRORS_SAVE_FILE", ['#DIR#' => __DIR__ . "bitrix/components"]));
       }


        return true;
    }

    public function UnInstallFiles()
    {
        //DeleteDirFiles(__DIR__.'/admin/', $_SERVER['DOCUMENT_ROOT'].'/bitrix/admin');
        return true;
    }


    public function DoInstall()
    {
        ModuleManager::registerModule($this->MODULE_ID);
        $this->InstallFiles();
        $this->InstallDB();
        $this->InstallEvents();

    }

    public function DoUninstall()
    {

        $this->uninstallFiles();
        $this->uninstallEvents();
        $this->uninstallDB();
        ModuleManager::unregisterModule($this->MODULE_ID);

        return true;
    }


}