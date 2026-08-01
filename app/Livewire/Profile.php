<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;

#[Layout('layouts.app')]
class Profile extends Component
{
    public $nombres = '';
    public $apellidos = '';
    public $celular = '';
    public $fechaNacimiento = '';

    public $savedMessage = '';

    protected $rules = [
        'nombres'         => 'required|string|min:2',
        'apellidos'       => 'required|string|min:2',
        'celular'         => 'required|digits:9',
        'fechaNacimiento' => 'required|date|before_or_equal:today',
    ];

    protected $messages = [
        'nombres.required'                => 'El nombre es obligatorio.',
        'apellidos.required'              => 'El apellido es obligatorio.',
        'celular.required'                => 'El celular es obligatorio.',
        'celular.digits'                  => 'El celular debe tener exactamente 9 dígitos.',
        'fechaNacimiento.required'        => 'La fecha de nacimiento es obligatoria.',
        'fechaNacimiento.date'            => 'Ingresa una fecha válida.',
        'fechaNacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser una fecha futura.',
    ];

    public function mount()
    {
        $user = Auth::user();

        [$primerNombre, $resto] = array_pad(explode(' ', $user->name, 2), 2, '');
        $this->nombres = $primerNombre;
        $this->apellidos = $resto;
        $this->celular = $user->phone ?? '';
        $this->fechaNacimiento = $user->birth_date?->format('Y-m-d') ?? '';
    }

    public function updated($propertyName)
    {
        $this->validateOnly($propertyName);
    }

    public function guardar()
    {
        $this->validate();

        Auth::user()->update([
            'name'       => trim("{$this->nombres} {$this->apellidos}"),
            'phone'      => $this->celular,
            'birth_date' => $this->fechaNacimiento,
        ]);

        $this->savedMessage = 'Tus datos se actualizaron correctamente.';
    }

    public function render()
    {
        return view('livewire.profile', [
            'orders' => Auth::user()->orders()->latest()->get(),
        ]);
    }
}
