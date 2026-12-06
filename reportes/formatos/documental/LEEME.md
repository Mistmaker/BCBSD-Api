# Formato de documentos (gestión documental)

`documento.html`: memorandos, oficios, informes, resoluciones y órdenes generales emitidos en el sistema
(`reportes/documental/documento.php`). Variables (ya escapadas):

| Variable | Contenido |
|---|---|
| `{{marca_html}}` | Aviso BORRADOR / ANULADO (vacío si está emitido) |
| `{{tipo}}`, `{{numero}}` | Tipo y número (`BCBSD-DA-2026-001-M`; sin emitir: "S/N") |
| `{{lugar_fecha}}` | Ciudad de la institución y fecha de emisión en letras |
| `{{encabezado_html}}` | Interno: PARA / DE / ASUNTO. Externo (oficio): tratamiento, nombre, cargo, entidad, "Presente." y asunto |
| `{{contenido_html}}` | Texto del documento (párrafos) |
| `{{firmante_nombre}}`, `{{firmante_cargo}}` | Quien firma (al emitir se guarda el nombre y el cargo de ese momento) |
| `{{pie_html}}` | Anexos, copias y "Elaborado por" |

La firma electrónica (pyHanko, fase 1b) se estampará sobre este mismo PDF.
