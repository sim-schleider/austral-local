# Análisis de Criticidad Estudiantil

Plugin de Moodle para detectar riesgos en el alumnado mediante el análisis de encuestas (Feedback).

## Descripción
Este plugin permite a los docentes y administradores:
1. **Definir Indicadores**: Crear categorías de análisis (ej. "Riesgo Académico", "Situación Socioeconómica").
2. **Mapear Encuestas**: Vincular preguntas de cualquier encuesta de Moodle con indicadores específicos.
3. **Reglas Determinantes (Dealbreakers)**: Configurar condiciones críticas que, de cumplirse, marcan inmediatamente un estado de riesgo.
4. **Análisis Automático**: Se activa cada vez que un estudiante envía una encuesta.

## Instalación
1. Copiá la carpeta `austral` dentro del directorio `local/` de tu instalación de Moodle.
2. Accedé a tu sitio Moodle como administrador y realizá la actualización de la base de datos.
3. El plugin creará las tablas necesarias automáticamente.

## Uso
El acceso principal se encuentra en el bloque de administración del curso o a través del menú de navegación:

1. **Configurar Encuestas**: Seleccioná qué encuestas del curso querés analizar.
2. **Mapeo de Indicadores**: Para cada pregunta, definí qué respuesta se considera "de riesgo" y a qué indicador suma puntos.
3. **Reglas Determinantes**: Definí combinaciones de respuestas que disparan una alerta directa.
4. **Catálogo de Indicadores**: Administrá la lista maestra de indicadores disponibles para el sitio.

## Requisitos
* Moodle 4.5 o superior.
* Módulo `mod_feedback` activo en el sitio.

## Licencia
Este plugin es software libre: podés redistribuirlo y/o modificarlo bajo los términos de la Licencia Pública General de GNU publicada por la Free Software Foundation (versión 3 o posterior).

Desarrollado por **Cauquén**.
