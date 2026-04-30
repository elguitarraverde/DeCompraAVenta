<?php

declare(strict_types=1);

namespace FacturaScripts\Plugins\DeCompraAVenta\Lib;

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Lib\Calculator;
use FacturaScripts\Core\Model\Base\BusinessDocument;
use FacturaScripts\Core\Model\Base\BusinessDocumentLine;
use FacturaScripts\Core\Model\Base\SalesDocument;
use FacturaScripts\Dinamic\Model\Cliente;

final class SalesDocGenerator
{
    public function generate(string $sourceModel, string $sourceCode, string $targetModel, Cliente $customer): ?SalesDocument
    {
        $sourceClass = '\\FacturaScripts\\Dinamic\\Model\\' . $sourceModel;
        if (class_exists($sourceClass) === false) {
            return null;
        }

        $sourceDoc = new $sourceClass();
        if ($sourceDoc instanceof BusinessDocument === false) {
            return null;
        }

        if (false === $sourceDoc->load($sourceCode)) {
            return null;
        }

        $targetClass = '\\FacturaScripts\\Dinamic\\Model\\' . $targetModel;
        if (class_exists($targetClass) === false) {
            return null;
        }

        $targetDoc = new $targetClass();
        if ($targetDoc instanceof SalesDocument === false) {
            return null;
        }

        if (false === $targetDoc->setSubject($customer)) {
            return null;
        }

        $dataBase = new DataBase();
        $dataBase->beginTransaction();

        if (false === $targetDoc->save()) {
            $dataBase->rollback();
            return null;
        }

        if (false === $this->copyReferenceQuantityLines($sourceDoc->getLines(), $targetDoc)) {
            $dataBase->rollback();
            return null;
        }

        $dataBase->commit();
        return $targetDoc;
    }

    /**
     * @param BusinessDocumentLine[] $sourceLines
     */
    private function copyReferenceQuantityLines(array $sourceLines, SalesDocument $targetDoc): bool
    {
        $newLines = [];
        foreach ($sourceLines as $sourceLine) {
            $reference = $sourceLine->referencia;
            if ($reference === '') {
                $newLine = $targetDoc->getNewLine();
                $newLine->cantidad = $sourceLine->cantidad;
                $newLine->descripcion = $sourceLine->descripcion;
                $newLine->pvpunitario = $sourceLine->pvpunitario;
            } else {
                $newLine = $targetDoc->getNewProductLine($reference);
                $newLine->cantidad = $sourceLine->cantidad;
            }
            $newLines[] = $newLine;
        }

        return $newLines !== [] && Calculator::calculate($targetDoc, $newLines, true);
    }
}
