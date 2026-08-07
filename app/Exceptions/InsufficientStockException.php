<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Se lanza desde StockService::adjust() cuando un movimiento dejaría el
 * stock en negativo -- nunca se permite, ni en ventas ni en ajustes
 * manuales (ver StockService). El mensaje ya viene listo en español para
 * mostrarse tal cual al cliente (Checkout::procesarPedido) o al admin
 * (acciones de Filament), sin necesidad de re-formatearlo.
 */
class InsufficientStockException extends RuntimeException
{
}
