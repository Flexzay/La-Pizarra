# Publicar La Pizarra gratis (Vercel + Aiven)

- **Vercel** aloja la web usando Docker (la imagen está en `Dockerfile`, con FrankenPHP). Se publica sola con cada `git push`.
- **Aiven** guarda la base de datos MySQL en internet (plan gratis).

> Los planes gratis y sus límites cambian: revisa las condiciones de cada servicio al crear la cuenta.
> En Vercel, publicar con Docker ("Container Runtime") está en **beta**.

---

## 1. Crear la base de datos en Aiven

1. Entra a **aiven.io** y crea una cuenta.
2. **Create service → MySQL → plan Free**. Elige la región más cercana y espera a que diga *Running*.
3. En **Overview → Connection information** anota: **Host**, **Port**, **User** (`avnadmin`), **Password** y **Database name** (`defaultdb`).
4. En esa misma página descarga el **CA certificate** y guárdalo en el proyecto como:

   ```
   database/certs/aiven-ca.pem
   ```

   Es un certificado público (no es una clave secreta): sí se sube a GitHub, porque la web lo necesita para conectarse de forma segura.

## 2. Copiar tus datos a Aiven

Con Laragon encendido, desde la carpeta del proyecto en PowerShell (cambia el servidor y el puerto por los tuyos):

```powershell
.\scripts\subir-base-de-datos.ps1 -Servidor "mysql-xxxx.aivencloud.com" -Puerto 12345
```

Te pedirá la contraseña de Aiven (no se ve al escribirla y no se guarda). Al final dice cuántos partidos quedaron en Aiven.

> Si PowerShell no deja ejecutar scripts, corre antes: `Set-ExecutionPolicy -Scope Process Bypass`

## 3. Generar la clave de la app

```powershell
php artisan key:generate --show
```

Copia el resultado (empieza con `base64:`). Es secreta: solo va en Vercel.

## 4. Crear el proyecto en Vercel

1. Sube el certificado a GitHub:

   ```powershell
   git add database/certs/aiven-ca.pem
   git commit -m "Certificado de Aiven"
   git push
   ```

2. Entra a **vercel.com**, inicia sesión **con GitHub** y elige **Add New → Project → La-Pizarra → Import**.
3. Vercel lee `vercel.json` y detecta el `Dockerfile`. Si te pide un *Framework Preset*, elige **Other**.
4. En **Environment Variables** agrega:

   | Variable | Valor |
   |---|---|
   | `APP_NAME` | `La Pizarra` |
   | `APP_KEY` | la clave del paso 3 |
   | `APP_URL` | la dirección que te dé Vercel, ej. `https://la-pizarra.vercel.app` |
   | `APP_LOCALE` | `es` |
   | `DB_HOST` | Host de Aiven |
   | `DB_PORT` | Port de Aiven |
   | `DB_DATABASE` | `defaultdb` |
   | `DB_USERNAME` | `avnadmin` |
   | `DB_PASSWORD` | Password de Aiven |
   | `MYSQL_ATTR_SSL_CA` | `/app/database/certs/aiven-ca.pem` |
   | `DISPLAY_TIMEZONE` | `America/Bogota` |
   | `API_FOOTBALL_KEY` | tu clave de API-Football (opcional: sin ella la web funciona con los datos ya guardados) |
   | `API_FOOTBALL_LEAGUES` | `39,140,135,78,61,239,2` |

5. **Deploy**. La primera vez tarda unos minutos porque construye la imagen.
6. Si `APP_URL` no coincidía con la dirección final, corrígela en *Settings → Environment Variables* y vuelve a publicar (*Deployments → Redeploy*).

## 5. Después

- Cada `git push` a `main` publica una versión nueva.
- **Tareas automáticas:** la versión publicada no actualiza partidos sola (con el plan gratis de la API solo hay temporadas pasadas). Si quieres actualizar datos, corre los comandos en tu PC apuntando a Aiven, o vuelve a correr el script del paso 2.
- Al abrir un partido o jugador sin detalle, la web lo descarga de la API (si pusiste `API_FOOTBALL_KEY`), igual que en tu PC.

## Probar la imagen en tu PC (opcional)

Con Docker Desktop abierto:

```powershell
docker build -t la-pizarra .
```

```powershell
docker run --rm -p 8080:80 -e APP_KEY=base64:... -e DB_HOST=host.docker.internal -e DB_DATABASE=golstats -e DB_USERNAME=root la-pizarra
```

Y abre http://localhost:8080.
