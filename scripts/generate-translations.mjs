// Builds lang/{es,pt} from laravel-lang (framework + Breeze strings) merged with
// Nexo's own translations below. Portuguese uses the canonical ecosystem code
// `pt`, but its content is sourced from laravel-lang's Brazilian `pt_BR` locale.
// Run after adding new __() strings: node scripts/generate-translations.mjs
//
// Usage: node scripts/generate-translations.mjs [--check]
//   --check  writes nothing and exits non-zero if es/pt are out of sync: either a
//            source string has no translation, or a lang file on disk differs
//            from what this script produces (someone hand-edited it, or forgot
//            to re-run). Used by TranslationsSyncTest and by the CI i18n step.
import { existsSync, mkdirSync, readdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const CHECK = process.argv.includes('--check');
const SOURCE_ROOTS = ['app', 'resources/views'];

const AUTH_KEYS = ['failed', 'password', 'throttle'];
const PASSWORD_KEYS = ['reset', 'sent', 'throttled', 'token', 'user'];
const PAGINATION_KEYS = ['next', 'previous'];

// Nexo-specific strings (and tone overrides). Keys are the English source.
const nexo = {
    es: {
        'About this page':
            'Sobre esta página',
        'Create my account':
            'Crear mi cuenta',
        'First time in :app?':
            '¿Primera vez en :app?',
        'For your security, we also closed your session here. Sign in again to continue.':
            'Por seguridad, también cerramos tu sesión aquí. Vuelve a entrar para continuar.',
        'From :date, sign-in is only with Nexo ID.':
            'Desde el :date se entra solo con Nexo ID.',
        'From now on you sign in here with your Nexo ID — nothing else changed.':
            'Desde ahora entras aquí con tu Nexo ID: no cambió nada más.',
        'Go to the home page':
            'Ir a la portada',
        'I already have an account with another email':
            'Ya tengo una cuenta con otro email',
        'If that Nexo ID account is yours, link them: from then on you sign in here with Nexo ID. If it is not yours, choose «Not now».':
            'Si esa cuenta de Nexo ID es tuya, únelas: desde entonces entras aquí con Nexo ID. Si no es tuya, elige «Ahora no».',
        'If you already have one, sign in with its email and password within 15 minutes: then you can link it to this Nexo ID.':
            'Si ya tienes una, inicia sesión con su email y su contraseña en los próximos 15 minutos: después podrás unirla a este Nexo ID.',
        'If you did not do this, change your password and write to us: someone who knew your password signed in here and linked the account.':
            'Si no fuiste tú, cambia tu contraseña y escríbenos: alguien que conocía tu contraseña inició sesión aquí y unió la cuenta.',
        'If you did not do this, write to us: someone who knew your password signed in here and linked the account.':
            'Si no fuiste tú, escríbenos: alguien que conocía tu contraseña inició sesión aquí y unió la cuenta.',
        'If you did not do this, write to us: Nexo ID confirmed that this email address is yours, so someone with access to it linked the account.':
            'Si no fuiste tú, escríbenos: Nexo ID confirmó que ese correo es tuyo, así que alguien con acceso a él unió la cuenta.',
        'Link my account':
            'Unir mi cuenta',
        'Link this account to Nexo ID?':
            '¿Unir esta cuenta a Nexo ID?',
        'Nexo ID account':
            'Cuenta de Nexo ID',
        'Not now':
            'Ahora no',
        'Sign in again':
            'Volver a entrar',
        'Signing in with Nexo ID…':
            'Iniciando sesión con Nexo ID…',
        'Continue':
            'Continuar',
        'Sign in with the email and password of your :app account. Then you can link it to the Nexo ID :email.':
            'Inicia sesión con el email y la contraseña de tu cuenta de :app. Después podrás unirla al Nexo ID :email.',
        'Soon, sign-in will be only with Nexo ID.':
            'Pronto se entrará solo con Nexo ID.',
        'That Nexo ID account is already linked to another :app account.':
            'Esa cuenta de Nexo ID ya está unida a otra cuenta de :app.',
        'This account already signs in with Nexo ID.':
            'Esta cuenta ya entra con Nexo ID.',
        'This account is already linked to another Nexo ID account. Sign in with that Nexo ID account instead.':
            'Esta cuenta ya está unida a otra cuenta de Nexo ID. Inicia sesión con esa cuenta de Nexo ID.',
        'This account is already linked to another Nexo ID account. Write to us at :email and we will sort it out.':
            'Esta cuenta ya está unida a otra cuenta de Nexo ID. Escríbenos a :email y lo resolvemos.',
        'You can link this account to a Nexo ID with a different email.':
            'Puedes unir esta cuenta a un Nexo ID con otro email.',
        'You signed in to Nexo ID as :email, and no :app account uses that email yet.':
            'Iniciaste sesión en Nexo ID como :email y todavía no hay una cuenta de :app con ese email.',
        'You signed out of all of Nexo':
            'Cerraste sesión en todo Nexo',
        'Your :app account':
            'Tu cuenta de :app',
        'Your Nexo ID session ended':
            'Tu sesión de Nexo ID terminó',
        'Your Nexo ID sign-in expired. Please try again.':
            'Tu inicio de sesión con Nexo ID venció. Inténtalo de nuevo.',
        'Your account is now linked to Nexo ID. From now on, sign in with Nexo ID.':
            'Listo: tu cuenta quedó unida a Nexo ID. Desde ahora, inicia sesión con Nexo ID.',
        'Your account was not linked. Please try again.':
            'No se unió tu cuenta. Inténtalo de nuevo.',
        'Your session ended in Nexo ID and in every Nexo tool on this device.':
            'Se cerró tu sesión en Nexo ID y en todas las herramientas de Nexo de este dispositivo.',
        'If it was not you, write to us now: whoever changed it can already receive everything we send about this account.':
            'Si no fuiste tú, escríbenos ahora: quien lo cambió ya puede recibir todo lo que enviamos sobre esta cuenta.',
        'Reason given':
            'Motivo indicado',
        'See the reports on my page':
            'Ver las denuncias de mi página',
        'Somebody reported :page. Nothing has changed on your page: we are telling you because you should hear it from us and not from an empty profile.':
            'Alguien denunció :page. No cambió nada en tu página: te lo contamos nosotros para que no te enteres por un perfil vacío.',
        'Someone reported your page.':
            'Alguien denunció tu página.',
        'The email of your account was changed':
            'Cambió el correo de tu cuenta',
        'Your account now uses :new. This message goes to :old, the address it used before.':
            'Tu cuenta ahora usa :new. Este mensaje va a :old, la dirección que usaba antes.',
        'Your page was reported':
            'Denunciaron tu página',
        'Change my password':
            'Cambiar mi contraseña',
        'Confirm your address to finish setting up your account.':
            'Confirma tu dirección para terminar de configurar tu cuenta.',
        'Confirm your address to finish setting up your account. It is also how you get back in if you forget your password.':
            'Confirma tu dirección para terminar de configurar tu cuenta. Es también la forma de volver a entrar si olvidas tu contraseña.',
        'From now on you can sign in here with your Nexo ID. Your password keeps working — nothing else changed.':
            'Desde ahora puedes entrar aquí con tu Nexo ID. Tu contraseña sigue funcionando: no cambió nada más.',
        'If it was not you, reset it right now — whoever did it is signed in:':
            'Si no fuiste tú, restablécela ahora mismo: quien la cambió está dentro de tu cuenta.',
        'If the button does not work, copy and paste this link:':
            'Si el botón no funciona, copia y pega este enlace:',
        'If you did not ask for this, you can ignore this email — your password stays the same.':
            'Si no lo pediste, puedes ignorar este correo: tu contraseña sigue igual.',
        'If you did not create an account, you can ignore this email.':
            'Si no creaste una cuenta, puedes ignorar este correo.',
        'If you did not do this, change your password and write to us: Nexo ID confirmed that this email address is yours, so someone with access to it linked the account.':
            'Si no fuiste tú, cambia tu contraseña y escríbenos: Nexo ID confirmó que ese correo es tuyo, así que alguien con acceso a él unió la cuenta.',
        'Nexo ID was linked to your account':
            'Tu cuenta quedó unida a Nexo ID',
        'Reset your password':
            'Restablece tu contraseña',
        'The password of your account was just changed. If it was you, there is nothing to do.':
            'La contraseña de tu cuenta acaba de cambiar. Si fuiste tú, no tienes que hacer nada.',
        'Verify my email':
            'Verificar mi correo',
        'Verify your email':
            'Verifica tu correo',
        'You asked to reset your password.':
            'Pediste restablecer tu contraseña.',
        'You asked to reset your password. The link expires in :minutes minutes.':
            'Pediste restablecer tu contraseña. El enlace vence en :minutes minutos.',
        'Your password changed':
            'Tu contraseña cambió',
        'An account with this email already exists. Verify your email on Nexo ID first.':
            'Ya existe una cuenta con este correo. Verifica tu correo en Nexo ID primero.',
        'Continue with Nexo ID': 'Continuar con Nexo ID',
        'Sign-in with Nexo ID failed. Please try again.':
            'Falló el inicio de sesión con Nexo ID. Inténtalo de nuevo.',
        'Sign-in with Nexo ID is temporarily unavailable. Please try again later.':
            'El inicio de sesión con Nexo ID no está disponible por ahora. Inténtalo de nuevo más tarde.',
        'The sign-in request could not be validated. Please try again.':
            'No se pudo validar la solicitud de inicio de sesión. Inténtalo de nuevo.',
        'or': 'o',
        ':count click|:count clicks': ':count clic|:count clics',
        ':days days': ':days días',
        'Accent palette': 'Paleta de acento',
        'Access denied': 'Acceso denegado',
        'Add': 'Agregar',
        'Add link': 'Agregar link',
        // One sentence for every instance (H-nexolinks-11): "you host yourself"
        // told people signing up on an already hosted one that they had to
        // install something. Self-hosting is the "Open source on GitHub" link.
        "An open-source link-in-bio page, with visitor analytics that don't spy on anyone.":
            'Una página link-in-bio de código abierto, con estadísticas de visitas que no espían a nadie.',
        'Analytics': 'Estadísticas',
        'Are you sure you want to delete your account?': '¿Seguro que quieres borrar tu cuenta?',
        'Avatar': 'Avatar',
        'Back to home': 'Volver al inicio',
        'Background': 'Fondo',
        'Banner': 'Portada',
        'Bio': 'Bio',
        'Build a WhatsApp link': 'Armar un link de WhatsApp',
        'Clicks': 'Clics',
        'Clicks per day': 'Clics por día',
        'Clicks per day, last :days days': 'Clics por día, últimos :days días',
        'Color': 'Color',
        'Copied!': '¡Copiado!',
        'Copy URL': 'Copiar URL',
        'Create your page': 'Crea tu página',
        'Create yours': 'Crea la tuya',
        'Dashboard': 'Panel',
        'Default': 'Por defecto',
        'Delete': 'Eliminar',
        'Delete this link?': '¿Eliminar este link?',
        'Remove this social icon?': '¿Quitar este icono social?',
        'Design': 'Diseño',
        'Design updated.': 'Diseño actualizado.',
        'Download QR (SVG)': 'Descargar QR (SVG)',
        'Drag to reorder': 'Arrastrar para reordenar',
        'Edit': 'Editar',
        'Ends at (optional)': 'Termina el (opcional)',
        'Expired': 'Vencido',
        'For security reasons, reload the page and try again.':
            'Por seguridad, recarga la página e inténtalo de nuevo.',
        'Gradient': 'Degradado',
        'Hidden': 'Oculto',
        'Hide': 'Ocultar',
        'Highlight this link': 'Destacar este link',
        'Highlighted': 'Destacado',
        'Link': 'Link',
        'Link created.': 'Link creado.',
        'Link deleted.': 'Link eliminado.',
        'Link updated.': 'Link actualizado.',
        'Links': 'Links',
        // Canonical auth form (2026-08-02), pinned in tuteo: laravel-lang's
        // base says "Mantener sesión activa", "¿Olvidó su contraseña?" and
        // "¿Ya se registró?" — usted drift on a page that tutea everywhere else.
        'Email': 'Correo electrónico',
        'Password': 'Contraseña',
        'Remember me': 'Recordarme',
        'Forgot your password?': '¿Olvidaste tu contraseña?',
        "Don't have an account?": '¿No tienes una cuenta?',
        'Create account': 'Crear cuenta',
        'Already registered?': '¿Ya tienes una cuenta?',
        'Sign in': 'Iniciar sesión',
        'Sign in to your account': 'Inicia sesión en tu cuenta',
        'Sign out': 'Cerrar sesión',
        'No external referrers yet — clicks from your page or shared links without a referrer count as direct.':
            'Aún no hay referentes externos — los clics desde tu página o desde links compartidos sin referente cuentan como directos.',
        'No links yet.': 'Aún no hay links.',
        'No links yet. Add your first one!': 'Aún no hay links. ¡Agrega el primero!',
        'Nothing here yet.': 'Todavía no hay nada aquí.',
        'Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.':
            'Cuando borres tu cuenta, todos sus recursos y datos se eliminarán de forma permanente. Escribe tu contraseña para confirmar que quieres borrar la cuenta definitivamente.',
        'Open source on GitHub': 'Código abierto en GitHub',
        'Page not found': 'Página no encontrada',
        'Per link': 'Por link',
        'Prefilled message (optional)': 'Mensaje precargado (opcional)',
        'Print it, add it to a business card or a story — it always points to your page.':
            'Imprímelo, ponlo en una tarjeta o en una historia — siempre apunta a tu página.',
        'Privacy': 'Privacidad',
        'QR code that opens your page': 'Código QR que abre tu página',
        'Remove :platform': 'Quitar :platform',
        'Remove avatar': 'Quitar avatar',
        'Remove banner': 'Quitar banner',
        'Save': 'Guardar',
        'Scheduled': 'Programado',
        'See a live example': 'Ver un ejemplo en vivo',
        'Share your page': 'Comparte tu página',
        'Show': 'Mostrar',
        'Show countdown before it starts': 'Mostrar cuenta regresiva antes de que empiece',
        'Shown as icons at the bottom of your page. Prefer a big button? Add it as a regular link instead.':
            'Se muestran como iconos al pie de tu página. ¿Prefieres un botón grande? Agrégalo como link normal.',
        'Social icon added.': 'Icono social agregado.',
        'Social icon removed.': 'Icono social quitado.',
        'Social icons': 'Iconos sociales',
        'Social profiles': 'Perfiles sociales',
        'Solid color': 'Color sólido',
        'Something went wrong': 'Algo salió mal',
        'Starts at (optional)': 'Empieza el (opcional)',
        'Terms': 'Términos',
        'The :attribute ":input" is reserved.': 'El :attribute ":input" está reservado.',
        'The :attribute may only contain lowercase letters, numbers, hyphens and underscores.':
            'El campo :attribute solo puede contener minúsculas, números, guiones y guiones bajos.',
        'The :attribute must be a valid URL.': 'El campo :attribute debe ser una URL válida.',
        'The :attribute must start with http://, https://, mailto: or tel:.':
            'El campo :attribute debe empezar con http://, https://, mailto: o tel:.',
        'The page expired': 'La página expiró',
        'The problem is on our side. Try again in a few minutes.':
            'El problema es nuestro. Inténtalo de nuevo en unos minutos.',
        'This will be your public page URL. Lowercase letters, numbers, hyphens and underscores.':
            'Esta será la URL pública de tu página. Minúsculas, números, guiones y guiones bajos.',
        'Title': 'Título',
        'To': 'Hasta',
        'Too many requests': 'Demasiadas solicitudes',
        'Top referrers': 'Principales referentes',
        'Total clicks': 'Clics totales',
        'URL': 'URL',
        'Under maintenance': 'En mantenimiento',
        'Unique': 'Únicos',
        'Unique visitors': 'Visitantes únicos',
        'Use the international format, e.g. +5491122334455.': 'Usa el formato internacional, p. ej. +5491122334455.',
        'Use this link': 'Usar este link',
        'Use your handle without the @, e.g. yourname.': 'Usa tu usuario sin el @, p. ej. yourname.',
        'Used for your avatar ring and highlighted links.': 'Se usa en el anillo de tu avatar y en los links destacados.',
        'Username': 'Nombre de usuario',
        'View my page': 'Ver mi página',
        'We are making improvements. We will be back in a few minutes.':
            'Estamos haciendo mejoras. Volvemos en unos minutos.',
        'We could not find what you were looking for. The link may have changed or the page may no longer exist.':
            'No encontramos lo que buscabas. Puede que el link haya cambiado o que la página ya no exista.',
        'You already added this platform.': 'Ya agregaste esta plataforma.',
        'You do not have permission to see this page.': 'No tienes permiso para ver esta página.',
        'You went a little too fast. Wait a moment and try again.':
            'Fuiste un poco demasiado rápido. Espera un momento e inténtalo de nuevo.',
        'Your handle, email or URL': 'Tu usuario, email o URL',
        'starts in': 'empieza en',
        'Language': 'Idioma',
        'Help': 'Ayuda',
        'Help topics': 'Temas de ayuda',
        'What can I do in :app?': '¿Qué puedo hacer en :app?',
        'Create your account': 'Crea tu cuenta',
        'Click "Create your page" and choose a username — it becomes your public URL.':
            'Haz clic en "Crea tu página" y elige un nombre de usuario — será tu URL pública.',
        'Verify your email address with the link we send you.':
            'Verifica tu email con el enlace que te enviamos.',
        'Your page is immediately live at /your-username.':
            'Tu página queda publicada al instante en /tu-usuario.',
        'Add and organize your links': 'Agrega y organiza tus links',
        'In the dashboard, press "+ Add link" and give it a title and a URL.':
            'En el panel, presiona "+ Agregar link" y ponle un título y una URL.',
        'Drag the handle on the left of each card to reorder.':
            'Arrastra el asa a la izquierda de cada tarjeta para reordenar.',
        'Use Hide to keep a link without showing it, and Edit to change it anytime.':
            'Usa Ocultar para conservar un link sin mostrarlo, y Editar para cambiarlo cuando quieras.',
        'Schedule, highlight and countdowns': 'Programación, destacados y cuentas regresivas',
        'When creating or editing a link, set optional start and end dates — it publishes and unpublishes itself.':
            'Al crear o editar un link, define fechas de inicio y fin opcionales — se publica y despublica solo.',
        'Mark "Highlight this link" to give it the accent color treatment.':
            'Marca "Destacar este link" para darle el color de acento.',
        'Enable the countdown to tease a launch: visitors see a live timer until it starts.':
            'Activa la cuenta regresiva para anticipar un lanzamiento: los visitantes ven un contador en vivo hasta que empiece.',
        'Contact buttons and WhatsApp': 'Botones de contacto y WhatsApp',
        'Links accept https://, mailto: and tel: — so a button can send an email or call you.':
            'Los links aceptan https://, mailto: y tel: — así un botón puede enviar un email o llamarte.',
        'Use "Build a WhatsApp link" to generate a wa.me link with a prefilled message.':
            'Usa "Armar un link de WhatsApp" para generar un enlace wa.me con mensaje precargado.',
        'In "Social icons", pick a platform and enter your handle, email or phone.':
            'En "Iconos sociales", elige una plataforma e ingresa tu usuario, email o teléfono.',
        'Make it yours': 'Hazla tuya',
        'In Design, upload an avatar and a banner, and write your bio.':
            'En Diseño, sube un avatar y un banner, y escribe tu bio.',
        'Pick an accent palette and a background: default, solid color or gradient.':
            'Elige una paleta de acento y un fondo: por defecto, color sólido o degradado.',
        'Text color adapts automatically so your page stays readable.':
            'El color del texto se adapta automáticamente para que tu página siga siendo legible.',
        'Understand your analytics': 'Entiende tus estadísticas',
        'Analytics shows total clicks, unique visitors, clicks per day and your top referrers.':
            'Estadísticas muestra clics totales, visitantes únicos, clics por día y tus principales referentes.',
        'Numbers are collected without cookies and without storing personal data — visitors are never tracked across days.':
            'Los números se recolectan sin cookies y sin guardar datos personales — nunca se rastrea a un visitante entre días.',
        'Copy your URL from "Share your page" in the dashboard.':
            'Copia tu URL desde "Comparte tu página" en el panel.',
        'Download your QR code as SVG — print it anywhere, it always points to your page.':
            'Descarga tu código QR en SVG — imprímelo donde quieras, siempre apunta a tu página.',
        'Report': 'Reportar',
        'Report this page': 'Reportar esta página',
        'Something broken, misleading or abusive? Let the page owner know. Reports are anonymous.':
            '¿Algo roto, engañoso o abusivo? Avísale al dueño de la página. Los reportes son anónimos.',
        "What's wrong?": '¿Qué está mal?',
        'Broken link': 'Link roto',
        'Malicious or scam': 'Malicioso o estafa',
        'Abusive content': 'Contenido abusivo',
        'Spam': 'Spam',
        'Other': 'Otro',
        'Which link? (optional)': '¿Qué link? (opcional)',
        'The whole page': 'Toda la página',
        'Details (optional)': 'Detalles (opcional)',
        'Send report': 'Enviar reporte',
        'Thanks — your report was sent.': 'Gracias — tu reporte fue enviado.',
        'You already reported this page today.': 'Ya reportaste esta página hoy.',
        'Reports': 'Reportes',
        'Report marked as resolved.': 'Reporte marcado como resuelto.',
        'No reports. All good!': 'No hay reportes. ¡Todo en orden!',
        'Resolved': 'Resuelto',
        'Open': 'Abierto',
        'Mark as resolved': 'Marcar como resuelto',
        'You have :count open report.|You have :count open reports.':
            'Tienes :count reporte abierto.|Tienes :count reportes abiertos.',
        'Review reports': 'Ver reportes',
        'Skip to content': 'Saltar al contenido',
        'Platform': 'Plataforma',
        'Country code': 'Código de país',
        'Phone number': 'Número de teléfono',

        // Landing (design.md skeleton). The h1 is the tool's tagline from
        // config/nexo-ecosystem.php, character for character — nexo-doctor
        // checks the equality, so this line is not free to be improved.
        'Share all your links in one place.': 'Comparte todos tus links en un solo lugar.',
        '1 — Add your links': '1 — Agrega tus links',
        '2 — Share your page': '2 — Comparte tu página',
        '3 — Read your numbers, cookie-free': '3 — Mira tus números, sin cookies',
        'How it works': 'Cómo funciona',
        'The numbers': 'Los datos',
        'Frequent questions': 'Preguntas frecuentes',
        'All questions': 'Todas las preguntas',
        // Spec sheet: every row is a limit the code enforces, and the view names
        // the source next to it.
        'Public username': 'Usuario público',
        '3–30 characters; lowercase, digits, - and _; :count reserved':
            '3–30 caracteres; minúsculas, dígitos, - y _; :count reservados',
        'Link title and URL': 'Título y URL del link',
        'Title up to 120 · URL up to 2048, http/https/mailto/tel':
            'Título hasta 120 · URL hasta 2048, http/https/mailto/tel',
        'Visitor metric': 'Métrica de visitas',
        'Daily-rotating SHA-256 hash — no IP or cookie stored':
            'Hash SHA-256 rotado a diario — ni IP ni cookies almacenadas',
        'Analytics ranges': 'Rangos de estadísticas',
        '7 · 30 · 90 days': '7 · 30 · 90 días',
        'Link scheduling': 'Programación de links',
        'Optional start and end, countdown computed on the fly':
            'Inicio y fin opcionales, countdown calculado al momento',
        'Languages and themes': 'Idiomas y temas',
        'es · en · pt — light and dark': 'es · en · pt — claro y oscuro',

        // Your page: published or not, and its address (H-nexolinks-03, 2026-11-26).
        '3 to 30 characters: lowercase letters, numbers, hyphens and underscores.':
            'De 3 a 30 caracteres: minúsculas, números, guiones y guiones bajos.',
        'Change address':
            'Cambiar dirección',
        'Change the address of your page? The current one only keeps redirecting for :days days.':
            '¿Cambiar la dirección de tu página? La actual solo seguirá redirigiendo durante :days días.',
        'Hide my page':
            'Ocultar mi página',
        'Hide your page? Visitors will get "Page not found" until you publish it again. Your links and numbers stay as they are.':
            '¿Ocultar tu página? Las visitas verán "Página no encontrada" hasta que la vuelvas a publicar. Tus links y tus números quedan como están.',
        'It is online at this address: anyone with the link can see it.':
            'Está en línea en esta dirección: cualquiera con el link puede verla.',
        'New address':
            'Nueva dirección',
        'Not published':
            'Sin publicar',
        'Only you can see it for now: visitors get "Page not found" until you publish it.':
            'Por ahora solo tú la ves: las visitas ven "Página no encontrada" hasta que la publiques.',
        'Preview my page':
            'Vista previa de mi página',
        'Preview: your page is not published, only you can see it.':
            'Vista previa: tu página no está publicada y solo tú la ves.',
        'Publish it from your dashboard':
            'Publícala desde tu panel',
        'Publish my page':
            'Publicar mi página',
        'Publish your page first: until then, this address and the QR code lead to "Page not found".':
            'Primero publica tu página: hasta entonces, esta dirección y el código QR llevan a "Página no encontrada".',
        'Published':
            'Publicada',
        'The :attribute has already been taken.':
            'El :attribute ya está en uso.',
        'The address of your page changed.':
            'Cambió la dirección de tu página.',
        'The address of your page changed. The previous one redirects here for :days days.':
            'Cambió la dirección de tu página. La anterior redirige a la nueva durante :days días.',
        'The current address stops working: for :days days it redirects to the new one, and after that it is gone. Update the links and QR codes you already shared.':
            'La dirección actual deja de funcionar: durante :days días redirige a la nueva y después deja de existir. Actualiza los links y los códigos QR que ya compartiste.',
        'Your page':
            'Tu página',
        'Your page is hidden. Visitors get "Page not found" until you publish it again.':
            'Tu página está oculta. Las visitas ven "Página no encontrada" hasta que la vuelvas a publicar.',
        'Your page is not published yet, so nobody has this address: you can change it freely.':
            'Tu página todavía no está publicada, así que nadie tiene esta dirección: puedes cambiarla sin problema.',
        'Your page is published.':
            'Tu página está publicada.',
        'public username':
            'nombre de usuario',

        // Profile of a Nexo ID account (H-nexolinks-04) and the profile copy pinned in tuteo: laravel-lang ships it in usted (H-nexolinks-14).
        'Your account':
            'Tu cuenta',
        'You sign in with Nexo ID. Your name, your email and your password are managed there, and :app uses the same ones.':
            'Entras con Nexo ID. Tu nombre, tu correo y tu contraseña se gestionan ahí, y :app usa los mismos.',
        'Your Nexo ID account':
            'Tu cuenta Nexo ID',
        'What you change there shows up here the next time you sign in.':
            'Lo que cambies ahí se ve aquí la próxima vez que inicies sesión.',
        'This deletes your page, your links and your numbers in :app, for good. Your Nexo ID account stays as it is.':
            'Esto borra para siempre tu página, tus links y tus números en :app. Tu cuenta Nexo ID sigue igual.',
        'Type :phrase to confirm.':
            'Escribe :phrase para confirmar.',
        'Profile Information':
            'Información del perfil',
        "Update your account's profile information and email address.":
            'Actualiza el nombre y el correo de tu cuenta.',
        'Ensure your account is using a long, random password to stay secure.':
            'Usa una contraseña larga y aleatoria para mantener tu cuenta segura.',
        'Current Password':
            'Contraseña actual',
        'New Password':
            'Nueva contraseña',
        'Delete Account':
            'Borrar cuenta',
        'Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.':
            'Cuando borres tu cuenta, todos sus recursos y datos se eliminarán de forma permanente. Antes de borrarla, descarga los datos o la información que quieras conservar.',
        'Your email address is unverified.':
            'Tu correo todavía no está verificado.',
        'Click here to re-send the verification email.':
            'Haz clic aquí para reenviar el correo de verificación.',
        'A new verification link has been sent to your email address.':
            'Te enviamos un nuevo enlace de verificación a tu correo.',

        // Design: live preview and the unsaved-changes guard (H-nexolinks-10).
        'Preview':
            'Vista previa',
        'Show preview':
            'Ver vista previa',
        'Hide preview':
            'Ocultar vista previa',
        'A sketch of your page with the changes you have not saved yet.':
            'Un boceto de tu página con los cambios que todavía no guardaste.',
        'Page header':
            'Encabezado de la página',
        'You have unsaved changes.':
            'Tienes cambios sin guardar.',
        'Discard changes':
            'Descartar cambios',

        // Reports reachable from the analytics page (H-nexolinks-13).
        'No open reports. The resolved ones stay on the list.':
            'No hay reportes abiertos. Los resueltos siguen en la lista.',
        'Nobody has reported your page. If somebody does, we email you and it shows up here.':
            'Nadie reportó tu página. Si alguien lo hace, te avisamos por correo y aparece aquí.',

        // Generic social platforms are words, not brands (H-nexolinks-14).
        'Phone':
            'Teléfono',
        'Website':
            'Sitio web',
    },
    pt: {
        'About this page':
            'Sobre esta página',
        'Create my account':
            'Criar minha conta',
        'First time in :app?':
            'Primeira vez no :app?',
        'For your security, we also closed your session here. Sign in again to continue.':
            'Por segurança, também encerramos sua sessão aqui. Entre de novo para continuar.',
        'From :date, sign-in is only with Nexo ID.':
            'A partir de :date, o acesso é só com o Nexo ID.',
        'From now on you sign in here with your Nexo ID — nothing else changed.':
            'A partir de agora você entra aqui com seu Nexo ID: nada mais mudou.',
        'Go to the home page':
            'Ir para a página inicial',
        'I already have an account with another email':
            'Já tenho uma conta com outro e-mail',
        'If that Nexo ID account is yours, link them: from then on you sign in here with Nexo ID. If it is not yours, choose «Not now».':
            'Se essa conta do Nexo ID é sua, vincule as duas: a partir daí você entra aqui com o Nexo ID. Se não é sua, escolha «Agora não».',
        'If you already have one, sign in with its email and password within 15 minutes: then you can link it to this Nexo ID.':
            'Se você já tem uma, entre com o e-mail e a senha dela nos próximos 15 minutos: depois você poderá vinculá-la a este Nexo ID.',
        'If you did not do this, change your password and write to us: someone who knew your password signed in here and linked the account.':
            'Se não foi você, troque sua senha e nos escreva: alguém que sabia sua senha entrou aqui e vinculou a conta.',
        'If you did not do this, write to us: someone who knew your password signed in here and linked the account.':
            'Se não foi você, escreva para nós: alguém que conhecia sua senha entrou aqui e vinculou a conta.',
        'If you did not do this, write to us: Nexo ID confirmed that this email address is yours, so someone with access to it linked the account.':
            'Se não foi você, escreva para nós: o Nexo ID confirmou que esse e-mail é seu, então alguém com acesso a ele vinculou a conta.',
        'Link my account':
            'Vincular minha conta',
        'Link this account to Nexo ID?':
            'Vincular esta conta ao Nexo ID?',
        'Nexo ID account':
            'Conta do Nexo ID',
        'Not now':
            'Agora não',
        'Sign in again':
            'Entrar de novo',
        'Signing in with Nexo ID…':
            'Entrando com o Nexo ID…',
        'Continue':
            'Continuar',
        'Sign in with the email and password of your :app account. Then you can link it to the Nexo ID :email.':
            'Entre com o e-mail e a senha da sua conta do :app. Depois você poderá vinculá-la ao Nexo ID :email.',
        'Soon, sign-in will be only with Nexo ID.':
            'Em breve, o acesso será só com o Nexo ID.',
        'That Nexo ID account is already linked to another :app account.':
            'Essa conta do Nexo ID já está vinculada a outra conta do :app.',
        'This account already signs in with Nexo ID.':
            'Esta conta já entra com o Nexo ID.',
        'This account is already linked to another Nexo ID account. Sign in with that Nexo ID account instead.':
            'Esta conta já está vinculada a outra conta do Nexo ID. Entre com essa conta do Nexo ID.',
        'This account is already linked to another Nexo ID account. Write to us at :email and we will sort it out.':
            'Esta conta já está vinculada a outra conta do Nexo ID. Escreva para :email e nós resolvemos.',
        'You can link this account to a Nexo ID with a different email.':
            'Você pode vincular esta conta a um Nexo ID com outro e-mail.',
        'You signed in to Nexo ID as :email, and no :app account uses that email yet.':
            'Você entrou no Nexo ID como :email e ainda não há uma conta do :app com esse e-mail.',
        'You signed out of all of Nexo':
            'Você saiu de todo o Nexo',
        'Your :app account':
            'Sua conta do :app',
        'Your Nexo ID session ended':
            'Sua sessão do Nexo ID terminou',
        'Your Nexo ID sign-in expired. Please try again.':
            'Seu login com o Nexo ID expirou. Tente novamente.',
        'Your account is now linked to Nexo ID. From now on, sign in with Nexo ID.':
            'Pronto: sua conta foi vinculada ao Nexo ID. A partir de agora, entre com o Nexo ID.',
        'Your account was not linked. Please try again.':
            'Sua conta não foi vinculada. Tente novamente.',
        'Your session ended in Nexo ID and in every Nexo tool on this device.':
            'Sua sessão foi encerrada no Nexo ID e em todas as ferramentas do Nexo neste dispositivo.',
        'If it was not you, write to us now: whoever changed it can already receive everything we send about this account.':
            'Se não foi você, nos escreva agora: quem mudou já pode receber tudo o que enviamos sobre esta conta.',
        'Reason given':
            'Motivo informado',
        'See the reports on my page':
            'Ver as denúncias da minha página',
        'Somebody reported :page. Nothing has changed on your page: we are telling you because you should hear it from us and not from an empty profile.':
            'Alguém denunciou :page. Nada mudou na sua página: contamos nós para você não descobrir por um perfil vazio.',
        'Someone reported your page.':
            'Alguém denunciou sua página.',
        'The email of your account was changed':
            'O e-mail da sua conta mudou',
        'Your account now uses :new. This message goes to :old, the address it used before.':
            'Sua conta agora usa :new. Esta mensagem vai para :old, o endereço que ela usava antes.',
        'Your page was reported':
            'Denunciaram sua página',
        'Change my password':
            'Trocar minha senha',
        'Confirm your address to finish setting up your account.':
            'Confirme seu endereço para terminar de configurar sua conta.',
        'Confirm your address to finish setting up your account. It is also how you get back in if you forget your password.':
            'Confirme seu endereço para terminar de configurar sua conta. É também como você volta a entrar se esquecer a senha.',
        'From now on you can sign in here with your Nexo ID. Your password keeps working — nothing else changed.':
            'A partir de agora você pode entrar aqui com seu Nexo ID. Sua senha continua funcionando: nada mais mudou.',
        'If it was not you, reset it right now — whoever did it is signed in:':
            'Se não foi você, redefina agora mesmo: quem mudou está dentro da sua conta.',
        'If the button does not work, copy and paste this link:':
            'Se o botão não funcionar, copie e cole este link:',
        'If you did not ask for this, you can ignore this email — your password stays the same.':
            'Se você não pediu, pode ignorar este e-mail: sua senha continua a mesma.',
        'If you did not create an account, you can ignore this email.':
            'Se você não criou uma conta, pode ignorar este e-mail.',
        'If you did not do this, change your password and write to us: Nexo ID confirmed that this email address is yours, so someone with access to it linked the account.':
            'Se não foi você, troque sua senha e nos escreva: o Nexo ID confirmou que esse e-mail é seu, então alguém com acesso a ele vinculou a conta.',
        'Nexo ID was linked to your account':
            'O Nexo ID foi vinculado à sua conta',
        'Reset your password':
            'Redefina sua senha',
        'The password of your account was just changed. If it was you, there is nothing to do.':
            'A senha da sua conta acabou de mudar. Se foi você, não precisa fazer nada.',
        'Verify my email':
            'Verificar meu e-mail',
        'Verify your email':
            'Verifique seu e-mail',
        'You asked to reset your password.':
            'Você pediu para redefinir sua senha.',
        'You asked to reset your password. The link expires in :minutes minutes.':
            'Você pediu para redefinir sua senha. O link expira em :minutes minutos.',
        'Your password changed':
            'Sua senha mudou',
        'An account with this email already exists. Verify your email on Nexo ID first.':
            'Já existe uma conta com este e-mail. Verifique seu e-mail no Nexo ID primeiro.',
        'Continue with Nexo ID': 'Continuar com o Nexo ID',
        'Sign-in with Nexo ID failed. Please try again.':
            'O login com o Nexo ID falhou. Tente novamente.',
        'Sign-in with Nexo ID is temporarily unavailable. Please try again later.':
            'O login com o Nexo ID está temporariamente indisponível. Tente novamente mais tarde.',
        'The sign-in request could not be validated. Please try again.':
            'Não foi possível validar a solicitação de login. Tente novamente.',
        'or': 'ou',
        ':count click|:count clicks': ':count clique|:count cliques',
        ':days days': ':days dias',
        'Accent palette': 'Paleta de destaque',
        'Access denied': 'Acesso negado',
        'Add': 'Adicionar',
        'Add link': 'Adicionar link',
        "An open-source link-in-bio page, with visitor analytics that don't spy on anyone.":
            'Uma página link-in-bio de código aberto, com estatísticas de visitantes que não espionam ninguém.',
        'Analytics': 'Estatísticas',
        'Are you sure you want to delete your account?': 'Tem certeza de que quer excluir a sua conta?',
        'Avatar': 'Avatar',
        'Back to home': 'Voltar ao início',
        'Background': 'Fundo',
        'Banner': 'Capa',
        'Bio': 'Bio',
        'Build a WhatsApp link': 'Criar um link de WhatsApp',
        'Clicks': 'Cliques',
        'Clicks per day': 'Cliques por dia',
        'Clicks per day, last :days days': 'Cliques por dia, últimos :days dias',
        'Color': 'Cor',
        'Copied!': 'Copiado!',
        'Copy URL': 'Copiar URL',
        'Create your page': 'Crie sua página',
        'Create yours': 'Crie a sua',
        'Dashboard': 'Painel',
        'Default': 'Padrão',
        'Delete': 'Excluir',
        'Delete this link?': 'Excluir este link?',
        'Remove this social icon?': 'Remover este ícone social?',
        'Design': 'Design',
        'Design updated.': 'Design atualizado.',
        'Download QR (SVG)': 'Baixar QR (SVG)',
        'Drag to reorder': 'Arraste para reordenar',
        'Edit': 'Editar',
        'Ends at (optional)': 'Termina em (opcional)',
        'Expired': 'Expirado',
        'For security reasons, reload the page and try again.': 'Por segurança, recarregue a página e tente novamente.',
        'Gradient': 'Degradê',
        'Hidden': 'Oculto',
        'Hide': 'Ocultar',
        'Highlight this link': 'Destacar este link',
        'Highlighted': 'Destacado',
        'Link': 'Link',
        'Link created.': 'Link criado.',
        'Link deleted.': 'Link excluído.',
        'Link updated.': 'Link atualizado.',
        'Links': 'Links',
        // Canonical auth form (2026-08-02) — see the es block above.
        'Email': 'E-mail',
        'Password': 'Senha',
        'Remember me': 'Lembrar de mim',
        'Forgot your password?': 'Esqueceu sua senha?',
        "Don't have an account?": 'Não tem uma conta?',
        'Create account': 'Criar conta',
        'Already registered?': 'Já tem uma conta?',
        'Sign in': 'Entrar',
        'Sign in to your account': 'Entre na sua conta',
        'Sign out': 'Sair',
        'No external referrers yet — clicks from your page or shared links without a referrer count as direct.':
            'Ainda não há referências externas — cliques da sua página ou de links compartilhados sem referência contam como diretos.',
        'No links yet.': 'Ainda não há links.',
        'No links yet. Add your first one!': 'Ainda não há links. Adicione o primeiro!',
        'Nothing here yet.': 'Ainda não há nada aqui.',
        'Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.':
            'Depois que a sua conta for excluída, todos os seus recursos e dados serão apagados permanentemente. Digite a sua senha para confirmar que quer excluir a conta definitivamente.',
        'Open source on GitHub': 'Código aberto no GitHub',
        'Page not found': 'Página não encontrada',
        'Per link': 'Por link',
        'Prefilled message (optional)': 'Mensagem pré-preenchida (opcional)',
        'Print it, add it to a business card or a story — it always points to your page.':
            'Imprima, coloque em um cartão de visita ou em um story — sempre aponta para a sua página.',
        'Privacy': 'Privacidade',
        'QR code that opens your page': 'Código QR que abre a sua página',
        'Remove :platform': 'Remover :platform',
        'Remove avatar': 'Remover avatar',
        'Remove banner': 'Remover banner',
        'Save': 'Salvar',
        'Scheduled': 'Agendado',
        'See a live example': 'Veja um exemplo ao vivo',
        'Share your page': 'Compartilhe sua página',
        'Show': 'Mostrar',
        'Show countdown before it starts': 'Mostrar contagem regressiva antes de começar',
        'Shown as icons at the bottom of your page. Prefer a big button? Add it as a regular link instead.':
            'Aparecem como ícones no rodapé da sua página. Prefere um botão grande? Adicione como link normal.',
        'Social icon added.': 'Ícone social adicionado.',
        'Social icon removed.': 'Ícone social removido.',
        'Social icons': 'Ícones sociais',
        'Social profiles': 'Perfis sociais',
        'Solid color': 'Cor sólida',
        'Something went wrong': 'Algo deu errado',
        'Starts at (optional)': 'Começa em (opcional)',
        'Terms': 'Termos',
        'The :attribute ":input" is reserved.': 'O :attribute ":input" está reservado.',
        'The :attribute may only contain lowercase letters, numbers, hyphens and underscores.':
            'O campo :attribute só pode conter minúsculas, números, hifens e sublinhados.',
        'The :attribute must be a valid URL.': 'O campo :attribute deve ser uma URL válida.',
        'The :attribute must start with http://, https://, mailto: or tel:.':
            'O campo :attribute deve começar com http://, https://, mailto: ou tel:.',
        'The page expired': 'A página expirou',
        'The problem is on our side. Try again in a few minutes.':
            'O problema é do nosso lado. Tente novamente em alguns minutos.',
        'This will be your public page URL. Lowercase letters, numbers, hyphens and underscores.':
            'Esta será a URL pública da sua página. Minúsculas, números, hifens e sublinhados.',
        'Title': 'Título',
        'To': 'Até',
        'Too many requests': 'Muitas solicitações',
        'Top referrers': 'Principais referências',
        'Total clicks': 'Total de cliques',
        'URL': 'URL',
        'Under maintenance': 'Em manutenção',
        'Unique': 'Únicos',
        'Unique visitors': 'Visitantes únicos',
        'Use the international format, e.g. +5491122334455.': 'Use o formato internacional, ex.: +5491122334455.',
        'Use this link': 'Usar este link',
        'Use your handle without the @, e.g. yourname.': 'Use seu usuário sem o @, ex.: yourname.',
        'Used for your avatar ring and highlighted links.': 'Usado no anel do seu avatar e nos links destacados.',
        'Username': 'Nome de usuário',
        'View my page': 'Ver minha página',
        'We are making improvements. We will be back in a few minutes.':
            'Estamos fazendo melhorias. Voltamos em alguns minutos.',
        'We could not find what you were looking for. The link may have changed or the page may no longer exist.':
            'Não encontramos o que você procurava. O link pode ter mudado ou a página pode não existir mais.',
        'You already added this platform.': 'Você já adicionou esta plataforma.',
        'You do not have permission to see this page.': 'Você não tem permissão para ver esta página.',
        'You went a little too fast. Wait a moment and try again.':
            'Você foi um pouco rápido demais. Espere um momento e tente novamente.',
        'Your handle, email or URL': 'Seu usuário, e-mail ou URL',
        'starts in': 'começa em',
        'Language': 'Idioma',
        'Help': 'Ajuda',
        'Help topics': 'Tópicos de ajuda',
        'What can I do in :app?': 'O que posso fazer no :app?',
        'Create your account': 'Crie sua conta',
        'Click "Create your page" and choose a username — it becomes your public URL.':
            'Clique em "Crie sua página" e escolha um nome de usuário — ele vira a sua URL pública.',
        'Verify your email address with the link we send you.':
            'Verifique seu e-mail com o link que enviamos.',
        'Your page is immediately live at /your-username.':
            'Sua página fica no ar na hora em /seu-usuario.',
        'Add and organize your links': 'Adicione e organize seus links',
        'In the dashboard, press "+ Add link" and give it a title and a URL.':
            'No painel, clique em "+ Adicionar link" e dê um título e uma URL.',
        'Drag the handle on the left of each card to reorder.':
            'Arraste a alça à esquerda de cada cartão para reordenar.',
        'Use Hide to keep a link without showing it, and Edit to change it anytime.':
            'Use Ocultar para manter um link sem exibi-lo, e Editar para alterá-lo quando quiser.',
        'Schedule, highlight and countdowns': 'Agendamento, destaques e contagens regressivas',
        'When creating or editing a link, set optional start and end dates — it publishes and unpublishes itself.':
            'Ao criar ou editar um link, defina datas de início e fim opcionais — ele se publica e despublica sozinho.',
        'Mark "Highlight this link" to give it the accent color treatment.':
            'Marque "Destacar este link" para dar a ele a cor de destaque.',
        'Enable the countdown to tease a launch: visitors see a live timer until it starts.':
            'Ative a contagem regressiva para antecipar um lançamento: os visitantes veem um cronômetro ao vivo até começar.',
        'Contact buttons and WhatsApp': 'Botões de contato e WhatsApp',
        'Links accept https://, mailto: and tel: — so a button can send an email or call you.':
            'Os links aceitam https://, mailto: e tel: — assim um botão pode enviar um e-mail ou ligar para você.',
        'Use "Build a WhatsApp link" to generate a wa.me link with a prefilled message.':
            'Use "Criar um link de WhatsApp" para gerar um link wa.me com mensagem pré-preenchida.',
        'In "Social icons", pick a platform and enter your handle, email or phone.':
            'Em "Ícones sociais", escolha uma plataforma e informe seu usuário, e-mail ou telefone.',
        'Make it yours': 'Deixe com a sua cara',
        'In Design, upload an avatar and a banner, and write your bio.':
            'Em Design, envie um avatar e um banner, e escreva sua bio.',
        'Pick an accent palette and a background: default, solid color or gradient.':
            'Escolha uma paleta de destaque e um fundo: padrão, cor sólida ou degradê.',
        'Text color adapts automatically so your page stays readable.':
            'A cor do texto se adapta automaticamente para sua página continuar legível.',
        'Understand your analytics': 'Entenda suas estatísticas',
        'Analytics shows total clicks, unique visitors, clicks per day and your top referrers.':
            'Estatísticas mostra o total de cliques, visitantes únicos, cliques por dia e suas principais referências.',
        'Numbers are collected without cookies and without storing personal data — visitors are never tracked across days.':
            'Os números são coletados sem cookies e sem armazenar dados pessoais — nenhum visitante é rastreado entre dias.',
        'Copy your URL from "Share your page" in the dashboard.':
            'Copie sua URL em "Compartilhe sua página" no painel.',
        'Download your QR code as SVG — print it anywhere, it always points to your page.':
            'Baixe seu código QR em SVG — imprima onde quiser, ele sempre aponta para a sua página.',
        'Report': 'Denunciar',
        'Report this page': 'Denunciar esta página',
        'Something broken, misleading or abusive? Let the page owner know. Reports are anonymous.':
            'Algo quebrado, enganoso ou abusivo? Avise o dono da página. As denúncias são anônimas.',
        "What's wrong?": 'O que está errado?',
        'Broken link': 'Link quebrado',
        'Malicious or scam': 'Malicioso ou golpe',
        'Abusive content': 'Conteúdo abusivo',
        'Spam': 'Spam',
        'Other': 'Outro',
        'Which link? (optional)': 'Qual link? (opcional)',
        'The whole page': 'A página inteira',
        'Details (optional)': 'Detalhes (opcional)',
        'Send report': 'Enviar denúncia',
        'Thanks — your report was sent.': 'Obrigado — sua denúncia foi enviada.',
        'You already reported this page today.': 'Você já denunciou esta página hoje.',
        'Reports': 'Denúncias',
        'Report marked as resolved.': 'Denúncia marcada como resolvida.',
        'No reports. All good!': 'Nenhuma denúncia. Tudo certo!',
        'Resolved': 'Resolvida',
        'Open': 'Aberta',
        'Mark as resolved': 'Marcar como resolvida',
        'You have :count open report.|You have :count open reports.':
            'Você tem :count denúncia aberta.|Você tem :count denúncias abertas.',
        'Review reports': 'Ver denúncias',
        'Skip to content': 'Pular para o conteúdo',
        'Platform': 'Plataforma',
        'Country code': 'Código do país',
        'Phone number': 'Número de telefone',

        // Landing (design.md skeleton) — see the es block above.
        'Share all your links in one place.': 'Compartilhe todos os seus links em um só lugar.',
        '1 — Add your links': '1 — Adicione seus links',
        '2 — Share your page': '2 — Compartilhe sua página',
        '3 — Read your numbers, cookie-free': '3 — Veja seus números, sem cookies',
        'How it works': 'Como funciona',
        'The numbers': 'Os dados',
        'Frequent questions': 'Perguntas frequentes',
        'All questions': 'Todas as perguntas',
        'Public username': 'Usuário público',
        '3–30 characters; lowercase, digits, - and _; :count reserved':
            '3–30 caracteres; minúsculas, dígitos, - e _; :count reservados',
        'Link title and URL': 'Título e URL do link',
        'Title up to 120 · URL up to 2048, http/https/mailto/tel':
            'Título até 120 · URL até 2048, http/https/mailto/tel',
        'Visitor metric': 'Métrica de visitas',
        'Daily-rotating SHA-256 hash — no IP or cookie stored':
            'Hash SHA-256 rotacionado diariamente — nem IP nem cookies armazenados',
        'Analytics ranges': 'Períodos das estatísticas',
        '7 · 30 · 90 days': '7 · 30 · 90 dias',
        'Link scheduling': 'Agendamento de links',
        'Optional start and end, countdown computed on the fly':
            'Início e fim opcionais, contagem regressiva calculada na hora',
        'Languages and themes': 'Idiomas e temas',
        'es · en · pt — light and dark': 'es · en · pt — claro e escuro',

        // Your page: published or not, and its address (H-nexolinks-03, 2026-11-26).
        '3 to 30 characters: lowercase letters, numbers, hyphens and underscores.':
            'De 3 a 30 caracteres: letras minúsculas, números, hífens e sublinhados.',
        'Change address':
            'Alterar endereço',
        'Change the address of your page? The current one only keeps redirecting for :days days.':
            'Alterar o endereço da sua página? O atual só continuará redirecionando por :days dias.',
        'Hide my page':
            'Ocultar minha página',
        'Hide your page? Visitors will get "Page not found" until you publish it again. Your links and numbers stay as they are.':
            'Ocultar sua página? Os visitantes verão "Página não encontrada" até você publicá-la de novo. Seus links e seus números ficam como estão.',
        'It is online at this address: anyone with the link can see it.':
            'Está no ar neste endereço: qualquer pessoa com o link pode vê-la.',
        'New address':
            'Novo endereço',
        'Not published':
            'Não publicada',
        'Only you can see it for now: visitors get "Page not found" until you publish it.':
            'Por enquanto só você a vê: os visitantes veem "Página não encontrada" até você publicá-la.',
        'Preview my page':
            'Pré-visualizar minha página',
        'Preview: your page is not published, only you can see it.':
            'Pré-visualização: sua página não está publicada e só você a vê.',
        'Publish it from your dashboard':
            'Publique-a pelo seu painel',
        'Publish my page':
            'Publicar minha página',
        'Publish your page first: until then, this address and the QR code lead to "Page not found".':
            'Publique sua página primeiro: até lá, este endereço e o código QR levam a "Página não encontrada".',
        'Published':
            'Publicada',
        'The :attribute has already been taken.':
            'O :attribute já está em uso.',
        'The address of your page changed.':
            'O endereço da sua página mudou.',
        'The address of your page changed. The previous one redirects here for :days days.':
            'O endereço da sua página mudou. O anterior redireciona para o novo por :days dias.',
        'The current address stops working: for :days days it redirects to the new one, and after that it is gone. Update the links and QR codes you already shared.':
            'O endereço atual deixa de funcionar: por :days dias ele redireciona para o novo e depois deixa de existir. Atualize os links e os códigos QR que você já compartilhou.',
        'Your page':
            'Sua página',
        'Your page is hidden. Visitors get "Page not found" until you publish it again.':
            'Sua página está oculta. Os visitantes veem "Página não encontrada" até você publicá-la de novo.',
        'Your page is not published yet, so nobody has this address: you can change it freely.':
            'Sua página ainda não está publicada, então ninguém tem este endereço: você pode alterá-lo à vontade.',
        'Your page is published.':
            'Sua página está publicada.',
        'public username':
            'nome de usuário',

        // Profile of a Nexo ID account (H-nexolinks-04) and the profile copy pinned in tuteo: laravel-lang ships it in usted (H-nexolinks-14).
        'Your account':
            'Sua conta',
        'You sign in with Nexo ID. Your name, your email and your password are managed there, and :app uses the same ones.':
            'Você entra com o Nexo ID. Seu nome, seu e-mail e sua senha são gerenciados lá, e o :app usa os mesmos.',
        'Your Nexo ID account':
            'Sua conta Nexo ID',
        'What you change there shows up here the next time you sign in.':
            'O que você mudar lá aparece aqui na próxima vez que entrar.',
        'This deletes your page, your links and your numbers in :app, for good. Your Nexo ID account stays as it is.':
            'Isso apaga para sempre sua página, seus links e seus números no :app. Sua conta Nexo ID continua igual.',
        'Type :phrase to confirm.':
            'Digite :phrase para confirmar.',
        'Profile Information':
            'Informações do perfil',
        "Update your account's profile information and email address.":
            'Atualize o nome e o e-mail da sua conta.',
        'Ensure your account is using a long, random password to stay secure.':
            'Use uma senha longa e aleatória para manter sua conta segura.',
        'Current Password':
            'Senha atual',
        'New Password':
            'Nova senha',
        'Delete Account':
            'Excluir conta',
        'Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.':
            'Quando você excluir sua conta, todos os seus recursos e dados serão apagados para sempre. Antes de excluí-la, baixe os dados ou as informações que quiser manter.',
        'Your email address is unverified.':
            'Seu e-mail ainda não foi verificado.',
        'Click here to re-send the verification email.':
            'Clique aqui para reenviar o e-mail de verificação.',
        'A new verification link has been sent to your email address.':
            'Enviamos um novo link de verificação para o seu e-mail.',

        // Design: live preview and the unsaved-changes guard (H-nexolinks-10).
        'Preview':
            'Pré-visualização',
        'Show preview':
            'Ver pré-visualização',
        'Hide preview':
            'Ocultar pré-visualização',
        'A sketch of your page with the changes you have not saved yet.':
            'Um esboço da sua página com as mudanças que você ainda não salvou.',
        'Page header':
            'Cabeçalho da página',
        'You have unsaved changes.':
            'Você tem alterações não salvas.',
        'Discard changes':
            'Descartar alterações',

        // Reports reachable from the analytics page (H-nexolinks-13).
        'No open reports. The resolved ones stay on the list.':
            'Não há denúncias abertas. As resolvidas continuam na lista.',
        'Nobody has reported your page. If somebody does, we email you and it shows up here.':
            'Ninguém denunciou sua página. Se alguém fizer isso, avisamos por e-mail e ela aparece aqui.',

        // Generic social platforms are words, not brands (H-nexolinks-14).
        'Phone':
            'Telefone',
        'Website':
            'Site',
    },
};

// Every literal string the app hands to Laravel for translation. English is the
// source locale here (lang/es.json and lang/pt.json are keyed by the English
// text), so a key absent from BOTH laravel-lang and the `nexo` map above renders
// in English to Spanish and Portuguese visitors — silently, which is why this is
// checked rather than trusted.
const sourceStrings = () => {
    const phpFiles = (dir) =>
        readdirSync(dir).flatMap((entry) => {
            const full = join(dir, entry);
            return statSync(full).isDirectory() ? phpFiles(full) : full.endsWith('.php') ? [full] : [];
        });

    // __() and trans_choice(), plus the $fail() messages of custom rules (they
    // are translated through ->translate()). Both quote styles.
    const pattern = /(?:__|trans_choice|\$fail)\(\s*(?:'((?:[^'\\]|\\.)*)'|"((?:[^"\\]|\\.)*)")/g;
    const keys = new Set();

    for (const root of SOURCE_ROOTS) {
        for (const file of phpFiles(root)) {
            for (const match of readFileSync(file, 'utf8').matchAll(pattern)) {
                const key = match[1] !== undefined
                    ? match[1].replace(/\\'/g, "'")
                    : match[2].replace(/\\"/g, '"');

                // Not literal UI text: lang-file lookups ("nexo.help.title") and
                // interpolated keys ("legal.{$page}", resolved at runtime).
                if (/^[a-z0-9_.-]+$/.test(key) || /\{\$|\$\{/.test(key)) {
                    continue;
                }

                keys.add(key);
            }
        }
    }

    return [...keys].sort();
};

const phpExport = (value, indent = 1) => {
    const pad = '    '.repeat(indent);
    if (typeof value !== 'object' || value === null) {
        return `'${String(value).replace(/\\/g, '\\\\').replace(/'/g, "\\'")}'`;
    }
    const rows = Object.entries(value)
        .map(([k, v]) => `${pad}'${k.replace(/'/g, "\\'")}' => ${phpExport(v, indent + 1)},`)
        .join('\n');
    return `[\n${rows}\n${'    '.repeat(indent - 1)}]`;
};

// Expand dot-keys ("between.numeric") into nested objects.
const nest = (flat) => {
    const out = {};
    for (const [key, value] of Object.entries(flat)) {
        const parts = key.split('.');
        let node = out;
        while (parts.length > 1) node = node[parts.shift()] ??= {};
        node[parts[0]] = value;
    }
    return out;
};

// Output locale -> laravel-lang source locale. `pt` (canonical ecosystem code)
// carries Brazilian Portuguese content sourced from laravel-lang's `pt_BR`.
const locales = [
    { code: 'es', source: 'es' },
    { code: 'pt', source: 'pt_BR' },
];

const sourced = sourceStrings();
let failed = false;

for (const { code, source } of locales) {
    const base = `vendor/laravel-lang/lang/locales/${source}`;
    const php = JSON.parse(readFileSync(`${base}/php.json`, 'utf8'));
    const json = JSON.parse(readFileSync(`${base}/json.json`, 'utf8'));

    const groups = { auth: {}, passwords: {}, pagination: {}, validation: {} };
    for (const [key, value] of Object.entries(php)) {
        if (AUTH_KEYS.includes(key)) groups.auth[key] = value;
        else if (PASSWORD_KEYS.includes(key)) groups.passwords[key] = value;
        else if (PAGINATION_KEYS.includes(key)) groups.pagination[key] = value;
        else groups.validation[key] = value;
    }

    const merged = { ...json, ...nexo[code] };

    const missing = sourced.filter((key) => !(key in merged));
    if (missing.length > 0) {
        failed = true;
        console.error(`\n[${code}] ${missing.length} source strings have no translation (add them to the \`nexo\` map in this file):`);
        missing.forEach((key) => console.error(`  - ${key}`));
    }

    const files = { [`lang/${code}.json`]: JSON.stringify(merged, null, 4) + '\n' };
    for (const [group, entries] of Object.entries(groups)) {
        files[`lang/${code}/${group}.php`] = `<?php\n\nreturn ${phpExport(nest(entries))};\n`;
    }

    if (CHECK) {
        const stale = Object.keys(files).filter(
            (path) => !existsSync(path) || readFileSync(path, 'utf8') !== files[path],
        );

        if (stale.length > 0) {
            failed = true;
            console.error(`\n[${code}] out of date, re-run the generator without --check: ${stale.join(', ')}`);
        }

        continue;
    }

    mkdirSync(`lang/${code}`, { recursive: true });
    for (const [path, contents] of Object.entries(files)) {
        writeFileSync(path, contents);
    }

    console.log(`✓ ${code}: ${Object.keys(merged).length} JSON strings, validation/auth/passwords/pagination PHP files`);
}

if (CHECK && !failed) {
    console.log(`✓ ${sourced.length} source strings translated in es/pt, and the lang files match the generator.`);
}

process.exit(failed ? 1 : 0);
