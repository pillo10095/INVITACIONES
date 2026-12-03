<?php
/**
 * Mercado Pago Configuration
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

return [
    // Credenciales de producción (cambiar en .env)
    'access_token' => $_ENV['MP_ACCESS_TOKEN'] ?? 'APP_USR-XXXXXXXX-XXXX-XXXX-XXXX-XXXXXXXXXXXX',
    'public_key'   => $_ENV['MP_PUBLIC_KEY'] ?? 'APP_USR-XXXXXXXX-XXXX-XXXX-XXXX-XXXXXXXXXXXX',
    
    // Webhook secret para validar notificaciones
    'webhook_secret' => $_ENV['MP_WEBHOOK_SECRET'] ?? 'whsec_XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX',
    
    // Configuración de la aplicación
    'currency' => 'MXN',
    'country'  => 'MX',
    
    // URLs de retorno (ajustar a tu dominio)
    'base_url' => $_ENV['APP_URL'] ?? 'http://localhost:8000',
    'success_url' => '/cliente/panel.php?payment=success',
    'failure_url' => '/cliente/panel.php?payment=failure',
    'pending_url' => '/cliente/panel.php?payment=pending',
    
    // Webhook endpoint
    'webhook_url' => '/public/webhook_mercadopago.php',
    
    // Configuración de preferencia
    'auto_return' => 'approved',
    'back_urls' => [
        'success' => '/cliente/panel.php?payment=success',
        'failure' => '/cliente/panel.php?payment=failure',
        'pending' => '/cliente/panel.php?payment=pending',
    ],
    
    // Ítems por defecto para preferencias
    'default_items' => [
        'category_id' => 'entertainment',
        'picture_url' => '/assets/img/placeholder-template.jpg',
    ],
];