# Sistema anterior (referencia para nuevas implementaciones)

Análisis del sistema que el BCBSD usa hoy, para consultarlo antes de implementar un módulo en el sistema nuevo:
qué pantallas, tablas, reglas y reportes existen, y qué ya está migrado.

- **Código:** repositorio privado `Mistmaker/BCBSD-Legado` (PHP + AngularJS).
- **Base:** `db_cbsd`, PostgreSQL. El esquema sin datos está en `db/db_cbsd_esquema.sql` del mismo repositorio
  (`pg_dump --schema-only`).
- **Inventarios generados:**
  - [`pantallas.md`](pantallas.md): 455 pantallas con su estado frente al sistema nuevo;
  - [`tablas.md`](tablas.md): 327 tablas con columnas, relaciones, importación y reglas.

## 1. Arquitectura

| Pieza | Sistema anterior | Sistema nuevo |
|---|---|---|
| Front | AngularJS 1.7 + AdminLTE 2/3, `ui-router` (un `app.js` por portal) | Angular 19 + CoreUI |
| API | PHP sin framework: `app/controller`, `app/model/<área>/<x>Model.php`, `app/service/<portal>Service.php` | `servicios/<módulo>/get*.php` / `set*.php` |
| Acceso a datos | `connectDB.php` (PDO) con un CRUD genérico por "entidad" (`selectFromView('vw_x', 'WHERE …')`) | Consultas preparadas por endpoint |
| Configuración | `app/src/config/config.json` (conexiones por portal, consultas, listas) | `admin.tb_sistema`, `admin.tb_params`, `config.local.php` |
| Reglas de negocio | **Triggers por esquema**: `validations_on_before` y `actions_on_after` (123 triggers, 180 mensajes de validación) | Validación en el endpoint (`ValidacionException`) + restricciones |
| Auditoría | Esquema `records` (42 tablas espejo) + `records.bitacora_insert` | Historiales por tabla (`*_historial`) |
| Reportes | 133 plantillas HTML → PDF (`app/src/views/reports/`) | Plantillas HTML (`reportes/formatos/`) |
| Correo / mensajes | 33 plantillas de correo (`app/src/views/mail/`), SMS (Twilio), WhatsApp | Pendiente |
| Tareas programadas | `app/src/cron/` (`.bat` de respaldo y sincronización) | Pendiente |

### Portales

| Portal | Carpeta | Usuarios | Pantallas |
|---|---|---|---|
| Sistema interno | `system/` | Personal administrativo de todas las direcciones | 314 |
| Subjefatura | `subjefatura/` | Personal operativo de guardia (partes, guardias, bitácora) | 30 |
| Portal del servidor | `tthh/` | Cada servidor: perfil, permisos, vacaciones, anticipos, documentos | 52 |
| Prevención (ciudadano) | `prevencion/` | Ciudadanos y entidades: permisos de funcionamiento, GLP, VBP, capacitaciones | 59 |
| Otros | `registro/`, `denuncias/`, `consultas/` | Formularios públicos (registro, denuncias, consulta de trámites) | — |

## 2. Estado frente al sistema nuevo

Conteo de `pantallas.md`:
- **55** existen;
- **46** están parciales;
- **304** están pendientes;
- **50** no aplican (contenedores de menú, login, errores).

Lo pendiente se concentra en Prevención, Talento Humano y Financiero.

| Área del sistema anterior | Pantallas | Sistema nuevo | Estado |
|---|---|---|---|
| Logística: servicios generales (unidades, movilización, mantenimiento, combustible, órdenes de trabajo) | 22 | Dir. Administrativa | ✅ Casi completo. Faltan herramientas menores (`herramientasmenores`, `mantenimientos_menores`), ingeniería y revisión vehicular (`revisionvehicular`) |
| Logística: archivo | 11 | Archivo | 🟡 Faltan series documentales, periodos, revisiones, estanterías, cajas y carpetas (`archivo_*`) |
| Logística: documentación electrónica | 4 + portal | Gestión documental | 🟡 Fase 1a hecha; el anterior tenía firmas y destinatarios (`documentacion_electronica_*`) |
| Logística: sala de capacitaciones | 2 | — | ⬜ Reserva con control de cruce de horarios (`salacapacitaciones`) |
| Subjefatura: partes, catálogos, guardias | 12 + portal | Operaciones / Subjefatura | ✅ Partes / 🟡 Guardias y catálogos |
| Subjefatura: insumos APH | 8 | Inventario (productos, bodegas, ingresos y egresos, existencias, kardex) | ✅ (`insumosaph` se importa como catálogo de productos; las existencias inician con un conteo) |
| Subjefatura: bitácora (libro de novedades), seguimiento | 2 + portal | — | ⬜ (`libronovedades`, `parte_has_insumos`) |
| TTHH: distributivo, pelotones, estaciones | 6 | Operaciones | ✅ |
| TTHH: personal, puestos, direcciones | 12 | Importados (`tb_personal`, `tb_puestos`, `tb_direcciones`) | 🟡 Sin pantalla de ficha del personal |
| TTHH: vacaciones y permisos | 5 + portal | Ajuste de saldo (API) | 🟡 Falta solicitud, aprobación y generación anual |
| TTHH: asistencia (biométrico, atrasos, inasistencias, rancho) | 10 | — | ⬜ (`biometrico_*`, `atrasos`, `inasistencias*`) |
| TTHH: anticipos | 5 + portal | — | ⬜ (`anticipos`, `tiposanticipos`, garantes, bancos) |
| TTHH: médico (historias clínicas, consultas, CIE-10, medicamentos, certificados) | 12 | — | ⬜ (`historiasclinicas`, `consultasmedicas*`, `inventario_medicamentos`, `certificadosmedicos*`) |
| TTHH: evaluaciones de desempeño, encuestas, acciones de personal, sanciones, delegaciones | 20 | — | ⬜ |
| TTHH: seguridad ocupacional (fichas cascada, extintores, rescate vertical, riesgo psicosocial) | 25 | — | ⬜ |
| TTHH: aspirantes (concursos) | 2 | — | ⬜ (`aspirantes`) |
| TTHH: configuración (actividades, competencias, reglamentos, jornadas, tipos de contrato…) | 10 | Jornadas importadas | 🟡 |
| Prevención: inspecciones, citaciones, reinspecciones, prórrogas | 12 | — | ⬜ |
| Prevención: permisos de funcionamiento (entidades, locales, CIIU, tasas, requisitos, autoinspecciones, duplicados) | 16 | — | ⬜ (esquema `permisos`) |
| Prevención: GLP (factibilidad, definitivo, transporte), VBP (planos, modificaciones, habitabilidad), eventos ocasionales, planes de autoprotección | 22 | — | ⬜ |
| Prevención: capacitaciones, simulacros, casas abiertas, visitas | 13 | — | ⬜ |
| Portal ciudadano de prevención | 59 | — | ⬜ |
| Financiero: recaudación (órdenes de cobro, especies valoradas, facturas, arqueos, cierres) | 7 | — | ⬜ (esquema `recaudacion`) |
| Financiero: catálogos y contratación pública (clasificadores, programas, proyectos, procedimientos) | 12 | Contratos de mantenimiento | 🟡 Solo contratos de mantenimiento |
| Planificación: POA, programas, reformas | 3 | — | ⬜ (esquema `planificacion`) |
| Gestión: asuntos internos (denuncias), información | 6 | — | ⬜ (`servicios.denuncias`) |
| Administración: usuarios, perfiles, privilegios, parámetros | 18 | Administración | ✅ |
| Administración: etiquetas, reportes, tableros, webmail, papelera, contenido web (menú, páginas, slides) | 16 | — | ⬜ |
| Portal del servidor (perfil, títulos, cargas familiares, declaraciones, bancos…) | 52 | Login de voluntarios | ⬜ |

## 3. Reglas de negocio que conviene conservar

Están en los triggers de cada esquema (`tablas.md`, columna "Reglas"). Las principales:

- **Recursos:**
  - personas únicas por documento;
  - vehículos únicos por placa, chasis y motor;
  - códigos institucionales únicos por clave.
- **Logística:**
  - en la flota vehicular, el kilometraje de salida no puede ser menor al último registrado ni mayor al de llegada;
  - no se registra una salida si la unidad sigue en estado `SALIDA`;
  - las fechas no pueden ser anteriores al último registro;
  - la sala de capacitaciones no acepta horarios que se crucen;
  - `fn_verificar_mantenimientos` calcula los mantenimientos que tocan por unidad.
- **Subjefatura:**
  - no se abre una guardia para días futuros;
  - solo un pelotón puede abrir la guardia del día;
  - el libro de novedades no acepta fechas futuras.
- **TTHH:**
  - un solo director por dirección;
  - un solo encargado por tropa;
  - no se declara un estado de emergencia con fecha futura;
  - una historia clínica por persona;
  - una licencia de cada tipo por conductor.
- **Prevención:**
  - máximo 30 participantes por capacitación;
  - no se reagenda una capacitación, simulacro, casa abierta o visita a una fecha ocupada o pasada;
  - hay periodos bloqueados con fechas fijas en el código; en el sistema nuevo deben ser un parámetro;
  - un plan de emergencia vigente por actividad;
  - una autoinspección por año y local;
  - número de citación e informe únicos;
  - la reinspección debe ser posterior a la anterior.
- **Recaudación:**
  - una orden de cobro por proyecto;
  - series de especies sin cruces ni intervalos invertidos.
- **Validación de identificación:** `app/controller/identityCardController.php` valida cédula, RUC de persona natural, de sociedad privada y de sociedad pública, y el código AMIE. En el sistema nuevo esto ya está en `classes/identificacion.php`.

## 4. Cómo usar esta referencia al implementar un módulo

1. Buscar el área en `pantallas.md`. La columna "Vista" da el HTML del sistema anterior (`system/views/...`), y el modelo PHP está en `app/model/<área>/`.
2. Buscar sus tablas en `tablas.md`: columnas, relaciones y reglas del trigger. La función completa está en el esquema de `db_cbsd`.
3. Revisar el reporte PDF en `app/src/views/reports/` y los correos en `app/src/views/mail/`, si los hay.
4. Implementar según el `CLAUDE.md`:
   - privilegios en `admin.tb_roles`;
   - migración re-ejecutable;
   - importación desde `db_cbsd` en `script-3.sql`;
   - validaciones en el endpoint con los mismos mensajes, cuando sigan vigentes;
   - nada propio de la institución escrito en el código.
5. Actualizar el estado del área en este archivo y en `pantallas.md`. Para regenerar `pantallas.md` y `tablas.md`, ver la sección 6.

## 5. Orden sugerido (lo que más usa la operación diaria)

1. **Subjefatura**: libro de novedades (bitácora de guardia); completa lo operativo que ya existe.
2. **TTHH básico**: ficha del personal, solicitud y aprobación de permisos y vacaciones, asistencia biométrica.
3. **Prevención y permisos de funcionamiento** con recaudación. Es el módulo más grande (≈ 150 pantallas entre interno y portal ciudadano) y el que más trámites tiene con la ciudadanía.
4. **Logística restante**: herramientas menores, revisión vehicular, sala de capacitaciones y archivo completo.
5. **TTHH ampliado**: médico, evaluaciones, seguridad ocupacional, anticipos, portal del servidor.
6. **Financiero y planificación (POA)**.

## 6. Regenerar los inventarios

```bash
python3 herramientas/inventario-legado.py RUTA/BCBSD-Legado
```

- **Pantallas:** salen de las rutas `.state()` de `system/`, `prevencion/`, `tthh/` y `subjefatura/`. Las variables `path*` de `var.config.js` se resuelven en la ruta de la vista.
- **Tablas:** salen de `CREATE TABLE`, las llaves foráneas y los `RAISE EXCEPTION` de las funciones de trigger.
- **Importadas:** son las tablas que `script-3.sql` lee de `db_cbsd` con `dblink('legacy', ...)`.
- **Estado (✅/🟡/⬜) de cada pantalla:** se define en la lista `M` del script. Hay que actualizarla al migrar un módulo.
