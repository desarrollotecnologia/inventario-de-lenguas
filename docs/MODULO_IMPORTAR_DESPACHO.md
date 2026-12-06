# Módulo: Importar Despacho desde Excel

Guía para **replicar** en otro proyecto Laravel el flujo de importación de despachos del sistema **Despachos de Lenguas**.

**Origen en este repositorio:**

| Archivo |
|---------|
| `app/Imports/DespachoImport.php` |
| `app/Http/Controllers/DespachoController.php` (métodos `import`, `store`) |
| `app/Models/Despacho.php` |
| `app/Models/DespachoProducto.php` |
| `resources/views/despachos/import.blade.php` |
| `routes/web.php` (rutas import + store) |
| Migraciones en `database/migrations/` (ver sección 5) |

---

## 1. Dependencia

```bash
composer require maatwebsite/excel
```

Publicar configuración solo si lo necesitas:

```bash
php artisan vendor:publish --provider="Maatwebsite\Excel\ExcelServiceProvider" --tag=config
```

---

## 2. Rutas

Dentro de un grupo con middleware `auth` y `verified` (como en este proyecto):

```php
use App\Http\Controllers\DespachoController;

Route::get('/despachos/importar', [DespachoController::class, 'import'])->name('despachos.import');
Route::post('/despachos', [DespachoController::class, 'store'])->name('despachos.store');

// Opcional: listado tras importar
Route::get('/despachos', [DespachoController::class, 'index'])->name('despachos.index');
```

---

## 3. Controlador

Imports necesarios en `DespachoController.php`:

```php
use App\Imports\DespachoImport;
use Maatwebsite\Excel\Facades\Excel;
```

Métodos del módulo de importación:

```php
/**
 * Formulario para importar un despacho desde Excel.
 */
public function import()
{
    return view('despachos.import');
}

/**
 * Procesar la importación del archivo Excel.
 */
public function store(Request $request)
{
    $request->validate([
        'excel_file' => 'required|file|mimes:xls,xlsx|max:2048',
    ]);

    try {
        Excel::import(new DespachoImport(auth()->id()), $request->file('excel_file'));

        return redirect()
            ->route('despachos.index')
            ->with('success', 'Despacho importado correctamente.');
    } catch (\Exception $e) {
        report($e);
        return back()
            ->with('error', 'Error al procesar el archivo. Verifica que el formato sea correcto.');
    }
}
```

> `max:2048` = 2 MB. Ajusta el valor si tus archivos son más grandes.

---

## 4. Mapa del archivo Excel

`DespachoImport` usa **Maatwebsite `ToCollection`**: las filas son **índice base 0** (fila 1 del Excel = índice 0).

### Cabecera del despacho

| Dato | Índice PHP `$rows[fila][columna]` | Valor por defecto si vacío |
|------|-----------------------------------|----------------------------|
| Fecha expedición | `[5][2]` | `null` |
| Placa remolque | `[5][5]` | `SXT 135` |
| Conductor | `[7][2]` | `Sin conductor` |
| Destino general | `[9][2]` | `TEMP1` |

### Detalle de productos

- **Desde la fila índice 14** hasta el final de la hoja.
- **Columna 0**: código (puede venir con texto después de un espacio; solo se toma la primera parte).
- **Columna 4**: decomisos.
- **Columna 5**: destino específico.
- **Columna 6**: fecha de beneficio.

### Reglas de código de producto

1. Formato obligatorio (regex): `^\d{4}-\d{5}-\d{4}$`  
   Ejemplo: `2601-11413-1001`.
2. Si termina en **`-1001`** → **LENGUA**: se guarda como `{base}-6000` (base = dos primeros segmentos, ej. `2601-11413-6000`). Incrementa contador `lenguas` del despacho.
3. Si termina en **`-1002`** → **COLA**: código sin cambiar.
4. Otros sufijos → descripción **PRODUCTO**, código sin cambiar.

### Fechas

`parseFecha()` acepta:

- Números seriales de Excel.
- Cadenas: `d/m/Y H:i:s`, `d/m/Y H:i`, `d/m/Y`, `Y-m-d H:i:s`, `Y-m-d`, `d-m-Y`, o `Carbon::parse` genérico.

---

## 5. Base de datos

### Orden de migraciones en este proyecto

1. `2026_02_04_005557_create_despachos_table.php`
2. `2026_02_05_013039_create_despacho_productos_table.php`
3. `2026_02_05_014055_add_columns_to_despachos_table.php`
4. `2026_02_18_222756_add_created_by_to_despachos_table.php`

### Esquema lógico usado por el importador

**Tabla `despachos`** (campos que escribe el import):

- `conductor`
- `placa_remolque`
- `destino_general`
- `fecha_expedicion` (datetime)
- `lenguas` (int, contador de lenguas -1001)
- `archivo_original` (nombre del Excel)
- `usuario_id`, `created_by` (FK `users`)

**Tabla `despacho_productos`**:

- `despacho_id`, `codigo_producto`, `descripcion_producto`
- `peso_frio`, `peso_caliente`, `temperatura` (el import pone 0 / null)
- `decomisos`, `destino_especifico`, `fecha_beneficio`

En un proyecto nuevo puedes unificar las migraciones en una sola si no necesitas el historial de columnas legacy de `despachos`.

---

## 6. Modelos

### `app/Models/Despacho.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Despacho extends Model
{
    use HasFactory;

    protected $fillable = [
        'conductor',
        'placa_remolque',
        'destino_general',
        'fecha_expedicion',
        'lenguas',
        'archivo_original',
        'usuario_id',
        'created_by',
    ];

    protected $casts = [
        'fecha_expedicion' => 'datetime',
        'lenguas' => 'integer',
    ];

    public function productos()
    {
        return $this->hasMany(DespachoProducto::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected static function booted()
    {
        static::creating(function ($despacho) {
            if (Auth::check()) {
                $despacho->created_by = Auth::id();
            }
        });
    }
}
```

### `app/Models/DespachoProducto.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DespachoProducto extends Model
{
    use HasFactory;

    protected $table = 'despacho_productos';

    protected $fillable = [
        'despacho_id',
        'codigo_producto',
        'descripcion_producto',
        'peso_frio',
        'peso_caliente',
        'temperatura',
        'decomisos',
        'destino_especifico',
        'fecha_beneficio',
    ];

    protected $casts = [
        'fecha_beneficio' => 'datetime',
        'peso_frio' => 'decimal:2',
        'peso_caliente' => 'decimal:2',
        'temperatura' => 'decimal:2',
    ];

    public function despacho()
    {
        return $this->belongsTo(Despacho::class);
    }
}
```

---

## 7. Importador completo

### `app/Imports/DespachoImport.php`

```php
<?php

namespace App\Imports;

use App\Models\Despacho;
use App\Models\DespachoProducto;
use Maatwebsite\Excel\Concerns\ToCollection;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class DespachoImport implements ToCollection
{
    protected $usuarioId;

    public function __construct($usuarioId)
    {
        $this->usuarioId = $usuarioId;
    }

    public function collection(Collection $rows)
    {
        try {
            $fechaExpedicion = $this->parseFecha($rows[5][2] ?? null);
            $placaRemolque = $rows[5][5] ?? 'SXT 135';
            $conductor = $rows[7][2] ?? 'Sin conductor';
            $destinoGeneral = $rows[9][2] ?? 'TEMP1';

            $despacho = Despacho::create([
                'conductor' => $conductor,
                'placa_remolque' => $placaRemolque,
                'destino_general' => $destinoGeneral,
                'fecha_expedicion' => $fechaExpedicion,
                'lenguas' => 0,
                'archivo_original' => request()->file('excel_file')->getClientOriginalName(),
                'usuario_id' => $this->usuarioId,
                'created_by' => $this->usuarioId,
            ]);

            $contadorLenguas = 0;

            for ($i = 14; $i < $rows->count(); $i++) {
                $row = $rows[$i];

                if (empty($row[0])) {
                    continue;
                }

                $codigoCompleto = trim($row[0] ?? '');
                if (empty($codigoCompleto)) {
                    continue;
                }

                $partes = explode(' ', $codigoCompleto, 2);
                $codigo = $partes[0] ?? $codigoCompleto;

                if (! preg_match('/^\d{4}-\d{5}-\d{4}$/', $codigo)) {
                    continue;
                }

                $codigoBase = $this->obtenerCodigoBase($codigo);
                $esLengua = str_ends_with($codigo, '-1001');

                if ($esLengua) {
                    $codigoFinal = $codigoBase.'-6000';
                    $descripcion = 'LENGUA';
                    $contadorLenguas++;
                } else {
                    $codigoFinal = $codigo;
                    $descripcion = str_ends_with($codigo, '-1002') ? 'COLA' : 'PRODUCTO';
                }

                $decomisos = trim($row[4] ?? '');
                $destinoEspecifico = trim($row[5] ?? '');
                $fechaBeneficio = $this->parseFecha($row[6] ?? null);

                DespachoProducto::create([
                    'despacho_id' => $despacho->id,
                    'codigo_producto' => $codigoFinal,
                    'descripcion_producto' => $descripcion,
                    'peso_frio' => 0,
                    'peso_caliente' => 0,
                    'temperatura' => null,
                    'decomisos' => $decomisos,
                    'destino_especifico' => $destinoEspecifico,
                    'fecha_beneficio' => $fechaBeneficio,
                ]);
            }

            $despacho->update(['lenguas' => $contadorLenguas]);
        } catch (\Exception $e) {
            report($e);
            throw new \Exception('Error al procesar el archivo. Verifica que el formato sea correcto.');
        }
    }

    private function obtenerCodigoBase($codigo)
    {
        $partes = explode('-', $codigo);

        if (count($partes) >= 3) {
            return $partes[0].'-'.$partes[1];
        }

        return $codigo;
    }

    private function parseFecha($fecha)
    {
        if (empty($fecha)) {
            return null;
        }

        try {
            if (is_numeric($fecha)) {
                return Carbon::instance(
                    \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($fecha)
                );
            }

            if (is_string($fecha)) {
                $formatos = [
                    'd/m/Y H:i:s',
                    'd/m/Y H:i',
                    'd/m/Y',
                    'Y-m-d H:i:s',
                    'Y-m-d',
                    'd-m-Y',
                ];

                foreach ($formatos as $formato) {
                    try {
                        return Carbon::createFromFormat($formato, trim($fecha));
                    } catch (\Exception $e) {
                        continue;
                    }
                }

                return Carbon::parse($fecha);
            }

            return null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
```

---

## 8. Vista del formulario

Ruta del archivo: `resources/views/despachos/import.blade.php`

- Layout: `<x-app-layout>` (Laravel Breeze en este proyecto).
- Formulario: `POST` → `route('despachos.store')`, `enctype="multipart/form-data"`.
- Campo archivo: **`name="excel_file"`** (debe coincidir con validación y con `request()->file('excel_file')` en el importador).

```blade
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/logo.png') }}" alt="Logo Institucional" class="h-10 w-auto object-contain">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Importar Despacho') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    @if(session('success'))
                        <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">
                            {!! session('success') !!}
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                            {!! session('error') !!}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mb-6">
                        <h3 class="text-lg font-semibold mb-2">Instrucciones</h3>
                        <ul class="list-disc list-inside text-gray-600 space-y-1">
                            <li>Selecciona el archivo Excel de despacho (.xls o .xlsx)</li>
                            <li>El sistema extraerá automáticamente: Conductor, Placa, Destinos y Productos</li>
                            <li>Se creará un registro completo del despacho</li>
                        </ul>
                    </div>

                    <form action="{{ route('despachos.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                        @csrf

                        <div>
                            <label for="excel_file" class="block text-sm font-medium text-gray-700 mb-2">
                                Archivo Excel
                            </label>
                            <input
                                type="file"
                                name="excel_file"
                                id="excel_file"
                                accept=".xls,.xlsx"
                                required
                                class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 focus:outline-none focus:border-blue-500"
                            >
                            <p class="mt-1 text-sm text-gray-500">Formatos permitidos: XLS, XLSX (máx. 2MB)</p>
                        </div>

                        <div class="flex items-center gap-4">
                            <button
                                type="submit"
                                class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-md transition duration-200"
                            >
                                Importar Despacho
                            </button>

                            <a
                                href="{{ route('despachos.index') }}"
                                class="px-6 py-3 bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold rounded-lg transition duration-200"
                            >
                                Volver al Listado
                            </a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

---

## 9. Enlaces en la interfaz

### Dashboard (tarjeta “Importar Despacho”)

```blade
<a href="{{ route('despachos.import') }}" class="group">
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-lg transition-shadow duration-300">
        <div class="p-6">
            <h3 class="text-xl font-semibold text-gray-900 mb-2">Importar Despacho</h3>
            <p class="text-gray-600 text-sm">Cargar nuevo despacho desde Excel</p>
        </div>
    </div>
</a>
```

### Menú lateral (`layouts/app.blade.php`)

```blade
<a href="{{ route('despachos.import') }}">Importar Excel</a>
```

### Listado de despachos

```blade
<a href="{{ route('despachos.import') }}">+ Importar Nuevo Despacho</a>
```

---

## 10. Checklist de replicación

| Paso | Acción |
|------|--------|
| 1 | `composer require maatwebsite/excel` |
| 2 | Copiar migraciones / crear tablas `despachos` y `despacho_productos` |
| 3 | Copiar modelos `Despacho` y `DespachoProducto` |
| 4 | Crear `app/Imports/DespachoImport.php` |
| 5 | Añadir `import()` y `store()` al controlador |
| 6 | Registrar rutas GET/POST con autenticación |
| 7 | Copiar vista `despachos/import.blade.php` (adaptar layout si no usas Breeze) |
| 8 | Probar con un Excel real de la plantilla institucional |

---

## 11. Notas importantes

1. **Plantilla fija**: cualquier cambio en la estructura del Excel exige actualizar índices en `DespachoImport::collection()`.
2. **Usuario**: el import recibe `auth()->id()`; el usuario debe estar autenticado en `store()`.
3. **Transacciones**: el importador actual no envuelve todo en `DB::transaction()`; si falla a mitad de hoja, puede quedar un despacho parcial. Para producción puedes envolver `collection()` en una transacción.
4. **Permisos**: en este proyecto el permiso `importar excel` existe en `RoleSeeder`; opcionalmente valida en `store()` con `$request->user()->can('importar excel')`.

---

*Documento generado para el repositorio Despachos de Lenguas. Última alineación con el código en `main` del proyecto.*