<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Address extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'label',
        'departamento_id',
        'departamento_nombre',
        'provincia_id',
        'provincia_nombre',
        'distrito_id',
        'distrito_nombre',
        'calle',
        'numero',
        'interior',
        'referencia',
        'celular',
        'es_favorita',
    ];

    protected function casts(): array
    {
        return [
            'es_favorita' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function crearParaUsuario(int $userId, array $datos): self
    {
        return DB::transaction(function () use ($userId, $datos) {
            if (! empty($datos['es_favorita'])) {
                self::where('user_id', $userId)->update(['es_favorita' => false]);
            }

            return self::create([...$datos, 'user_id' => $userId]);
        });
    }

    /**
     * Actualiza esta dirección con los datos del form de edición. Misma regla
     * que crearParaUsuario() para "es_favorita": una sola dirección favorita
     * por usuario, así que marcar esta como favorita desmarca cualquier otra
     * (never a sí misma, ya que el update de abajo la sobreescribe de todas
     * formas con el valor nuevo).
     */
    public function actualizarParaUsuario(array $datos): self
    {
        return DB::transaction(function () use ($datos) {
            if (! empty($datos['es_favorita'])) {
                self::where('user_id', $this->user_id)->where('id', '!=', $this->id)->update(['es_favorita' => false]);
            }

            $this->update($datos);

            return $this;
        });
    }

    public function textoResumen(): string
    {
        $linea = "{$this->calle} {$this->numero}";

        if ($this->interior) {
            $linea .= ", {$this->interior}";
        }

        $linea .= ", {$this->distrito_nombre}";

        if ($this->referencia) {
            $linea .= " — Ref: {$this->referencia}";
        }

        return $linea;
    }
}
