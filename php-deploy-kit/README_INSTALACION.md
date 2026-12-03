# AD Capital — Kit PHP 8.2 / 8.3 Multi-Subdominio

Este paquete único permite desplegar de forma independiente los cuatro sitios corporativos:

- `burgos80.adcapital.cl`
- `centenario.adcapital.cl`
- `elbosque.adcapital.cl`
- `capitales.adcapital.cl`

## Instalación en cada subdominio

1. Suba el contenido completo de `php-deploy-kit/` vía FTPS a la carpeta raíz del subdominio correspondiente (por ejemplo `/public_html/burgos80/`).
2. Asegúrese de que PHP sea **8.2 o 8.3** y que existan permisos de escritura para las carpetas `config/`, `storage/` y `uploads/`.
3. Ingrese desde su navegador a: `https://<subdominio>.adcapital.cl/install.php`.
4. En el autoinstalador:
   - Seleccione el edificio correspondiente (`Burgos 80`, `Torre Centenario`, `Torre El Bosque` o `Edificio de Capitales`).
   - Elija el motor de base de datos (**MySQL / MariaDB** con sus credenciales propias, o **SQLite** local).
   - Cree el usuario administrador y opcionalmente pegue su clave de Google Maps.
5. Al finalizar, el instalador crea las tablas, carga la ficha inicial del inmueble y bloquea `install.php` mediante `config/installed.lock`.
6. Ingrese a `https://<subdominio>.adcapital.cl/admin/` para:
   - Subir desde su computador (arrastrar y soltar) el video de portada definitivo (MP4/WebM), las fotografías de galería, el plano original (PNG/JPG/PDF) y documentos descargables.
   - Reordenar galerías, marcar fotografía principal, activar/desactivar secciones y editar textos o condiciones comerciales.
   - Previsualizar cambios en borrador antes de publicar.
   - Configurar los IDs de GTM, GA4, Google Ads, Meta Pixel, LinkedIn y el endpoint HTTPS del CRM existente.
   - Consultar leads recibidos, estado de envío al CRM y exportar CSV.
