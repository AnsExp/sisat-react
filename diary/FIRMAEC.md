# FirmaEC: guía para decidir la firma electrónica

> **En una línea:** SISAT firma por su cuenta, en el navegador, con el certificado del médico (opción D1). FirmaEC solo se usa para verificar. El resto de la guía explica por qué se descartaron las otras vías.

- **Estado:** se eligió la opción D1, un módulo propio que firma en el navegador (D-063). El usuario lo probó el 24/12/2026, informó que fue un éxito y está en `main`. El 25/12/2026 lo dio por completo (D-073).
- **Última revisión:** 24/12/2026.
- **Cómo leer esta guía:** 📄 lo dice el manual (2021) · 🌐 lo dicen el acuerdo de uso o el sitio oficial · 💻 lo dice el código publicado · 💡 es interpretación de Claude, no un hecho.

## 1. Conceptos

| Término | Qué es |
|---|---|
| **Certificado** | Archivo `.p12` o token USB que identifica al firmante. Lo emite una entidad acreditada por ARCOTEL. Es personal. |
| **FirmaEC** | Programa oficial y gratuito del Estado para firmar y verificar documentos. |
| **MINTEL** | Ministerio dueño de FirmaEC. Autoriza y registra servidores. |
| **Sistema requirente** | El sistema que pide la firma. Aquí, SISAT. |
| **AIF** | Administrador Institucional de FirmaEC: nuestro responsable ante el MINTEL. |
| **MINKA** | Repositorio público donde está el código de FirmaEC. |

**Validez legal:** la firma electrónica vale lo mismo que la manuscrita y se admite como prueba (Ley de Comercio Electrónico, art. 14, citado en 📄 §1). 💡 La validez viene del certificado y de la ley, no de registrar un servidor. Conviene que lo confirme un abogado.

## 2. Las opciones

| | A. Escritorio | B. Centralizada | C. Descentralizada |
|---|---|---|---|
| **¿Podemos usarla?** | Sí | **No**: solo la Función Ejecutiva 📄 | Sí: públicas o privadas 📄 🌐 |
| **Servidor de firma** | Ninguno | Del MINTEL | **Nuestro** |
| **Permiso** | No | Sí | Sí, registro en el MINTEL |
| **Experiencia** | Descargar, firmar y subir | Botón en el sistema | Botón en el sistema |
| **Trabajo en SISAT** | Poco | Medio | Medio |
| **Mantenimiento** | Actualizar el programa | Bajo | **Alto**: servidor Java, versiones, auditorías |
| **Riesgo principal** | Subir el archivo equivocado o sin firmar 💡 | — | Quedar desactualizados 💡 |

Lo que vale para A y C:

- Cada firmante usa **su propio certificado** y tiene FirmaEC instalado.
- **Está prohibido guardar certificados o claves de los usuarios** 🌐. Subir el `.p12` a SISAT queda descartado si usamos FirmaEC Web.
- El uso de FirmaEC es gratuito 🌐 (acuerdo, 2.10). Los certificados y nuestro servidor sí cuestan.

### Opción D: firma propia dentro de SISAT 💡

Pregunta del usuario (24/12/2026). Firmar es aplicar un estándar abierto (PAdES) con el certificado del médico; FirmaEC es un programa que lo hace, no el único posible. Sin FirmaEC Web no hay servidor Java ni registro en el MINTEL. D1 está hecha; D2 no se ha probado.

| | D1. En el navegador | D2. En nuestro servidor |
|---|---|---|
| **Cómo** | El navegador firma con el `.p12`; al servidor solo llega la firma | El médico sube su `.p12` y su clave, se usan en memoria y no se guardan |
| **La clave privada** | **No sale de su computadora** | Pasa por nuestro servidor |
| **Dificultad** | Mayor | Menor |

- **Criterio de aceptación:** que FirmaEC muestre nuestro PDF firmado como válido. Es el sistema oficial de validación (Acuerdo 017-2020, art. 5, citado en 📄 §1).
- **Queda a nuestro cargo:** comprobar vigencia, revocación y entidad emisora, varias firmas en un PDF, hora confiable y los cambios de los certificados.
- **Límites:** solo certificados en archivo; un token USB no se puede usar desde el navegador. Harán falta dependencias nuevas (preguntar antes).
- **Descartado:** copiar en PHP el servidor de FirmaEC, porque seguiría necesitando el registro; e integrar `firmadigital-libreria`, que es Java y tiene la licencia por aclarar.
- **Alcance que quiere el usuario (24/12/2026):** SISAT solo firma. No emite certificados ni valida firmas; eso queda para el organismo correspondiente.
- **Aun así, antes de firmar** conviene comprobar que el certificado no esté vencido y que su cédula sea la del médico.

**Qué dice la ley** ([Ley 67](https://www.arcotel.gob.ec/wp-content/uploads/2023/11/22_ley_de_comercio_electronico_firmas_y_mensajes_de_datos.pdf), texto reformado a febrero de 2023; comprobar si hubo reformas posteriores):

| Artículo | Contenido |
|---|---|
| 14 | Igual validez que la firma manuscrita; se admite como prueba |
| 15 | Para ser válida: vinculada solo a su titular; que permita verificar la identidad; método confiable, seguro e inalterable; datos de creación **bajo control exclusivo del signatario**; controlada por su dueño |
| 17 | El titular debe mantenerla bajo su estricto control y responde por el uso no autorizado si fue descuidado |
| 29 | Necesitan autorización las entidades que **emiten certificados** |
| 53 | Si la certifica una entidad acreditada, se presume que cumple los requisitos y pertenece al signatario |

En los artículos leídos (13 a 20, 29 y 53) no se exige un programa determinado para firmar. El control exclusivo favorece a D1. **Por confirmar con un abogado**, junto con el reglamento de la ley y las normas de salud sobre la FEMO.

**Estado del módulo** (26/12/2026): pantalla `/electronic-signature`, código en `resources/js/lib/electronic-signature/`, librerías `node-forge` (abre el `.p12`), `pkijs` y `asn1js` (crean la firma), `pdf-lib` (la coloca en el PDF) y `pdfjs-dist` (muestra la página en la vista previa).

- Comprobado con certificados de prueba: el verificador pyHanko da las firmas por válidas.
- Probado por el usuario, que informó que fue un éxito.
- **Sello visible** (formato pedido por el usuario, el habitual en Ecuador): QR a la izquierda; a la derecha, en letra de máquina de escribir incluida en el PDF (tipo Courier, de `pdfjs-dist`; `stamp-font.ts`), «Validar únicamente en FirmaEC.», «Firmado electrónicamente por:» y el nombre grande en negrita. El QR lleva las mismas líneas que el de FirmaEC, salvo la última, que dice «Firmado digitalmente con SISAT» porque FirmaEC no es quien firma (Claude). Mide 140 × 42 puntos y el nombre va en negrita engrosada (usuario, 26/12/2026). Usa la librería `qrcode-generator`.
- Rechaza los certificados caducados, según la fecha de la computadora. No detecta los revocados: eso exige consultar a la entidad emisora.
- Límites: una sola firma por PDF, solo certificados RSA en archivo y sin sello de tiempo.
- **Guardar el certificado** (pregunta del usuario): los artículos leídos no lo prohíben, pero guardar también la clave rompería el control exclusivo del art. 15. Alternativas: recordarlo mientras la página esté abierta o guardar solo el `.p12` cifrado, sin la clave. **Decidido por el usuario:** se piden el archivo y la clave en cada firma, para evitar fraudes (D-064).

## 3. Cómo se firma desde el sistema (B y C)

```text
 SISAT                 Servidor FirmaEC           Computadora del médico
   | 1. envía el PDF --------->|                            |
   |<--------- 2. token -------|                            |
   | 3. muestra el botón «Firmar» (enlace firmaec://) ----->|
   |                           |<-- 4. pide el documento ---|
   |                           |      el médico elige su    |
   |                           |      certificado y firma   |
   |                           |<-- 5. documento firmado ---|
   |<-- 6. PDF firmado --------|                            |
   | 7. valida y guarda        |                            |
```

- El token dura unos **5 minutos**: se pide al pulsar el botón, no antes.
- En C, la aplicación consulta al MINTEL si nuestro servidor está registrado. Si no lo está, **advierte al usuario de un riesgo de seguridad** 📄 §5.

## 4. Pedir el permiso (descentralizada)

**El permiso se pide al final**, con todo instalado y probado 📄 §6.

- [ ] 1. Aceptar el [acuerdo de uso](https://www.firmadigital.gob.ec/acuerdo-de-uso).
- [ ] 2. Instalar `firmadigital-api` y `firmadigital-servicio` en nuestro servidor.
- [ ] 3. Crear en SISAT el servicio que recibe el documento firmado (sección 6).
- [ ] 4. Probar y escribir un **informe de pruebas** satisfactorio.
- [ ] 5. Escribir a `servicios@gobiernoelectronico.gob.ec` con:
  - oficio firmado por la **máxima autoridad** de la empresa o su delegado, con la **URL del API**;
  - informe de pruebas;
  - delegación del **AIF**: nombres completos, correo institucional y teléfono.
- [ ] 6. El MINTEL registra el servidor si cumple la seguridad: SSL y publicación en un subdominio.

**No se indica** cuánto tarda ni si hay un formulario.

**En la centralizada** cambia el orden: se pide primero un ambiente de pruebas, luego se envía el oficio y el MINTEL entrega una clave de producción (API Key).

## 5. A qué nos obliga la descentralizada

Del acuerdo de uso, 2.4.4 🌐:

- No guardar certificados ni claves de los usuarios.
- Mantener actualizados FirmaEC, el servidor, la hora y las listas de certificados revocados (CRL).
- Usar HTTPS y proteger el servidor contra robo o alteración de información.
- No alterar la validación de certificados.
- Asegurar que el firmante conoce lo que firma.
- Dar soporte a nuestros usuarios.
- **Publicar en MINKA las mejoras** que hagamos al código de FirmaEC.
- **Permitir auditorías del MINTEL** en el servidor.
- Entregar estadísticas de documentos firmados y firmantes (2.4.1).

**El MINTEL no da soporte técnico** para implementar la versión web (2.6) y puede **suspender el uso** a quien incumpla (2.9).

## 6. Datos técnicos

### Servidor: el manual está desactualizado

| | Manual (2021) 📄 | Código actual 💻 |
|---|---|---|
| Java | OpenJDK 11 | **JDK 17** |
| Servidor de aplicación | WildFly 20 | **WildFly 35 o superior** |
| Sistema | CentOS 8 (ya sin soporte) | Explica Ubuntu y Fedora |
| Base de datos | PostgreSQL 12 | PostgreSQL |
| Equipo | 4 CPU, 4 GB de RAM, 30 GB de disco | No lo indica |

Hay que seguir los README de MINKA, no el manual. 💡 Iría en un servidor aparte de Laravel Cloud.

### Enviar documentos a firmar (SISAT → FirmaEC)

`POST /servicio/documentos`, con la cabecera `X-API-KEY`:

```json
{
  "sistema": "sisat",
  "cedula": "cédula del firmante",
  "documentos": [{ "nombre": "documento1.pdf", "documento": "PDF en base64" }]
}
```

Responde `201` con el token (JWT), `400` si el JSON está mal o `403` si la clave no vale. En la base de FirmaEC se guarda el SHA-256 de la clave, no la clave.

### Enlace del botón

`firmaec://sisat/firmar?token=…&tipo_certificado=2&llx=222&lly=85&estampado=QR&razon=…`

| Parámetro | Valores |
|---|---|
| `token` | El recibido. Obligatorio |
| `tipo_certificado` | 1 token USB, 2 archivo, 3 tarjeta inteligente |
| `llx`, `lly`, `urx`, `ury` | Posición del sello en la hoja A4 |
| `estampado` | `QR`, `information1`, `information2` |
| `pagina` | Por defecto, la última |
| `razon` | Motivo de la firma |
| `format` | `xml` si no es PDF |
| `pre` | `true` en el ambiente de pruebas |

Se arma en el servidor y con los valores codificados para URL.

### Recibir el documento firmado (FirmaEC → SISAT)

Servicio REST **público por HTTPS (443)** llamado obligatoriamente `grabar_archivos_firmados`. Recibe la cabecera `X-API-KEY` y responde `OK`. También existe una versión SOAP, en retiro: no usarla.

| Campo | Contenido |
|---|---|
| `cedula`, `nombreDocumento` | Quién firmó y qué documento |
| `archivo` | PDF firmado en base64 |
| `firmasValidas` | Si los certificados son válidos |
| `integridadDocumento` | Si la firma cubre todo el documento |
| `error` | Mensaje, si lo hay |
| `certificado` | Lista de firmas: firmante, cédula, entidad, vigencia, fecha de firma, revocación |

## 7. Qué implica para SISAT 💡

- **Falta la cédula del usuario:** FirmaEC la exige y la tabla `users` no la tiene.
- **Nombres únicos:** la respuesta identifica el documento solo por nombre y cédula. Hay que enviar un nombre irrepetible.
- **No confiar en lo que llega:** comprobar la clave, `firmasValidas`, `integridadDocumento` y que la cédula sea la del firmante esperado.
- **Datos de salud:** el servidor de FirmaEC guarda los documentos temporalmente en su base 📄 §11, fuera de nuestro cifrado. Hay que protegerlo y revisar cuánto tiempo los conserva.
- **Evidencia:** el PDF firmado se guarda como documento nuevo, sin borrar el original.
- **La opción A no se pierde al pasar a C:** los documentos, los firmantes y el estado «firmado» sirven para ambas.

## 8. Estado de FirmaEC hoy

- **Proyecto activo** 💻: servidor en 5.2.0 (agosto de 2026) y [escritorio y móvil en 5.3.0](https://www.firmadigital.gob.ec/registro-de-cambios-de-firmaecchangelog/) (12/09/2026).
- **Viene un cambio grande** 💻: en octubre de 2026 se creó el repositorio «Firmaec 6», todavía sin código. Un cambio de versión mayor puede romper la compatibilidad y es de actualización obligatoria (política de versionamiento, 2018).
- **Certificados nuevos** 🌐: desde 5.0.0 FirmaEC reconoce el esquema de la Resolución ARCOTEL-2024-0176. Conviene comprobar que los certificados de nuestros médicos son compatibles.
- **Licencia del código** 💻: GPLv3 en `api` y `servicio`, que permite el uso comercial. En `libreria`, el README dice GPLv3 pero el archivo de licencia es AGPLv3: aclararlo antes de modificarla o integrarla en SISAT.
- La licencia «no comercial» que aparece en los manuales es **del manual**, no del programa.

## 9. Recomendación de Claude 💡 (anterior a la prueba; ya se eligió D1)

1. **Escribir al MINTEL antes de montar nada**, con las preguntas de abajo.
2. **Empezar por la opción A:** sirve ya y no depende de nadie.
   En paralelo, hacer una **prueba de D1**: si FirmaEC valida el resultado, es preferible a C.
3. **Pasar a C** solo si el MINTEL confirma, el volumen de firmas lo justifica y hay quien mantenga el servidor. Preguntar antes por la versión 6.

### Preguntas para el MINTEL

1. ¿Una empresa privada de salud ocupacional, que firma documentos sobre trabajadores de sus clientes, puede registrarse?
2. ¿El procedimiento del manual 2.1.0 sigue vigente? ¿Cuánto tarda? ¿Hay formulario?
3. ¿Hay un ambiente de pruebas para la descentralizada?
4. ¿Cuándo sale la versión 6 y qué cambia para quien tenga la 5?
5. ¿Cómo sabe la aplicación del firmante a qué servidor descentralizado conectarse? El manual no lo explica.

### Lo que debemos decidir nosotros

1. ¿Qué documentos se firman y quién firma cada uno?
2. ¿Cuántas firmas al mes se esperan?
3. ¿Tienen ya certificado los médicos? ¿Quién lo paga?
4. ¿Quién sería el AIF y quién mantendría el servidor?

## 10. Contradicciones y vacíos del manual

- Dice que FirmaEC **no estampa** una marca visible (§11.2), pero documenta parámetros para estamparla (§12.4). Hay que probarlo.
- Se describe como firma «en el navegador», pero **requiere instalar** la aplicación de escritorio (§11).
- Los ejemplos JSON tienen errores de sintaxis: les faltan comas.
- La sección de pruebas usa el servidor del MINTEL, que es de la centralizada.

## Fuentes

- *Manual de Implementación Institucional FirmaEC* **Centralizada** y **Descentralizada**, 2.1.0, MINTEL, 11/10/2021. Son casi idénticos; solo cambian quién puede usarlo, el servidor y el trámite.
- *Política de versionamiento Firma EC*, 1.1, abril de 2018.
- [Acuerdo de términos y condiciones de uso](https://www.firmadigital.gob.ec/wp-content/uploads/2020/11/Acuerdo-de-uso-nov2020.pdf), 1.0, noviembre de 2020.
- [Información para desarrolladores](https://www.firmadigital.gob.ec/informacion-para-desarrolladores/) y [código en MINKA](https://minka.gob.ec/mintel/ge/firmaec).

Los PDF originales están en `references/firma electronica/`, por ahora fuera de Git. Esta guía es un resumen propio de los manuales del MINTEL (licencia CC BY-NC-SA 4.0), que mandan en caso de duda.
