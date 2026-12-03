<?php
/**
 * Recuperar Contraseña - Solicitud de enlace de restablecimiento
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../src/Model/Usuario.php';

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email inválido';
    } else {
        $usuarioModel = new Usuario();
        $usuario = $usuarioModel->buscarPorEmail($email);
        
        // Siempre mostrar mensaje de éxito por seguridad (no revelar si existe el email)
        if ($usuario) {
            // Generar token seguro (hash en BD, token plano en email)
            $tokenPlano = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $tokenPlano);
            $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $stmt = db()->prepare(
                "UPDATE usuarios SET reset_token_hash = ?, reset_token_expires = ? WHERE id = ?"
            );
            $stmt->execute([$tokenHash, $expira, $usuario['id']]);
            
            // En producción: enviar email con enlace
            $resetUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/public/restablecer_password.php?token=' . $tokenPlano;
            
            // Log para desarrollo (en producción usar servicio de email real)
            error_log("RESET PASSWORD para {$email}: {$resetUrl}");
            
            // TODO: Integrar con servicio de email (PHPMailer, SendGrid, etc.)
            // $mailer->enviar($email, 'Restablecer contraseña SAS Invitaciones', "Tu enlace: {$resetUrl} (expira en 1 hora)");
        }
        
        $mensaje = 'Si el email existe en nuestro sistema, recibirás un enlace para restablecer tu contraseña (válido 1 hora). Revisa tu bandeja de entrada y spam.';
    }
}
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - SAS Invitaciones</title>
    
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
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    
    <style>
        @keyframes fade-in-up { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in-up { animation: fade-in-up 0.6s ease-out forwards; }
    </style>
</head>
<body class="font-sans text-negro-carbon bg-crema min-h-screen flex items-center justify-center px-4 py-12">
    
    <div class="w-full max-w-md animate-fade-in-up">
        <!-- Logo -->
        <div class="text-center mb-8">
            <a href="/" class="inline-flex items-center gap-2 text-negro-carbon font-editorial text-2xl font-medium">
                <svg class="w-10 h-10 text-dorado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                    <circle cx="12" cy="10" r="3"/>
                </svg>
                <span>SAS Invitaciones</span>
            </a>
        </div>

        <div class="bg-blanco-puro rounded-2xl p-8 border border-dorado-suave/30 shadow-sm">
            <h1 class="font-editorial text-2xl font-medium text-negro-carbon text-center mb-2">Recuperar Contraseña</h1>
            <p class="text-negro-carbon/60 text-center mb-6">Ingresa tu email y te enviaremos un enlace para crear una nueva contraseña</p>

            <?php if ($mensaje): ?>
            <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm" role="alert">
                <?= htmlspecialchars($mensaje) ?>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm" role="alert">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <div>
                    <label for="email" class="block text-sm font-medium text-negro-carbon mb-1">Email</label>
                    <input type="email" id="email" name="email" required autocomplete="email" 
                           class="w-full px-4 py-3 border border-dorado-suave/50 rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-blanco-puro"
                           placeholder="tu@email.com">
                </div>

                <button type="submit" class="w-full py-3 bg-dorado text-negro-carbon font-medium rounded-xl hover:bg-dorado-suave transition">
                    Enviar enlace de restablecimiento
                </button>
            </form>

            <div class="mt-6 text-center">
                <a href="/public/index.php?login=required" class="text-sm text-dorado hover:underline">Volver al inicio de sesión</a>
            </div>
        </div>

        <p class="text-center text-sm text-negro-carbon/50 mt-6">El enlace expira en 1 hora por seguridad</p>
    </div>
</body>
</html>