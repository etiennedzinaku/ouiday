<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // Donne accès à $this->authorize() pour appliquer les policies.
    use AuthorizesRequests;
}
