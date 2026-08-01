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

    public function textoResumen(): string
    {
        $linea = "{$this->calle} {$this->numero}";

        if ($this->interior) {
            $linea .= ", {$this->interior}";
        }

        return "{$linea}, {$this->distrito_nombre}";
    }
}
