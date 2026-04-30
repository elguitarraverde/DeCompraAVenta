<?php

declare(strict_types=1);

namespace FacturaScripts\Plugins\DeCompraAVenta\Extension\Controller;

use Closure;
use FacturaScripts\Core\Lib\ExtendedController\EditController;
use FacturaScripts\Core\Tools;

trait PurchaseControllerTrait
{
    public function createViews(): Closure
    {
        return function () {
            /** @var EditController $this */
            if(null === $this->getModel()->id()){
                return;
            }

            $sourceModel = $this->getModelClassName();
            $sourceCode = (string) $this->request->queryOrInput('code', '');
            $this->tab($this->getMainViewName())->addButton([
                'action' => 'DeCompraAVenta?sourceModel=' . rawurlencode($sourceModel) . '&sourceCode=' . rawurlencode($sourceCode),
                'color' => 'info',
                'icon' => 'fa-solid fa-arrows-left-right',
                'label' => Tools::lang()->trans('dcv-create-sales-doc'),
                'type' => 'link',
            ]);
        };
    }
}
