# ConectaRuta

Proyecto PHP (stack clásico) para gestionar pasajeros y conductores. Permite operar localmente (XAMPP/WAMP) y en Google Cloud Run conectado a Cloud SQL.

## Requisitos
- PHP 8.x con extensiones mysqli y curl.
- Composer.
- MySQL 8 (o la versión de Cloud SQL que uses).
- Google Cloud CLI (`gcloud`) si despliegas a Cloud Run.
- Docker (para construir la imagen).

## Variables de entorno (ejemplo)
Guárdalas en `.env`:
```
APP_ENV=production
APP_URL_PROD=https://conectaruta-1039213994172.us-central1.run.app
CLOUD_SQL_INSTANCE=/cloudsql/conectaruta-478202:us-central1:jeiver12
DB_HOST_PROD=104.154.203.128
DB_PORT_PROD=3306
DB_NAME_PROD=conectaruta
DB_USER_PROD=jeiver12
DB_PASSWORD_PROD=Jeiver123-
GOOGLE_CLIENT_ID=TU_ID
GOOGLE_CLIENT_SECRET=TU_SECRET
GOOGLE_REDIRECT_URI=https://conectaruta-1039213994172.us-central1.run.app/callback-google
```

## Instalación local (XAMPP/WAMP)
1) Clona el repo en `htdocs` (o similar) y crea `.env` con tus datos locales de MySQL.  
2) Instala dependencias PHP:
```bash
composer install
```
3) Crea la base de datos y ejecuta el SQL de esquema que tengas en `/02_basedatos` (importa los `.sql` desde phpMyAdmin o `mysql -u user -p db < archivo.sql`).  
4) Arranca Apache/PHP (XAMPP) o usa:
```bash
php -S localhost:8080
```
5) Abre `http://localhost/conectaruta` (ajusta al directorio que uses).  
6) Revisa permisos de escritura para `/08_publico` si subes archivos/fotos.

## Construir y probar con Docker (local)
```bash
docker build -t conectaruta-app:local .
docker run -p 8080:8080 --env-file .env conectaruta-app:local
```

## Despliegue en Cloud Run (con Cloud SQL)
1) Autentica y selecciona proyecto:
```bash
gcloud auth login
gcloud config set project conectaruta-478202
```
2) Construye y sube imagen a GCR:
```bash
gcloud builds submit --tag gcr.io/conectaruta-478202/conectaruta-app:latest
```
3) Despliega a Cloud Run:
```bash
gcloud run deploy conectaruta \
  --image gcr.io/conectaruta-478202/conectaruta-app:latest \
  --project conectaruta-478202 \
  --region us-central1 \
  --allow-unauthenticated \
  --port 8080 \
  --add-cloudsql-instances conectaruta-478202:us-central1:jeiver12 \
  --set-env-vars APP_ENV=production,APP_URL_PROD=https://conectaruta-1039213994172.us-central1.run.app,CLOUD_SQL_INSTANCE=/cloudsql/conectaruta-478202:us-central1:jeiver12,DB_HOST_PROD=104.154.203.128,DB_PORT_PROD=3306,DB_NAME_PROD=conectaruta,DB_USER_PROD=jeiver12,DB_PASSWORD_PROD=Jeiver123-
```
4) Verifica en Cloud Run > Variables de entorno que estén cargadas las mismas claves del `.env`.

## Flujo en tiempo real (clave para que funcione)
- Conductores: desde su panel, deben pulsar “Estoy disponible” y otorgar permiso de ubicación; el GPS debe quedar activo para enviar lat/long (cada pocos segundos) y aparecer en el mapa del pasajero.
- Pasajeros: en “Buscar viajes en mapa”, la app refresca conductores cada ~3s y, al buscar, insiste hasta 30s antes de declarar que no hay conductores cerca.

## Tips y solución de problemas
- Si no ves conductores: confirma en la tabla `usuarios` que el conductor tiene `latitud`, `longitud`, `en_linea = 1`, y que dio permiso de GPS.
- Errores de conexión DB en Cloud Run: revisa variables de entorno y que la instancia Cloud SQL permita conexión desde el conector (`/cloudsql/...`).
- Si el login de Google falla: verifica `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` y `GOOGLE_REDIRECT_URI` en la consola de Google.

## Comando rápido de redeploy
Si ya tienes imagen subida y solo redeployas:
```bash
gcloud run deploy conectaruta \
  --image gcr.io/conectaruta-478202/conectaruta-app:latest \
  --project conectaruta-478202 \
  --region us-central1 \
  --allow-unauthenticated \
  --port 8080 \
  --add-cloudsql-instances conectaruta-478202:us-central1:jeiver12 \
  --set-env-vars APP_ENV=production,APP_URL_PROD=https://conectaruta-1039213994172.us-central1.run.app,CLOUD_SQL_INSTANCE=/cloudsql/conectaruta-478202:us-central1:jeiver12,DB_HOST_PROD=104.154.203.128,DB_PORT_PROD=3306,DB_NAME_PROD=conectaruta,DB_USER_PROD=jeiver12,DB_PASSWORD_PROD=Jeiver123-
```
