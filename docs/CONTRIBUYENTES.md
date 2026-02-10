# Guía para Contribuyentes

¡Gracias por tu interés en contribuir a este proyecto! Esta guía te ayudará a colaborar de manera efectiva.

## 📋 Requisitos Previos

- Git instalado y configurado
- Conocimiento de PHP y WordPress
- Cuenta en GitHub (para hacer forks y PRs)
- Acceso a una instancia local de WordPress con los plugins activos

## 🚀 Configuración Local

### 1. Fork del Repositorio

1. Ve a [el repositorio original](https://github.com/tuusuario/wordpress-departamentos)
2. Haz clic en **Fork** (esquina superior derecha)
3. Clona tu fork local:
```bash
git clone https://github.com/TU_USUARIO/wordpress-departamentos.git
cd wordpress-departamentos
```

### 2. Configurar Rama de Trabajo

```bash
# Crear rama para tu feature
git checkout -b feature/nombre-descriptivo

# O para bugfixes
git checkout -b bugfix/descripcion-bug
```

**Convención de nombres:**
- Features: `feature/agregar-sincronizacion-inventario`
- Bugfixes: `bugfix/corregir-error-log`
- Documentación: `docs/agregar-guia-instalacion`

---

## 🛠️ Estándares de Código

### Estructura de Datos

```php
<?php
/**
 * Descripción breve (una línea)
 * 
 * Descripción más detallada que explique la funcionalidad,
 * casos de uso, y comportamiento especial.
 * 
 * @package Plugin_Name
 * @subpackage Feature
 * @since 1.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Breve descripción de la función
 * 
 * Descripción detallada de qué hace, parámetros especiales,
 * y valor de retorno.
 * 
 * @param string $parametro Descripción del parámetro
 * @return bool true si es exitoso, false si hay error
 * 
 * @since 1.0
 */
function hacer_algo($parametro) {
    // Validación
    if (empty($parametro)) {
        return false;
    }
    
    // Lógica principal
    $resultado = procesarDatos($parametro);
    
    // Logging
    log_accion('Acción completada', 'info');
    
    return $resultado;
}
```

### Naming Conventions

- **Funciones:** `snake_case` en español: `crear_factura()`
- **Clases:** `PascalCase`: `class SincronizadorAlegra()`
- **Constantes:** `UPPER_SNAKE_CASE`: `ALEGRA_API_URL`
- **Variables:** `camelCase` o `snake_case`: `$productoId` o `$producto_id`

### Seguridad

**Siempre sanitizar y escapar:**

```php
// ❌ INCORRECTO
$email = $_POST['email'];

// ✅ CORRECTO
$email = sanitize_email($_POST['email']);
echo esc_attr($email);
```

**Funciones recomendadas:**
- Input: `sanitize_text_field()`, `sanitize_email()`, `intval()`
- Output: `esc_html()`, `esc_attr()`, `esc_url()`
- Database: `$wpdb->prepare()`

---

## 📝 Proceso de Contribución

### Paso 1: Identificar Cambios

Elige una de estas opciones:

**a) Reportar un Bug**
- Abre un issue describiendo el problema
- Incluye pasos para reproducir
- Adjunta logs relevantes

**b) Sugerir una Feature**
- Abre un issue describiendo la funcionalidad
- Explica el caso de uso
- Propón la implementación

**c) Hacer un Pull Request Directo**
- Si ya tienes la solución lista

### Paso 2: Implementar Cambios

```bash
# Asegúrate de estar en la rama correcta
git status

# Haz tus cambios
# ...

# Revisa los cambios
git diff

# Stage los cambios
git add plugins/ruta/archivo.php

# Commit con mensaje descriptivo
git commit -m "feat: agregar sincronización de inventario automática

- Añade función sync_inventario()
- Integra con hook woocommerce_thankyou
- Incluye logs detallados de operación"
```

### Paso 3: Mensajes de Commit

Usa el formato **Conventional Commits**:

```
type(scope): descripción breve

Descripción más detallada de los cambios realizados.
Puede ser multilínea.

- Bullet point 1
- Bullet point 2

Fixes #123
```

**Tipos válidos:**
- `feat:` Nueva característica
- `fix:` Corrección de bug
- `docs:` Cambios en documentación
- `refactor:` Cambios sin alteración funcional
- `perf:` Mejoras de rendimiento
- `test:` Añadir/modificar tests
- `chore:` Cambios diversos (dependencias, etc)

### Paso 4: Push y Pull Request

```bash
# Push a tu fork
git push origin feature/nombre-descriptivo
```

En GitHub:
1. Verás un botón "Compare & pull request"
2. Haz clic
3. Completa el template del PR
4. Describe qué cambios hiciste y por qué

**Template de PR:**

```markdown
## Descripción
Breve descripción de los cambios.

## Tipo de Cambio
- [ ] Bug fix
- [ ] Nueva característica
- [ ] Cambio incompatible (breaking change)
- [ ] Cambio en documentación

## Testing
Describe cómo se puede probar esto.

## Checklist
- [ ] Mi código sigue los estándares del proyecto
- [ ] He testeado mis cambios
- [ ] He incluido logs apropiados
- [ ] He actualizado la documentación
```

---

## 🧪 Testing

### Pruebas Manuales

**Antes de hacer commit:**

1. **Activar modo debug:**
```php
// wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

2. **Revisar logs:**
```bash
tail -f /wp-content/debug.log
```

3. **Casos de prueba:**
   - Prueba con datos válidos
   - Prueba con datos inválidos
   - Prueba en modo testing
   - Verifica logs

### Pruebas Automáticas

Si trabajas con PHPUnit:

```bash
# Correr tests
phpunit

# Con coverage
phpunit --coverage-html coverage/
```

---

## 📚 Mejorando la Documentación

La documentación es crucial. Contribuciones de documentación son muy bienvenidas.

### Crear Nueva Documentación

1. Crea archivo en `/docs/` con nombre descriptivo
2. Usa Markdown
3. Incluye ejemplos de código
4. Actualiza el índice en README.md

**Ejemplo:**
```markdown
# Guía de API

## Endpoints Disponibles

### GET /sincronizar
Valida y sincroniza inventario.

**Parámetros:**
- `product_id` (int, requerido)
- `force` (bool, opcional)

**Respuesta:**
```json
{
  "success": true,
  "message": "Sincronización completada"
}
```
```

---

## 🐛 Reportando Bugs

### Información Necesaria

Por favor incluye:

1. **Descripción clara del bug**
2. **Pasos para reproducir**
3. **Comportamiento esperado**
4. **Comportamiento actual**
5. **Entorno:**
   - Versión de WordPress
   - Versión de WooCommerce
   - Versión de PHP
   - Pasos de instalación realizados

### Adjuntar Logs

Copia relevante del log:
```
[2026-02-10 14:30:45] [127.0.0.1] [admin] [ERROR] Error creando cliente
Stack trace: ...
```

---

## 📋 Checklist Pre-Commit

Antes de hacer commit, verifica:

- [ ] El código sigue los estándares
- [ ] No hay errores PHP de sintaxis
- [ ] Incluyo comentarios en código complejo
- [ ] He añadido logs apropiados
- [ ] He testeado manualmente
- [ ] He actualizado documentación relevante
- [ ] El mensaje de commit es descriptivo
- [ ] No hay credenciales en el código
- [ ] He revisado los cambios con `git diff`

---

## 🔄 Proceso de Review

Después de hacer un PR:

1. El mantenedor revisará el código
2. Puede solicitar cambios
3. Resuelve comentarios/sugerencias
4. Responde en el PR
5. Una vez aprobado, se hará merge

**Tiempo estimado:** 3-7 días hábiles

---

## 💡 Ideas para Contribuir

Si no sabes por dónde empezar:

- [ ] Mejorar documentación
- [ ] Agregar más localidades
- [ ] Optimizar funciones de log
- [ ] Añadir más tests
- [ ] Mejorar manejo de errores
- [ ] Agregar soporte multi-idioma
- [ ] Crear panel de administración
- [ ] Añadir campos personalizados adicionales

---

## 📞 Contacto y Soporte

- **Issues:** [GitHub Issues](https://github.com/tuusuario/wordpress-departamentos/issues)
- **Discussions:** [GitHub Discussions](https://github.com/tuusuario/wordpress-departamentos/discussions)
- **Email:** support@gastrofarma.co

---

¡Gracias por ayudarnos a mejorar este proyecto! 🙌
