# Exportar gastos e ingresos a CSV

La exportación sirve para abrir tus datos en Excel o para dárselos a un LLM (ChatGPT, Claude, etc.) y hacerle preguntas sobre tus finanzas.

## Dónde están los botones

- **Gastos > Exportar CSV:** elige el mes y, si quieres, filtra por fechas, categoría o método de pago. Sin filtros descarga **todos** los gastos, no solo los visibles en la tabla.
- **Ingresos & Extras > abrir un mes > Gastos > Exportar CSV del mes:** todos los gastos de ese ingreso mensual.
- **Ingresos & Extras > Exportar CSV:** elige el mes (o todos) para descargar el ingreso, extra, ahorro y totales gastados de ese mes.

Los archivos están en UTF-8 con BOM, separados por comas y con punto decimal, para que Excel muestre bien los acentos.

## Columnas

**Gastos** (`finance-gastos-AAAA-MM.csv`):

| Columna | Ejemplo | Descripción |
|---|---|---|
| fecha | 2026-09-12 | Fecha del gasto |
| concepto | Súper, frutas | Nombre del gasto |
| monto | 249.90 | Importe |
| tipo | Gasto | `Gasto`, `Gasto Extra` o `Gasto del Ahorro` |
| categoria | Mercado | Nombre de la categoría |
| metodo_de_pago | Débito Nu | Nombre del método de pago |

**Ingresos** (`finance-ingresos-AAAA-MM.csv`):

| Columna | Descripción |
|---|---|
| mes | Mes del ingreso (AAAA-MM) |
| ingreso | Ingreso del mes |
| extra | Ingreso extra del mes |
| ahorro | Monto ahorrado del mes |
| total_gastos | Suma de gastos de tipo `Gasto` |
| total_gastos_extra | Suma de gastos de tipo `Gasto Extra` |
| total_gastos_del_ahorro | Suma de gastos de tipo `Gasto del Ahorro` |

## Usarlo con un LLM

Exporta **el mismo mes** en Gastos y en Ingresos & Extras (por ejemplo, Noviembre 2026), adjunta los dos archivos y pega algo como esto. Para comparar contra otros meses, exporta los ingresos con **Todos los meses**:

~~~text
Te adjunto dos CSV con mis finanzas personales, montos en pesos mexicanos.

- ingresos.csv: una fila por mes con mi ingreso, ingreso extra, lo que ahorré
  y el total gastado por tipo.
- gastos.csv: cada gasto con fecha, concepto, monto, tipo, categoría y método de pago.
  "Gasto" es el gasto normal del mes, "Gasto Extra" se paga con el ingreso extra
  y "Gasto del Ahorro" se paga con lo ahorrado.

Analiza los datos antes de responder y apóyate en cifras concretas.
Mi pregunta: <tu pregunta>
~~~

Ejemplos de preguntas:

- ¿Estoy gastando demasiado en alguna categoría? ¿Cómo ha cambiado mes a mes?
- ¿Es viable un aumento de $X en la renta con mi ingreso actual?
- ¿Debería aumentar el monto que ahorro cada mes? ¿Cuánto sería razonable?

Antes de compartir los archivos, recuerda que contienen tus datos financieros personales.
