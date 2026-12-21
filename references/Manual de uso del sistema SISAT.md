# Manual de uso del sistema SISAT

Dec 18, 2026 · @SegSa SAS

Este manual explica qué hace el sistema SISAT y cómo probarlo por su cuenta, aunque no haya asistido a la presentación.

## Qué es el sistema

SISAT es un sistema web de seguridad y salud en el trabajo para empresas de Ecuador. Reúne en un solo lugar las fichas médicas ocupacionales, el ausentismo, los grupos vulnerables, los accidentes y el avance del Sistema de Auditoría de Riesgos del Trabajo (SISAT).

- **Quién lo usa:** nuestra empresa de salud ocupacional carga y da seguimiento a los datos de sus empresas clientes. El personal de cada cliente puede tener acceso de lectura o de escritura.
- **Qué resuelve:** los documentos salen listos para firmar e imprimir, los plazos legales se calculan solos y el avance del SISAT se ve en todo momento.
- **Funciona en el navegador:** no hay nada que instalar. Se usa mejor en computadora o laptop.

## Cómo entrar

1. Abra la dirección de la demostración en su navegador: \_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_\_ (la entrega el organizador).
2. Escriba el correo y la contraseña que le dieron.
3. Llegará al panel principal de la empresa asignada.

Cada usuario tiene un perfil por empresa, y el menú muestra solo lo que ese perfil puede usar.

| Perfil | Qué puede hacer |
| --- | --- |
| Médico | Hacer evaluaciones FEMO, registrar ausencias, asignar grupos vulnerables y llevar las actividades médicas del SISAT. |
| Gerente | Administrar trabajadores (crear, importar, despedir y readmitir), áreas, cargos, datos de la empresa, días festivos y ausencias. No ve las evaluaciones médicas. |
| Monitor de seguridad | Llevar las actividades de seguridad del SISAT: accidentes, matriz de riesgos, capacitaciones y equipos de protección personal. |
| Administrador | Crear empresas y usuarios, y revisar la auditoría de cambios. |

## La pantalla principal

El panel principal (Dashboard) resume el estado de la empresa: trabajadores activos, avance del SISAT, evaluaciones FEMO, ausentismo, accidentes y grupos vulnerables.

- **Evaluaciones FEMO:** cuatro contadores (Pendientes, Vencidas, Por vencer y Al día). Al pulsar uno se abre la lista ya filtrada.
- **Bandeja de pendientes:** lo que tiene fecha límite, ordenado por plazo: avisos de accidentes al IESS, evaluaciones FEMO vencidas o por vencer, grupos vulnerables que terminan en los próximos 30 días y reposiciones de equipos de protección.
- **Menú lateral:** lleva a cada módulo. Solo muestra lo que su perfil puede usar.
- **Cambio de empresa:** si atiende a varias empresas, elija la empresa en el menú; todas las pantallas cambian a sus datos.
- **Búsqueda rápida:** pulse **Ctrl+K** y escriba el nombre o la cédula de un trabajador, o el nombre de una actividad del SISAT. No hace falta escribir tildes.
- **Tema claro u oscuro:** en el menú de su usuario, elija Configuración → Apariencia.

## Qué hace cada módulo

Los nombres son los del menú lateral.

| Módulo | Qué hace | Perfil |
| --- | --- | --- |
| Trabajadores | Ficha de cada trabajador: datos, área, cargo, ocupación (CIUO), aptitud, ausencias, documentos e historial. Se cargan uno por uno o desde un archivo CSV con la plantilla que ofrece el sistema. | Gerente (crea e importa), médico (consulta) |
| Evaluaciones FEMO | Ficha médica ocupacional en 7 pasos, con firma y dos PDF: la evaluación completa y el certificado de aptitud. La próxima evaluación queda a un año. | Médico |
| Ausentismo | Ausencias con causa, diagnóstico CIE-10 y documentos de respaldo. Su tablero muestra los días perdidos por causa y compara periodos. | Médico y gerente |
| Grupos Vulnerables | Trabajadores en condición vulnerable (embarazo, discapacidad, enfermedad crónica…), con fecha de inicio y de fin, y un tablero por grupo. | Médico |
| SISAT y Plan Anual | Las actividades del SISAT agrupadas en sus módulos, con el porcentaje de avance de cada una y del total. | Médico (actividades médicas) y monitor (de seguridad) |
| Matriz de Riesgos | Peligros por puesto con su valoración y un mapa de calor. | Monitor |
| Capacitaciones | Programación y ejecución de capacitaciones con su evidencia. | Monitor |
| EPP | Equipos de protección personal: vida útil, entregas y próxima reposición. | Monitor |
| Información y Días festivos | Datos y logo de la empresa, y feriados propios. Los feriados nacionales ya vienen cargados. | Gerente |

Los **accidentes de trabajo** se registran dentro del SISAT: *SISAT y Plan Anual → 5. Accidentes de Trabajo → Procedimiento para la ejecución de la investigación, reporte y datos de accidentes e incidentes de trabajo*. El sistema calcula la fecha límite del aviso al IESS en días hábiles.

## Pruébelo: una evaluación FEMO completa

Es la prueba principal y toma unos 10 minutos. Necesita un usuario con perfil de médico. Use datos inventados: todo lo que hay en la demostración es ficticio.

1. En el panel principal, en la tarjeta de Evaluaciones FEMO, pulse **Pendientes**. Se abre la lista ya filtrada.
2. Elija un trabajador que diga **Sin evaluación** y abra su FEMO.
3. **Paso 1, Datos y motivo:** revise que salgan precargados sus datos, la fecha de ingreso, la historia clínica y el establecimiento. Elija el motivo **Periódico**.
4. **Pasos 2 a 5** (Antecedentes, Examen físico, Factores de riesgo, Historia laboral): llénelos con datos normales. Vuelva atrás alguna vez: lo escrito no se pierde.
5. En el examen físico escriba peso **70 kg** y talla **170 cm**. El índice de masa corporal debe dar **24,2**.
6. **Paso 6, Exámenes y diagnóstico:** en el diagnóstico escriba “examen” o “Z10” y elija **Z10.0** de la lista. Márquelo como **PRE** (presuntivo).
7. **Paso 7, Aptitud y cierre:** elija **Apto** y escriba una recomendación. Los datos del profesional salen de su ficha de médico.
8. Pulse **Firmar y generar documentos**. Firme con el ratón o con el dedo, pruebe borrar y vuelva a firmar, y confirme.
9. Se descarga un archivo ZIP con dos PDF. Abra los dos:
   - **Evaluación:** todos los datos, la firma en su lugar y el índice de masa corporal.
   - **Certificado de aptitud:** la aptitud, las recomendaciones y la firma, **sin ningún diagnóstico**. Esto es a propósito: el certificado lo ve la empresa y protege la información médica.
10. Vuelva al panel: el trabajador pasa a **Al día**, con la próxima evaluación a un año, y los contadores cambian.
11. Abra la ficha del trabajador: los dos documentos están ahí para descargar y la evaluación aparece en su historial.

**Variantes para probar:** el motivo **Ingreso** muestra los antecedentes gineco-obstétricos en una trabajadora; **Reintegro** pide la fecha de reintegro; **Retiro** pide el último día laboral. La aptitud puede ser Apto, Apto en observación, Apto con restricciones o No apto.

## Otras pruebas cortas

Cada una toma entre 3 y 5 minutos.

**Registrar una ausencia** (médico o gerente)

1. Entre a **Ausentismo** y pulse **Registrar ausencia**.
2. Busque un trabajador, ponga 3 días y la causa **Enfermedad común**.
3. En el diagnóstico escriba “faringitis” o “J06” y elija un código de la lista. Adjunte un PDF cualquiera.
4. Intente registrar otra ausencia que se cruce con esas fechas: el sistema la rechaza y dice con cuál se cruza.
5. Abra el tablero de ausentismo y vea los días perdidos por causa.

**Asignar un grupo vulnerable** (médico)

1. Abra la ficha de un trabajador y, en **Grupo vulnerable**, elija uno con una fecha de fin dentro de los próximos 30 días.
2. Compruebe que aparece en su ficha, en la página del grupo, en la bandeja de pendientes del panel y en la atención prioritaria de su FEMO.

**Registrar un accidente** (monitor de seguridad)

1. Vaya a *SISAT y Plan Anual → 5. Accidentes de Trabajo → Procedimiento para la ejecución de la investigación…* y pulse **Nuevo caso**.
2. Registre un accidente con fecha de hoy. El sistema muestra la fecha límite para el aviso al IESS, contada en días hábiles y sin feriados.
3. Marque el aviso como presentado y cierre el caso con un motivo. La tarjeta de accidentes abiertos del panel cambia.

## Lo que debe saber de esta versión

Es una versión de demostración para recoger opiniones, no la versión final.

- **Todos los datos son ficticios.** No cargue datos reales de trabajadores ni de pacientes.
- **Cédulas:** el sistema acepta cédulas inventadas para poder probarlo. En la versión final se validarán.
- **Seguridad:** algunas restricciones de acceso todavía no están completas; por ejemplo, el gerente puede ver los códigos de diagnóstico de las ausencias. Se cerrarán antes de usar el sistema con datos reales.
- **Formulario FEMO:** si sale a mitad del formulario, lo escrito se pierde sin aviso. Termínelo en una sola sesión.
- **Pantallas pequeñas:** en el celular algunas tablas no se ven completas; se usa mejor en computadora o tablet.
- **Importar trabajadores** lo hace el gerente. Un usuario médico no ve esa opción.
- **Los datos de la demostración se borrarán** al terminar el periodo de pruebas.

## Cómo darnos su opinión

Al terminar de probarlo, llene la encuesta de satisfacción que le entrega el organizador. Toma unos 10 minutos y es anónima. Lo que más nos sirve:

- dónde dudó o se perdió;
- lo que no coincide con la normativa o con su forma de trabajar;
- lo que le impediría usarlo a diario.

## Glosario

| Término | Significado |
| --- | --- |
| CIE-10 | Clasificación Internacional de Enfermedades, décima revisión. El sistema trae el catálogo completo en español. |
| CIUO | Clasificación Internacional Uniforme de Ocupaciones, usada en la ficha del trabajador. |
| EPP | Equipo de protección personal. |
| FEMO | Ficha de evaluación médica ocupacional: de ingreso, periódica, de reintegro o de retiro. |
| IESS | Instituto Ecuatoriano de Seguridad Social, al que se avisan los accidentes de trabajo. |
| SISAT | Sistema de Auditoría de Riesgos del Trabajo: actividades que la empresa debe cumplir y su porcentaje de avance. |
| Trabajador pendiente | El que nunca tuvo una evaluación FEMO. No es lo mismo que vencida, que es la que pasó de un año. |
