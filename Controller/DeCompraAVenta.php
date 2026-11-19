<?php

declare(strict_types=1);

namespace FacturaScripts\Plugins\DeCompraAVenta\Controller;

use FacturaScripts\Core\Lib\ExtendedController\BaseView;
use FacturaScripts\Core\Lib\ExtendedController\PanelController;
use FacturaScripts\Core\Model\Base\SalesDocument;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Lib\Widget\WidgetSelect;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Plugins\DeCompraAVenta\Lib\SalesDocGenerator;

class DeCompraAVenta extends PanelController
{
    private const array SOURCES = ['PresupuestoProveedor', 'PedidoProveedor', 'AlbaranProveedor', 'FacturaProveedor'];
    private const array TARGETS = ['PresupuestoCliente', 'PedidoCliente', 'AlbaranCliente', 'FacturaCliente'];

    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'sales';
        $data['title'] = 'dcv-create-sales-doc';
        $data['icon'] = 'fa-solid fa-arrows-left-right';
        $data['showonmenu'] = false;
        return $data;
    }

    protected function createViews(): void
    {
        $this->addEditView('EditDeCompraAVenta', 'Cliente', 'dcv-create-sales-doc', 'fa-solid fa-arrows-left-right')
            ->setSettings('btnDelete', false)
            ->setSettings('btnNew', false)
            ->setSettings('btnPrint', false)
            ->setSettings('btnSave', false)
            ->addButton([
                'action' => 'generate-sales-doc',
                'color' => 'primary',
                'icon' => 'fa-solid fa-check',
                'label' => 'generate'
            ]);
    }

    protected function execPreviousAction($action): bool
    {
        if ($action === 'generate-sales-doc') {
            return $this->generateSalesDocAction();
        }
        return parent::execPreviousAction($action);
    }

    protected function loadData($viewName, $view): void
    {
        if ($viewName !== 'EditDeCompraAVenta') {
            return;
        }

        $this->setEditViewValues($view);
    }

    private function generateSalesDocAction(): bool
    {
        $sourceModel = (string)$this->request->input('sourceModel', '');
        $sourceCode = (string)$this->request->input('sourceCode', '');
        $targetModel = (string)$this->request->input('targetModel', '');
        $codcliente = (string)$this->request->input('codcliente', '');

        if ($sourceCode === '' || !in_array($sourceModel, self::SOURCES, true)) {
            Tools::log()->warning('dcv-no-doc');
            return true;
        }
        if (!in_array($targetModel, self::TARGETS, true)) {
            Tools::log()->warning('dcv-invalid-target');
            return true;
        }
        if ($codcliente === '') {
            Tools::log()->warning('dcv-select-customer');
            return true;
        }

        $customer = new Cliente();
        if (false === $customer->load($codcliente)) {
            Tools::log()->warning('dcv-select-customer');
            return true;
        }

        $generator = new SalesDocGenerator();
        $createdDoc = $generator->generate($sourceModel, $sourceCode, $targetModel, $customer);
        if (!$createdDoc instanceof SalesDocument) {
            Tools::log()->warning('dcv-create-error');
            return true;
        }

        $this->redirect($createdDoc->url());
        return false;
    }

    private function setEditViewValues(BaseView $view): void
    {
        $targetCol = $view->columnForField('targetModel');
        if (null === $targetCol || false === $targetCol->widget instanceof WidgetSelect) {
            return;
        }

        $targetCol->widget->setValuesFromArray([
            ['value' => 'PresupuestoCliente', 'title' => 'PresupuestoCliente'],
            ['value' => 'PedidoCliente', 'title' => 'PedidoCliente'],
            ['value' => 'AlbaranCliente', 'title' => 'AlbaranCliente'],
            ['value' => 'FacturaCliente', 'title' => 'FacturaCliente'],
        ], false, true);
    }
}
