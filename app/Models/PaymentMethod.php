<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $guarded = [];

    protected $casts = [
        'has_qr' => 'boolean',
        'show_phone' => 'boolean',
        'requires_proof' => 'boolean',
        'is_active' => 'boolean',
        'verification_code_length' => 'integer',
        'sort_order' => 'integer',
    ];

    /** Métodos visibles en el checkout, en el orden configurado desde Filament. */
    public static function activosOrdenados(): Collection
    {
        return static::where('is_active', true)->orderBy('sort_order')->get();
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? asset('storage/' . $this->logo) : null;
    }

    public function qrImageUrl(): ?string
    {
        return $this->qr_image ? asset('storage/' . $this->qr_image) : null;
    }

    /**
     * Texto del botón "Compartir" (Web Share API) en el checkout. Si el admin no
     * configuró uno propio, se arma uno genérico -- sin exponer el teléfono si
     * show_phone está apagado (ver Checkout::procesarPedido... no, ver el bloque
     * QR de checkout.blade.php).
     */
    public function shareTextEfectivo(): string
    {
        if (filled($this->share_text)) {
            return $this->share_text;
        }

        if ($this->show_phone && filled($this->phone)) {
            return "Puedes pagarme por {$this->name} al {$this->phone}";
        }

        return "Puedes pagarme por {$this->name}";
    }
}
