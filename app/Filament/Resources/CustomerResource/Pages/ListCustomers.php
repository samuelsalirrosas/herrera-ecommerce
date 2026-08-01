<?php

namespace App\Filament\Resources\CustomerResource\Pages;

use App\Filament\Resources\CustomerResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label('Descargar Listado')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => $this->downloadCsv()),
        ];
    }

    private function downloadCsv(): StreamedResponse
    {
        $customers = CustomerResource::getEloquentQuery()->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="clientes-' . now()->format('Y-m-d') . '.csv"',
        ];

        return response()->streamDownload(function () use ($customers) {
            $output = fopen('php://output', 'w');

            // BOM para que Excel reconozca UTF-8 correctamente.
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, ['Nombre', 'Correo', 'Teléfono', 'Fecha de Nacimiento', 'Registrado con', 'Correo Verificado', 'Pedidos', 'Fecha de Registro']);

            foreach ($customers as $customer) {
                fputcsv($output, [
                    $customer->name,
                    $customer->email,
                    $customer->phone,
                    $customer->birth_date?->format('Y-m-d'),
                    $customer->google_id ? 'Google' : 'Correo y contraseña',
                    $customer->email_verified_at ? 'Sí' : 'No',
                    $customer->orders_count,
                    $customer->created_at->format('Y-m-d H:i'),
                ]);
            }

            fclose($output);
        }, 'clientes-' . now()->format('Y-m-d') . '.csv', $headers);
    }
}
