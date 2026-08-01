<?php

namespace App\Livewire;

use Livewire\Attributes\On;
use Livewire\Component;

class NavAuthStatus extends Component
{
    // Recibidos desde app.blade.php (<livewire:nav-auth-status ... />) -- no se
    // pueden pasar como atributos HTML sueltos en la etiqueta porque Livewire NO
    // los mezcla con el <li class="..."> raíz de la vista (solo inyecta wire:id/
    // wire:snapshot ahí); tienen que entrar como propiedades reales del componente.
    public bool $hideNavOptions = false;
    public bool $onCartRoute = false;

    #[On('auth-updated')]
    public function refresh()
    {
        // El listener no necesita hacer nada: Livewire re-renderiza el componente
        // después de cualquier evento recibido, y render() vuelve a leer Auth::user().
    }

    public function render()
    {
        return view('livewire.nav-auth-status');
    }
}
