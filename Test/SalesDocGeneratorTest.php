<?php

declare(strict_types=1);

namespace FacturaScripts\Plugins\DeCompraAVenta\Test;

use FacturaScripts\Core\Base\DataBase\DataBaseWhere;
use FacturaScripts\Core\Model\Base\SalesDocument;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\FacturaCliente;
use FacturaScripts\Dinamic\Model\Impuesto;
use FacturaScripts\Plugins\DeCompraAVenta\Lib\SalesDocGenerator;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use FacturaScripts\Test\Traits\RandomDataTrait;
use PHPUnit\Framework\TestCase;

final class SalesDocGeneratorTest extends TestCase
{
    use DefaultSettingsTrait;
    use RandomDataTrait;
    use LogErrorsTrait;

    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();
    }

    public function testGenerateCreatesSalesDocFromRealPurchaseDoc(): void
    {
        $source = $this->getRandomSupplierInvoice(date('d-m-Y'));
        self::assertTrue($source->save());
        $sourceCode = $source->primaryColumnValue();
        self::assertNotEmpty($sourceCode);

        $customer = $this->getRandomCustomer(self::class);
        self::assertTrue($customer->save());
        $loadedCustomer = new Cliente();
        self::assertTrue($loadedCustomer->loadFromCode($customer->codcliente));

        $generator = new SalesDocGenerator();
        $result = $generator->generate('FacturaProveedor', (string)$sourceCode, 'FacturaCliente', $loadedCustomer);

        self::assertInstanceOf(SalesDocument::class, $result);
        self::assertInstanceOf(FacturaCliente::class, $result);
        self::assertNotEmpty($result->primaryColumnValue());
        self::assertSame($loadedCustomer->codcliente, $result->codcliente);
        $lines = $result->getLines();
        self::assertNotEmpty($lines);

        foreach ($lines as $line) {
            self::assertIsNumeric($line->cantidad);
            self::assertIsNumeric($line->pvpunitario);
            self::assertIsNumeric($line->pvpsindto);
            self::assertIsNumeric($line->pvptotal);
            self::assertIsNumeric($line->iva);
            self::assertIsNumeric($line->recargo);
            self::assertIsNumeric($line->irpf);

            $qty = (float) $line->cantidad;
            $unit = (float) $line->pvpunitario;
            $dto1 = (float) $line->dtopor;
            $dto2 = (float) $line->dtopor2;
            $expectedBase = round($qty * $unit * (1 - ($dto1 / 100)) * (1 - ($dto2 / 100)), 2);

            self::assertEqualsWithDelta($expectedBase, (float) $line->pvpsindto, 0.02);
            self::assertEqualsWithDelta((float) $line->pvpsindto, (float) $line->pvptotal, 0.02);
        }

        $generalHas21 = false;
        foreach ($lines as $line) {
            if (abs((float) $line->iva - 21.0) < 0.0001) {
                $generalHas21 = true;
                self::assertEqualsWithDelta(0.0, (float) $line->recargo, 0.0001);
            }
        }
        self::assertTrue($generalHas21, 'No hay líneas con IVA 21 en cliente régimen general.');
    }

    public function testGenerateReturnsNullWhenSourceCodeIsInvalid(): void
    {
        $customer = $this->getRandomCustomer(self::class);
        self::assertTrue($customer->save());

        $generator = new SalesDocGenerator();
        $result = $generator->generate('FacturaProveedor', 'INVALID-CODE-' . mt_rand(1000, 9999), 'FacturaCliente', $customer);
        self::assertNull($result);
    }

    public function testGenerateReturnsNullWhenSourceModelIsInvalid(): void
    {
        $customer = $this->getRandomCustomer(self::class);
        self::assertTrue($customer->save());

        $generator = new SalesDocGenerator();
        self::assertNull($generator->generate('ModeloInexistente', 'SRC1', 'FacturaCliente', $customer));
    }

    public function testGenerateAppliesRecargoForCustomerWithRecargoRegimen(): void
    {
        $source = $this->getRandomSupplierInvoice(date('d-m-Y'));
        self::assertTrue($source->save());

        $customer = $this->getRandomCustomer(self::class . '-recargo');
        $customer->regimeniva = 'Recargo';
        self::assertTrue($customer->save());

        $loadedCustomer = new Cliente();
        self::assertTrue($loadedCustomer->loadFromCode($customer->codcliente));
        self::assertSame('Recargo', $loadedCustomer->regimeniva);

        $generator = new SalesDocGenerator();
        $result = $generator->generate(
            'FacturaProveedor',
            (string)$source->id(),
            'FacturaCliente',
            $loadedCustomer
        );

        self::assertInstanceOf(FacturaCliente::class, $result);
        $lines = $result->getLines();
        self::assertNotEmpty($lines);

        $hasTaxedLine = false;
        $has21 = false;
        foreach ($lines as $line) {
            if ((float) $line->iva > 0.0) {
                $hasTaxedLine = true;
                $where = [new DataBaseWhere('iva', (float) $line->iva)];
                $tax = new Impuesto();
                self::assertTrue($tax->loadWhere($where), 'No se encontró impuesto para el IVA de la línea.');
                self::assertEqualsWithDelta(
                    $tax->recargo,
                    (float) $line->recargo,
                    0.0001,
                    'El recargo de línea no coincide con el recargo configurado en Impuesto para ese IVA.'
                );

                if (abs((float) $line->iva - 21.0) < 0.0001) {
                    $has21 = true;
                    self::assertEqualsWithDelta(5.2, (float) $line->recargo, 0.0001);
                }
            }
        }

        self::assertTrue($hasTaxedLine, 'El documento generado no contiene líneas con IVA > 0 para validar recargo.');
        self::assertTrue($has21, 'No hay líneas con IVA 21 para validar recargo 5.2.');
    }

    protected function tearDown(): void
    {
        $this->logErrors();
    }
}
