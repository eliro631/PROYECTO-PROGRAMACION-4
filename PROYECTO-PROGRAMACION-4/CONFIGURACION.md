# Configuración local de CinePleX

## Base de datos

Importa `database.sql` en MySQL/MariaDB desde HeidiSQL o la herramienta de Laragon. El script crea las tablas de cartelera, películas, funciones, snacks, pedidos, detalles separados de películas y caramelería, boletos, movimientos, recuperación y solicitudes de reembolso; también inserta datos iniciales.

Para una base de datos que ya tenga la tabla anterior `pedido_items`, ejecuta una sola vez `php migrations/split_pedido_items.php` desde la raíz del proyecto. No la ejecutes sobre una instalación nueva creada con el esquema actualizado.

Para una instalación existente, ejecuta también `php migrations/add_refunds_and_admin_role.php` desde la raíz. Agrega el rol a usuarios y crea las tablas de solicitudes y categorías de estado sin eliminar datos.

Para habilitar el panel administrativo completo en una base existente, ejecuta `php migrations/functional_admin_panel.php` desde la raíz. La migración es idempotente, crea salas y mapas de asientos para las funciones existentes y agrega auditoría, promociones, ajustes, verificaciones de edad y almacenamiento de conversaciones. Haz un respaldo de la base antes de ejecutarla.

La conexión conserva `127.0.0.1`, `cineplex_app`, puerto `3306` y base `cineplex` como valores predeterminados. Si tu instalación usa otros datos, configura estas variables de entorno para el proceso de Apache:

- `CINEPLEX_DB_HOST`
- `CINEPLEX_DB_USER`
- `CINEPLEX_DB_PASSWORD`
- `CINEPLEX_DB_NAME`
- `CINEPLEX_DB_PORT`

Después de cambiar variables de entorno, reinicia Laragon/Apache.

El buscador de la barra superior consulta `views/catalogo.php` y muestra únicamente películas activas devueltas por la base de datos.

## Códigos de recuperación por Gmail

1. Activa la verificación en dos pasos en la cuenta de Gmail que enviará los mensajes.
2. Crea una contraseña de aplicación de Google. No uses la contraseña normal de Gmail.
3. Edita `config/api.local.php` y completa `gmail.user` y `gmail.app_password`. No compartas estas credenciales.
4. Reinicia Apache y prueba «¿Olvidaste tu contraseña?».

La recuperación envía un código de seis dígitos que vence en un minuto; después se puede solicitar otro. También se aceptan `CINEPLEX_GMAIL_USER`, `CINEPLEX_GMAIL_APP_PASSWORD` y, opcionalmente, `CINEPLEX_MAIL_FROM_NAME`.

El registro verifica el correo antes de crear la cuenta. El cambio de correo solo se completa después de validar el código enviado a la nueva dirección.

## Acceso con Google

1. En Google Cloud Console, crea un cliente OAuth de tipo «Aplicación web» y configura la pantalla de consentimiento.
2. Registra como URI de redirección autorizada `http://localhost/cineplex/views/google_callback.php` para Laragon. En producción, registra la URL HTTPS exacta de `google_callback.php`.
3. Agrega `google_oauth.client_id`, `google_oauth.client_secret` y `google_oauth.redirect_uri` a `config/api.local.php`. No compartas estos valores.

El acceso usa OAuth con `state`, PKCE y el correo verificado por Google. Las variables de entorno equivalentes son `CINEPLEX_GOOGLE_OAUTH_CLIENT_ID`, `CINEPLEX_GOOGLE_OAUTH_CLIENT_SECRET` y `CINEPLEX_GOOGLE_OAUTH_REDIRECT_URI`.

## Pagos con PayPal

1. Crea una aplicación REST en el [Panel de desarrolladores de PayPal](https://developer.paypal.com/dashboard/applications) y copia las credenciales de **Sandbox**.
2. Agrega una sección `paypal` a `config/api.local.php` con `client_id`, `client_secret` y `mode` igual a `sandbox`, usando tus credenciales de Sandbox. Nunca publiques ni compartas el Secret.
3. Comprueba que PHP tenga habilitada cURL y que Laragon pueda acceder a `api-m.sandbox.paypal.com`.
4. Inicia sesión en CinePleX y prueba el botón PayPal con una cuenta compradora de Sandbox.

El servidor crea y captura la orden, comprueba el importe y solo entonces registra el pedido como pagado. Sandbox es el modo predeterminado y no realiza cargos reales. Para producción, configura credenciales Live y cambia explícitamente `paypal.mode` a `live` después de completar las pruebas y habilitar HTTPS. También se aceptan `CINEPLEX_PAYPAL_CLIENT_ID`, `CINEPLEX_PAYPAL_CLIENT_SECRET` y `CINEPLEX_PAYPAL_MODE`.

En `localhost`, una cuenta con sesión iniciada también verá **Completar compra de prueba** debajo del botón de PayPal. Este botón registra el pedido y genera boletos sin contactar ni cobrar a PayPal; solo funciona en conexiones locales y sus pedidos quedan marcados como `prueba_local`.

## Compras y funciones

Los importes se recalculan en el servidor a partir de la base de datos. Las funciones iniciales se generan para el día siguiente a la importación. Para publicar más funciones, agrega registros a `funciones` y asegúrate de que la película esté activa en `peliculas` y `cartelera`. Los precios de entrada están en `peliculas`; los precios e imágenes de caramelería están en `snacks`.

## Solicitudes de reembolso

En “Tu espacio personal”, cada usuario puede seleccionar varios boletos en una sola solicitud. El administrador revisa cada boleto por separado. Solo aparecen boletos pagados, activos y de funciones futuras; no se permite mantener otra solicitud distinta de “Cancelado” para el mismo boleto.

Para dar acceso administrativo, ejecuta la migración anterior y asigna el rol desde MySQL a una cuenta de confianza:

```sql
UPDATE usuarios SET rol = 'admin' WHERE email = 'tu-correo@ejemplo.com';
```

La cuenta debe cerrar e iniciar sesión otra vez. El enlace “Panel de administración” aparecerá en el perfil; la página y sus endpoints comprueban el rol en la base de datos. Los estados son “En espera”, “En revision”, “Cancelado” y “Aceptado”. “Aceptado” registra la aprobación administrativa, pero no transfiere dinero automáticamente; la devolución se gestiona por separado.

El panel en `views/admin.php` administra películas y funciones, salas/asientos, inventario, promociones, cuentas, reembolsos, auditoría, reportes, verificaciones de edad y ajustes. Las cuentas se desactivan en vez de borrarse y conservan el historial. No se puede cambiar la cédula de una cuenta existente. Para liberar un asiento vendido, cancela primero el boleto; cualquier reembolso se tramita aparte. Los mapas nuevos admiten hasta 4 filas y 10 asientos por fila.

En inventario, “En carritos” muestra las unidades de productos agregadas recientemente a carritos de navegador. Esa cifra no descuenta el stock; el stock se actualiza al pagar. La actividad del carrito vence después de 15 minutos sin sincronización.

La compra local de prueba registra el pedido sin cobrar, pero descuenta del inventario los snacks incluidos, igual que una compra aprobada por PayPal. Las compras de prueba se excluyen de los ingresos reales.

El modo de mantenimiento oculta la tienda a los clientes y bloquea el catálogo y el inicio de pagos; se mantienen disponibles el acceso, el perfil, las solicitudes de reembolso y el panel administrativo. Los ingresos del reporte excluyen las compras locales de prueba. La conexión con PayPal se comprueba desde Ajustes y requiere credenciales privadas configuradas como se describe arriba.

El asistente de IA aparece únicamente en el panel administrativo. Para activar respuestas reales, configura en el entorno de Apache un proveedor compatible con la API OpenAI Chat Completions:

- `CINEPLEX_AI_API_URL`: URL HTTPS completa del endpoint, por ejemplo `https://api.example.com/v1/chat/completions`.
- `CINEPLEX_AI_API_KEY`: clave privada del proveedor.
- `CINEPLEX_AI_MODEL`: identificador del modelo.

No guardes la clave en JavaScript, en la base de datos ni en el panel. Reinicia Apache después de agregar las variables. Mientras falte la configuración, el widget del administrador informa que el servicio no está disponible y no inventa respuestas. El endpoint verifica que la sesión pertenezca a una cuenta administradora activa. Las conversaciones se asocian a esa sesión; la tabla de administración solo muestra el número de mensajes, no el texto enviado. El proveedor recibe los mensajes recientes y la cartelera activa para responder sobre funciones y precios.

Las promociones se pueden crear, editar y eliminar desde administración; todavía no aplican descuentos al checkout.
