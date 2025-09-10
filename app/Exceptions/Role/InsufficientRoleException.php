<?php

namespace App\Exceptions\Role;

use Exception;
use Illuminate\Http\Response;

class InsufficientRoleException extends Exception
{
    public function __construct()
    {
        parent::__construct('Недостаточно прав', Response::HTTP_FORBIDDEN);
    }
}
