<?php

declare(strict_types=1);

namespace FacturaScripts\Plugins\DeCompraAVenta;

use FacturaScripts\Core\Template\InitClass;

final class Init extends InitClass
{
    public function init(): void
    {
        $this->loadExtension(new Extension\Controller\EditAlbaranProveedor());
        $this->loadExtension(new Extension\Controller\EditFacturaProveedor());
        $this->loadExtension(new Extension\Controller\EditPedidoProveedor());
        $this->loadExtension(new Extension\Controller\EditPresupuestoProveedor());
    }

    public function update(): void
    {
        //
    }

    public function uninstall(): void
    {
        //
    }
}
