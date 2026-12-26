#!/usr/bin/env python3
"""Genera docs/legado/pantallas.md y docs/legado/tablas.md a partir del sistema anterior.

Uso:
  python3 herramientas/inventario-legado.py RUTA_BCBSD_LEGADO [ESQUEMA_DB_CBSD.sql] [docs/legado]

RUTA_BCBSD_LEGADO: copia del repositorio privado Mistmaker/BCBSD-Legado.
ESQUEMA_DB_CBSD.sql: pg_dump --schema-only de db_cbsd; por defecto db/db_cbsd_esquema.sql del repositorio anterior.
El estado de cada pantalla (existe / parcial / pendiente) sale de la lista M: actualizarla al migrar un módulo.
"""
import re, json, sys, glob, collections, os

LEG = sys.argv[1]
ESQ = sys.argv[2] if len(sys.argv) > 2 else os.path.join(LEG, 'db', 'db_cbsd_esquema.sql')
OUT = sys.argv[3] if len(sys.argv) > 3 else os.path.join(os.path.dirname(__file__), '..', 'docs', 'legado')
API = os.path.join(os.path.dirname(__file__), '..')

# Pantallas: rutas .state() de AngularJS
rows = []
for app in ['system', 'prevencion', 'tthh', 'subjefatura']:
    fuentes = [open(f, encoding='utf-8', errors='ignore').read()
               for f in sorted(glob.glob(os.path.join(LEG, app, 'scripts', '**', '*.js'), recursive=True))]
    # Variables de ruta de las vistas (pathAdmin='views/admin/', ... en directives/var.config.js)
    rutas = dict(re.findall(r"\b(path[A-Za-z]*)\s*=\s*'([^']*)'", "\n".join(fuentes)))
    for t in fuentes:
        for m in re.finditer(r"\.state\(\s*'([^']+)'\s*,\s*\{(.*?)\}\s*\)", t, re.S):
            u = re.search(r"url\s*:\s*'([^']*)'", m.group(2))
            tp = re.search(r"templateUrl\s*:\s*(?:([A-Za-z_]+)\s*\+\s*)?'([^']*)'", m.group(2))
            vista = (rutas.get(tp.group(1), tp.group(1) + '+' if tp.group(1) else '') + tp.group(2)) if tp else ''
            vista = vista.lstrip('/') if vista.startswith('/') else (app + '/' + vista if vista else '')
            rows.append([app, m.group(1), u.group(1) if u else '', vista])

# Tablas, llaves foráneas y reglas de los triggers
t = open(ESQ, encoding='utf-8').read()
tabs = {}
for m in re.finditer(r"^CREATE TABLE ([a-z_]+\.[a-z_0-9]+) \((.*?)\n\);", t, re.S | re.M):
    cols = [l.strip().split()[0] for l in m.group(2).split('\n') if l.strip() and not l.strip().startswith('CONSTRAINT')]
    tabs[m.group(1)] = {'cols': cols, 'fk': set()}
for m in re.finditer(r"ALTER TABLE ONLY ([a-z_]+\.[a-z_0-9]+)\s+ADD CONSTRAINT \S+ FOREIGN KEY \([^)]*\) REFERENCES ([a-z_]+\.[a-z_0-9]+)", t):
    if m.group(1) in tabs: tabs[m.group(1)]['fk'].add(m.group(2))
for v in tabs.values(): v['fk'] = sorted(v['fk'])
reg = {}
for m in re.finditer(r"^CREATE FUNCTION ([a-z_]+\.[a-z_0-9]+)\(.*?AS \$\$(.*?)\$\$;", t, re.S | re.M):
    parts = re.split(r"(?:IF|ELSIF)\s*\(?\s*TG_TABLE_NAME\s*=\s*'([a-z_0-9]+)'", m.group(2))
    for i, tb in enumerate(parts[1::2]):
        msgs = [x.replace("''", "'") for x in re.findall(r"RAISE EXCEPTION\s+'((?:[^']|'')*)'", parts[2 + 2 * i])]
        reg.setdefault(m.group(1).split('.')[0] + '.' + tb, []).append({'mensajes': msgs})
vistas = collections.Counter(x.split('.')[0] for x in re.findall(r"^CREATE VIEW ([a-z_]+\.[a-z_0-9]+)", t, re.M))

# Importadas: tablas que script-3.sql lee de db_cbsd con dblink('legacy', ...)
s3 = open(os.path.join(API, 'script-3.sql'), encoding='utf-8').read()
lee = " ".join(a or b for a, b in re.findall(
    r"dblink\(\s*'legacy'\s*,\s*(?:\$[a-z_]*\$(.*?)\$[a-z_]*\$|'((?:[^']|'')*)')", s3, re.S | re.I))
imp = set(re.findall(r"(?:FROM|JOIN)\s+([a-z_]+\.tb_[a-z_0-9]+)", lee, re.I)) & set(tabs)

M=[ # (regex sobre "portal:estado", estado, equivalente en el sistema nuevo)
 (r"^[a-z]+:[A-Za-z_]+$", "—", "Contenedor del menú / inicio de sesión"),
 (r"^[a-z]+:info\.terms$", "—", "Términos de uso"),
 (r"e40\d$", "—", "Página de error"),
 (r"^system:admin\.users", "✅", "Administración > Usuarios, Perfiles y Privilegios"),
 (r"^system:admin\.modules", "🟡", "Menú armado desde admin.tb_modulos / tb_submodulos / tb_roles (por migración, sin pantalla)"),
 (r"^system:admin\.parametrization\.parameters", "✅", "Administración > Parámetros"),
 (r"^system:admin\.parametrization", "⬜", ""),
 (r"^system:admin\.resources\.vehicles", "✅", "Dir. Administrativa > Vehículos"),
 (r"^system:admin\.resources\.driverslicenses", "✅", "Operadores (tipos de licencia)"),
 (r"^system:admin\.resources\.people", "🟡", "resources.tb_personas importada; sin pantalla propia"),
 (r"^system:admin\.resources", "⬜", ""),
 (r"^system:admin\.services", "⬜", "Contenido del sitio web público"),
 (r"^system:logistics\.archive", "🟡", "Archivo (documentos, actas); faltan series, periodos, revisiones, estanterías, cajas"),
 (r"^system:logistics\.edoc", "🟡", "Gestión documental (fase 1a)"),
 (r"^system:logistics\.gservices\.(units|detailUnits)", "✅", "Vehículos / Bitácora de vehículos"),
 (r"^system:logistics\.gservices\.mobilizationorder", "✅", "Órdenes de movilización"),
 (r"^system:logistics\.gservices\.(maintenanceorder|detailMaintenanceorder)", "✅", "Órdenes de mantenimiento"),
 (r"^system:logistics\.gservices\.reportmaintenance", "✅", "Informes de mantenimiento"),
 (r"^system:logistics\.gservices\.fuelorder", "✅", "Órdenes de abastecimiento (combustible)"),
 (r"^system:logistics\.gservices\.workorder", "✅", "Órdenes de trabajo"),
 (r"^system:logistics\.gservices", "⬜", "Herramientas menores / ingeniería"),
 (r"^system:logistics\.maintenance\.(resourcesabc|plansabc|rulesabc)", "✅", "Planes, recursos y reglas de mantenimiento"),
 (r"^system:logistics\.maintenance\.(maintenances|detailMaintenances|premaintenances)", "✅", "Mantenimiento vehicular"),
 (r"^system:logistics\.maintenance\.supplying", "✅", "Órdenes de abastecimiento"),
 (r"^system:logistics\.maintenance", "⬜", "Revisión vehicular (checklist)"),
 (r"^system:logistics", "⬜", "Sala de capacitaciones"),
 (r"^system:subjefature\.(parts|detailParts)", "✅", "Operaciones > Partes"),
 (r"^system:subjefature\.(causes|nature|institucionalcodes)", "🟡", "Catálogos de partes (naturaleza/causas en migración)"),
 (r"^system:subjefature\.guards", "🟡", "Pelotón de guardia desde el distributivo"),
 (r"^system:subjefature\.aph", "✅", "Inventario: productos, bodegas, ingresos y egresos, existencias y kardex"),
 (r"^system:subjefature", "⬜", ""),
 (r"^system:tthh\.operationalStaff", "✅", "Operaciones > Distributivo"),
 (r"^system:tthh\.institution\.(stations|detailStations)", "✅", "Operaciones > Estaciones y unidades"),
 (r"^system:tthh\.institution\.(jobs|leaderships)", "🟡", "Puestos y direcciones importados; sin pantalla"),
 (r"^system:tthh\.staff\.operators", "✅", "Operadores"),
 (r"^system:tthh\.staff\.(staff|detailStaff)$", "🟡", "Personal importado (vista en funciones); sin pantalla de ficha"),
 (r"^system:tthh\.vacations", "🟡", "Solo ajuste de saldo de vacaciones (API)"),
 (r"^system:tthh", "⬜", ""),
 (r"^system:(financial|planing|management|prevention|src|control)", "⬜", ""),
 (r"^subjefatura:(main|records)\.(parts|newPart|detailPart)", "✅", "Operaciones > Partes"),
 (r"^subjefatura:records\.(stations|detailStations|units|detailUnits|distribution)", "✅", "Estaciones / Distributivo"),
 (r"^subjefatura:(main|records)\.guards", "🟡", "Pelotón de guardia"),
 (r"^subjefatura:(main|records)\.fuelvouchers", "🟡", "Órdenes de abastecimiento (sin vista operativa propia)"),
 (r"^subjefatura:main\.aphsupplies", "✅", "Inventario > Existencias"),
 (r"^subjefatura:", "⬜", ""),
 (r"^tthh:administrative\.fuelvouchers", "🟡", "Órdenes de abastecimiento"),
 (r"^tthh:administrative\.(edocumentation|edocumentationCompose|edocumentationDetail)", "🟡", "Gestión documental (bandeja, redactar)"),
 (r"^tthh:administrative\.archive", "🟡", "Archivo"),
 (r"^tthh:leadership\.driverslicenses|^tthh:profile\.driverslicenses", "🟡", "Operadores (licencias)"),
 (r"^tthh:", "⬜", "Portal del servidor (autoservicio)"),
 (r"^prevencion:", "⬜", "Portal ciudadano de prevención"),
]
GR={'system':'Sistema interno (system/)','subjefatura':'Portal operativo de Subjefatura (subjefatura/)','tthh':'Portal del servidor (tthh/)','prevencion':'Portal ciudadano de Prevención (prevencion/)'}
cont=collections.Counter(); porgrupo=collections.defaultdict(collections.Counter)
o=["# Sistema anterior: inventario de pantallas","","Generado del código de `Mistmaker/BCBSD-Legado` (rutas `.state()` de AngularJS). Estado frente al sistema nuevo:",
"✅ existe · 🟡 parcial · ⬜ pendiente · — no aplica. Ver `README.md` para la lectura por módulo.",""]
for app in ['system','subjefatura','tthh','prevencion']:
  rs=sorted([r for r in rows if r[0]==app],key=lambda r:r[1])
  o+=[f"## {GR[app]} — {len(rs)} pantallas","","| Estado | Pantalla (state) | URL | Vista | Equivalente / nota |","|---|---|---|---|---|"]
  for _,st,url,tp in rs:
    k=f"{app}:{st}"
    est,eq=next(((e,q) for p,e,q in M if re.search(p,k)),("⬜",""))
    cont[est]+=1; porgrupo[app][est]+=1
    o.append(f"| {est} | `{st}` | `{url}` | `{tp}` | {eq} |")
  o.append("")
open(os.path.join(OUT, "pantallas.md"), "w").write("\n".join(o)+"\n")
print("pantallas:", dict(cont))
# tablas
o=["# Sistema anterior: tablas de `db_cbsd`","","Generado del esquema (`pg_dump --schema-only`, PostgreSQL 18). Importada = la lee `script-3.sql` del sistema nuevo.",
"Reglas = validaciones de los triggers `validations_on_before` / `actions_on_after` del esquema (mensajes de error que muestra el sistema anterior).",""]
o+=["| Esquema | Tablas | Vistas | Importadas |","|---|---|---|---|"]
sch=collections.defaultdict(list)
for t in sorted(tabs): sch[t.split('.')[0]].append(t)
for s in sorted(sch,key=lambda s:-len(sch[s])): o.append(f"| `{s}` | {len(sch[s])} | {vistas.get(s,0)} | {sum(1 for t in sch[s] if t in imp)} |")
o.append("")
for s in sorted(sch,key=lambda s:-len(sch[s])):
  o+=[f"## `{s}`","","| Tabla | Col. | Importada | Referencia a | Reglas |","|---|---|---|---|---|"]
  for t in sch[s]:
    ms=list(dict.fromkeys(re.sub(r'<[^>]+>','',m) for x in reg.get(t,[]) for m in x['mensajes']))
    rr="; ".join(m[:90].replace('|','/') for m in ms[:3])+(f" (+{len(ms)-3})" if len(ms)>3 else "")
    fk=", ".join(f"`{x}`" for x in tabs[t]['fk'][:4])+(" …" if len(tabs[t]['fk'])>4 else "")
    o.append(f"| `{t.split('.')[1]}` | {len(tabs[t]['cols'])} | {'✅' if t in imp else ''} | {fk} | {rr} |")
  o.append("")
open(os.path.join(OUT, "tablas.md"), "w").write("\n".join(o)+"\n")
