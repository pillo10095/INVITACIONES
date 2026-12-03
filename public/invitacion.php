<?php
/**
 * Vista Pública de la Invitación - Rol Invitado con QR y Acompañantes
 * sasinvitacion - Digital Invitations SaaS
 * Acceso via: /invitacion.php?e={slug}&t={token}
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/Controller/EventoController.php';
require_once __DIR__ . '/../src/Controller/InvitadoController.php';
require_once __DIR__ . '/../src/Controller/ConfirmacionController.php';

// Obtener parámetros
$slug = $_GET['e'] ?? '';
$token = $_GET['t'] ?? '';

if (empty($slug)) {
    http_response_code(400);
    exit('Parámetro de evento requerido');
}

$eventoController = new EventoController();
$invitadoController = new InvitadoController();
$confirmacionController = new ConfirmacionController();

// Cargar evento
$evento = $eventoController->obtenerPublico($slug);
if (!$evento) {
    http_response_code(404);
    exit('Evento no encontrado');
}

// Cargar invitado si hay token
$invitado = null;
$tieneToken = false;
if (!empty($token)) {
    $invitado = $invitadoController->obtenerPorToken($token);
    $tieneToken = $invitado !== null;
}

$datosExtra = $evento['datos_extra'] ?? [];
$carpetaTema = $evento['carpeta_tema'] ?? 'tema_boda_elegante';
$categoria = $evento['categoria'] ?? 'boda';
$fechaEvento = $evento['fecha_evento'];

// Determinar si ya confirmó
$yaConfirmado = $tieneToken && in_array($invitado['estado_rsvp'] ?? '', ['confirmado', 'declinado']);

// Generar data QR si tiene token y confirmó
$qrData = null;
if ($tieneToken && $invitado['estado_rsvp'] === 'confirmado') {
    $qrData = $confirmacionController->generarDataQR($token);
}
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($evento['titulo_evento']) ?> - Invitación digital interactiva">
    <title><?= htmlspecialchars($evento['titulo_evento']) ?></title>
    
    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        crema: '#FDF8F3',
                        dorado: '#C9A84C',
                        'dorado-suave': '#E8D4A8',
                        'negro-carbon': '#1A1A1A',
                        'blanco-puro': '#FFFFFF',
                    },
                    fontFamily: {
                        editorial: ['Playfair Display', 'Georgia', 'serif'],
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- qrcode.js para pase digital -->
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    
    <style>
        @keyframes fade-in-up { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
        @keyframes pop-in { 0% { transform: scale(0); opacity: 0; } 50% { transform: scale(1.1); } 100% { transform: scale(1); opacity: 1; } }
        .animate-fade-in-up { animation: fade-in-up 0.8s ease-out forwards; }
        .animate-float { animation: float 3s ease-in-out infinite; }
        .animate-pop-in { animation: pop-in 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) forwards; }
        html { scroll-behavior: smooth; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #FDF8F3; }
        ::-webkit-scrollbar-thumb { background: #C9A84C; border-radius: 3px; }
        *:focus-visible { outline: 2px solid #C9A84C; outline-offset: 2px; }
        
        /* Tema dinámico basado en plantilla */
        :root {
            --color-primary: #C9A84C;
            --color-primary-light: #E8D4A8;
            --color-bg: #FDF8F3;
            --color-text: #1A1A1A;
            --color-card: #FFFFFF;
        }
        
        .tema-boda-elegante { --color-primary: #C9A84C; --color-primary-light: #E8D4A8; }
        .tema-boda-floral { --color-primary: #D47A7A; --color-primary-light: #F0C0C0; }
        .tema-xv-brillo { --color-primary: #C9A84C; --color-primary-light: #E8D4A8; }
        .tema-xv-princesa { --color-primary: #E8B4D0; --color-primary-light: #F5DDE8; }
        .tema-bautizo-angel { --color-primary: #7AB8E8; --color-primary-light: #C0E0F5; }
        .tema-infantil-safari { --color-primary: #8FD49C; --color-primary-light: #C8E8CC; }
    </style>
</head>
<body class="font-sans text-negro-carbon bg-crema antialiased min-h-screen" 
      x-data="invitacionApp()" 
      x-init="iniciarCuentaRegresiva(); cargarFotos(); <?= $qrData ? 'generarQR();' : '' ?>"
      :class="carpetaTema">
    
    <!-- Audio de fondo (opcional) -->
    <?php if (!empty($datosExtra['musica_url'] ?? '')): ?>
    <audio id="musica-fondo" src="<?= htmlspecialchars($datosExtra['musica_url']) ?>" loop preload="metadata"></audio>
    <button @click="toggleMusica" class="fixed bottom-4 right-4 z-40 w-12 h-12 bg-blanco-puro rounded-full shadow-lg flex items-center justify-center border border-dorado-suave/30" aria-label="Activar/Desactivar música">
        <svg x-show="!musicaSonando" class="w-6 h-6 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1a1 1 0 011 1v3.586l1.707-1.707a1 1 0 011.414 1.414l3 3a1 1 0 01-1.414 1.414H4"/></svg>
        <svg x-show="musicaSonando" class="w-6 h-6 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    </button>
    <?php endif; ?>

    <!-- ===== HEADER / BANNER PERSONALIZADO ===== -->
    <?php if ($tieneToken): ?>
    <header class="bg-negro-carbon text-blanco-puro py-4 px-4 sm:px-6 lg:px-8 animate-fade-in-up" role="banner">
        <div class="max-w-4xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <svg class="w-8 h-8 text-dorado flex-shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path fill-rule="evenodd" d="M18 10c0 3.866-3.582 7-8 7a8.841 8.841 0 01-4.083-.98L2 17l1.338-3.123C2.493 12.767 2 11.434 2 10c0-3.866 3.582-7 8-7s8 3.134 8 7zM7 9H5v2h2V9zm8 0h-2v2h2V9zM9 9h2v2H9V9z" clip-rule="evenodd"/>
                </svg>
                <div>
                    <p class="font-editorial text-lg font-medium">
                        Invitación exclusiva para: <span class="text-dorado"><?= htmlspecialchars($invitado['nombre_familia_invitado']) ?></span>
                    </p>
                    <p class="text-sm text-blanco-puro/70">
                        Pases reservados: <span class="font-medium text-dorado"><?= (int)$invitado['pases_asignados'] ?></span> persona<?= (int)$invitado['pases_asignados'] > 1 ? 's' : '' ?>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <?php if ($yaConfirmado): ?>
                    <span class="px-3 py-1 bg-green-600/20 text-green-400 text-xs font-medium rounded-full">
                        <?= $invitado['estado_rsvp'] === 'confirmado' ? '✓ Confirmado' : '✗ No asistirá' ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <?php endif; ?>

    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 lg:py-12">
        <!-- ===== PORTADA PRINCIPAL ===== -->
        <section class="relative mb-12 animate-fade-in-up" aria-labelledby="titulo-evento">
            <div class="aspect-[16/10] sm:aspect-[4/3] rounded-2xl overflow-hidden relative bg-gradient-to-br from-crema via-blanco-puro to-crema border border-dorado-suave/30">
                <!-- Imagen de fondo decorativa -->
                <div class="absolute inset-0 bg-gradient-to-br from-dorado/10 via-transparent to-dorado-suave/10" aria-hidden="true"></div>
                
                <!-- Contenido centrado -->
                <div class="absolute inset-0 flex flex-col items-center justify-center p-6 text-center relative z-10">
                    <!-- Categoría badge -->
                    <span class="inline-block px-4 py-1.5 bg-dorado/20 text-dorado text-sm font-medium rounded-full mb-4">
                        <?= ucfirst(str_replace('_', ' ', $categoria)) ?>
                    </span>
                    
                    <!-- Título del evento -->
                    <h1 id="titulo-evento" class="font-editorial text-3xl sm:text-4xl lg:text-5xl xl:text-6xl font-medium leading-tight text-negro-carbon mb-4">
                        <?= htmlspecialchars($evento['titulo_evento']) ?>
                    </h1>
                    
                    <!-- Fecha y cuenta regresiva -->
                    <div class="mb-6">
                        <p class="text-dorado font-medium text-lg mb-4" id="fecha-evento-texto">
                            <?= date('d \d\e F \d\e Y', strtotime($fechaEvento)) ?> · <?= date('H:i', strtotime($fechaEvento)) ?> hrs
                        </p>
                        
                        <!-- Cuenta regresiva -->
                        <div class="flex flex-wrap justify-center gap-3" role="timer" aria-label="Cuenta regresiva para el evento" id="cuenta-regresiva">
                            <div class="bg-negro-carbon text-blanco-puro px-5 py-3 rounded-xl min-w-[80px]">
                                <div class="font-mono text-3xl font-bold" id="cr-dias">00</div>
                                <div class="text-xs text-dorado uppercase tracking-wide">Días</div>
                            </div>
                            <div class="bg-negro-carbon text-blanco-puro px-5 py-3 rounded-xl min-w-[80px]">
                                <div class="font-mono text-3xl font-bold" id="cr-horas">00</div>
                                <div class="text-xs text-dorado uppercase tracking-wide">Horas</div>
                            </div>
                            <div class="bg-negro-carbon text-blanco-puro px-5 py-3 rounded-xl min-w-[80px]">
                                <div class="font-mono text-3xl font-bold" id="cr-mins">00</div>
                                <div class="text-xs text-dorado uppercase tracking-wide">Min</div>
                            </div>
                            <div class="bg-negro-carbon text-blanco-puro px-5 py-3 rounded-xl min-w-[80px]">
                                <div class="font-mono text-3xl font-bold" id="cr-segs">00</div>
                                <div class="text-xs text-dorado uppercase tracking-wide">Seg</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Mensaje de bienvenida -->
                    <?php if (!empty($evento['mensaje_bienvenida'])): ?>
                    <blockquote class="font-editorial italic text-lg text-negro-carbon/70 max-w-2xl mx-auto mb-6 border-l-4 border-dorado pl-4">
                        <?= nl2br(htmlspecialchars($evento['mensaje_bienvenida'])) ?>
                    </blockquote>
                    <?php endif; ?>
                    
                    <!-- Botones de acción principal -->
                    <div class="flex flex-wrap justify-center gap-4 mt-4">
                        <?php if (!empty($evento['link_maps_ceremonia'] ?? '')): ?>
                        <a :href="linkCeremonia" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-6 py-3 bg-negro-carbon text-blanco-puro font-medium rounded-xl hover:bg-negro-carbon/90 transition-all shadow-lg shadow-negro-carbon/20">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 0111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Ceremonia
                        </a>
                        <?php endif; ?>
                        
                        <?php if (!empty($evento['link_maps_recepcion'] ?? '')): ?>
                        <a :href="linkRecepcion" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-6 py-3 border-2 border-dorado text-dorado font-medium rounded-xl hover:bg-dorado/10 transition-all">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 0111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Recepción
                        </a>
                        <?php endif; ?>
                        
                        <?php if (!empty($datosExtra['whatsapp_url'] ?? '')): ?>
                        <a :href="whatsappUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-6 py-3 bg-green-600 text-blanco-puro font-medium rounded-xl hover:bg-green-700 transition-all">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.182.284-.85.284-.85l-.015-.015c0-.149-.298-.52-.477-.735a5.378 5.378 0 00-1.13-.215 10.14 10.14 0 00-1.587-.033c-.525 0-1.017.023-1.517.068-.595.053-1.105.337-1.444.803-.347.467-.51 1.333-.496 1.709.017.446.36 2.127 1.23 3.52.93 1.514 2.273 3.02 3.086 3.614.855.628 1.49.84 2.2.95.723.118 1.274.038 1.696-.249.42-.287.793-.733 1.062-1.268.264-.528.464-1.268.546-1.557.08-.297.107-.447.118-.597.01-.163-.046-.361-.124-.547l-.03-.067c-.04-.1-.163-.297-.215-.386a.684.684 0 00-.249-.192.552.552 0 00-.313.032c-.174.133-.52.574-.68 1.181-.174.639-.297 1.206-.313 1.384-.017.198-.045.394-.06.577l-.015.198a1.37 1.37 0 00.107.558c.134.313.405.88.844 1.56.438.68.834 1.18 1.13 1.418.327.264.61.374.916.41.337.047.708.03 1.062-.09.355-.118.723-.477.94-.948.208-.45.33-.977.356-1.145.02-.134.033-.298.046-.477a.64.64 0 00-.015-.284l-.005-.015c-.015-.134-.124-.33-.223-.577-.099-.249-.264-.477-.46-.627-.182-.15-.51-.33-.653-.477-.133-.133-.284-.223-.477-.223-.197 0-.395.033-.577.1l-.03.015a1.3 1.3 0 00-.223.386c-.1.223-.264.627-.386.948-.118.313-.223.68-.274.976l-.015.08a1.44 1.44 0 00.08.417c.099.36.386.88.76.96.164.047.347.015.51-.06.164-.09.374-.374.46-.577a.6.6 0 01.06-.558c.118-.374.198-.78.075-1.17-.09-.297-.284-.627-.46-.916a.72.72 0 00-.284-.223c-.163-.09-.374-.118-.56-.149-.182-.03-.395-.015-.577.015-.182.03-.348.118-.51.182-.163.064-.313.1-.49.134-.18.033-.347-.015-.53-.068-.18-.05-.347-.182-.49-.284l-.015-.015c-.107-.08-.254-.197-.386-.33-.118-.133-.254-.313-.33-.49-.075-.18-.118-.347-.134-.56-.015-.198-.015-.395-.015-.597 0-.198.015-.38.045-.597.03-.197.075-.43.15-.653a.54.54 0 01.314-.314c.149-.06.33-.075.547-.075.182 0 .363.015.53.06.18.045.36.18.49.284.117.09.208.208.313.33.107.117.223.254.284.416.06.163.09.33.09.51l-.005.08c0 .18-.015.363-.045.56-.015.118-.03.233-.06.347l-.015.08c-.03.118-.09.254-.15.386-.045.107-.107.208-.182.284-.075.075-.164.133-.284.182a.54.54 0 01-.314.06c-.134 0-.264-.015-.386-.06-.133-.03-.254-.075-.374-.118l-.005-.015c-.107-.033-.208-.09-.313-.149a.48.48 0 01-.149-.215c-.075-.107-.134-.233-.182-.374l-.015-.08c-.045-.164-.107-.33-.182-.49l-.015-.015a2.26 2.26 0 01-.15-.53c-.045-.3-.107-.547-.15-.834-.06-.284-.107-.558-.15-.834l-.015-.08a.72.72 0 01-.015-.395c0-.197.015-.395.045-.597a.64.64 0 01.107-.417c.06-.134.134-.254.223-.374.075-.118.164-.223.264-.33.134-.118.297-.208.477-.284.198-.075.395-.107.627-.107.198 0 .417.015.61.06.18.045.36.149.49.254.134.118.254.264.347.446.09.182.149.363.182.56 0 .198-.015.395-.045.597l-.015.08a1.37 1.37 0 00.123.577c.045.18.123.394.223.56.1.182.223.363.356.51.134.149.284.264.46.386.164.118.347.223.547.313.197.09.38.149.56.198.297.06.577.075.864.06.284 0 .577-.015.864-.06.313-.09.597-.223.844-.374.164-.134.33-.297.477-.49.133-.223.223-.477.264-.76.03-.284.045-.577.045-.864l.015-.08c0-.198-.03-.417-.075-.597-.045-.18-.107-.33-.182-.49l-.015-.015c-.134-.133-.348-.284-.577-.43a1.34 1.34 0 00-.43-.15c-.223 0-.46.03-.653.075-.223.045-.417.149-.577.254-.164.107-.313.233-.446.374a.76.76 0 00-.15.395c0 .198.03.417.075.597.045.18.107.33.182.49.075.163.164.313.264.46.09.149.18.297.284.43.107.133.233.254.374.374.149.118.297.208.46.284.18.075.363.118.547.134.197.015.395.015.597 0l.005.015c.18.015.363-.015.53-.06.164-.075.313-.174.46-.284.149-.118.284-.254.374-.43.075-.163.133-.33.182-.51l.015-.08c.03-.18.06-.36.075-.53.015-.18.015-.363 0-.547l-.015-.08c-.015-.18-.045-.363-.107-.547-.045-.164-.118-.313-.208-.446a.68.68 0 00-.297-.198c-.149-.045-.298-.075-.477-.075-.198 0-.395.03-.577.075-.18.045-.347.118-.49.198-.133.08-.254.164-.374.264l-.015.015c-.107.107-.208.223-.297.347-.09.118-.164.254-.233.395l-.015.015c-.075.133-.134.284-.182.446a.68.68 0 00-.015.347c0 .163.015.33.045.49.03.18.075.347.134.49.075.163.164.313.264.46.107.149.223.284.356.416.133.133.284.254.446.374.163.118.327.223.5.313.18.09.36.134.547.164.18.03.36-.015.53-.045.197-.06.374-.149.547-.254.163-.107.313-.223.46-.356l.005-.015c.107-.107.208-.223.297-.347.075-.118.149-.254.198-.395.045-.133.075-.284.09-.417.015-.149.015-.298.015-.446l-.005-.015c0-.149-.015-.298-.03-.446-.015-.133-.045-.264-.09-.395l-.005-.015c-.03-.107-.075-.208-.118-.313a.68.68 0 00-.264-.223c-.163-.09-.347-.118-.53-.134-.18-.015-.363-.015-.547 0l-.005.015c-.18.015-.347.045-.51.107-.149.06-.284.134-.416.223-.118.075-.233.164-.33.254-.107.09-.198.182-.284.284-.09.09-.164.182-.223.284-.075.09-.134.197-.182.313a.64.64 0 00-.015.33c0 .18.015.363.045.53.03.18.075.347.134.49l.015.015c.075.163.164.313.264.46.107.149.223.284.356.416.133.133.284.254.446.374.163.118.327.223.5.313.18.09.36.134.547.164.18.03.36-.015.53-.045.197-.06.374-.149.547-.254.163-.107.313-.223.46-.356l.005-.015c.107-.107.208-.223.297-.347.075-.118.149-.254.198-.395.045-.133.075-.284.09-.417.015-.149.015-.298.015-.446l-.005-.015c0-.149-.015-.298-.03-.446-.015-.133-.045-.264-.09-.395l-.005-.015c-.03-.107-.075-.208-.118-.313a.68.68 0 00-.264-.223c-.163-.09-.347-.118-.53-.134-.18-.015-.363-.015-.547 0l-.005.015c-.18.015-.347.045-.51.107-.149.06-.284.134-.416.223-.118.075-.233.164-.33.254-.107.09-.198.182-.284.284-.09.09-.164.182-.223.284-.075.09-.134.197-.182.313a.64.64 0 00-.015.33c0 .18.015.363.045.53.03.18.075.347.134.49"/></svg>
                            WhatsApp
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== DETALLES DEL EVENTO ===== -->
        <section class="grid md:grid-cols-2 gap-6 mb-12" aria-label="Detalles del evento">
            <!-- Ceremonia -->
            <?php if (!empty($evento['lugar_ceremonia'] ?? '')): ?>
            <article class="bg-blanco-puro rounded-2xl p-6 border border-dorado-suave/30 hover:border-dorado/50 transition-colors animate-fade-in-up">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-12 h-12 bg-dorado/10 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 0111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                    <h2 class="font-editorial text-xl font-medium text-negro-carbon">Ceremonia</h2>
                </div>
                <address class="text-negro-carbon/70 not-italic mb-3"><?= nl2br(htmlspecialchars($evento['lugar_ceremonia'])) ?></address>
                <?php if (!empty($evento['link_maps_ceremonia'] ?? '')): ?>
                <a :href="linkCeremonia" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm text-dorado font-medium hover:text-dorado/80 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 0111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Abrir en Google Maps
                </a>
                <?php endif; ?>
            </article>
            <?php endif; ?>

            <!-- Recepción -->
            <?php if (!empty($evento['lugar_recepcion'] ?? '')): ?>
            <article class="bg-blanco-puro rounded-2xl p-6 border border-dorado-suave/30 hover:border-dorado/50 transition-colors animate-fade-in-up delay-100">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-12 h-12 bg-dorado/10 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    </div>
                    <h2 class="font-editorial text-xl font-medium text-negro-carbon">Recepción</h2>
                </div>
                <address class="text-negro-carbon/70 not-italic mb-3"><?= nl2br(htmlspecialchars($evento['lugar_recepcion'])) ?></address>
                <?php if (!empty($evento['link_maps_recepcion'] ?? '')): ?>
                <a :href="linkRecepcion" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm text-dorado font-medium hover:text-dorado/80 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 0111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Abrir en Google Maps
                </a>
                <?php endif; ?>
            </article>
            <?php endif; ?>
        </section>

        <!-- ===== DATOS EXTRA (Dress code, Mesa de regalos, etc.) ===== -->
        <?php if (!empty($datosExtra)): ?>
        <section class="mb-12 animate-fade-in-up delay-200" aria-label="Información adicional">
            <h2 class="font-editorial text-2xl font-medium text-negro-carbon mb-6 text-center">Detalles Importantes</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php 
                $iconos = [
                    'dress_code' => ['icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17a4 4 0 01-4-4v-2"/></svg>', 'label' => 'Código de Vestimenta'],
                    'mesa_regalos' => ['icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>', 'label' => 'Mesa de Regalos'],
                    'cancion' => ['icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"/></svg>', 'label' => 'Canción Especial'],
                ];
                
                foreach ($datosExtra as $key => $value):
                    if (empty($value)) continue;
                    $info = $iconos[$key] ?? ['icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>', 'label' => ucfirst(str_replace('_', ' ', $key))];
                ?>
                <article class="bg-blanco-puro rounded-xl p-5 border border-dorado-suave/30 flex items-start gap-4">
                    <div class="w-10 h-10 bg-dorado/10 rounded-lg flex items-center justify-center flex-shrink-0 text-dorado">
                        <?= $info['icon'] ?>
                    </div>
                    <div>
                        <h3 class="font-medium text-negro-carbon mb-1"><?= $info['label'] ?></h3>
                        <p class="text-negro-carbon/70"><?= nl2br(htmlspecialchars($value)) ?></p>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- ===== PASE DIGITAL CON QR ===== -->
        <?php if ($tieneToken && $invitado['estado_rsvp'] === 'confirmado' && $qrData): ?>
        <section id="pase-digital" class="mb-12 animate-fade-in-up delay-300" aria-labelledby="pase-title">
            <div class="bg-blanco-puro rounded-2xl p-6 lg:p-8 border border-dorado-suave/30">
                <h2 id="pase-title" class="font-editorial text-2xl font-medium text-negro-carbon mb-6 text-center flex items-center justify-center gap-2">
                    <svg class="w-6 h-6 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    Tu Pase Digital
                </h2>
                
                <div class="grid md:grid-cols-2 gap-8 items-center">
                    <!-- QR Code -->
                    <div class="text-center">
                        <div id="qr-code" class="mx-auto mb-4" style="width: 200px; height: 200px;"></div>
                        <p class="text-sm text-negro-carbon/50">Escanea en la entrada del evento</p>
                        <p class="text-xs text-negro-carbon/40 mt-1">O muestra esta pantalla al personal</p>
                    </div>
                    
                    <!-- Info del pase -->
                    <div class="space-y-4">
                        <div class="bg-dorado/10 rounded-xl p-5 border border-dorado/30">
                            <div class="flex items-center gap-2 mb-3">
                                <svg class="w-6 h-6 text-dorado" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10c0 3.866-3.582 7-8 7a8.841 8.841 0 01-4.083-.98L2 17l1.338-3.123C2.493 12.767 2 11.434 2 10c0-3.866 3.582-7 8-7s8 3.134 8 7zM7 9H5v2h2V9zm8 0h-2v2h2V9zM9 9h2v2H9V9z" clip-rule="evenodd"/></svg>
                                <div>
                                    <p class="font-medium text-negro-carbon">Pase VIP Confirmado</p>
                                    <p class="text-sm text-dorado">Válido para <span class="font-bold" x-text="qrData.pases_confirmados"></span> persona<?= $qrData['pases_confirmados'] > 1 ? 's' : '' ?></p>
                                </div>
                            </div>
                            <div class="text-sm text-negro-carbon/70">
                                <p><strong>Familia:</strong> <span x-text="qrData.nombre_familia"></span></p>
                                <p><strong>Evento:</strong> <span x-text="evento.titulo_evento"></span></p>
                                <p><strong>Fecha:</strong> <span x-text="fechaFormateada"></span></p>
                            </div>
                        </div>
                        
                        <!-- Acompañantes -->
                        <template x-if="qrData.acompanantes.length > 0">
                        <div class="bg-blanco-puro rounded-xl p-5 border border-dorado-suave/30">
                            <h4 class="font-medium text-negro-carbon mb-3 flex items-center gap-2">
                                <svg class="w-5 h-5 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857"/></svg>
                                Acompañantes en tu pase
                            </h4>
                            <ul class="space-y-2" role="list">
                                <template x-for="acompanante in qrData.acompanantes" :key="acompanante.id">
                                    <li class="flex items-center justify-between p-3 bg-dorado/5 rounded-lg">
                                        <span class="font-medium text-negro-carbon" x-text="acompanante.nombre_asistente"></span>
                                        <template x-if="acompanante.restriccion_alimenticia">
                                            <span class="text-xs text-dorado/80 px-2 py-0.5 bg-dorado/10 rounded-full" x-text="acompanante.restriccion_alimenticia"></span>
                                        </template>
                                    </li>
                                </template>
                            </ul>
                        </div>
                        </template>
                    </div>
                </div>
                
                <div class="mt-6 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm text-amber-800">
                    <strong>Importante:</strong> Guarda una captura de pantalla de este QR. El personal del evento lo escaneará para registrar tu ingreso. No compartas este código con personas ajenas a tu familia/grupo.
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- ===== CONFIRMACIÓN DE ASISTENCIA (RSVP) CON ACOMPAÑANTES ===== -->
        <?php if ($tieneToken && !$yaConfirmado): ?>
        <section id="rsvp" class="mb-12 animate-fade-in-up delay-300" aria-labelledby="rsvp-title">
            <div class="bg-blanco-puro rounded-2xl p-6 lg:p-8 border border-dorado-suave/30">
                <h2 id="rsvp-title" class="font-editorial text-2xl font-medium text-negro-carbon mb-2 text-center">Confirmar Asistencia</h2>
                <p class="text-negro-carbon/60 text-center mb-6">¿Nos acompañarás? Indica cuántos de tus pases usarás, los nombres de tus acompañantes y déjanos un mensaje</p>
                
                <form @submit.prevent="enviarRSVP" class="max-w-md mx-auto space-y-5" x-data="{ 
                    pases: 1, 
                    mensaje: '', 
                    acompanantes: [],
                    enviando: false, 
                    error: '', 
                    exito: false,
                    maxPases: <?= (int)$invitado['pases_asignados'] ?>
                }" :action="`/public/rsvp.php?e=<?= urlencode($slug) ?>&t=<?= urlencode($token) ?>`">
                    <!-- Selector de pases -->
                    <div>
                        <label for="pases" class="block text-sm font-medium text-negro-carbon mb-2">
                            ¿Cuántos de tus <?= (int)$invitado['pases_asignados'] ?> pases usarás?
                        </label>
                        <select id="pases" x-model.number="pases" name="pases" required 
                                @change="actualizarAcompanantes()" 
                                class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro">
                            <template x-for="i in maxPases" :key="i">
                                <option :value="i" x-text="i + ' pase' + (i > 1 ? 's' : '')"></option>
                            </template>
                        </select>
                    </div>
                    
                    <!-- Nombres de acompañantes (dinámico según pases) -->
                    <template x-if="pases > 1">
                    <div class="space-y-3" x-transition>
                        <h4 class="font-medium text-negro-carbon mb-3">Nombres de tus acompañantes</h4>
                        <template x-for="(acompanante, index) in acompanantes" :key="index">
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-medium text-negro-carbon mb-1">Acompañante <?= index + 1 ?></label>
                                    <input type="text" x-model="acompanante.nombre" name="acompanantes[<?= index ?>][nombre]" 
                                           class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro"
                                           placeholder="Nombre completo" required>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-negro-carbon mb-1">Restricción alimenticia (opcional)</label>
                                    <input type="text" x-model="acompanante.restriccion" name="acompanantes[<?= index ?>][restriccion]" 
                                           class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro"
                                           placeholder="Vegano, sin gluten, alergias...">
                                </div>
                            </div>
                        </template>
                    </div>
                    </template>
                    
                    <!-- Mensaje -->
                    <div>
                        <label for="mensaje" class="block text-sm font-medium text-negro-carbon mb-2">Mensaje para los anfitriones (opcional)</label>
                        <textarea id="mensaje" x-model="mensaje" name="mensaje" rows="3" class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro resize-none" placeholder="¡Felicidades! Estaremos ahí..."></textarea>
                    </div>
                    
                    <!-- Botones -->
                    <div class="flex gap-3 pt-2">
                        <button type="submit" :disabled="enviando" class="flex-1 px-6 py-3 bg-dorado text-negro-carbon font-medium rounded-xl hover:bg-dorado-suave transition disabled:opacity-50 disabled:cursor-not-allowed" x-text="enviando ? 'Enviando...' : 'Confirmar Asistencia'"></button>
                        <button type="button" @click="declinar" :disabled="enviando" class="flex-1 px-6 py-3 border-2 border-dorado text-dorado font-medium rounded-xl hover:bg-dorado/10 transition disabled:opacity-50 disabled:cursor-not-allowed">No podré asistir</button>
                    </div>
                    
                    <!-- Mensajes de estado -->
                    <div x-show="error" x-transition class="mt-4 p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm" x-text="error"></div>
                    <div x-show="exito" x-transition class="mt-4 p-3 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm" x-text="exito"></div>
                </form>
            </div>
        </section>
        <?php elseif ($tieneToken && $yaConfirmado): ?>
        <section class="mb-12 animate-fade-in-up delay-300" aria-label="Confirmación enviada">
            <div class="bg-blanco-puro rounded-2xl p-6 lg:p-8 border border-dorado-suave/30 text-center">
                <svg class="w-16 h-16 mx-auto mb-4 <?= $invitado['estado_rsvp'] === 'confirmado' ? 'text-green-500' : 'text-red-500' ?>" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <?php if ($invitado['estado_rsvp'] === 'confirmado'): ?>
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    <?php else: ?>
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                    <?php endif; ?>
                </svg>
                <h3 class="font-editorial text-2xl font-medium text-negro-carbon mb-2">
                    <?= $invitado['estado_rsvp'] === 'confirmado' ? '¡Gracias por confirmar!' : 'Lamentamos que no puedas venir' ?>
                </h3>
                <p class="text-negro-carbon/60">
                    <?= $invitado['estado_rsvp'] === 'confirmado' 
                        ? "Confirmaste {$invitado['pases_confirmados']} pase" . ($invitado['pases_confirmados'] > 1 ? 's' : '') . " para " . htmlspecialchars($invitado['nombre_familia_invitado'])
                        : "Tu respuesta ha sido registrada" ?>
                </p>
                <?php if (!empty($invitado['mensaje_invitado'])): ?>
                <blockquote class="mt-4 font-editorial italic text-negro-carbon/70 border-l-4 border-dorado pl-4 text-left">
                    "<?= htmlspecialchars($invitado['mensaje_invitado']) ?>"
                </blockquote>
                <?php endif; ?>
            </div>
        </section>
        <?php elseif (!$tieneToken): ?>
        <section class="mb-12 animate-fade-in-up delay-300" aria-label="Invitación general">
            <div class="bg-blanco-puro rounded-2xl p-6 lg:p-8 border border-dorado-suave/30 text-center">
                <svg class="w-16 h-16 mx-auto mb-4 text-dorado/50" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 10c0 3.866-3.582 7-8 7a8.841 8.841 0 01-4.083-.98L2 17l1.338-3.123C2.493 12.767 2 11.434 2 10c0-3.866 3.582-7 8-7s8 3.134 8 7zM7 9H5v2h2V9zm8 0h-2v2h2V9zM9 9h2v2H9V9z"/></svg>
                <h3 class="font-editorial text-2xl font-medium text-negro-carbon mb-2">Invitación General</h3>
                <p class="text-negro-carbon/60 mb-4">Esta es la vista pública de la invitación. Para confirmar asistencia, usa tu enlace personalizado.</p>
                <p class="text-sm text-negro-carbon/50">¿Eres invitado? Revisa tu WhatsApp o email para tu enlace único.</p>
            </div>
        </section>
        <?php endif; ?>

        <!-- ===== ÁLBUM DE FOTOS COLABORATIVO ===== -->
        <section id="album" class="mb-12 animate-fade-in-up" aria-labelledby="album-title">
            <div class="bg-blanco-puro rounded-2xl p-6 lg:p-8 border border-dorado-suave/30">
                <header class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
                    <div>
                        <h2 id="album-title" class="font-editorial text-2xl font-medium text-negro-carbon">Álbum Colaborativo</h2>
                        <p class="text-negro-carbon/60">Comparte tus fotos del evento. Sube desde tu celular al instante.</p>
                    </div>
                    <label class="inline-flex items-center gap-2 px-5 py-2.5 bg-dorado text-negro-carbon font-medium rounded-xl hover:bg-dorado-suave transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Subir Fotos
                        <input type="file" id="input-fotos" accept="image/*" multiple capture="environment" @change="subirFotos" class="sr-only" aria-label="Seleccionar fotos para subir">
                    </label>
                </header>
                
                <!-- Progreso de subida -->
                <div x-show="subiendo" x-transition class="mb-6 p-4 bg-dorado/10 border border-dorado/30 rounded-xl">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-medium text-negro-carbon" x-text="`Subiendo ${progresoSubida}%...`"></span>
                        <button @click="cancelarSubida" class="text-sm text-dorado hover:underline">Cancelar</button>
                    </div>
                    <div class="h-2 bg-dorado-suave/30 rounded-full overflow-hidden">
                        <div class="h-full bg-dorado rounded-full transition-all duration-300" :style="`width: ${progresoSubida}%`"></div>
                    </div>
                </div>
                
                <!-- Galería de fotos -->
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3" id="galeria-fotos" role="list" aria-label="Fotos del evento">
                    <template x-for="foto in fotos" :key="foto.id">
                        <article class="relative group aspect-square rounded-xl overflow-hidden bg-dorado-suave/20" role="listitem">
                            <img :src="foto.url" :alt="`Foto de ${foto.invitado || 'un invitado'}`" loading="lazy" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                            <div class="absolute inset-0 bg-negro-carbon/0 group-hover:bg-negro-carbon/30 transition-colors flex items-end p-3">
                                <p class="text-blanco-puro text-sm w-full text-center opacity-0 group-hover:opacity-100 transition-opacity" x-text="foto.invitado || 'Invitado'"></p>
                            </div>
                        </article>
                    </template>
                    <div class="col-span-full text-center text-negro-carbon/50 py-8" x-show="fotos.length === 0 && !cargandoFotos">
                        <svg class="w-12 h-12 mx-auto mb-3 text-dorado/30" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <p>No hay fotos aún. ¡Sé el primero en subir una!</p>
                    </div>
                    <div class="col-span-full text-center py-8" x-show="cargandoFotos">
                        <svg class="animate-spin w-8 h-8 mx-auto text-dorado" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- ===== FOOTER ===== -->
    <footer class="bg-negro-carbon text-blanco-puro/50 py-8 px-4" role="contentinfo">
        <div class="max-w-4xl mx-auto text-center text-sm">
            <p>Invitación digital creada con <span class="text-dorado">♥</span> en SAS Invitaciones</p>
            <p class="mt-1">Powered by Mercado Pago · Hecho en México</p>
        </div>
    </footer>

    <!-- ===== ALPINE.JS COMPONENT ===== -->
    <script>
        function invitacionApp() {
            return {
                // Datos del evento (inyectados desde PHP)
                fechaEvento: '<?= $fechaEvento ?>',
                carpetaTema: '<?= $carpetaTema ?>',
                slug: '<?= $slug ?>',
                token: '<?= $token ?>',
                linkCeremonia: '<?= $evento['link_maps_ceremonia'] ?? '' ?>',
                linkRecepcion: '<?= $evento['link_maps_recepcion'] ?? '' ?>',
                whatsappUrl: '<?= $datosExtra['whatsapp_url'] ?? '' ?>',
                qrData: <?= $qrData ? json_encode($qrData) : 'null' ?>,
                evento: {
                    titulo_evento: '<?= htmlspecialchars($evento['titulo_evento'], ENT_QUOTES) ?>',
                },
                fechaFormateada: '<?= date("d \d\e F \d\e Y \a \l\a\s H:i", strtotime($fechaEvento)) ?>',
                musicaSonando: false,
                
                // Estado
                fotos: [],
                cargandoFotos: false,
                subiendo: false,
                progresoSubida: 0,
                xhrSubida: null,
                
                // Iniciar cuenta regresiva
                iniciarCuentaRegresiva() {
                    this.actualizarCuentaRegresiva();
                    setInterval(() => this.actualizarCuentaRegresiva(), 1000);
                },
                
                actualizarCuentaRegresiva() {
                    const ahora = new Date().getTime();
                    const evento = new Date(this.fechaEvento).getTime();
                    const diff = evento - ahora;
                    
                    if (diff > 0) {
                        const dias = Math.floor(diff / (1000 * 60 * 60 * 24));
                        const horas = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                        const mins = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                        const segs = Math.floor((diff % (1000 * 60)) / 1000);
                        
                        document.getElementById('cr-dias').textContent = dias.toString().padStart(2, '0');
                        document.getElementById('cr-horas').textContent = horas.toString().padStart(2, '0');
                        document.getElementById('cr-mins').textContent = mins.toString().padStart(2, '0');
                        document.getElementById('cr-segs').textContent = segs.toString().padStart(2, '0');
                    } else {
                        document.getElementById('cr-dias').textContent = '00';
                        document.getElementById('cr-horas').textContent = '00';
                        document.getElementById('cr-mins').textContent = '00';
                        document.getElementById('cr-segs').textContent = '00';
                    }
                },
                
                // Generar QR Code
                generarQR() {
                    if (!this.qrData) return;
                    const qrUrl = this.qrData.checkin_url || window.location.href;
                    new QRCode(document.getElementById('qr-code'), {
                        text: qrUrl,
                        width: 200,
                        height: 200,
                        colorDark: '#1A1A1A',
                        colorLight: '#FDF8F3',
                        correctLevel: QRCode.CorrectLevel.H
                    });
                },
                
                // Toggle música
                toggleMusica() {
                    const audio = document.getElementById('musica-fondo');
                    if (audio) {
                        if (this.musicaSonando) {
                            audio.pause();
                        } else {
                            audio.play().catch(() => {});
                        }
                        this.musicaSonando = !this.musicaSonando;
                    }
                },
                
                // Cargar fotos del álbum
                async cargarFotos() {
                    this.cargandoFotos = true;
                    try {
                        const resp = await fetch(`/public/api_fotos.php?e=${encodeURIComponent(this.slug)}`);
                        const data = await resp.json();
                        this.fotos = data.fotos || [];
                    } catch (e) {
                        console.error('Error cargando fotos:', e);
                    } finally {
                        this.cargandoFotos = false;
                    }
                },
                
                // Subir fotos
                async subirFotos(event) {
                    const archivos = event.target.files;
                    if (!archivos.length) return;
                    
                    this.subiendo = true;
                    this.progresoSubida = 0;
                    
                    const formData = new FormData();
                    for (let archivo of archivos) {
                        formData.append('fotos[]', archivo);
                    }
                    formData.append('e', this.slug);
                    if (this.token) formData.append('t', this.token);
                    
                    this.xhrSubida = new XMLHttpRequest();
                    
                    this.xhrSubida.upload.addEventListener('progress', (e) => {
                        if (e.lengthComputable) {
                            this.progresoSubida = Math.round((e.loaded / e.total) * 100);
                        }
                    });
                    
                    this.xhrSubida.addEventListener('load', () => {
                        this.subiendo = false;
                        this.progresoSubida = 0;
                        event.target.value = '';
                        if (this.xhrSubida.status === 200) {
                            this.cargarFotos();
                        } else {
                            alert('Error al subir fotos. Intenta de nuevo.');
                        }
                    });
                    
                    this.xhrSubida.addEventListener('error', () => {
                        this.subiendo = false;
                        this.progresoSubida = 0;
                        alert('Error de conexión. Verifica tu internet.');
                    });
                    
                    this.xhrSubida.open('POST', '/public/subir_foto.php');
                    this.xhrSubida.send(formData);
                },
                
                cancelarSubida() {
                    if (this.xhrSubida) {
                        this.xhrSubida.abort();
                        this.subiendo = false;
                        this.progresoSubida = 0;
                    }
                },
                
                // Enviar RSVP con acompañantes
                async enviarRSVP(form) {
                    const formData = new FormData(form);
                    formData.append('e', this.slug);
                    formData.append('t', this.token);
                    
                    // Agregar acompañantes al formData
                    const acompanantesData = this.$refs.rsvpForm.acompanantes;
                    formData.append('acompanantes', JSON.stringify(acompanantesData));
                    
                    const submitBtn = form.querySelector('button[type="submit"]');
                    const declineBtn = form.querySelector('button[type="button"]');
                    const originalText = submitBtn.textContent;
                    
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Enviando...';
                    declineBtn.disabled = true;
                    
                    try {
                        const resp = await fetch('/public/rsvp.php', {
                            method: 'POST',
                            body: formData
                        });
                        const data = await resp.json();
                        
                        if (data.success) {
                            this.$refs.rsvpForm.exito = '¡Confirmación enviada! La página se recargará...';
                            setTimeout(() => location.reload(), 2000);
                        } else {
                            this.$refs.rsvpForm.error = data.error || 'Error al enviar confirmación';
                        }
                    } catch (e) {
                        this.$refs.rsvpForm.error = 'Error de conexión. Intenta de nuevo.';
                    } finally {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                        declineBtn.disabled = false;
                    }
                },
                
                declinar() {
                    if (!confirm('¿Confirmas que no podrás asistir?')) return;
                    
                    const formData = new FormData();
                    formData.append('e', this.slug);
                    formData.append('t', this.token);
                    formData.append('accion', 'declinar');
                    
                    try {
                        const resp = await fetch('/public/rsvp.php', {
                            method: 'POST',
                            body: formData
                        });
                        const data = await resp.json();
                        if (data.success) location.reload();
                        else alert(data.error || 'Error al declinar');
                    } catch (e) {
                        alert('Error de conexión');
                    }
                }
            }
        }
    </script>
</body>
</html>