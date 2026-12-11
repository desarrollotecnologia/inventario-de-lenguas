# Manual de usuario — Rol Planillaje

Guía práctica para quienes ingresan con el rol **Planillaje** en el Inventario de Lenguas.

**Acceso típico:** menú principal tras iniciar sesión.  
**Perfil:** consulta de stock, ajuste de destinos/etiquetas, seguimiento por código y revisión de decomisos (sin registrar decomisos nuevos).

---

## 1. Qué puede hacer (y qué no)

### Con la matriz base del rol

| Módulo en el menú | Puede | No puede |
|-------------------|-------|----------|
| **Dashboard** | Ver KPIs, gráficas e ingresos por día de turno | — |
| **Inventario de Lenguas** | Buscar, filtrar y exportar stock disponible | Despachar / despostar |
| **Destinos y etiquetas** | Cambiar destino, marcar ADI./SAL., destino masivo, filtros por vencer/vencidas | — |
| **Historial del producto** | Consultar ficha, línea de tiempo y días en cava de un código | — |
| **Decomisos** | Consultar / filtrar / exportar (solo lectura) | Registrar decomiso manual |

### No viene en el menú base de Planillaje

- Despacho / Desposte / Entrega a conformidad  
- Historial de despacho  
- Gestión de usuarios / Observatorio  

Detalle de Destinos y etiquetas: `docs/destinos-y-etiquetas.md` (y PDF del manual si se regenera).

---

## 2. Ingreso al sistema

1. Abra la URL del aplicativo (en planta suele ser el servidor de producción, p. ej. `http://192.168.20.205:8007/`).
2. Inicie sesión con su **usuario** y **contraseña**.
3. Si es el primer acceso o le pidieron cambio de clave, complete el flujo de **cambiar contraseña**.
4. Desde el **Menú** elija el módulo que necesite.

Si olvidó la clave, use **¿Olvidó su contraseña?** (si el correo corporativo está configurado en el servidor).

---

## 3. Dashboard

Pantalla de resumen operativo.

### Tarjetas superiores (KPIs)

Pulse una tarjeta para ir al Inventario (o historial, según el caso) ya filtrado:

| Tarjeta | Qué muestra |
|---------|-------------|
| Inventario | Total disponible |
| Devoluciones | Solo lenguas marcadas como devolución |
| Por vencer | Vencen hoy o mañana |
| Vencidas | Ya pasaron la vida útil |
| Disponibles OK | Sin alerta de vencimiento |
| Despachos del mes | Métrica del mes |

### Gráfica «Ingresos · 5 días»

Cuenta lenguas por **día de plan/turno** (ref. turno), no por la hora exacta del registro.  
Así, si el registro cruza medianoche, sigue contando en el turno del día anterior.  
Clic en un día → Inventario con ese rango de fechas.

### Propietarios por vencer / vencidas

Listas cortas de propietarios con más urgencia. Clic en un nombre → Inventario filtrado por ese propietario y el criterio (por vencer o vencidas).

---

## 4. Inventario de Lenguas

Consulta el **stock disponible** (réplica local sincronizada desde SIRT). Solo ve lenguas **sin despachar**.

### Cómo buscar

1. Entre a **Inventario de Lenguas**.
2. Use filtros según necesite:
   - **ID producto** (parcial o completo)
   - **Propietario**
   - **Destino**
   - Rango de **fechas** (ref. turno)
   - Chips: **Adicionales**, **Salidas**, **Devoluciones**, **Por vencer**, **Vencidas**
3. Pulse buscar / aplicar.
4. Si hace falta, exporte a Excel.

### Columnas útiles para planillaje

| Columna | Significado |
|--------|-------------|
| ID producto | Código de la lengua |
| Propietario | Dueño / empresa |
| Destino | Destino logístico local |
| Plan de faena | Identificador del plan de faena en SIRT (`id_plan_faena`) |
| Días en cava | Antigüedad desde la fecha de registro |
| Fecha de vencimiento / Vida útil | Vencimiento = registro + 4 días |

### Colores / alertas

- **Ámbar / por vencer:** vida útil corta (hoy o mañana).  
- **Rojo / vencida:** ya venció.  
- **Morado / devolución:** ingresó como devolución.

---

## 5. Destinos y etiquetas

Módulo para ajustar el **destino logístico** y las marcas **ADI.** / **SAL.** sobre lenguas aún disponibles.

1. Menú → **Destinos y etiquetas**.
2. Busque por ID o propietario, o pulse **Próximas a vencer** / **Lenguas vencidas**.
3. Edite el destino fila a fila, o:
   - marque filas en **SEL.**,
   - escriba el destino en la barra superior,
   - pulse **Aplicar destino**,
   - confirme con **Guardar cambios**.
4. Active/desactive **ADI.** / **SAL.** según corresponda y guarde.

Los destinos editados aquí no los pisa la sync de SIRT (`destino_local`). Quedan registrados en la bitácora del **Historial del producto**.

Guía detallada: `docs/destinos-y-etiquetas.md`.

---

## 6. Historial del producto

Sirve para seguir **un código** de punta a punta.

1. Menú → **Historial del producto**.
2. Escriba el ID (ej. `2612-00623-6000`) y busque.  
   Si hay varias coincidencias, elija una de la lista.
3. Revise:
   - **Ficha** (tabla Campo / Valor): propietario, destino, plan de faena, fechas, peso, días en cava, vida útil, salida.
   - **Línea de tiempo:** ingreso, cambios de destino (si hay bitácora), despacho/desposte/decomiso.
   - **Gráfica de días en cava:** un punto por día en existencia; colores según vida útil / vencida / devolución.

**Tip:** no confundir con **Historial de despacho** (ese módulo lista despachos/despostes cerrados y no está en el menú base de Planillaje).

---

## 7. Decomisos (solo consulta)

1. Menú → **Decomisos**.
2. Filtre por fechas, búsqueda libre u otros criterios disponibles.
3. Consulte el listado (SIRT y/o manuales ya registrados).
4. Exporte a Excel si lo necesita.

**No** podrá registrar un decomiso manual: esa acción es de **Calidad** (u otros roles con escritura). Si intenta formularios de alta, el sistema lo bloqueará o no los mostrará.

Detalle técnico del módulo: `docs/decomisos-manual.md`.

---

## 8. Flujo diario sugerido (Planillaje)

1. Abrir **Dashboard** → mirar por vencer / vencidas e ingresos del turno.  
2. Ir a **Inventario** → filtrar por propietario, próximas a vencer o vencidas según la tarea.  
3. Ajustar destinos / ADI. / SAL. en **Destinos y etiquetas** cuando el proceso lo pida.  
4. Si un código genera duda → **Historial del producto** con ese ID.  
5. Si hay que contrastar retiro sanitario → **Decomisos** (consulta).  
6. Exportar a Excel cuando deba reportar o compartir.

---

## 9. Preguntas frecuentes

**¿Por qué no veo Destinos y etiquetas en el menú?**  
Tras el despliegue que lo agregó a la matriz, en el servidor debe ejecutarse `php artisan modulos:sync-matriz` y usted debe **cerrar sesión y volver a entrar**.

**¿Por qué un código no aparece en Inventario o Destinos?**  
Puede estar ya despachado, despostado o decomisado. Búsquelo en **Historial del producto**. Destinos solo lista disponibles (sin despachar).

**¿El destino que veo es el de SIRT?**  
En Inventario / Historial del producto / Destinos se muestra el **destino local** de la réplica. Si lo editó en Destinos y etiquetas, ese valor prevalece frente a la sync.

**¿Cuántos días dura la lengua en cava antes de vencer?**  
Vida útil operativa: **4 días** desde la fecha de registro (vencimiento = registro + 4).

---

## 10. Referencias

| Documento | Contenido |
|-----------|-----------|
| `docs/roles-y-modulos.md` | Matriz de roles y módulos |
| `docs/historial-lenguas.md` | Historial del producto |
| `docs/inventario/dashboard.md` | Dashboard |
| `docs/destinos-y-etiquetas.md` | Destinos y etiquetas |
| `docs/decomisos-manual.md` | Decomisos (técnico / consulta) |
| `docs/entrega-documentacion-proyecto.md` | Documentación general del proyecto |
