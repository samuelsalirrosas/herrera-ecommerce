<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reclamo extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo_reclamo', 'nombres', 'dni', 'email', 'celular', 
        'tipo', 'numero_pedido', 'fecha_pedido', 'monto_reclamo', 'detalle'
    ];
}