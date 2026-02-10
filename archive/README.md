# 📦 Archive - Archivos Históricos

Esta carpeta contiene las versiones **originales** de los archivos utilizados para la actualización inicial.

## 📋 Contenido

| Archivo | Descripción | Estado |
|---------|-------------|--------|
| `Alegra.php` | Script original de integración Alegra | ✅ Refactorizado en `/plugins/alegra-sincronizacion/` |
| `Alegra-Facturas.php` | Versión 1 de facturación | ✅ Refactorizado en `/plugins/alegra-facturacion/` |
| `Alegra-Facturas-Limpio.php` | Versión 2 limpia de facturación | ✅ Refactorizado en `/plugins/alegra-facturacion/` |
| `Alegra-Facturas-V2-Limpio.php` | Versión 3 optimizada | ✅ Refactorizado en `/plugins/alegra-facturacion/` |
| `Alegra-Sync-Inventario.php` | Script original de sincronización | ✅ Refactorizado en `/plugins/alegra-sincronizacion/` |
| `localidades.php` | Snippet de checkout original | ✅ Refactorizado en `/utils/checkout-localidades.php` |
| `whatsapp-flotante.php` | Widget WhatsApp original | ✅ Refactorizado en `/plugins/whatsapp-widget/` |

## 🔄 Estado de Migración

Todos estos archivos han sido:
1. ✅ Reorganizados en estructura profesional
2. ✅ Documentados con estándares WordPress
3. ✅ Separados en componentes reutilizables
4. ✅ Incluidos en control de versiones Git

## 📝 Por Qué Están Aquí

Estos archivos se conservan como **referencia histórica** por si necesitas:
- Comparar cambios con versiones anteriores
- Entender la evolución del código
- Recuperar lógica original si es necesario

## 🗑️ ¿Puedo Eliminarlos?

**Sí, puedes eliminar esta carpeta con seguridad** después de:
1. ✅ Verificar que los plugins en `/plugins/` funcionan correctamente
2. ✅ Hacer un backup del repositorio
3. ✅ Confirmar que no necesitas referencias históricas

```bash
# Para eliminarlos después:
rm -rf archive/
git add .
git commit -m "chore: eliminar archivos históricos"
```

## 🔗 Ubicación de Archivos Actuales

```
Migrado de:                    A:
──────────────────────────────────────────────────────
Alegra.php                  → plugins/alegra-sincronizacion/
Alegra-Sync-Inventario.php  → plugins/alegra-sincronizacion/
Alegra-Facturas*.php        → plugins/alegra-facturacion/
localidades.php             → utils/checkout-localidades.php
whatsapp-flotante.php       → plugins/whatsapp-widget/
```

---

**Acceso desde raíz:** `../archive/`
