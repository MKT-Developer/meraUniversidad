# Instructivo: Dashboard mensual de capacitación (42 vistas)

> Documento de trabajo. Aplica todo `CLAUDE.md` §0 y la forma de trabajo vigente (español, nada en QA ni
> producción por una IA, sin abrir `.env`, migraciones solo aditivas con respaldo, pruebas solo en sqlite).
> **Sin datos personales:** el repositorio es público. Los prototipos de Capacitación traen nombres reales y
> **no se copian aquí**; si hacen falta como referencia van a `storage/app/reportes/referencia/` (no versionado).

Creado: 2026-12-30. Solicitud: correo de Capacitación del 2026-11-17 (corte de ejemplo del 17 de noviembre),
respuestas del 2026-12-29. Rama: `feature/backend-dashboard-mensual` (desde `qa`, PR a `qa`).
Estado: **DM-01 y DM-02 en curso**; el resto, en el orden de §10.

---

## 1. Qué se pide

Un sitio donde cada localidad y cada área de Corporativo vea su propio reporte mensual de capacitación, y
donde el equipo de Capacitación vea todo en un solo lugar.

- **Una sola aplicación y un solo conjunto de datos por mes.** Cada reporte es el mismo tablero con un filtro.
  No se programa una página por localidad ni por área.
- Se construye **sobre el corte del seguimiento anual** (`progress_reports`, `INSTRUCTIVO_REPORTE_PERSONAS.md`):
  mismos dos Excel (Reporte de personal y Reporte de progreso), misma lectura por streaming, mismo `OrgMapper`.
  El seguimiento anual no cambia.

## 2. Vistas

La configuración de Capacitación (`vistas.json`, versión 1.0) define **42 vistas**:

| Tipo | Cantidad | Quién la recibe | Qué ve |
|---|---|---|---|
| `interna` · Maestro | 1 | Capacitación (con sesión) | Todo; selectores "Ver como", localidad y área |
| `interna` · Corporativo | 1 | Capacitación (con sesión) | Las 18 áreas de Corporativo, con selector de área |
| `localidad` | 22 | Gerencia y centros de la localidad (enlace) | Solo las personas de su localidad |
| `area` | 18 | Responsable del área de Corporativo (enlace) | Solo las personas de su área |

**42 vistas y 51 envíos:** Capacitación hace hoy 51 envíos. Son destinatarios, no vistas: una vista puede
mandarse a más de una coordinación o centro. Las coordinaciones llevan su lista; el sitio no guarda
destinatarios. Pendiente: que Capacitación confirme qué vista recibe cada uno de los 51 (si alguno es una
localidad o un área nueva, se agrega una fila en `dashboard_views`, sin programar).

Pestañas por tipo:

| Vista | Pestañas |
|---|---|
| Maestro | ranking, resumen, prioridades, calificaciones, ritmo, cursos, localidades, personas, riesgo |
| Corporativo interna | ranking, resumen, cursos, áreas, personas, riesgo |
| Localidad y área | ranking, resumen, cursos, personas, riesgo |

## 3. Reglas de cálculo

1. **Curso completo:** 100 % de avance **y** su evaluación. Con 100 % y sin evaluación se muestra
   "Falta evaluación" y cuenta como pendiente (equivale al estado "en curso" actual de `ProgressReportItem`).
   Excepción: `NEG-CUL-001-BL-26` no pide evaluación.
2. **Avance de cursos (% del ranking):** cursos completos ÷ cursos asignados, **solo en los 12 cursos que
   comparten todas las localidades** (`course_catalog.all_staff = true`).
3. **Riesgo STPS:** personas con al menos un curso **normativo** pendiente (temas seguridad, emergencias, trato
   digno, higiene y alimentos). Mínimo 250 UMA y máximo 5,000 UMA por persona; UMA diaria 2026 = $117.31
   (en config, se actualiza cada año). Negocio y competencias no generan multa.
4. **Horas:** duración del curso, solo de cursos terminados. Horas-hombre = suma de todas las personas.
5. **Calificaciones:** la plataforma da el curso por completo sin importar la calificación. Para "reprobados"
   el maestro usa un mínimo ajustable (60, 70, 80, 90); **oficial: 80** (Capacitación, 2026-12-29).
6. **Nivel en la estructura:** gerencia y dirección, mandos medios, supervisión, equipo operativo; sale del
   puesto. **Prioridad de líder** (orden de arriba hacia abajo): no viene en los reportes; se define por puesto
   con el archivo de configuración de Capacitación → tabla `position_priorities`.
7. **Ranking en los reportes que se envían:** barra amarilla bajo 75 % y roja bajo 70 %. Sin semáforo ni riesgo.

## 4. Reglas de datos

- Solo México y Panamá. Se excluyen Colombia, Administración y Cancún C4.
- Solo cursos de 2026 (código terminado en `-26`).
- Cancún T2 incluye Abt2.
- Se excluye al Director General de Corporativo (no realiza cursos).
- En Corporativo, Mera University → Recursos Humanos y Star Island → Comedor.
- Curso repetido para una persona: se toma el estado más avanzado.
- Liderazgo Positivo (`CMP-LID-003-BL-26`) es opcional: suma como completado a quien lo terminó y no cuenta
  como pendiente a quien no.
- No se guardan RFC, CURP ni datos personales sensibles.

## 5. Datos que se guardan

- **Por persona** (`progress_report_people`): nombre, puesto, **departamento**, localidad, centro o área,
  **nivel**, **prioridad de líder**; estado y calificación de cada curso en `progress_report_items`.
- **Por curso** (`course_catalog`): código, nombre, horas, modalidad (EL en línea / BL presencial),
  **tema** (`topic`, 1–6) y si es **de todo el personal** (`all_staff`). Normativo = tema 1 a 4.
- **Para el maestro:** cursos completados por localidad y mes (de `completed_at`).

Temas: 1 Seguridad en el trabajo · 2 Emergencias · 3 Trato digno y bienestar · 4 Higiene y alimentos ·
5 Negocio y servicio · 6 Competencias y liderazgo.

## 6. Acceso y privacidad

- **Vistas internas:** solo con sesión (super admin y admin), como el seguimiento anual.
- **Vistas de localidad y área: un enlace propio por vista** (decisión de Capacitación, 2026-12-29: los
  líderes no inician sesión y el reporte lo ve toda la localidad).
  - Token aleatorio de 64 caracteres; sin token válido, **404**. Cabecera `X-Robots-Tag: noindex` y sin caché.
  - **Revocar y renovar** el enlace de una vista sin tocar las demás.
  - El servidor entrega solo los datos de su filtro. De otras localidades solo el ranking: nombre, número de
    colaboradores y porcentaje.
  - En el enlace **no** van "Copiar lista", calificación individual ni ficha detallada.
  - Bitácora por enlace: número de visitas y última visita (sin IP completa).
- **Excepción a `INSTRUCTIVO_REPORTE_PERSONAS.md` §8** ("nada con nombres sale de la app"): el enlace sí
  lleva nombres y avance por persona. **Aprobada por Jesús el 2026-12-30**, con estas condiciones: enlace
  revocable, registro de visitas y sin calificaciones individuales.
- **Cómo se usa (DM-10):** en `/dashboard-mensual`, columna «Enlace»: crear, copiar, renovar (el anterior deja
  de abrir) o revocar. El enlace es `/tablero/<token>` y siempre muestra el corte más reciente, así que se
  envía una vez y sirve cada mes. "Apagar todo lo compartido" (cintillo de pruebas) también los revoca.

## 7. Actualización cada mes

1. Capacitación carga el Reporte de personal y el de progreso (pantalla del seguimiento anual).
2. Se calculan los datos con §3 y §4 y se guarda un solo conjunto del mes.
3. Cada vista se actualiza sola con su filtro (el enlace no cambia de un mes a otro).
4. **Aviso:** el sitio muestra el enlace de cada vista y el texto del aviso para copiar; las coordinaciones lo
   envían. El envío automático por correo queda para una segunda etapa.

## 8. Modelo de datos (DM-02, migraciones aditivas)

| Tabla | Cambio |
|---|---|
| `progress_report_people` | + `department`, `level` (1–4), `leader_rank` |
| `course_catalog` | + `topic` (1–6), `all_staff` |
| `position_priorities` (nueva) | `position` único, `level`, `rank`: orden de líder por puesto (archivo de Capacitación) |
| `dashboard_views` (nueva) | `slug`, `type`, `title`, `locality`, `area`, `tabs`, `selectors`, `recipient`, `token`, `token_renewed_at`, `revoked_at`, `visits`, `last_visited_at`, `sort` |

## 9. Criterios de aceptación

- Con los Excel de Capacitación del corte más reciente, el % del ranking, las personas con pendientes y el
  riesgo STPS por localidad cuadran con sus archivos (diferencias explicadas por escrito).
- Una vista de localidad nunca recibe nombres, riesgo ni avance detallado de otra (prueba automática).
- Un enlace revocado da 404; uno renovado deja de funcionar con el token anterior.
- Agregar una localidad o un área = una fila en `dashboard_views`.
- Pruebas con Excel sintéticos (`tests/Concerns/BuildsSpreadsheets.php`), nunca con datos reales.

## 10. Tareas

| # | Tarea | Horas |
|---|---|---|
| DM-01 | Este instructivo | 3 |
| DM-02 | Migraciones y modelos de §8 | 7 |
| DM-03 | Carga mensual con reglas de §3 y §4 | 14 |
| DM-04 | Servicio de agregados (avance, ranking, riesgo, horas, prioridades, calificaciones, ritmo) | 14 |
| DM-05 | Vistas sembradas desde la configuración y API filtrada | 6 |
| DM-06 | Tablero único (Blade + JS nativo) | 14 |
| DM-07 | Pestañas del maestro | 8 |
| DM-08 | Selectores "Ver como", localidad, área; Corporativo interna | 6 |
| DM-09 | Colaboradores (orden por estructura, ficha, filtros, Copiar lista en el maestro) | 6 |
| DM-10 | Enlace por vista (§6) | 6 |
| DM-11 | Pantalla de envíos y texto del aviso | 3 |
| DM-12 | Pruebas y cuadre de cifras | 4 |
| DM-13 | Pasos de despliegue en QA (los ejecuta Jesús) | 2 |

## 11. Pendientes

- Jesús: aprobar la excepción a §8 (enlace con nombres).
- Capacitación: lista de los 51 envíos con la vista de cada uno; Excel de personal y progreso recientes (sin
  datos personales) y archivo de orden de prioridad por puesto → `storage/app/reportes/referencia/`.
