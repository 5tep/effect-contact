<?php

namespace common\modules\student\components\report;

use common\models\User;
use Yii;

class ReportLoader extends yii\base\Component implements \common\modules\student\interfaces\DynamicComponentInterface, \common\modules\student\interfaces\RoutableComponentInterface
{
    public $componentName = "Отчёт по эффективному контакту";
    public $baseRoute = 'student/report';

    public function getComponentName()
    {
        return $this->componentName;
    }

    public function getBaseRoute()
    {
        return $this->baseRoute;
    }

    public function isAllowedToRole($role)
    {
        switch ($role) {
            case (User::ROLE_TEACHER):
            case(User::ROLE_EMPLOYER):
                return true;
            default:
                return false;
        }
    }

    public static function getUrlRules()
    {
        return [
            'student/report' => 'report/index',
            'student/report/info' => 'report/info'
        ];
    }

    public static function getConfig()
    {
        return [
            'class' => 'common\modules\student\components\report\reportLoader'
        ];
    }

    public static function getController()
    {
        return __NAMESPACE__ . '\\controllers\\ReportsController';
    }
}