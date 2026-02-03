# Configuración de Gmail para Envío de Correos

## Pasos para Configurar la Contraseña de Aplicación

Para que el sistema pueda enviar correos usando la cuenta `sistema@casadeadoracion.cl`, necesitas generar una **Contraseña de Aplicación** de Google.

⚠️ **IMPORTANTE**: No uses tu contraseña normal de Gmail. Debes usar una **Contraseña de Aplicación** de 16 caracteres generada específicamente para esta aplicación.

### 1. Habilitar la Verificación en Dos Pasos

1. Ve a tu cuenta de Google: https://myaccount.google.com/
2. Navega a **Seguridad**
3. Si la **Verificación en dos pasos** no está activada, actívala

### 2. Generar Contraseña de Aplicación

1. En la misma página de **Seguridad**, busca **Contraseñas de aplicaciones**
2. O ve directamente a: https://myaccount.google.com/apppasswords
3. Selecciona:
   - **Aplicación**: "Correo"
   - **Dispositivo**: "Otro (nombre personalizado)" y escribe "SISCDA"
4. Haz clic en **Generar**
5. **Copia la contraseña de 16 caracteres** que se genera (sin espacios)

### 3. Configurar en el Sistema

1. Abre el archivo `/var/www/html/siscda/config.php`
2. Busca la línea:
   ```php
   define('SMTP_PASS', ''); // Se debe configurar con la contraseña de aplicación de Gmail
   ```
3. Pega la contraseña de 16 caracteres entre las comillas:
   ```php
   define('SMTP_PASS', 'abcd efgh ijkl mnop'); // Sin espacios, todo junto
   ```
   O si tiene espacios, quítalos:
   ```php
   define('SMTP_PASS', 'abcdefghijklmnop');
   ```

### 4. Verificar la Configuración

La configuración en `config.php` debe verse así:

```php
// Configuración de correo electrónico (Gmail SMTP)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'sisstema@casadeadoracion.cl');
define('SMTP_PASS', 'tu_contraseña_de_aplicacion_aqui');
define('SMTP_FROM_EMAIL', 'sisstema@casadeadoracion.cl');
define('SMTP_FROM_NAME', 'SISCDA - Sistema de Control de Asistencias');
```

### 5. Probar el Envío

1. Ve al módulo de **Ofrendas**
2. Haz clic en el botón de **correo** (icono de sobre) en cualquier ofrenda
3. Confirma el envío
4. Verifica que los correos lleguen correctamente

## Notas Importantes

- ⚠️ **NO uses tu contraseña normal de Gmail**, solo funciona con Contraseñas de Aplicación
- 🔒 La contraseña de aplicación es específica para esta aplicación
- 📧 Los correos se enviarán desde `sisstema@casadeadoracion.cl`
- ✅ El sistema usará automáticamente PHPMailer con SMTP de Gmail una vez configurado

## Solución de Problemas

### Error: "SMTP Error: Could not authenticate"

Este es el error más común y generalmente se debe a:

1. **Estás usando tu contraseña normal en lugar de una Contraseña de Aplicación**
   - ❌ NO uses: `scda2021` o cualquier contraseña que uses para iniciar sesión
   - ✅ DEBES usar: Una contraseña de aplicación de 16 caracteres generada desde Google

2. **Pasos para solucionarlo:**
   - Ve a: https://myaccount.google.com/apppasswords
   - Si no ves la opción, primero activa la **Verificación en dos pasos**
   - Genera una nueva contraseña de aplicación
   - Copia los 16 caracteres (sin espacios)
   - Pégala en `config.php` en `SMTP_PASS`

3. **Para cuentas de Google Workspace (casadeadoracion.cl):**
   - El administrador de Google Workspace puede necesitar habilitar "Acceso de aplicaciones menos seguras" (aunque está deprecado)
   - O mejor: Usar OAuth2 (requiere configuración adicional)
   - O usar una contraseña de aplicación específica para la cuenta

### Error: "SMTP connect() failed"
- Verifica que la contraseña de aplicación sea correcta
- Asegúrate de que la Verificación en dos pasos esté activada
- Verifica que no haya espacios en la contraseña
- Prueba cambiar el puerto a 465 con SSL en lugar de 587 con STARTTLS

### Error: "Authentication failed"
- **Asegúrate de estar usando una Contraseña de Aplicación, NO tu contraseña normal**
- Genera una nueva contraseña de aplicación
- Verifica que el usuario SMTP_USER sea correcto (debe ser el email completo)
- Para Google Workspace, verifica con el administrador que la cuenta tenga permisos para enviar correos

### Los correos no se envían
- Revisa los logs del servidor: `/var/log/apache2/error.log` o `/var/log/php_errors.log`
- Verifica que PHPMailer esté instalado: `composer show phpmailer/phpmailer`
- Habilita la depuración SMTP temporalmente descomentando `$mail->SMTPDebug = 2;` en el código

## Verificación Rápida

1. ✅ ¿La contraseña tiene exactamente 16 caracteres? (sin espacios)
2. ✅ ¿Generaste la contraseña desde https://myaccount.google.com/apppasswords?
3. ✅ ¿Tienes la Verificación en dos pasos activada?
4. ✅ ¿El email en SMTP_USER es correcto? (debe ser el email completo)

