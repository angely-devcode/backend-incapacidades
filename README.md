# Backend - Sistema de Gestión de Incapacidades Médicas

Arquitectura distribuida compuesta por 4 microservicios independientes desarrollados en PHP con **Slim Framework 4** y **Eloquent ORM**, conectados de forma autónoma a sus propias bases de datos en MySQL sin API Gateway ni comunicación directa entre servicios.

## Puertos y Servicios

| Microservicio | Puerto | URL Base | Base de Datos |
| :--- | :---: | :--- | :--- |
| `ms-auth` | `8001` | `http://localhost:8001` | `db_auth` |
| `ms-empleados` | `8002` | `http://localhost:8002` | `db_empleados` |
| `ms-incapacidades` | `8003` | `http://localhost:8003` | `db_incapacidades` |
| `ms-seguimiento` | `8004` | `http://localhost:8004` | `db_seguimiento` |

## Instalación y Ejecución Local

1. **Base de datos:** Importar el archivo `database/setup_databases.sql` en MySQL (phpMyAdmin o consola) para crear las 4 bases de datos y sus registros iniciales.
2. **Dependencias:** Ejecutar `composer install` dentro de cada carpeta (`ms-auth`, `ms-empleados`, `ms-incapacidades`, `ms-seguimiento`).
3. **Variables de entorno:** Crear un archivo `.env` en la raíz de cada microservicio con las credenciales de MySQL (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).

4. **Encender servidores:** Ejecutar en terminales independientes dentro de cada carpeta:
   ```bash
   php -S localhost:8001 -t public   # en ms-auth
   php -S localhost:8002 -t public   # en ms-empleados
   php -S localhost:8003 -t public   # en ms-incapacidades
   php -S localhost:8004 -t public   # en ms-seguimiento
   ```

### Plantilla de archivo `.env`

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_name
DB_USERNAME=root
DB_PASSWORD=


## Usuarios de Prueba (`db_auth`)

| Usuario | Correo | Contraseña | Rol |
| :--- | :--- | :--- | :--- |
| `admin` | `admin@empresa.com` | `admin123` | `administrador` |
| `gestionhumana` | `gh@empresa.com` | `gh123` | `talento_humano` |

---

## Documentación de Endpoints

### 1. Microservicio de Autenticación (`ms-auth` — Puerto 8001)

#### 1.1 Verificar estado del servicio
* **Método:** `GET`
* **Endpoint:** `/ping`
* **Headers:** Ninguno
* **Respuesta Exitosa (`200 OK`):**
```json
{
  "status": "ok",
  "mensaje": "ms-auth activo en puerto 8001"
}
```

#### 1.2 Iniciar sesión
Valida credenciales mediante usuario o correo electrónico, genera un token de sesión y activa el estado en base de datos.
* **Método:** `POST`
* **Endpoint:** `/login`
* **Headers:**
  * `Content-Type: application/json`
* **Cuerpo de la petición (`Body`):**
```json
{
  "identificador": "admin",
  "contrasena": "admin123"
}
```
* **Respuesta Exitosa (`200 OK`):**
```json
{
  "mensaje": "Inicio de sesión exitoso.",
  "token": "a1b2c3d4e5f6...",
  "usuario": {
    "id": 1,
    "nombre": "Administrador General",
    "correo": "admin@empresa.com",
    "usuario": "admin",
    "rol": "administrador"
  }
}
```
* **Posibles Errores:**
  * `400 Bad Request`: Campos `identificador` o `contrasena` vacíos.
  * `401 Unauthorized`: Usuario, correo o contraseña incorrectos.
  * `403 Forbidden`: El usuario se encuentra en estado `inactivo`.

#### 1.3 Validar sesión activa
Verifica si el token enviado corresponde a un usuario activo con sesión abierta.
* **Método:** `GET`
* **Endpoint:** `/validar-sesion`
* **Headers:**
  * `Authorization: Bearer <token>`
* **Respuesta Exitosa (`200 OK`):**
```json
{
  "valida": true,
  "usuario": {
    "id": 1,
    "nombre": "Administrador General",
    "correo": "admin@empresa.com",
    "usuario": "admin",
    "rol": "administrador"
  }
}
```
* **Posibles Errores:**
  * `401 Unauthorized`: Token no proporcionado, inválido o sesión expirada (`{"valida": false, "mensaje": "Sesión inválida o expirada."}`).

#### 1.4 Cerrar sesión
Invalida el token actual y marca `sesion_activa` como `false` en la base de datos.
* **Método:** `POST`
* **Endpoint:** `/logout`
* **Headers:**
  * `Authorization: Bearer <token>`
* **Respuesta Exitosa (`200 OK`):**
```json
{
  "mensaje": "Sesión cerrada correctamente."
}
```
* **Posibles Errores:**
  * `400 Bad Request`: No se envió el token en la cabecera `Authorization`.

---------------

### 2. Microservicio de Empleados (`ms-empleados` — Puerto 8002)

*Nota: Todos los endpoints de `/empleados` requieren la cabecera `Authorization: Bearer <token>`.*

#### 2.1 Verificar estado del servicio
* **Método:** `GET`
* **Endpoint:** `/ping`
* **Headers:** Ninguno
* **Respuesta Exitosa (`200 OK`):**
```json
{
  "status": "ok",
  "mensaje": "ms-empleados activo en puerto 8002"
}
```

#### 2.2 Listar empleados (con filtros opcionales)
Obtiene el listado de colaboradores registrados, permitiendo filtrar por búsqueda general o estado.
* **Método:** `GET`
* **Endpoint:** `/empleados` (Parámetros opcionales: `?buscar=texto&estado=activo|inactivo`)
* **Headers:**
  * `Authorization: Bearer <token>`
* **Respuesta Exitosa (`200 OK`):**
```json
{
  "total": 2,
  "empleados": [
    {
      "id": 1,
      "nombres": "Carlos",
      "apellidos": "Ramirez",
      "documento": "1000123456",
      "correo": "carlos@empresa.com",
      "telefono": "3001234567",
      "cargo": "Analista",
      "area": "Tecnologia",
      "fecha_ingreso": "2024-01-15",
      "estado": "activo"
    }
  ]
}
```

#### 2.3 Consultar empleado por ID
* **Método:** `GET`
* **Endpoint:** `/empleados/{id}`
* **Headers:**
  * `Authorization: Bearer <token>`
* **Respuesta Exitosa (`200 OK`):** Devuelve el objeto `empleado` correspondiente al ID.
* **Posibles Errores:**
  * `404 Not Found`: Empleado no encontrado.

#### 2.4 Crear empleado
Registra un nuevo empleado en `db_empleados` con estado inicial `activo`.
* **Método:** `POST`
* **Endpoint:** `/empleados`
* **Headers:**
  * `Authorization: Bearer <token>`
  * `Content-Type: application/json`
* **Cuerpo de la petición (`Body`):**
```json
{
  "nombres": "Laura Camila",
  "apellidos": "Mendez Rojas",
  "documento": "1049650111",
  "correo": "laura.mendez@empresa.com",
  "telefono": "3104567890",
  "cargo": "Analista Contable",
  "area": "Finanzas",
  "fecha_ingreso": "2026-01-15"
}
```
* **Respuesta Exitosa (`201 Created`):**
```json
{
  "mensaje": "Empleado registrado exitosamente.",
  "empleado": {
    "id": 3,
    "nombres": "Laura Camila",
    "apellidos": "Mendez Rojas",
    "documento": "1049650111",
    "correo": "laura.mendez@empresa.com",
    "telefono": "3104567890",
    "cargo": "Analista Contable",
    "area": "Finanzas",
    "fecha_ingreso": "2026-01-15",
    "estado": "activo"
  }
}
```
* **Posibles Errores:**
  * `400 Bad Request`: Campos obligatorios faltantes o formato de correo inválido.
  * `401 Unauthorized`: Token ausente o inválido.
  * `409 Conflict`: Ya existe un empleado con el mismo `documento` o `correo`.

#### 2.5 Actualizar datos de un empleado
* **Método:** `PUT`
* **Endpoint:** `/empleados/{id}`
* **Headers:**
  * `Authorization: Bearer <token>`
  * `Content-Type: application/json`
* **Cuerpo de la petición (`Body`):** Misma estructura JSON que `POST /empleados`.
* **Respuesta Exitosa (`200 OK`):** Devuelve el mensaje de confirmación y el objeto `empleado` actualizado.
* **Posibles Errores:**
  * `400 Bad Request`: Campos vacíos o correo inválido.
  * `404 Not Found`: Empleado no encontrado.
  * `409 Conflict`: El documento o correo ya pertenece a otro empleado.

#### 2.6 Cambiar estado del empleado (Activar / Inactivar)
* **Método:** `PATCH`
* **Endpoint:** `/empleados/{id}/estado`
* **Headers:**
  * `Authorization: Bearer <token>`
  * `Content-Type: application/json`
* **Cuerpo de la petición (`Body`):**
```json
{
  "estado": "inactivo"
}
```
* **Respuesta Exitosa (`200 OK`):**
```json
{
  "mensaje": "Estado del empleado actualizado a 'inactivo'.",
  "empleado": {
    "id": 1,
    "estado": "inactivo"
  }
}
```
* **Posibles Errores:**
  * `404 Not Found`: Empleado no encontrado.


---------------

### 3. Microservicio de Incapacidades Médicas (`ms-incapacidades` — Puerto 8003)

*Nota: Todos los endpoints de `/incapacidades` requieren la cabecera `Authorization: Bearer <token>`.*

#### 3.1 Verificar estado del servicio
* **Método:** `GET`
* **Endpoint:** `/ping`
* **Headers:** Ninguno
* **Respuesta Exitosa (`200 OK`):**
```json
{
  "status": "ok",
  "mensaje": "ms-incapacidades activo en puerto 8003"
}
```

#### 3.2 Listar incapacidades (con filtros opcionales)
* **Método:** `GET`
* **Endpoint:** `/incapacidades` (Parámetros opcionales: `?empleado_id=1&tipo=enfermedad_general&estado=aprobada&buscar=texto`)
* **Headers:**
  * `Authorization: Bearer <token>`
* **Respuesta Exitosa (`200 OK`):** Devuelve `total` y el arreglo `incapacidades`.

#### 3.3 Consultar incapacidad por ID
* **Método:** `GET`
* **Endpoint:** `/incapacidades/{id}`
* **Headers:**
  * `Authorization: Bearer <token>`
* **Respuesta Exitosa (`200 OK`):** Devuelve el objeto `incapacidad`.
* **Posibles Errores:**
  * `404 Not Found`: Incapacidad médica no encontrada.

#### 3.4 Registrar incapacidad médica
Calcula automáticamente `dias_incapacidad` de forma inclusiva y verifica que no existan incapacidades vigentes cruzadas para el mismo empleado.
* **Método:** `POST`
* **Endpoint:** `/incapacidades`
* **Headers:**
  * `Authorization: Bearer <token>`
  * `Content-Type: application/json`
* **Cuerpo de la petición (`Body`):**
```json
{
  "empleado_id": 1,
  "fecha_inicio": "2026-07-01",
  "fecha_fin": "2026-07-04",
  "tipo": "enfermedad_general",
  "diagnostico_general": "Gripe estacional aguda",
  "entidad_medica": "EPS Sura",
  "observaciones": "Reposo en casa"
}
```
* **Valores permitidos para `tipo`:** `enfermedad_general`, `accidente_laboral`, `licencia_medica`, `incapacidad_temporal`.
* **Respuesta Exitosa (`201 Created`):** Devuelve mensaje y el registro creado con `dias_incapacidad` calculado y `estado: "registrada"`.
* **Posibles Errores:**
  * `400 Bad Request`: Campos obligatorios vacíos, tipo inválido o `fecha_fin` anterior a `fecha_inicio`.
  * `409 Conflict`: El empleado ya tiene una incapacidad activa (`registrada`, `en_revision` o `aprobada`) cruzada en ese rango de fechas.

#### 3.5 Actualizar incapacidad médica
* **Método:** `PUT`
* **Endpoint:** `/incapacidades/{id}`
* **Headers:**
  * `Authorization: Bearer <token>`
  * `Content-Type: application/json`
* **Cuerpo de la petición (`Body`):** Misma estructura JSON que `POST /incapacidades`.
* **Respuesta Exitosa (`200 OK`):** Devuelve la incapacidad actualizada con el nuevo cálculo de días.

#### 3.6 Cambiar estado de una incapacidad
* **Método:** `PATCH`
* **Endpoint:** `/incapacidades/{id}/estado`
* **Headers:**
  * `Authorization: Bearer <token>`
  * `Content-Type: application/json`
* **Cuerpo de la petición (`Body`):**
```json
{
  "estado": "aprobada"
}
```
* **Valores permitidos para `estado`:** `registrada`, `en_revision`, `aprobada`, `rechazada`, `finalizada`.
* **Respuesta Exitosa (`200 OK`):** Devuelve el mensaje de confirmación y el objeto actualizado.

--------------

### 4. Microservicio de Seguimiento y Trazabilidad (`ms-seguimiento` — Puerto 8004)

*Nota: Todos los endpoints de `/seguimientos` requieren la cabecera `Authorization: Bearer <token>`.*

#### 4.1 Verificar estado del servicio
* **Método:** `GET`
* **Endpoint:** `/ping`
* **Headers:** Ninguno
* **Respuesta Exitosa (`200 OK`):**
```json
{
  "status": "ok",
  "mensaje": "ms-seguimiento activo en puerto 8004"
}
```

#### 4.2 Listar seguimientos (con filtros opcionales)
* **Método:** `GET`
* **Endpoint:** `/seguimientos` (Parámetros opcionales: `?incapacidad_id=1&estado=aprobada&buscar=texto`)
* **Headers:**
  * `Authorization: Bearer <token>`
* **Respuesta Exitosa (`200 OK`):** Devuelve `total` y el arreglo `seguimientos`.

#### 4.3 Consultar trazabilidad por incapacidad
Obtiene el historial cronológico completo de novedades para una incapacidad médica específica.
* **Método:** `GET`
* **Endpoint:** `/seguimientos/incapacidad/{incapacidad_id}`
* **Headers:**
  * `Authorization: Bearer <token>`
* **Respuesta Exitosa (`200 OK`):**
```json
{
  "incapacidad_id": 1,
  "total": 2,
  "seguimientos": [
    {
      "id": 1,
      "incapacidad_id": 1,
      "fecha": "2026-06-01",
      "comentario": "Incapacidad registrada correctamente",
      "estado": "registrada",
      "usuario_responsable": "gestionhumana"
    }
  ]
}
```

#### 4.4 Registrar novedad de seguimiento
* **Método:** `POST`
* **Endpoint:** `/seguimientos`
* **Headers:**
  * `Authorization: Bearer <token>`
  * `Content-Type: application/json`
* **Cuerpo de la petición (`Body`):**
```json
{
  "incapacidad_id": 2,
  "fecha": "2026-06-09",
  "comentario": "Soporte médico verificado con entidad hospitalaria",
  "estado": "aprobada",
  "usuario_responsable": "admin"
}
```
* **Valores permitidos para `estado`:** `registrada`, `en_revision`, `aprobada`, `rechazada`, `finalizada`.
* **Respuesta Exitosa (`201 Created`):** Devuelve el mensaje de confirmación y el registro `seguimiento` creado.
* **Posibles Errores:**
  * `400 Bad Request`: Campos obligatorios vacíos, fecha con formato inválido o estado no permitido.
  * `401 Unauthorized`: Token ausente o inválido.