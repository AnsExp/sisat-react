# Acceso a la API de Claude: planes, precios y costo estimado

Informe preparado el 15 de diciembre de 2026 para evaluar la integración de IA en SISAT.

## ¿El plan Pro incluye la API?

No. El plan **Pro** cubre el uso de Claude en claude.ai, la app de escritorio y Claude Code. La API se contrata aparte, en la **Claude Console** (platform.claude.com), con otra cuenta y otra facturación.

## Cómo se paga la API

La API no tiene planes mensuales. Se compran créditos por adelantado y cada solicitud se descuenta según los tokens que usa: los que se envían (entrada) y los que genera el modelo (salida). Un token equivale más o menos a ¾ de palabra.

Los planes Team y Enterprise tampoco incluyen la API; son para la aplicación de chat.

## Precios por millón de tokens

| Modelo | Entrada | Salida | Para qué sirve |
|---|---|---|---|
| Claude Opus 5.5 | $4.00 | $20.00 | El más capaz; razonamiento complejo |
| Claude Sonnet 5.5 | $2.00 | $10.00 | Equilibrio entre calidad y costo |
| Claude Haiku 5.5 | $0.10 | $0.50 | Muy barato; tareas simples y rápidas |

Precios de referencia de noviembre de 2026. Confirmarlos en la página de precios de la Claude Console antes de tomar decisiones.

## Estimación para el uso de SISAT

Supuestos:

- Entre 100 y 200 solicitudes al día, en 22 días laborables al mes.
- Una solicitud típica, como redactar el detalle de un caso o resumir un informe: unos 3.000 tokens de entrada (instrucciones y datos del caso) y entre 800 y 1.800 de salida, contando el razonamiento interno del modelo, que se cobra como salida.

| Modelo | Costo por solicitud | 100 al día (≈2.200/mes) | 200 al día (≈4.400/mes) |
|---|---|---|---|
| Opus 5.5 | $0.03 – $0.05 | $65 – $110 | $130 – $220 |
| Sonnet 5.5 | $0.015 – $0.025 | $30 – $55 | $60 – $105 |
| Haiku 5.5 | ≈ $0.001 | ≈ $2 – $3 | ≈ $3 – $5 |

El costo real depende sobre todo del tamaño de lo que se envía. Una solicitud con un informe completo o un PDF largo puede costar varias veces más. Conviene registrar el consumo por empresa desde el principio.

## Costo mensual con carga ligera y pesada

Para acotar el rango, se estiman dos tamaños de solicitud con las mismas cantidades (22 días laborables):

| Carga | Ejemplo | Tokens de entrada | Tokens de salida (con razonamiento) |
|---|---|---|---|
| **Ligera** | Redactar el detalle de un caso a partir de unas notas | 1.500 | 500 |
| **Pesada** | Resumir un informe o un PDF de unas 10 páginas con los datos de la empresa | 15.000 | 3.000 |

### Costo mensual estimado (USD)

| Modelo | Ligera, 100/día | Ligera, 200/día | Pesada, 100/día | Pesada, 200/día |
|---|---|---|---|---|
| **Opus 5.5** | $35 | $70 | $264 | $528 |
| **Sonnet 5.5** | $18 | $35 | $132 | $264 |
| **Haiku 5.5** | $0.90 | $1.80 | $6.60 | $13.20 |

### Costo por solicitud

| Modelo | Precio por millón (entrada / salida) | Ligera | Pesada |
|---|---|---|---|
| Opus 5.5 | $4 / $20 | $0.016 | $0.12 |
| Sonnet 5.5 | $2 / $10 | $0.008 | $0.06 |
| Haiku 5.5 | $0.10 / $0.50 | $0.0004 | $0.003 |

Ejemplo: una solicitud pesada con Opus cuesta 15.000 × $4 / 1.000.000 + 3.000 × $20 / 1.000.000 = $0.06 + $0.06 = $0.12.

### A tener en cuenta

- **Uso mixto:** en la práctica habrá de los dos tipos. Con 80 % ligeras y 20 % pesadas a 200 al día, Opus quedaría en unos $160 al mes, Sonnet en unos $80 y Haiku en unos $4.
- **Todos los días del mes:** si el sistema se usa también los fines de semana, multiplicar por 1,36.
- **Caché de instrucciones:** puede bajar bastante el costo de las solicitudes pesadas cuando comparten instrucciones o normativa repetida (ver la sección siguiente).

## Cómo bajar el costo

- **Caché de instrucciones:** si todas las solicitudes empiezan con las mismas instrucciones largas, como un resumen de la normativa, esa parte cuesta cerca de un 90 % menos a partir de la segunda vez.
- **Procesamiento por lotes:** cuesta un 50 % menos, para lo que no necesita respuesta inmediata, como generar informes durante la noche.
- **Un modelo según la tarea:** uno más barato para lo simple (extraer fechas de un certificado) y uno más capaz para redactar o analizar.

## Pasos para empezar

1. Crear una cuenta en la Claude Console. Puede ser a nombre de la empresa y con su tarjeta, para que la factura le llegue a ella.
2. Cargar un crédito inicial pequeño para la prueba; 200 solicitudes al día queda muy por debajo de los límites de una cuenta nueva.
3. Crear una clave de API y guardarla en el `.env` del servidor como `ANTHROPIC_API_KEY`. Nunca en el código ni en el repositorio.
4. Poner un límite de gasto mensual en la Console para evitar sorpresas.

Para una primera demo alcanza con unos pocos dólares de crédito. Con eso se puede medir el consumo real antes de proyectar el gasto mensual.
