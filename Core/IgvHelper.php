<?php

/**
 * Calcula el desglose tributario (Catálogo N° 07 SUNAT) ítem por ítem
 * a partir del precio final de venta (IGV incluido cuando aplica).
 */
class IgvHelper {
    /**
     * Toma un arreglo de ítems con 'subtotal' (o 'total'), 'codigo_afectacion_igv' y 'porcentaje_igv'.
     * Devuelve el resumen consolidado: op_gravada, op_exonerada, op_inafecta, op_ivap, igv, subtotal, total.
     */
    public static function calcularDesglose(array $items): array {
        $brutoGravado = 0.0;
        $brutoExonerado = 0.0;
        $brutoInafecto = 0.0;
        $brutoIvap = 0.0;

        $baseGravadaSinRedondeo = 0.0;
        $baseIvapSinRedondeo = 0.0;

        foreach ($items as $it) {
            $monto = (float)($it['subtotal'] ?? $it['total'] ?? 0);
            if ($monto <= 0) {
                continue;
            }
            $codigo = (string)($it['codigo_afectacion_igv'] ?? '10');
            $pct = isset($it['porcentaje_igv']) ? (float)$it['porcentaje_igv'] : ($codigo === '10' ? 18.0 : ($codigo === '17' ? 4.0 : 0.0));

            if ($codigo === '20' || ($pct <= 0 && $codigo !== '30')) {
                $brutoExonerado += $monto;
            } elseif ($codigo === '30') {
                $brutoInafecto += $monto;
            } elseif ($codigo === '17') {
                $brutoIvap += $monto;
                $baseIvapSinRedondeo += $monto / (1.0 + ($pct / 100.0));
            } else {
                $brutoGravado += $monto;
                $factor = $pct > 0 ? (1.0 + ($pct / 100.0)) : 1.18;
                $baseGravadaSinRedondeo += $monto / $factor;
            }
        }

        $opGravada = round($baseGravadaSinRedondeo, 2);
        $opIvap = round($baseIvapSinRedondeo, 2);
        $opExonerada = round($brutoExonerado, 2);
        $opInafecta = round($brutoInafecto, 2);

        $igvGravado = round($brutoGravado - $opGravada, 2);
        $igvIvap = round($brutoIvap - $opIvap, 2);
        $igvTotal = round($igvGravado + $igvIvap, 2);

        $subtotal = round($opGravada + $opExonerada + $opInafecta + $opIvap, 2);
        $total = round($brutoGravado + $brutoExonerado + $brutoInafecto + $brutoIvap, 2);

        return [
            'op_gravada'   => $opGravada,
            'op_exonerada' => $opExonerada,
            'op_inafecta'  => $opInafecta,
            'op_ivap'      => $opIvap,
            'igv'          => $igvTotal,
            'subtotal'     => $subtotal,
            'total'        => $total,
        ];
    }
}
