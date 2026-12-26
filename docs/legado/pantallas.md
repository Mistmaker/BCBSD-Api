# Sistema anterior: inventario de pantallas

Generado del código de `Mistmaker/BCBSD-Legado` (rutas `.state()` de AngularJS). Estado frente al sistema nuevo:
✅ existe · 🟡 parcial · ⬜ pendiente · — no aplica. Ver `README.md` para la lectura por módulo.

## Sistema interno (system/) — 314 pantallas

| Estado | Pantalla (state) | URL | Vista | Equivalente / nota |
|---|---|---|---|---|
| — | `admin` | `/v3/admin` | `system/views/user/tps.html` | Contenedor del menú / inicio de sesión |
| 🟡 | `admin.modules` | `/modules` | `` | Menú armado desde admin.tb_modulos / tb_submodulos / tb_roles (por migración, sin pantalla) |
| 🟡 | `admin.modules.modules` | `/modules` | `system/views/admin/modules/modules.html` | Menú armado desde admin.tb_modulos / tb_submodulos / tb_roles (por migración, sin pantalla) |
| 🟡 | `admin.modules.resources` | `/resources` | `system/views/admin/modules/resources.html` | Menú armado desde admin.tb_modulos / tb_submodulos / tb_roles (por migración, sin pantalla) |
| 🟡 | `admin.modules.routes` | `/routes` | `system/views/admin/modules/routes.html` | Menú armado desde admin.tb_modulos / tb_submodulos / tb_roles (por migración, sin pantalla) |
| 🟡 | `admin.modules.submodules` | `/submodules` | `system/views/admin/modules/submodules.html` | Menú armado desde admin.tb_modulos / tb_submodulos / tb_roles (por migración, sin pantalla) |
| 🟡 | `admin.modules.tables` | `/tables` | `system/views/admin/modules/tables.html` | Menú armado desde admin.tb_modulos / tb_submodulos / tb_roles (por migración, sin pantalla) |
| ⬜ | `admin.parametrization` | `/parametrization` | `` |  |
| ⬜ | `admin.parametrization.dashboard` | `/dashboard` | `system/views/admin/parametrization/dashboard.html` |  |
| ⬜ | `admin.parametrization.labels` | `/labels` | `system/views/admin/parametrization/labels.html` |  |
| ✅ | `admin.parametrization.parameters` | `/parameters` | `system/views/admin/parametrization/parameters.html` | Administración > Parámetros |
| ⬜ | `admin.parametrization.reports` | `/reports` | `system/views/admin/parametrization/reports.html` |  |
| ⬜ | `admin.parametrization.trash` | `/trash` | `system/views/admin/parametrization/trash.html` |  |
| ⬜ | `admin.parametrization.webmail` | `/webmail` | `system/views/admin/parametrization/webmail.html` |  |
| ⬜ | `admin.resources` | `/resources` | `` |  |
| ⬜ | `admin.resources.brands` | `/brands` | `system/views/admin/resources/brands.html` |  |
| ⬜ | `admin.resources.countries` | `/countries` | `system/views/admin/resources/countries.html` |  |
| ✅ | `admin.resources.driverslicenses` | `/driverslicenses` | `system/views/admin/resources/driverslicenses.html` | Operadores (tipos de licencia) |
| 🟡 | `admin.resources.people` | `/people` | `system/views/admin/resources/people.html` | resources.tb_personas importada; sin pantalla propia |
| ✅ | `admin.resources.vehicles` | `/vehicles` | `system/views/admin/resources/vehicles.html` | Dir. Administrativa > Vehículos |
| ⬜ | `admin.services` | `/services` | `` | Contenido del sitio web público |
| ⬜ | `admin.services.complaints` | `/complaints` | `system/views/admin/services/complaints.html` | Contenido del sitio web público |
| ⬜ | `admin.services.menu` | `/menu` | `system/views/admin/services/menu.html` | Contenido del sitio web público |
| ⬜ | `admin.services.pages` | `/pages` | `system/views/admin/services/pages.html` | Contenido del sitio web público |
| ⬜ | `admin.services.slides` | `/slides` | `system/views/admin/services/slides.html` | Contenido del sitio web público |
| ✅ | `admin.users` | `/users` | `` | Administración > Usuarios, Perfiles y Privilegios |
| ✅ | `admin.users.detailPersons` | `/person/:id` | `system/views/admin/users/detailPersons.html` | Administración > Usuarios, Perfiles y Privilegios |
| ✅ | `admin.users.detailUsers` | `/users/:id` | `system/views/admin/users/detailUsers.html` | Administración > Usuarios, Perfiles y Privilegios |
| ✅ | `admin.users.list` | `/users` | `system/views/admin/users/users.html` | Administración > Usuarios, Perfiles y Privilegios |
| ✅ | `admin.users.profiles` | `/profiles` | `system/views/admin/users/profiles.html` | Administración > Usuarios, Perfiles y Privilegios |
| ✅ | `admin.users.roles` | `/roles` | `system/views/admin/users/roles.html` | Administración > Usuarios, Perfiles y Privilegios |
| — | `control` | `/control/` | `system/views/user/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `control.detailMessage` | `messages/:id` | `system/views/admin/detailMessage.html` |  |
| ⬜ | `control.messages` | `messages` | `system/views/admin/messages.html` |  |
| ⬜ | `control.profile` | `profile` | `system/views/user/profile.html` |  |
| ⬜ | `control.reports` | `reports` | `system/views/user/reports.html` |  |
| ⬜ | `control.stats` | `stats` | `system/views/user/stats.html` |  |
| — | `financial` | `/financial` | `system/views/user/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `financial.accountcatalog` | `/accountcatalog` | `system/views/financial/accountcatalog.html` |  |
| ⬜ | `financial.activities` | `/activities` | `system/views/financial/activities.html` |  |
| ⬜ | `financial.budgetclassifier` | `/budgetclassifier` | `system/views/financial/budgetclassifier.html` |  |
| ⬜ | `financial.collection` | `/collection` | `` |  |
| ⬜ | `financial.collection.arching` | `/arching` | `` |  |
| ⬜ | `financial.collection.arching.archinginvoices` | `/arching/invoices` | `system/views/financial/collection/arching.invoices.html` |  |
| ⬜ | `financial.collection.arching.archingspecies` | `/arching/species` | `system/views/financial/collection/arching.species.html` |  |
| ⬜ | `financial.collection.dailyforms` | `/dailyforms` | `system/views/financial/collection/dailyforms.html` |  |
| ⬜ | `financial.collection.invoices` | `/invoices` | `system/views/financial/collection/invoices.html` |  |
| ⬜ | `financial.collection.species` | `/species` | `system/views/financial/collection/species.html` |  |
| ⬜ | `financial.contractingprocedures` | `/contractingprocedures` | `system/views/collection/contractingprocedures.html` |  |
| ⬜ | `financial.exemptpayment` | `/exemptpayment` | `system/views/financial/exemptpayment.html` |  |
| ⬜ | `financial.financialentities` | `/financialentities` | `system/views/financial/financialentities.html` |  |
| ⬜ | `financial.justificationrequirements` | `/justificationrequirements` | `system/views/collection/justificationrequirements.html` |  |
| ⬜ | `financial.processcontracts` | `/processcontracts` | `system/views/collection/processcontracts.html` |  |
| ⬜ | `financial.programs` | `/programs` | `system/views/financial/programs.html` |  |
| ⬜ | `financial.projects` | `/projects` | `system/views/financial/projects.html` |  |
| ⬜ | `financial.retentionclassifier` | `/retentionclassifier` | `system/views/financial/retentionclassifier.html` |  |
| ⬜ | `financial.subprograms` | `/subprograms` | `system/views/financial/subprograms.html` |  |
| ⬜ | `financial.typedocuments` | `/typedocuments` | `system/views/financial/typedocuments.html` |  |
| — | `login` | `/login` | `system/views/user/loginSession.html` | Contenedor del menú / inicio de sesión |
| — | `logistics` | `/logistics` | `system/views/user/tps.html` | Contenedor del menú / inicio de sesión |
| 🟡 | `logistics.archive` | `/archive` | `` | Archivo (documentos, actas); faltan series, periodos, revisiones, estanterías, cajas |
| 🟡 | `logistics.archive.boxes` | `/boxes` | `system/views/logistics/archive/boxes.html` | Archivo (documentos, actas); faltan series, periodos, revisiones, estanterías, cajas |
| 🟡 | `logistics.archive.configPeriods` | `/periods/:periodId/series/config` | `system/views/logistics/archive/configPeriods.html` | Archivo (documentos, actas); faltan series, periodos, revisiones, estanterías, cajas |
| 🟡 | `logistics.archive.detailPeriods` | `/periods/:periodId/reviews/detail` | `system/views/logistics/archive/detailPeriods.html` | Archivo (documentos, actas); faltan series, periodos, revisiones, estanterías, cajas |
| 🟡 | `logistics.archive.detailReviews` | `/reviews/:pserieId/periods/series/info` | `system/views/logistics/archive/detailReviews.html` | Archivo (documentos, actas); faltan series, periodos, revisiones, estanterías, cajas |
| 🟡 | `logistics.archive.documentation` | `/folders/documentation` | `system/views/logistics/archive/documentation.html` | Archivo (documentos, actas); faltan series, periodos, revisiones, estanterías, cajas |
| 🟡 | `logistics.archive.folders` | `/folders` | `system/views/logistics/archive/folders.html` | Archivo (documentos, actas); faltan series, periodos, revisiones, estanterías, cajas |
| 🟡 | `logistics.archive.periods` | `/periods` | `system/views/logistics/archive/periods.html` | Archivo (documentos, actas); faltan series, periodos, revisiones, estanterías, cajas |
| 🟡 | `logistics.archive.reviews` | `/reviews` | `system/views/logistics/archive/reviews.html` | Archivo (documentos, actas); faltan series, periodos, revisiones, estanterías, cajas |
| 🟡 | `logistics.archive.series` | `/series` | `system/views/logistics/archive/series.html` | Archivo (documentos, actas); faltan series, periodos, revisiones, estanterías, cajas |
| 🟡 | `logistics.archive.shelvings` | `/shelvings` | `system/views/logistics/archive/shelvings.html` | Archivo (documentos, actas); faltan series, periodos, revisiones, estanterías, cajas |
| ⬜ | `logistics.calendarTrainingroom` | `/calendar/trainingroom` | `system/views/prevention/calendar.html` | Sala de capacitaciones |
| 🟡 | `logistics.edoc` | `/edoc` | `` | Gestión documental (fase 1a) |
| 🟡 | `logistics.edoc.deleted` | `/deleted` | `system/views/logistics/edoc/edoc.html` | Gestión documental (fase 1a) |
| 🟡 | `logistics.edoc.detailEdoc` | `/:entityId/detail` | `system/views/logistics/edoc/detailEdoc.html` | Gestión documental (fase 1a) |
| 🟡 | `logistics.edoc.inbox` | `/inbox` | `system/views/logistics/edoc/edoc.html` | Gestión documental (fase 1a) |
| ⬜ | `logistics.gservices` | `/gservices` | `` | Herramientas menores / ingeniería |
| ✅ | `logistics.gservices.detailMaintenanceorder` | `/maintenances/order/:entityId/detail` | `system/views/logistics/gservices/detailMaintenanceorder.html` | Órdenes de mantenimiento |
| ✅ | `logistics.gservices.detailUnits` | `/units/:id/detail` | `system/views/logistics/gservices/detailUnits.html` | Vehículos / Bitácora de vehículos |
| ⬜ | `logistics.gservices.engineering` | `/minortools/maintenances` | `system/views/logistics/gservices/minortools.maintenance.html` | Herramientas menores / ingeniería |
| ⬜ | `logistics.gservices.engineeringEdit` | `/minortools/maintenances/:entityId/edit` | `system/views/logistics/gservices/minortools.maintenance.edit.html` | Herramientas menores / ingeniería |
| ✅ | `logistics.gservices.fuelorder` | `/fuelorder` | `system/views/logistics/gservices/fuelorder.html` | Órdenes de abastecimiento (combustible) |
| ✅ | `logistics.gservices.maintenanceorder` | `/maintenances/order` | `system/views/logistics/gservices/maintenanceorder.html` | Órdenes de mantenimiento |
| ⬜ | `logistics.gservices.minortools` | `/minortools` | `system/views/logistics/gservices/minortools.html` | Herramientas menores / ingeniería |
| ✅ | `logistics.gservices.mobilizationorder` | `/mobilization/order` | `system/views/logistics/gservices/mobilizationorder.html` | Órdenes de movilización |
| ✅ | `logistics.gservices.reportmaintenance` | `/maintenances/reports` | `system/views/logistics/gservices/reportmaintenance.html` | Informes de mantenimiento |
| ⬜ | `logistics.gservices.typetools` | `/minortools/types` | `system/views/logistics/gservices/typetools.html` | Herramientas menores / ingeniería |
| ✅ | `logistics.gservices.units` | `/units` | `system/views/logistics/gservices/units.html` | Vehículos / Bitácora de vehículos |
| ✅ | `logistics.gservices.workorder` | `/work/order` | `system/views/logistics/gservices/workorder.html` | Órdenes de trabajo |
| ⬜ | `logistics.maintenance` | `/maintenances` | `` | Revisión vehicular (checklist) |
| ✅ | `logistics.maintenance.detailMaintenances` | `/maintenances/:id` | `system/views/logistics/gservices/detailMaintenances.html` | Mantenimiento vehicular |
| ✅ | `logistics.maintenance.maintenances` | `/maintenances` | `system/views/logistics/gservices/maintenances.html` | Mantenimiento vehicular |
| ✅ | `logistics.maintenance.plansabc` | `/plansabc` | `system/views/logistics/gservices/plansabc.html` | Planes, recursos y reglas de mantenimiento |
| ✅ | `logistics.maintenance.premaintenances` | `/premaintenances` | `system/views/logistics/gservices/premaintenances.html` | Mantenimiento vehicular |
| ✅ | `logistics.maintenance.resourcesabc` | `/resourcesabc` | `system/views/logistics/gservices/resourcesabc.html` | Planes, recursos y reglas de mantenimiento |
| ✅ | `logistics.maintenance.rulesabc` | `/rulesabc` | `system/views/logistics/gservices/rulesabc.html` | Planes, recursos y reglas de mantenimiento |
| ✅ | `logistics.maintenance.supplying` | `/supplying` | `system/views/logistics/gservices/supplying.html` | Órdenes de abastecimiento |
| ⬜ | `logistics.maintenance.vehicularreview` | `/vehicularreview` | `system/views/logistics/gservices/vehicularreview.html` | Revisión vehicular (checklist) |
| ⬜ | `logistics.trainingroom` | `/trainingroom` | `system/views/logistics/trainingroom.html` | Sala de capacitaciones |
| — | `main` | `/` | `system/views/user/login.html` | Contenedor del menú / inicio de sesión |
| — | `management` | `/management` | `system/views/user/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `management.iaffairs` | `/iaffairs` | `` |  |
| ⬜ | `management.iaffairs.complaints` | `/complaints` | `system/views/management/complaints.html` |  |
| ⬜ | `management.iaffairs.detailComplaints` | `/complaints/:complaintId/detail` | `system/views/management/detailComplaints.html` |  |
| ⬜ | `management.information` | `/information` | `` |  |
| ⬜ | `management.information.checking` | `/checking` | `system/views/management/checking.html` |  |
| ⬜ | `management.information.documents` | `/documents` | `system/views/management/documents.html` |  |
| — | `planing` | `/planing` | `system/views/user/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `planing.detailPoa` | `/poa/:poaId/reforms/detail` | `system/views/planing/detailPoa.html` |  |
| ⬜ | `planing.poa` | `/poa` | `system/views/planing/poa.html` |  |
| ⬜ | `planing.programs` | `/programs` | `system/views/planing/programs.html` |  |
| — | `prevention` | `/prevention` | `system/views/user/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `prevention.glp` | `/glp` | `` |  |
| ⬜ | `prevention.glp.definitive` | `/definitive` | `system/views/prevention/glp/definitive.html` |  |
| ⬜ | `prevention.glp.detailTransport` | `/transport/:transportId/detail` | `system/views/prevention/glp/detailTransport.html` |  |
| ⬜ | `prevention.glp.feasibility` | `/feasibility` | `system/views/prevention/glp/feasibility.html` |  |
| ⬜ | `prevention.glp.resourcesglpt` | `/resourcesglpt` | `system/views/prevention/glp/resourcesglpt.html` |  |
| ⬜ | `prevention.glp.reviewTransport` | `/transport/:transportId/review` | `system/views/prevention/glp/reviewTransport.html` |  |
| ⬜ | `prevention.glp.transport` | `/transport/permits` | `system/views/prevention/glp/transport.html` |  |
| ⬜ | `prevention.inspections` | `/inspections` | `` |  |
| ⬜ | `prevention.inspections.citations` | `/citations` | `system/views/prevention/inspections/citations.html` |  |
| ⬜ | `prevention.inspections.detailInspections` | `/inspections/:id/detail` | `system/views/prevention/inspections/detailInspections.html` |  |
| ⬜ | `prevention.inspections.detailSelfprotectionsplans` | `/selfprotectionsplans/:id/detail` | `system/views/prevention/inspections/detailSelfprotectionsplans.html` |  |
| ⬜ | `prevention.inspections.extensions` | `/extensions` | `system/views/prevention/inspections/extensions.html` |  |
| ⬜ | `prevention.inspections.forms` | `/forms` | `system/views/prevention/inspections/forms.html` |  |
| ⬜ | `prevention.inspections.inspection` | `/inspections/:id/inspection` | `system/views/prevention/inspections/inspection.html` |  |
| ⬜ | `prevention.inspections.inspections` | `/inspections` | `system/views/prevention/inspections/inspections.html` |  |
| ⬜ | `prevention.inspections.newExtension` | `/:inspectionId/extensions` | `system/views/prevention/inspections/newExtension.html` |  |
| ⬜ | `prevention.inspections.preinspection` | `/inspections/:id/preinspection` | `system/views/prevention/inspections/preinspection.html` |  |
| ⬜ | `prevention.inspections.selfprotectionsplans` | `/selfprotectionsplans` | `system/views/prevention/inspections/selfprotectionsplans.html` |  |
| ⬜ | `prevention.inspections.sweeps` | `/sweeps` | `system/views/prevention/inspections/sweeps.html` |  |
| ⬜ | `prevention.migrateddefinitive` | `/migrated/definitive` | `system/views/prevention/migrated.definitive.html` |  |
| ⬜ | `prevention.migratedfeasibility` | `/migrated/feasibility` | `system/views/prevention/migrated.feasibility.html` |  |
| ⬜ | `prevention.migratedvbp` | `/migrated/vbp` | `system/views/prevention/migrated.vbp.html` |  |
| ⬜ | `prevention.mycitations` | `/profile/citations` | `system/views/prevention/profile.citations.html` |  |
| ⬜ | `prevention.myglpTransport` | `/profile/glpTransport` | `system/views/prevention/glpTransport.html` |  |
| ⬜ | `prevention.myinspections` | `/profile/inspections` | `system/views/prevention/profile.inspections.html` |  |
| ⬜ | `prevention.myplans` | `/profile/plans` | `system/views/prevention/plans.html` |  |
| ⬜ | `prevention.mytrainings` | `/profile/trainings` | `system/views/prevention/trainings.html` |  |
| ⬜ | `prevention.occasionals` | `/occasionals` | `` |  |
| ⬜ | `prevention.occasionals.calendarOccasionals` | `/calendar/occasionals` | `system/views/prevention/calendar.html` |  |
| ⬜ | `prevention.occasionals.detailOccasionals` | `/occasionals/:id/detail` | `system/views/prevention/occasionals/detailOccasionals.html` |  |
| ⬜ | `prevention.occasionals.occasionals` | `/occasionals` | `system/views/prevention/occasionals/occasionals.html` |  |
| ⬜ | `prevention.occasionals.resourcespof` | `/resourcespof` | `system/views/prevention/occasionals/resourcespof.html` |  |
| ⬜ | `prevention.occasionals.rulespof` | `/rulespof` | `system/views/prevention/occasionals/rulespof.html` |  |
| ⬜ | `prevention.officework` | `/officework` | `system/views/prevention/officework.html` |  |
| ⬜ | `prevention.trainings` | `/trainings` | `` |  |
| ⬜ | `prevention.trainings.calendarTrainings` | `/calendar` | `system/views/prevention/calendar.html` |  |
| ⬜ | `prevention.trainings.detailSimulations` | `/simulations/:id` | `system/views/prevention/trainings/detailSimulations.html` |  |
| ⬜ | `prevention.trainings.detailStands` | `/stands/:id` | `system/views/prevention/trainings/detailStands.html` |  |
| ⬜ | `prevention.trainings.detailTraining` | `/trainings/:id` | `system/views/prevention/trainings/detailTraining.html` |  |
| ⬜ | `prevention.trainings.detailVisits` | `/visits/:id` | `system/views/prevention/trainings/detailVisits.html` |  |
| ⬜ | `prevention.trainings.poll` | `/questions` | `system/views/prevention/trainings/questions.html` |  |
| ⬜ | `prevention.trainings.simulations` | `/simulations` | `system/views/prevention/trainings/simulations.html` |  |
| ⬜ | `prevention.trainings.stands` | `/stands` | `system/views/prevention/trainings/stands.html` |  |
| ⬜ | `prevention.trainings.topics` | `/topics` | `system/views/prevention/trainings/topics.html` |  |
| ⬜ | `prevention.trainings.trainers` | `/trainers` | `system/views/prevention/trainings/trainers.html` |  |
| ⬜ | `prevention.trainings.trainings` | `/trainings` | `system/views/prevention/trainings/trainings.html` |  |
| ⬜ | `prevention.trainings.visits` | `/visits` | `system/views/prevention/trainings/visits.html` |  |
| ⬜ | `prevention.usersupport` | `/usersupport` | `system/views/prevention/usersupport.html` |  |
| ⬜ | `prevention.vbp` | `/vbp` | `` |  |
| ⬜ | `prevention.vbp.detailVbp` | `/approval/:id` | `system/views/prevention/vbp/detailVbp.html` |  |
| ⬜ | `prevention.vbp.habitability` | `/habitability` | `system/views/prevention/vbp/habitability.html` |  |
| ⬜ | `prevention.vbp.modifications` | `/modifications` | `system/views/prevention/vbp/modifications.html` |  |
| ⬜ | `prevention.vbp.vbp` | `/approval` | `system/views/prevention/vbp/vbp.html` |  |
| — | `restore` | `/restore` | `system/views/user/restore.html` | Contenedor del menú / inicio de sesión |
| — | `session` | `/v3/` | `system/views/user/session.html` | Contenedor del menú / inicio de sesión |
| — | `session.e403` | `e403` | `system/views/include/main/e403.html` | Página de error |
| — | `session.e404` | `e404` | `system/views/include/main/e404.html` | Página de error |
| — | `src` | `/tps` | `system/views/user/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `src.activities` | `/activities` | `system/views/permits/activities.html` |  |
| ⬜ | `src.ciiu` | `/ciiu` | `system/views/permits/ciiu.html` |  |
| ⬜ | `src.detailActivities` | `/activities/:id` | `system/views/permits/forms.html` |  |
| ⬜ | `src.detailCiiu` | `/ciiu/:id` | `system/views/permits/forms.html` |  |
| ⬜ | `src.detailEntities` | `/entities/:entityId/detail` | `system/views/permits/detailEntities.html` |  |
| ⬜ | `src.detailLocals` | `/locals/:localId/detail` | `system/views/permits/detailLocals.html` |  |
| ⬜ | `src.detailPermits` | `/permits/:id/detail` | `system/views/permits/detailPermits.html` |  |
| ⬜ | `src.duplicates` | `/duplicates` | `system/views/permits/duplicates.html` |  |
| ⬜ | `src.entities` | `/entities` | `system/views/permits/entities.html` |  |
| ⬜ | `src.forms` | `/forms/:id` | `system/views/permits/detailForms.html` |  |
| ⬜ | `src.locals` | `/locals` | `system/views/permits/locals.html` |  |
| ⬜ | `src.mandatories` | `/mandatories` | `system/views/permits/mandatories.html` |  |
| ⬜ | `src.newPermit` | `/selfinspection/:code/new/permit` | `system/views/permits/newPermit.html` |  |
| ⬜ | `src.permits` | `/permits` | `system/views/permits/permits.html` |  |
| ⬜ | `src.requirements` | `/requirements` | `system/views/permits/requirements.html` |  |
| ⬜ | `src.selfinspections` | `/selfinspections` | `system/views/permits/selfinspections.html` |  |
| ⬜ | `src.taxes` | `/taxes` | `system/views/permits/taxes.html` |  |
| — | `subjefature` | `/subjefature` | `system/views/user/tps.html` | Contenedor del menú / inicio de sesión |
| ✅ | `subjefature.aph` | `/aph` | `` | Inventario: productos, bodegas, ingresos y egresos, existencias y kardex |
| ✅ | `subjefature.aph.inventorysupplycontrol` | `/supplycontrol/:id/inventory` | `system/views/subjefature/aph/inventorySupply.html` | Inventario: productos, bodegas, ingresos y egresos, existencias y kardex |
| ✅ | `subjefature.aph.supplies` | `/supplies` | `system/views/subjefature/aph/supplies.html` | Inventario: productos, bodegas, ingresos y egresos, existencias y kardex |
| ✅ | `subjefature.aph.suppliesstations` | `/suppliesstations` | `system/views/subjefature/aph/suppliesstations.html` | Inventario: productos, bodegas, ingresos y egresos, existencias y kardex |
| ✅ | `subjefature.aph.suppliesstock` | `/suppliesstock` | `system/views/subjefature/aph/suppliesstock.html` | Inventario: productos, bodegas, ingresos y egresos, existencias y kardex |
| ✅ | `subjefature.aph.suppliesstockstations` | `/suppliesstations/:id/stock` | `system/views/subjefature/aph/suppliesstockstations.html` | Inventario: productos, bodegas, ingresos y egresos, existencias y kardex |
| ✅ | `subjefature.aph.supplycontrol` | `/supplycontrol` | `system/views/subjefature/aph/supplycontrol.html` | Inventario: productos, bodegas, ingresos y egresos, existencias y kardex |
| ⬜ | `subjefature.binnacle` | `/binnacle` | `system/views/subjefature/binnacle.html` |  |
| 🟡 | `subjefature.causes` | `/causes` | `system/views/subjefature/causes.html` | Catálogos de partes (naturaleza/causas en migración) |
| ✅ | `subjefature.detailParts` | `/parts/:id` | `system/views/subjefature/detailParts.html` | Operaciones > Partes |
| ⬜ | `subjefature.detailTracking` | `/tracking/:id/detail` | `system/views/subjefature/detailTracking.html` |  |
| 🟡 | `subjefature.guards` | `/guards` | `system/views/subjefature/guards.html` | Pelotón de guardia desde el distributivo |
| 🟡 | `subjefature.institucionalcodes` | `/institucionalcodes` | `system/views/subjefature/institucionalcodes.html` | Catálogos de partes (naturaleza/causas en migración) |
| 🟡 | `subjefature.nature` | `/nature` | `system/views/subjefature/nature.html` | Catálogos de partes (naturaleza/causas en migración) |
| ✅ | `subjefature.parts` | `/parts` | `system/views/subjefature/parts.html` | Operaciones > Partes |
| ⬜ | `subjefature.tracking` | `/tracking` | `system/views/subjefature/tracking.html` |  |
| — | `tthh` | `/tthh` | `system/views/user/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `tthh.advances` | `/advances` | `` |  |
| ⬜ | `tthh.advances.advances` | `/advances` | `system/views/tthh/advances/advances.html` |  |
| ⬜ | `tthh.advances.banks` | `/banks` | `system/views/tthh/advances/banks.html` |  |
| ⬜ | `tthh.advances.garants` | `/garants` | `system/views/tthh/advances/garants.html` |  |
| ⬜ | `tthh.advances.parametrization` | `/parametrization` | `system/views/tthh/advances/parametrization.html` |  |
| ⬜ | `tthh.attendance` | `/attendance` | `` |  |
| ⬜ | `tthh.attendance.absences` | `/absences` | `system/views/tthh/attendance/absences.html` |  |
| ⬜ | `tthh.attendance.arrears` | `/arrears` | `system/views/tthh/attendance/arrears.html` |  |
| ⬜ | `tthh.attendance.biometriccodes` | `/biometriccodes` | `system/views/tthh/attendance/biometriccodes.html` |  |
| ⬜ | `tthh.attendance.biometricmarkings` | `/biometricperiod/:id/markings` | `system/views/tthh/attendance/biometricmarkings.html` |  |
| ⬜ | `tthh.attendance.biometricnomarkings` | `/biometricperiod/:id/nomarkings` | `system/views/tthh/attendance/biometricnomarkings.html` |  |
| ⬜ | `tthh.attendance.biometricperiods` | `/biometricperiods` | `system/views/tthh/attendance/biometricperiods.html` |  |
| ⬜ | `tthh.attendance.biometricstaffnomarkings` | `/biometricperiod/:id/staff/:staffId/nomarkings` | `system/views/tthh/attendance/biometricstaffnomarkings.html` |  |
| ⬜ | `tthh.attendance.ranches` | `/ranches` | `system/views/tthh/attendance/ranches.html` |  |
| ⬜ | `tthh.attendance.staffnomarkings` | `/biometricperiod/:id/staff/nomarkings` | `system/views/tthh/attendance/staffnomarkings.html` |  |
| ⬜ | `tthh.candidates` | `/candidates` | `system/views/tthh/candidates.html` |  |
| ⬜ | `tthh.detailCandidates` | `/candidates/:id` | `system/views/tthh/detailCandidates.html` |  |
| ⬜ | `tthh.institution` | `/institution` | `` |  |
| ⬜ | `tthh.institution.calendar` | `/calendar` | `system/views/tthh/calendar.html` |  |
| ✅ | `tthh.institution.detailStations` | `/stations/:id` | `system/views/tthh/institution/detailStations.html` | Operaciones > Estaciones y unidades |
| ⬜ | `tthh.institution.emergency` | `/emergency` | `system/views/tthh/emergency.html` |  |
| ⬜ | `tthh.institution.events` | `/events` | `system/views/tthh/events.html` |  |
| ⬜ | `tthh.institution.holidays` | `/holidays` | `system/views/tthh/holidays.html` |  |
| 🟡 | `tthh.institution.jobs` | `/jobs` | `system/views/tthh/institution/jobs.html` | Puestos y direcciones importados; sin pantalla |
| 🟡 | `tthh.institution.leaderships` | `/leaderships` | `system/views/tthh/institution/leaderships.html` | Puestos y direcciones importados; sin pantalla |
| ✅ | `tthh.institution.stations` | `/stations` | `system/views/tthh/institution/stations.html` | Operaciones > Estaciones y unidades |
| ⬜ | `tthh.institution.system` | `/system` | `system/views/tthh/institution/system.html` |  |
| ⬜ | `tthh.institution.wineries` | `/wineries` | `system/views/tthh/institution/wineries.html` |  |
| ⬜ | `tthh.medical` | `/md` | `` |  |
| ⬜ | `tthh.medical.cie` | `/cie` | `system/views/tthh/md/cie.html` |  |
| ⬜ | `tthh.medical.detailMedicalhistories` | `/medicalhistories/:id` | `system/views/tthh/md/detailMedicalhistories.html` |  |
| ⬜ | `tthh.medical.editMedicalConsultation` | `/medicalconsultations/edit/:entityId` | `system/views/tthh/md/newMedicalConsultation.html` |  |
| ⬜ | `tthh.medical.inventoryMedicines` | `/supplies/inventory` | `system/views/tthh/md/inventoryMedicines.html` |  |
| ⬜ | `tthh.medical.medicalconsultations` | `/medicalconsultations` | `system/views/tthh/md/medicalconsultations.html` |  |
| ⬜ | `tthh.medical.medicalhistories` | `/medicalhistories` | `system/views/tthh/md/medicalhistories.html` |  |
| ⬜ | `tthh.medical.medicalprescriptions` | `/medicalprescriptions` | `system/views/tthh/md/medicalprescriptions.html` |  |
| ⬜ | `tthh.medical.medicalrest` | `/medicalrest` | `system/views/tthh/md/medicalrest.html` |  |
| ⬜ | `tthh.medical.newMedicalConsultation` | `/medicalconsultations/new/:historyId` | `system/views/tthh/md/newMedicalConsultation.html` |  |
| ⬜ | `tthh.medical.recipientsrest` | `/medicalrest/recipients` | `system/views/tthh/md/medicalrest.recipients.html` |  |
| ⬜ | `tthh.medical.supplies` | `/supplies` | `system/views/tthh/md/supplies.html` |  |
| ✅ | `tthh.operationalStaff` | `/operational/staff` | `` | Operaciones > Distributivo |
| ✅ | `tthh.operationalStaff.distribution` | `/distribution` | `system/views/tthh/distribution.html` | Operaciones > Distributivo |
| ✅ | `tthh.operationalStaff.distributionSetting` | `/distribution/:distributionId/setting` | `system/views/tthh/distribution.setting.html` | Operaciones > Distributivo |
| ✅ | `tthh.operationalStaff.platoons` | `/platoons` | `system/views/tthh/platoons.html` | Operaciones > Distributivo |
| ✅ | `tthh.operationalStaff.platoonsStaff` | `/platoons/staff` | `system/views/tthh/platoonsStaff.html` | Operaciones > Distributivo |
| ⬜ | `tthh.settings` | `/settings` | `` |  |
| ⬜ | `tthh.settings.activities` | `/activities` | `system/views/tthh/settings/activities.html` |  |
| ⬜ | `tthh.settings.competences` | `/competences` | `system/views/tthh/settings/competences.html` |  |
| ⬜ | `tthh.settings.occupationalgroups` | `/occupationalgroups` | `system/views/tthh/settings/occupationalgroups.html` |  |
| ⬜ | `tthh.settings.ratings` | `/ratings` | `system/views/admin/resources/ratings.html` |  |
| ⬜ | `tthh.settings.regulations` | `/regulations` | `system/views/tthh/settings/regulations.html` |  |
| ⬜ | `tthh.settings.typeactions` | `/typeactions` | `system/views/tthh/settings/typeactions.html` |  |
| ⬜ | `tthh.settings.typeadvances` | `/typeadvances` | `system/views/tthh/settings/typeadvances.html` |  |
| ⬜ | `tthh.settings.typecontracts` | `/typecontracts` | `system/views/tthh/settings/typecontracts.html` |  |
| ⬜ | `tthh.settings.workdays` | `/workdays` | `system/views/tthh/settings/workdays.html` |  |
| ⬜ | `tthh.sos` | `/sos` | `` |  |
| ⬜ | `tthh.sos.fireextinguisher` | `/fireextinguisher` | `` |  |
| ⬜ | `tthh.sos.fireextinguisher.inspections` | `/inspections` | `system/views/tthh/sos/fireextinguisher/inspections.html` |  |
| ⬜ | `tthh.sos.fireextinguisher.list` | `/list` | `system/views/tthh/sos/fireextinguisher/list.html` |  |
| ⬜ | `tthh.sos.fireextinguisher.reviews` | `/inspection/:inspectionId/reviews/edition` | `system/views/tthh/sos/fireextinguisher/reviews.html` |  |
| ⬜ | `tthh.sos.psychosocial` | `/psychosocial` | `` |  |
| ⬜ | `tthh.sos.psychosocial.detailEvaluations` | `/evaluations/:entityId/detail` | `system/views/tthh/sos/psychosocial/detailEvaluations.html` |  |
| ⬜ | `tthh.sos.psychosocial.evaluations` | `/evaluations` | `system/views/tthh/sos/psychosocial/evaluations.html` |  |
| ⬜ | `tthh.sos.psychosocial.forms` | `/forms` | `system/views/tthh/sos/psychosocial/forms.html` |  |
| ⬜ | `tthh.sos.psychosocial.questions` | `/questions` | `system/views/tthh/sos/psychosocial/questions.html` |  |
| ⬜ | `tthh.sos.psychosocial.questionsForms` | `/forms/:entityId/questions` | `system/views/tthh/sos/psychosocial/forms.questions.html` |  |
| ⬜ | `tthh.sos.psychosocial.ratings` | `/ratings` | `system/views/tthh/sos/psychosocial/ratings.html` |  |
| ⬜ | `tthh.sos.psychosocial.sectionsForms` | `/forms/:entityId/sections` | `system/views/tthh/sos/psychosocial/forms.sections.html` |  |
| ⬜ | `tthh.sos.vrescue` | `/vrescue` | `` |  |
| ⬜ | `tthh.sos.vrescue.damageforms` | `/damageforms` | `system/views/tthh/sos/vrescue/damageforms.html` |  |
| ⬜ | `tthh.sos.vrescue.detailEquipments` | `/equipments/:equipmentId/detail` | `system/views/tthh/sos/vrescue/detailEquipments.html` |  |
| ⬜ | `tthh.sos.vrescue.equipmentUsage` | `/equipments/:equipmentId/form/:formId/usage` | `system/views/tthh/sos/vrescue/equipmentusage.html` |  |
| ⬜ | `tthh.sos.vrescue.equipmentUsagedition` | `/equipments/:equipmentId/form/:formId/usage/:entityId/edition` | `system/views/tthh/sos/vrescue/equipmentusage.html` |  |
| ⬜ | `tthh.sos.vrescue.equipmentcategories` | `/categories/equipments` | `system/views/tthh/sos/vrescue/equipmentcategories.html` |  |
| ⬜ | `tthh.sos.vrescue.equipments` | `/equipments` | `system/views/tthh/sos/vrescue/equipments.html` |  |
| ⬜ | `tthh.sos.vrescue.sectionsForms` | `/damageforms/:entityId/sections` | `system/views/tthh/sos/vrescue/forms.sections.html` |  |
| ⬜ | `tthh.sos.vrescue.verticalrescue` | `/verticalrecue` | `system/views/tthh/sos/vrescue/verticalrescue.html` |  |
| ⬜ | `tthh.sos.waterfall` | `/waterfall` | `` |  |
| ⬜ | `tthh.sos.waterfall.filters` | `/filters` | `system/views/tthh/sos/waterfall/filters.html` |  |
| ⬜ | `tthh.sos.waterfall.waterfall` | `/usage` | `system/views/tthh/sos/waterfall/waterfall.html` |  |
| ⬜ | `tthh.staff` | `/staff` | `` |  |
| ⬜ | `tthh.staff.delegations` | `/delegations` | `system/views/tthh/delegations.html` |  |
| ⬜ | `tthh.staff.detailPerformances` | `/performances/:id` | `system/views/tthh/detailPerformances.html` |  |
| 🟡 | `tthh.staff.detailStaff` | `/staff/:id/detail` | `system/views/tthh/detailStaff.html` | Personal importado (vista en funciones); sin pantalla de ficha |
| ✅ | `tthh.staff.operators` | `/operators` | `system/views/tthh/operators.html` | Operadores |
| ⬜ | `tthh.staff.performances` | `/performances` | `system/views/tthh/performances.html` |  |
| ⬜ | `tthh.staff.performancesPersonal` | `/staff/performances/:personalId` | `system/views/tthh/performancesPersonal.html` |  |
| ⬜ | `tthh.staff.sanctions` | `/sanctions` | `system/views/tthh/sanctions.html` |  |
| 🟡 | `tthh.staff.staff` | `/staff` | `system/views/tthh/staff.html` | Personal importado (vista en funciones); sin pantalla de ficha |
| ⬜ | `tthh.staff.staffactions` | `/staffactions` | `system/views/tthh/staffactions.html` |  |
| ⬜ | `tthh.staffInfo` | `/staffInfo` | `` |  |
| ⬜ | `tthh.staffInfo.academicTraining` | `/academicTraining` | `system/views/tthh/academicTraining.html` |  |
| ⬜ | `tthh.staffInfo.affidavits` | `/affidavits` | `system/views/tthh/affidavits.html` |  |
| ⬜ | `tthh.staffInfo.awards` | `/awards` | `system/views/tthh/awards.html` |  |
| ⬜ | `tthh.staffInfo.coursescompleted` | `/coursescompleted` | `system/views/tthh/coursescompleted.html` |  |
| ⬜ | `tthh.staffInfo.dailyactivities` | `/dailyactivities` | `system/views/tthh/dailyactivities.html` |  |
| ⬜ | `tthh.staffInfo.employments` | `/employments` | `system/views/tthh/employments.html` |  |
| ⬜ | `tthh.staffInfo.familiars` | `/familiars` | `system/views/tthh/familiars.html` |  |
| ⬜ | `tthh.staffInfo.roadmap` | `/roadmap` | `system/views/tthh/roadmap.html` |  |
| ⬜ | `tthh.surveys` | `/surveys` | `` |  |
| ⬜ | `tthh.surveys.detailEvaluations` | `/evaluations/:id/detail` | `system/views/tthh/surveys/detailEvaluations.html` |  |
| ⬜ | `tthh.surveys.evaluations` | `/evaluations` | `system/views/tthh/surveys/evaluations.html` |  |
| ⬜ | `tthh.surveys.forms` | `/forms` | `system/views/admin/resources/forms.html` |  |
| ⬜ | `tthh.surveys.sectionsForms` | `/forms/:entityId/sections` | `system/views/admin/resources/forms.sections.html` |  |
| 🟡 | `tthh.vacations` | `/vacations` | `` | Solo ajuste de saldo de vacaciones (API) |
| 🟡 | `tthh.vacations.detailVacations` | `/vacations/:staffId/detail` | `system/views/tthh/vacations/detailVacations.html` | Solo ajuste de saldo de vacaciones (API) |
| 🟡 | `tthh.vacations.generated` | `/generated` | `system/views/tthh/vacations/vacations.html` | Solo ajuste de saldo de vacaciones (API) |
| 🟡 | `tthh.vacations.requestedpermissions` | `/requestedpermissions` | `system/views/tthh/vacations/requestedpermissions.html` | Solo ajuste de saldo de vacaciones (API) |
| 🟡 | `tthh.vacations.requestedvacations` | `/requestedvacations` | `system/views/tthh/vacations/requestedvacations.html` | Solo ajuste de saldo de vacaciones (API) |

## Portal operativo de Subjefatura (subjefatura/) — 30 pantallas

| Estado | Pantalla (state) | URL | Vista | Equivalente / nota |
|---|---|---|---|---|
| — | `main` | `/` | `app/src/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| — | `main` | `/` | `subjefatura/views/main/login.html` | Contenedor del menú / inicio de sesión |
| ✅ | `main.aphsupplies` | `aph/supplies` | `subjefatura/views/module/aphsupplies.html` | Inventario > Existencias |
| ⬜ | `main.binnacle` | `binnacle` | `app/src/views/subjefature/binnacle.html` |  |
| ✅ | `main.detailPart` | `part/:id/view` | `subjefatura/views/module/newPart.html` | Operaciones > Partes |
| — | `main.e403` | `e403` | `app/src/views/main/e403.html` | Página de error |
| — | `main.e404` | `e404` | `app/src/views/main/e404.html` | Página de error |
| 🟡 | `main.fuelvouchers` | `fuelvouchers` | `subjefatura/views/module/fuelorder.html` | Órdenes de abastecimiento (sin vista operativa propia) |
| 🟡 | `main.guards` | `guards` | `subjefatura/views/module/guards.html` | Pelotón de guardia |
| ✅ | `main.newPart` | `parts/new/:key` | `subjefatura/views/module/newPart.html` | Operaciones > Partes |
| ✅ | `main.newPart.draft` | `/draft` | `subjefatura/views/module/newPart.step1.html` | Operaciones > Partes |
| ✅ | `main.newPart.step1` | `/step1/:entityId` | `subjefatura/views/module/newPart.step1.html` | Operaciones > Partes |
| ✅ | `main.newPart.step2` | `/step2/:entityId` | `subjefatura/views/module/newPart.step2.html` | Operaciones > Partes |
| ✅ | `main.newPart.step3` | `/step3/:entityId` | `subjefatura/views/module/newPart.step3.html` | Operaciones > Partes |
| ✅ | `main.parts` | `parts` | `app/src/views/subjefature/parts.html` | Operaciones > Partes |
| ⬜ | `main.tracking` | `tracking` | `app/src/views/subjefature/tracking.html` |  |
| — | `msg` | `/:msg` | `subjefatura/views/main/login.html` | Contenedor del menú / inicio de sesión |
| — | `records` | `/records/` | `app/src/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `records.binnacle` | `binnacle` | `app/src/views/subjefature/binnacle.html` |  |
| ⬜ | `records.calendar` | `calendar` | `subjefatura/views/module/calendar.html` |  |
| ✅ | `records.detailStations` | `/stations/:id/detail` | `subjefatura/views/module/detailStations.html` | Estaciones / Distributivo |
| ✅ | `records.detailUnits` | `/units/:id/detail` | `subjefatura/views/module/detailUnits.html` | Estaciones / Distributivo |
| ✅ | `records.distribution` | `distribution` | `subjefatura/views/module/distribution.html` | Estaciones / Distributivo |
| 🟡 | `records.fuelvouchers` | `fuelvouchers` | `subjefatura/views/module/fuelorder.html` | Órdenes de abastecimiento (sin vista operativa propia) |
| 🟡 | `records.guards` | `guards` | `subjefatura/views/module/guards.html` | Pelotón de guardia |
| ✅ | `records.parts` | `parts` | `app/src/views/subjefature/parts.html` | Operaciones > Partes |
| ✅ | `records.stations` | `stations` | `subjefatura/views/module/stations.html` | Estaciones / Distributivo |
| ⬜ | `records.tracking` | `tracking` | `app/src/views/subjefature/tracking.html` |  |
| ✅ | `records.units` | `units` | `subjefatura/views/module/units.html` | Estaciones / Distributivo |
| — | `session` | `/` | `app/src/views/main/session.html` | Contenedor del menú / inicio de sesión |

## Portal del servidor (tthh/) — 52 pantallas

| Estado | Pantalla (state) | URL | Vista | Equivalente / nota |
|---|---|---|---|---|
| — | `administrative` | `/administrative/` | `app/src/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| 🟡 | `administrative.archive` | `archive` | `tthh/views/module/administrative/archive.html` | Archivo |
| 🟡 | `administrative.edocumentation` | `edocumentation/inbox` | `tthh/views/module/administrative/edocumentation.html` | Gestión documental (bandeja, redactar) |
| 🟡 | `administrative.edocumentationCompose` | `edocumentation/compose/new/:entityId/draft` | `tthh/views/module/administrative/edocumentation.compose.html` | Gestión documental (bandeja, redactar) |
| 🟡 | `administrative.edocumentationDetail` | `edocumentation/:entityId/detail` | `tthh/views/module/administrative/detailEdoc.html` | Gestión documental (bandeja, redactar) |
| 🟡 | `administrative.fuelvouchers` | `fuelvouchers` | `tthh/views/module/administrative/fuelorder.html` | Órdenes de abastecimiento |
| ⬜ | `administrative.trainingroom` | `trainingroom` | `tthh/views/module/administrative/trainingroom.html` | Portal del servidor (autoservicio) |
| ⬜ | `administrative.trainingroomCalendar` | `trainingroom/calendar` | `tthh/views/module/administrative/trainingroom.calendar.html` | Portal del servidor (autoservicio) |
| — | `financial` | `/financial/` | `app/src/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `financial.advances` | `advances` | `tthh/views/module/tthh/advances.html` | Portal del servidor (autoservicio) |
| ⬜ | `financial.detailProcesscontracts` | `processcontracts/:id` | `tthh/views/module/detailProcesscontracts.html` | Portal del servidor (autoservicio) |
| ⬜ | `financial.processcontracts` | `processcontracts` | `tthh/views/module/processcontracts.html` | Portal del servidor (autoservicio) |
| — | `leadership` | `/leadership` | `app/src/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `leadership.academictraining` | `/academictraining/:leadershipId` | `tthh/views/module/leadership/academictraining.html` | Portal del servidor (autoservicio) |
| ⬜ | `leadership.dailyactivities` | `/dailyactivities/:leadershipId` | `tthh/views/module/leadership/dailyactivities.html` | Portal del servidor (autoservicio) |
| 🟡 | `leadership.driverslicenses` | `/driverslicenses/:leadershipId` | `tthh/views/module/leadership/driverslicenses.html` | Operadores (licencias) |
| ⬜ | `leadership.requestedpermissions` | `/request/permissions` | `tthh/views/module/leadership/requestedpermissions.html` | Portal del servidor (autoservicio) |
| ⬜ | `leadership.requestedvacations` | `/request/vacations` | `tthh/views/module/leadership/requestedvacations.html` | Portal del servidor (autoservicio) |
| ⬜ | `leadership.roadmap` | `/roadmap/:leadershipId` | `tthh/views/module/leadership/roadmap.html` | Portal del servidor (autoservicio) |
| ⬜ | `leadership.staff` | `/staff/:leadershipId` | `tthh/views/module/leadership/staff.html` | Portal del servidor (autoservicio) |
| — | `main` | `/` | `app/src/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| — | `main` | `/` | `tthh/views/main/login.html` | Contenedor del menú / inicio de sesión |
| — | `main.e403` | `e403` | `app/src/views/main/e403.html` | Página de error |
| — | `main.e404` | `e404` | `app/src/views/main/e404.html` | Página de error |
| — | `profile` | `/profile/` | `app/src/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `profile.affidavits` | `affidavits` | `tthh/views/module/profile/affidavits.html` | Portal del servidor (autoservicio) |
| ⬜ | `profile.awards` | `awards` | `tthh/views/module/profile/awards.html` | Portal del servidor (autoservicio) |
| ⬜ | `profile.banks` | `banks` | `tthh/views/module/profile/banks.html` | Portal del servidor (autoservicio) |
| 🟡 | `profile.driverslicenses` | `driverslicenses` | `tthh/views/module/profile/driverslicenses.html` | Operadores (licencias) |
| ⬜ | `profile.employments` | `employments` | `tthh/views/module/profile/employments.html` | Portal del servidor (autoservicio) |
| ⬜ | `profile.familiars` | `familiars` | `tthh/views/module/profile/familiars.html` | Portal del servidor (autoservicio) |
| ⬜ | `profile.profile` | `data` | `tthh/views/module/profile/profile.html` | Portal del servidor (autoservicio) |
| ⬜ | `profile.titles` | `titles` | `tthh/views/module/profile/titles.html` | Portal del servidor (autoservicio) |
| ⬜ | `profile.trainings` | `trainings` | `tthh/views/module/profile/trainings.html` | Portal del servidor (autoservicio) |
| — | `requested` | `/requested/:msgId/` | `tthh/views/main/login.html` | Contenedor del menú / inicio de sesión |
| — | `restore` | `/restore/` | `tthh/views/main/restore.html` | Contenedor del menú / inicio de sesión |
| — | `session` | `/` | `app/src/views/main/session.html` | Contenedor del menú / inicio de sesión |
| — | `tthh` | `/tthh/` | `app/src/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `tthh.calendar` | `calendar` | `tthh/views/module/tthh/calendar.html` | Portal del servidor (autoservicio) |
| ⬜ | `tthh.dailyactivities` | `dailyactivities` | `tthh/views/module/tthh/dailyactivities.html` | Portal del servidor (autoservicio) |
| ⬜ | `tthh.medicalcertificates` | `medicalcertificates` | `tthh/views/module/tthh/medicalcertificates.html` | Portal del servidor (autoservicio) |
| ⬜ | `tthh.newPermission` | `new/permission` | `tthh/views/module/tthh/newPermission.html` | Portal del servidor (autoservicio) |
| ⬜ | `tthh.newVacation` | `new/vacation` | `tthh/views/module/tthh/newVacation.html` | Portal del servidor (autoservicio) |
| ⬜ | `tthh.performance` | `performance` | `tthh/views/module/tthh/performance.html` | Portal del servidor (autoservicio) |
| ⬜ | `tthh.permissions` | `permissions` | `tthh/views/module/tthh/permissions.html` | Portal del servidor (autoservicio) |
| ⬜ | `tthh.psychosocialEvaluations` | `psychosocial/evaluations` | `tthh/views/module/tthh/psychosocialEvaluations.html` | Portal del servidor (autoservicio) |
| ⬜ | `tthh.psychosocialTest` | `psychosocial/evaluations/:evaluationId/test/:staffId/session` | `tthh/views/module/tthh/psychosocialTest.html` | Portal del servidor (autoservicio) |
| ⬜ | `tthh.roadmap` | `roadmap` | `tthh/views/module/tthh/roadmap.html` | Portal del servidor (autoservicio) |
| ⬜ | `tthh.sanctions` | `sanctions` | `tthh/views/module/tthh/sanctions.html` | Portal del servidor (autoservicio) |
| ⬜ | `tthh.surveyTest` | `surveys/evaluation/:evaluationId/test/:testId/session/:staffId` | `tthh/views/module/tthh/surveyTest.html` | Portal del servidor (autoservicio) |
| ⬜ | `tthh.surveys` | `surveys` | `tthh/views/module/tthh/surveys.html` | Portal del servidor (autoservicio) |
| ⬜ | `tthh.vacations` | `vacations` | `tthh/views/module/tthh/vacations.html` | Portal del servidor (autoservicio) |

## Portal ciudadano de Prevención (prevencion/) — 59 pantallas

| Estado | Pantalla (state) | URL | Vista | Equivalente / nota |
|---|---|---|---|---|
| — | `entity` | `/entity/` | `prevencion/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `entity.profile` | `profile/` | `prevencion/views/module/profile/profile.html` | Portal ciudadano de prevención |
| ⬜ | `entity.staff` | `staff/` | `prevencion/views/module/profile/staff.html` | Portal ciudadano de prevención |
| — | `glp` | `/lpg/` | `prevencion/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `glp.definitive` | `definitive/` | `prevencion/views/module/glp/definitive.html` | Portal ciudadano de prevención |
| ⬜ | `glp.feasibility` | `feasibility/` | `prevencion/views/module/glp/feasibility.html` | Portal ciudadano de prevención |
| ⬜ | `glp.glpTransport` | `glpTransport/` | `prevencion/views/module/glp/glpTransport.html` | Portal ciudadano de prevención |
| — | `info` | `/info/` | `prevencion/views/main/session.html` | Contenedor del menú / inicio de sesión |
| — | `info.terms` | `terms/` | `prevencion/views/module/profile/terms.html` | Términos de uso |
| — | `main` | `/` | `prevencion/views/main/login.html` | Contenedor del menú / inicio de sesión |
| — | `permits` | `/permits/` | `prevencion/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `permits.covid19` | `economicActivities/:id/biosecurity/covid19/` | `prevencion/views/module/biosecurity/covid19.html` | Portal ciudadano de prevención |
| ⬜ | `permits.detailEconomicActivities` | `economicActivities/:localId/` | `prevencion/views/module/permits/detailEconomicActivities.html` | Portal ciudadano de prevención |
| ⬜ | `permits.economicActivities` | `economicActivities/` | `prevencion/views/module/permits/economicActivities.html` | Portal ciudadano de prevención |
| ⬜ | `permits.editSelfProtection` | `selfProtection/plans/:planId/` | `prevencion/views/module/permits/editSelfProtection.html` | Portal ciudadano de prevención |
| ⬜ | `permits.editSelfProtection.step10` | `plan/:planId/step10/responsible/` | `prevencion/views/include/autoProteccion/selfProtection.step10.html` | Portal ciudadano de prevención |
| ⬜ | `permits.editSelfProtection.step11` | `plan/:planId/step11/emergency/` | `prevencion/views/include/autoProteccion/selfProtection.step11.html` | Portal ciudadano de prevención |
| ⬜ | `permits.editSelfProtection.step3` | `step3/factors/` | `prevencion/views/include/autoProteccion/selfProtection.step3.html` | Portal ciudadano de prevención |
| ⬜ | `permits.editSelfProtection.step4` | `plan/:planId/step4/meseri/` | `prevencion/views/include/autoProteccion/selfProtection.step4.html` | Portal ciudadano de prevención |
| ⬜ | `permits.editSelfProtection.step5` | `plan/:planId/step5/prevention/` | `prevencion/views/include/autoProteccion/selfProtection.step5.html` | Portal ciudadano de prevención |
| ⬜ | `permits.editSelfProtection.step6` | `plan/:planId/step6/maintenance/` | `prevencion/views/include/autoProteccion/selfProtection.step6.html` | Portal ciudadano de prevención |
| ⬜ | `permits.editSelfProtection.step7` | `plan/:planId/step7/protocol/alert/` | `prevencion/views/include/autoProteccion/selfProtection.step7.html` | Portal ciudadano de prevención |
| ⬜ | `permits.editSelfProtection.step8` | `plan/:planId/step8/protocol/action/` | `prevencion/views/include/autoProteccion/selfProtection.step8.html` | Portal ciudadano de prevención |
| ⬜ | `permits.editSelfProtection.step9` | `plan/:planId/step9/evacuation/` | `prevencion/views/include/autoProteccion/selfProtection.step9.html` | Portal ciudadano de prevención |
| ⬜ | `permits.editSelfProtection.stepSingle` | `plan/:planId/step/complete/` | `prevencion/views/include/autoProteccion/selfProtection.stepSingle.html` | Portal ciudadano de prevención |
| ⬜ | `permits.editSelfProtection.stepSingleAnnexxes` | `plan/:planId/step/annexxes/complete/` | `prevencion/views/include/autoProteccion/selfProtection.stepSingle.annexxes.html` | Portal ciudadano de prevención |
| ⬜ | `permits.occasionals` | `occasionals/` | `prevencion/views/module/permits/occasionals.html` | Portal ciudadano de prevención |
| ⬜ | `permits.selfInspection` | `economicActivities/:localId/` | `prevencion/views/module/permits/selfInspection.html` | Portal ciudadano de prevención |
| ⬜ | `permits.selfInspection.step1` | `step1/account/` | `prevencion/views/include/autoInspeccion/selfInspection.step1.html` | Portal ciudadano de prevención |
| ⬜ | `permits.selfInspection.step2` | `step2/information/` | `prevencion/views/include/autoInspeccion/selfInspection.step2.html` | Portal ciudadano de prevención |
| ⬜ | `permits.selfInspection.step3` | `step3/requirements/` | `prevencion/views/include/autoInspeccion/selfInspection.step3.html` | Portal ciudadano de prevención |
| ⬜ | `permits.selfProtection` | `selfProtection/economicActivities/:localId/` | `prevencion/views/module/permits/selfProtection.html` | Portal ciudadano de prevención |
| ⬜ | `permits.selfProtection.step1` | `edit/step1/` | `prevencion/views/include/autoProteccion/selfProtection.step1.html` | Portal ciudadano de prevención |
| ⬜ | `permits.selfProtection.step2` | `plans/step2/` | `prevencion/views/include/autoProteccion/selfProtection.step2.html` | Portal ciudadano de prevención |
| ⬜ | `permits.selfProtectionPlans` | `selfProtectionPlans/` | `prevencion/views/module/permits/selfProtectionPlans.html` | Portal ciudadano de prevención |
| — | `prevention` | `/prevention/` | `prevencion/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `prevention.extensions` | `extensions/` | `prevencion/views/module/prevention/extensions.html` | Portal ciudadano de prevención |
| ⬜ | `prevention.inspections` | `inspections/` | `prevencion/views/module/prevention/inspections.html` | Portal ciudadano de prevención |
| — | `requested` | `/requested/:msgId/` | `prevencion/views/main/login.html` | Contenedor del menú / inicio de sesión |
| — | `restore` | `/restore/` | `prevencion/views/main/restore.html` | Contenedor del menú / inicio de sesión |
| — | `session` | `/` | `prevencion/views/main/session.html` | Contenedor del menú / inicio de sesión |
| — | `session.e401` | `/e401` | `prevencion/views/main/e401.html` | Página de error |
| — | `signup` | `/signup/` | `prevencion/views/main/signup.html` | Contenedor del menú / inicio de sesión |
| — | `signup_new` | `/signup_new/` | `prevencion/views/main/signup_new.html` | Contenedor del menú / inicio de sesión |
| — | `training` | `/trainings/` | `prevencion/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `training.calendar` | `calendar/:entity/` | `prevencion/views/module/trainings/calendar.html` | Portal ciudadano de prevención |
| ⬜ | `training.detailTraining` | `trainings/:id/` | `prevencion/views/module/trainings/detailTraining.html` | Portal ciudadano de prevención |
| ⬜ | `training.newSimulation` | `calendar/simulation/:date/` | `prevencion/views/module/trainings/newSimulation.html` | Portal ciudadano de prevención |
| ⬜ | `training.newStand` | `calendar/stands/:date/` | `prevencion/views/module/trainings/newStand.html` | Portal ciudadano de prevención |
| ⬜ | `training.newTraining` | `calendar/training/:date/` | `prevencion/views/module/trainings/newTraining.html` | Portal ciudadano de prevención |
| ⬜ | `training.newVisit` | `calendar/visit/:date/` | `prevencion/views/module/trainings/newVisit.html` | Portal ciudadano de prevención |
| ⬜ | `training.simulations` | `simulations/` | `prevencion/views/module/trainings/simulations.html` | Portal ciudadano de prevención |
| ⬜ | `training.stands` | `stands/` | `prevencion/views/module/trainings/stands.html` | Portal ciudadano de prevención |
| ⬜ | `training.trainings` | `trainings/` | `prevencion/views/module/trainings/trainings.html` | Portal ciudadano de prevención |
| ⬜ | `training.visits` | `visits/` | `prevencion/views/module/trainings/visits.html` | Portal ciudadano de prevención |
| — | `vbp` | `/building/` | `prevencion/views/main/tps.html` | Contenedor del menú / inicio de sesión |
| ⬜ | `vbp.habitability` | `habitability/` | `prevencion/views/module/building/habitability.html` | Portal ciudadano de prevención |
| ⬜ | `vbp.modifications` | `modifications/` | `prevencion/views/module/building/modifications.html` | Portal ciudadano de prevención |
| ⬜ | `vbp.plans` | `vbp/` | `prevencion/views/module/building/vbp.html` | Portal ciudadano de prevención |

