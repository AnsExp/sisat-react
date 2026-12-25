<?php

/*
|--------------------------------------------------------------------------
| Diccionario de permisos del sistema
|--------------------------------------------------------------------------
|
| Todo lo que un usuario puede hacer en una empresa, con el formato
| "acción.recurso". Los permisos son comunes a todas las empresas; los
| roles que los reciben se asignan al usuario en cada empresa. El
| superadministrador no necesita permisos: puede hacerlo todo.
|
| No se incluyen las acciones que tiene cualquier usuario: su propio perfil
| y seguridad (settings) y cambiar de empresa entre las que tiene asignadas.
|
*/

return [
    // Panel principal de la empresa actual.
    'read.dashboard',

    // Auditoría: escrituras en la base de datos de la empresa actual. Por
    // ahora sin rol: solo el superadministrador.
    'read.audit-logs',

    // Datos y logo de la empresa actual (/info).
    'read.company-info',
    'update.company-info',

    // Plan Anual de Salud en el Trabajo en PDF (desde /info y /sisat).
    'read.annual-plan',

    // Administración de empresas (/companies).
    'read.companies',
    'store.companies',
    'update.companies',
    'destroy.companies',

    // Áreas de trabajo y sus puestos.
    'read.workspaces',
    'store.workspaces',
    'update.workspaces',
    'destroy.workspaces',
    'store.positions',
    'update.positions',
    'destroy.positions',

    // Empleados: lista, ficha, dashboard e importación.
    'read.employees',
    'store.employees',
    'update.employees',
    'destroy.employees',
    'import.employees',
    'dashboard.employees',
    // Subir documentos a la ficha. Los tipos médicos piden además
    // read.medical-documents, y la evidencia de ausentismo, store.absences.
    'store.employee-documents',

    // Datos de salud del empleado. Las constantes vitales (peso, talla, etc.)
    // se registran en cada FEMO, no en la ficha.
    'read.employee-vulnerabilities',
    'update.employee-vulnerabilities',

    // Grupos vulnerables: catálogo, dashboard y empleados por grupo.
    'read.vulnerability-groups',

    // Días festivos: cada empresa administra los suyos. Los de todas las
    // empresas se cargan con HolidaySeeder y no se cambian desde la vista.
    'read.holidays',
    'store.holidays',
    'update.holidays',
    'destroy.holidays',

    // Ausentismo.
    'read.absences',
    'store.absences',
    'update.absences',
    'destroy.absences',

    // Dispensario: atenciones médicas, con diagnóstico (datos de salud).
    'read.dispensary-cares',
    'store.dispensary-cares',
    'update.dispensary-cares',
    'destroy.dispensary-cares',

    // Botiquín: medicamentos, su stock y su kardex. update también registra
    // los movimientos (ingresos, salidas y ajustes).
    'read.medical-kits',
    'store.medical-kits',
    'update.medical-kits',

    // Matriz de riesgos (método general del INSHT), por versiones.
    'read.risk-matrices',
    'store.risk-matrices',
    'update.risk-matrices',

    // FEMO: evaluación médica ocupacional y su certificado.
    'read.femo',
    'store.femo',

    // SISAT: cumplimiento, módulos y actividades (incluye EPP y capacitaciones).
    // Registrar resultados depende del responsable de la actividad (WorkStaff).
    'read.sisat',
    'update.sisat-security',
    'update.sisat-medical',
    // Tableros con datos de salud ('confidential' en config/sisat_boards.php).
    'read.sisat-confidential',

    // Documentos: evidencias y PDF generados. Los médicos son los de
    // diagnósticos, FEMO, certificados de ausencia y tableros confidenciales.
    'read.documents',
    'read.medical-documents',
    // Firma electrónica con el certificado propio.
    'sign.documents',

    // Usuarios del sistema y sus roles por empresa.
    'read.users',
    'store.users',
    'update.users',
    'destroy.users',
];
