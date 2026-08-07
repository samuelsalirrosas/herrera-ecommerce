<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Product;
use App\Models\Stock;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    // Actualizar datos cada 15 segundos
    protected static ?string $pollingInterval = '15s';

    protected function getStats(): array
    {
        return [
            // Tarjeta 1: Total de dinero (Suma de la columna total_price)
            Stat::make('Ingresos Totales', '$' . number_format(Order::sum('total_price'), 2))
                ->description('Total recaudado')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->chart([7, 2, 10, 3, 15, 4, 17]), // Gráfico decorativo

            // Tarjeta 2: Cantidad de Órdenes
            Stat::make('Órdenes Registradas', Order::count())
                ->description('Total de pedidos')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('primary'),

            // Tarjeta 3: Productos Activos
            Stat::make('Productos en Catálogo', Product::where('is_active', true)->count())
                ->description('Productos visibles')
                ->descriptionIcon('heroicon-m-archive-box')
                ->color('warning'),

            // Tarjeta 4: cuántos productos distintos tienen AL MENOS una fila de
            // stock (producto+variante+punto) en o por debajo de su umbral -- ver
            // LowStockAlert para el detalle fila por fila.
            Stat::make('Productos con stock bajo', Stock::lowStock()->distinct('product_id')->count('product_id'))
                ->description('Revisar en Logística > Inventario')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger'),
        ];
    }
}