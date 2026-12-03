<?php
/* RONDA 83 (concordancia): los datos de contacto que se muestran en la
   web (seccion Encuentranos y pie) salen de Configuracion, no de texto
   fijo. Antes el horario y el telefono de la web decian otra cosa que
   la Configuracion (6:00 AM - 10:30 PM y 074 618512 / 969 329 854).
   Se lee primero la cache del servidor (sin BD) y si esta fria se lee
   de la BD; si todo falla se usan los valores por defecto. Se calcula
   una sola vez por pagina aunque se incluya dos veces. */
if (!isset($contactoTelefono)) {
    $contactoTienda = [
        'telefono_whatsapp' => '+51 987654321',
        'direccion_fisica' => 'Av. Grau #156, Chiclayo - Perú',
    ];
    $contactoOperativa = [
        'horario_apertura' => '08:00:00',
        'horario_cierre' => '21:00:00',
    ];
    try {
        require_once __DIR__ . '/../../../Core/Cache.php';
        $cfgTienda = Cache::get('cfg:tienda');
        $cfgOperativa = Cache::get('cfg:operativa');
        if (!is_array($cfgTienda) || !is_array($cfgOperativa)) {
            require_once __DIR__ . '/../../../Models/configuracionModel.php';
            $cfgModel = new ConfiguracionModel();
            if (!is_array($cfgTienda)) {
                $cfgTienda = $cfgModel->obtenerTienda();
            }
            if (!is_array($cfgOperativa)) {
                $cfgOperativa = $cfgModel->obtenerOperativa();
            }
        }
        if (is_array($cfgTienda)) {
            $contactoTienda = array_merge($contactoTienda, $cfgTienda);
        }
        if (is_array($cfgOperativa)) {
            $contactoOperativa = array_merge($contactoOperativa, $cfgOperativa);
        }
    } catch (Throwable $e) {
        // Sin BD ni cache: se queda con los valores por defecto.
    }

    // Telefono para mostrar: "+51 987654321" -> "+51 987 654 321".
    $contactoTelefono = trim((string)($contactoTienda['telefono_whatsapp'] ?? ''));
    if (preg_match('/^\+51(\d{3})(\d{3})(\d{3})$/', preg_replace('/\s+/', '', $contactoTelefono), $mTel)) {
        $contactoTelefono = '+51 ' . $mTel[1] . ' ' . $mTel[2] . ' ' . $mTel[3];
    }
    // Solo digitos para el enlace de WhatsApp (wa.me/51987654321).
    $contactoTelefonoWa = preg_replace('/\D+/', '', (string)($contactoTienda['telefono_whatsapp'] ?? ''));
    // Direccion fisica de la tienda.
    $contactoDireccion = trim((string)($contactoTienda['direccion_fisica'] ?? '')) ?: 'Av. Grau #156, Chiclayo - Perú';
    // Horario: "08:00:00" -> "8:00 AM", "21:00:00" -> "9:00 PM".
    $contactoHoraAp = date('g:i A', strtotime((string)($contactoOperativa['horario_apertura'] ?? '08:00:00')));
    $contactoHoraCi = date('g:i A', strtotime((string)($contactoOperativa['horario_cierre'] ?? '21:00:00')));
    $contactoHorario = 'Lun-Dom: ' . $contactoHoraAp . ' - ' . $contactoHoraCi;
    $contactoHorarioPie = 'Lun a Dom: ' . $contactoHoraAp . ' - ' . $contactoHoraCi;
}
?>
