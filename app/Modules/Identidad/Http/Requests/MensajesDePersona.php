<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Requests;

/** Mensajes del formulario de una persona, en el idioma del cliente. */
trait MensajesDePersona
{
    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.required' => 'Poné el nombre de la persona.',
            'usuario.required' => 'Poné el usuario con el que va a entrar.',
            'usuario.regex' => 'El usuario puede tener letras, números, puntos, guiones y guiones bajos, sin espacios.',
            'usuario.unique' => 'Ya hay una persona con ese usuario.',
            'email.required' => 'Poné el correo: con él recupera la contraseña y recibe los avisos si los elige.',
            'email.email' => 'El correo no es válido.',
            'email.unique' => 'Ya hay una persona con ese correo.',
        ];
    }
}
