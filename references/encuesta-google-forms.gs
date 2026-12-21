/**
 * Crea en Google Forms la "Encuesta de satisfacción del sistema SISAT"
 * a partir de references/Encuesta de satisfacción del sistema SISAT.md.
 *
 * Uso:
 *   1. Abrir https://script.google.com con la cuenta que será dueña del formulario.
 *   2. Nuevo proyecto, pegar este archivo completo en Código.gs y guardar.
 *   3. Elegir la función crearEncuesta y pulsar Ejecutar; aceptar los permisos.
 *   4. Los enlaces aparecen en el Registro de ejecución.
 *
 * Cada ejecución crea un formulario nuevo: si hay que corregir algo, se borra
 * el anterior en Drive y se vuelve a ejecutar.
 */
function crearEncuesta() {
  var form = FormApp.create('Encuesta de satisfacción del sistema SISAT');

  form
    .setDescription(
      'Esta encuesta mide qué tan satisfecho quedó con el sistema SISAT después de la demostración, ' +
        'y recoge lo que debemos mejorar o corregir. Le tomará unos 10 minutos.\n\n' +
        '• Es anónima: no escriba su nombre ni datos de pacientes.\n' +
        '• No hay respuestas correctas: nos sirve más una crítica concreta que un elogio general.\n' +
        '• Si no vio una parte del sistema, marque «No la vi» y siga.\n' +
        '• En las escalas, 1 es lo peor y 5 lo mejor, salvo donde se indique otra cosa.'
    )
    .setConfirmationMessage('Gracias por su tiempo. Sus respuestas definirán qué corregimos primero.')
    .setCollectEmail(false)
    .setAllowResponseEdits(false)
    .setShowLinkToRespondAgain(false)
    .setProgressBar(true);

  // ---------- A. Datos del participante ----------
  form
    .addSectionHeaderItem()
    .setTitle('A. Datos del participante')
    .setHelpText('Estos datos sirven para comparar respuestas entre profesiones y entre los dos grupos de la demostración.');

  opciones(form, 'A1. Fecha de la demostración a la que asistió', [
    '23 de diciembre de 2026',
    '30 de diciembre de 2026',
  ]);
  opciones(
    form,
    'A2. Su profesión o cargo',
    ['Médico ocupacional', 'Técnico o monitor de seguridad', 'Psicólogo', 'Enfermero', 'Gerente o responsable de talento humano'],
    { otro: true }
  );
  opciones(form, 'A3. Años de experiencia en seguridad y salud en el trabajo', [
    'Menos de 2',
    'De 2 a 5',
    'De 6 a 10',
    'Más de 10',
  ]);
  opciones(
    form,
    'A4. ¿Qué usa hoy para llevar las fichas médicas y el SISAT?',
    ['Papel', 'Excel u hojas de cálculo'],
    { otro: true, ayuda: 'Si usa otro sistema, escriba su nombre en «Otro».' }
  );
  opciones(form, 'A5. ¿Cómo vio la demostración?', ['Solo la vi', 'La vi y usé el sistema yo mismo']);

  // ---------- B. Satisfacción general ----------
  form.addPageBreakItem().setTitle('B. Satisfacción general');

  form
    .addScaleItem()
    .setTitle('B1. En general, ¿qué tan satisfecho está con el sistema?')
    .setBounds(1, 5)
    .setLabels('Muy insatisfecho', 'Muy satisfecho')
    .setRequired(true);
  form
    .addScaleItem()
    .setTitle('B2. ¿Qué tan probable es que recomiende este sistema a un colega?')
    .setHelpText('0 es nada probable y 10 es muy probable.')
    .setBounds(0, 10)
    .setLabels('Nada probable', 'Muy probable')
    .setRequired(true);
  opciones(form, 'B3. ¿Usaría este sistema en su trabajo diario?', [
    'Sí, tal como está',
    'Sí, si se corrigen algunas cosas',
    'No',
  ]);
  opciones(form, 'B4. Comparado con lo que usa hoy, el sistema le haría trabajar…', [
    'Más rápido',
    'Igual',
    'Más lento',
    'No sabría decir',
  ]);

  // ---------- C. Facilidad de uso (SUS) ----------
  form
    .addPageBreakItem()
    .setTitle('C. Facilidad de uso')
    .setHelpText(
      'Marque cuánto está de acuerdo con cada frase: 1 es totalmente en desacuerdo y 5 totalmente de acuerdo. ' +
        'Responda todas, aunque dude, con su primera impresión.'
    );

  form
    .addGridItem()
    .setTitle('Cuánto está de acuerdo con cada frase')
    .setRows([
      'C1. Creo que me gustaría usar este sistema con frecuencia.',
      'C2. El sistema me pareció innecesariamente complicado.',
      'C3. El sistema me pareció fácil de usar.',
      'C4. Creo que necesitaría ayuda de una persona técnica para poder usarlo.',
      'C5. Las distintas partes del sistema están bien integradas.',
      'C6. El sistema me pareció poco coherente o con muchas contradicciones.',
      'C7. Imagino que la mayoría de las personas aprendería a usarlo muy rápido.',
      'C8. El sistema me pareció muy engorroso de usar.',
      'C9. Me sentí seguro usando el sistema.',
      'C10. Necesitaría aprender muchas cosas antes de poder usarlo.',
    ])
    .setColumns(['1 Totalmente en desacuerdo', '2', '3', '4', '5 Totalmente de acuerdo'])
    .setRequired(true);

  // ---------- D. Evaluación por módulo ----------
  form
    .addPageBreakItem()
    .setTitle('D. Evaluación por módulo')
    .setHelpText(
      'Califique cada parte que vio con un número del 1 al 5. Si no la vio, marque «No la vi».'
    );

  var modulos = [
    'D1. Ficha médica ocupacional (FEMO): formulario de 7 pasos',
    'D2. FEMO: firma y PDF de la evaluación y del certificado de aptitud',
    'D3. Búsqueda de diagnósticos CIE-10',
    'D4. Trabajadores: ficha, historial y documentos',
    'D5. Importación de trabajadores desde Excel (CSV)',
    'D6. Ausentismo: registro y tablero',
    'D7. Grupos vulnerables: asignación y seguimiento',
    'D8. Panel principal y bandeja de pendientes',
    'D9. Actividades del SISAT y su porcentaje de avance',
    'D10. Accidentes de trabajo y aviso al IESS',
    'D11. Matriz de riesgos',
    'D12. Capacitaciones',
    'D13. Equipos de protección personal (EPP)',
    'D14. Búsqueda rápida (Ctrl+K)',
  ];
  var columnasModulo = ['1', '2', '3', '4', '5', 'No la vi'];

  form
    .addGridItem()
    .setTitle('Utilidad: cuánto le sirve para su trabajo')
    .setHelpText('1 no me sirve, 5 me sirve mucho.')
    .setRows(modulos)
    .setColumns(columnasModulo);
  form
    .addGridItem()
    .setTitle('Facilidad: qué tan fácil le pareció usarla')
    .setHelpText('1 muy difícil, 5 muy fácil.')
    .setRows(modulos)
    .setColumns(columnasModulo);
  form.addParagraphTextItem().setTitle('D15. De todo lo que vio, ¿qué parte le parece la más útil?');

  // ---------- E. Discrepancias ----------
  form
    .addPageBreakItem()
    .setTitle('E. Discrepancias con la normativa o con su práctica')
    .setHelpText(
      'Cualquier cosa que no coincida con la normativa ecuatoriana (MDT, IESS, MSP, SISAT) o con la forma en que usted trabaja: ' +
        'un campo que falta o sobra, un cálculo, un plazo, un nombre o un formato distinto al oficial.'
    );

  opciones(
    form,
    'E1. ¿Algún documento que genera el sistema (PDF de la FEMO, certificado de aptitud) no sería aceptado en una inspección?',
    ['No, se aceptarían', 'Sí (descríbalo como discrepancia a continuación)', 'No sabría decir']
  );
  var hayDiscrepancia = form
    .addMultipleChoiceItem()
    .setTitle('¿Encontró alguna discrepancia que quiera anotar?')
    .setRequired(true);

  // Up to three discrepancies, each on its own page; "¿Otra?" branches to the next one or to section F.
  var discrepancias = [];
  for (var i = 1; i <= 3; i++) {
    var pagina = form
      .addPageBreakItem()
      .setTitle('Discrepancia ' + i)
      .setHelpText(
        'Gravedad: «Impide usarlo» (no podría trabajar así), «Importante» (hay que corregirlo pronto) o «Menor» (detalle).'
      );
    form.addTextItem().setTitle('Pantalla o documento').setRequired(true);
    form.addParagraphTextItem().setTitle('Qué vio en el sistema').setRequired(true);
    form.addParagraphTextItem().setTitle('Qué debería ser, y en qué norma se basa').setRequired(true);
    opciones(form, 'Gravedad', ['Impide usarlo', 'Importante', 'Menor']);
    var otra = i < 3 ? form.addMultipleChoiceItem().setTitle('¿Quiere anotar otra discrepancia?').setRequired(true) : null;
    discrepancias.push({ pagina: pagina, otra: otra });
  }

  // ---------- F. Preguntas puntuales ----------
  var paginaF = form
    .addPageBreakItem()
    .setTitle('F. Preguntas puntuales')
    .setHelpText('Son decisiones que todavía estamos tomando. Su experiencia nos ayuda a elegir.');

  opciones(form, 'F1. ¿Quién debería cargar los trabajadores de una empresa (uno por uno o desde Excel)?', [
    'Solo el gerente o talento humano de la empresa',
    'Solo el médico',
    'Ambos',
  ]);
  opciones(
    form,
    'F2. Un trabajador de un grupo vulnerable (embarazada, con discapacidad, etc.) que aún no tiene FEMO, ¿dónde debería avisar el sistema?',
    [
      'Solo en la lista de evaluaciones FEMO pendientes, como hoy',
      'También en el aviso de grupos vulnerables',
      'En la lista de FEMO, pero marcado como prioritario',
    ]
  );
  opciones(form, 'F3. ¿En qué equipo usaría el sistema con más frecuencia?', [
    'Computadora de escritorio o laptop',
    'Tablet',
    'Celular',
  ]);
  opciones(form, 'F4. Si lo usara en celular, ¿cómo prefiere ver las listas (trabajadores, ausencias, evaluaciones)?', [
    'Como tabla, aunque haya que deslizar a los lados',
    'Como lista de tarjetas, una debajo de otra',
    'No lo usaría en celular',
  ]);
  opciones(form, 'F5. Para el programa de vacunación, ¿qué registro le sirve más?', [
    'Un registro por trabajador, con todas sus vacunas',
    'Un registro por cada vacuna aplicada a cada trabajador, con su historial de dosis',
  ]);
  form
    .addParagraphTextItem()
    .setTitle('F6. ¿Le falta algún campo del formulario oficial de la FEMO, o algún dato que siempre registra?');
  opciones(
    form,
    'F7. ¿Le parecen adecuados los límites que acepta el sistema para los signos vitales (presión, temperatura, peso, talla)?',
    ['Sí', 'No', 'No los revisé']
  );
  form.addParagraphTextItem().setTitle('Si respondió «No», ¿qué límites cambiaría y por qué?');

  // ---------- G. Mejoras y comentarios ----------
  form.addPageBreakItem().setTitle('G. Mejoras y comentarios');

  form.addParagraphTextItem().setTitle('G1. ¿En qué momento de la demostración dudó, se perdió o no entendió qué hacer?');
  form
    .addSectionHeaderItem()
    .setTitle('G2. Las tres mejoras más importantes para usted')
    .setHelpText('De la más a la menos importante.');
  form.addTextItem().setTitle('Mejora 1 (la más importante)');
  form.addTextItem().setTitle('Mejora 2');
  form.addTextItem().setTitle('Mejora 3');
  form.addParagraphTextItem().setTitle('G3. ¿Qué le impediría usar el sistema en su trabajo?');
  form.addParagraphTextItem().setTitle('G4. ¿Qué fue lo que más le gustó?');
  form.addParagraphTextItem().setTitle('G5. Otros comentarios');

  // ---------- Branching, set once every page exists ----------
  hayDiscrepancia.setChoices([
    hayDiscrepancia.createChoice('Sí', discrepancias[0].pagina),
    hayDiscrepancia.createChoice('No', paginaF),
  ]);
  for (var j = 0; j < discrepancias.length; j++) {
    var item = discrepancias[j].otra;
    if (item) {
      item.setChoices([item.createChoice('Sí', discrepancias[j + 1].pagina), item.createChoice('No', paginaF)]);
    }
  }
  // The third discrepancy page simply continues to section F, which follows it.

  // ---------- Responses spreadsheet ----------
  var hoja = SpreadsheetApp.create('Respuestas: Encuesta de satisfacción del sistema SISAT');
  form.setDestination(FormApp.DestinationType.SPREADSHEET, hoja.getId());

  Logger.log('Enlace para responder: ' + form.getPublishedUrl());
  Logger.log('Editar el formulario: ' + form.getEditUrl());
  Logger.log('Hoja de respuestas: ' + hoja.getUrl());
}

/** Required single-choice question. */
function opciones(form, titulo, valores, extra) {
  extra = extra || {};
  var item = form.addMultipleChoiceItem().setTitle(titulo).setChoiceValues(valores).setRequired(true);
  if (extra.otro) item.showOtherOption(true);
  if (extra.ayuda) item.setHelpText(extra.ayuda);
  return item;
}
