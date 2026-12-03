<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

/**
 * Quién puede ver o descargar un documento:
 *  - el cliente al que pertenece;
 *  - el equipo (asesor y admin), que gestiona a todos los clientes.
 * Cualquier otro usuario recibe 403.
 */
class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        return $user->isAdmin() || $user->isAdvisor() || $user->id === $document->user_id;
    }
}
