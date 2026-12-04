<?php

/*
|--------------------------------------------------------------------------
| Datos de la clínica
|--------------------------------------------------------------------------
| Única fuente de los datos que se imprimen en el encabezado de los PDF para
| impresión y de los documentos (facturas, órdenes, pagos...). Cambie aquí los
| valores de ejemplo por los reales; el logo está en
| resources/views/impresion/partials/logo.blade.php.
*/

return [
    'nombre' => 'HealthWare',
    'razon_social' => 'HealthWare · Sistema de Gestión Clínica',
    'direccion' => 'San Salvador, El Salvador',
    'telefono' => '+503 0000-0000',
    'correo' => 'contacto@healthware.test',
    'nit' => '0000-000000-000-0',
    'nrc' => '000000-0',

    // Cuenta administradora principal: la que crea el seeder con ADMIN_CORREO del .env. Nadie puede
    // eliminarla, desactivarla ni cambiarle el rol o el correo (ni siquiera ella misma).
    'admin_principal' => env('ADMIN_CORREO', 'admin@healthware.com'),
];
