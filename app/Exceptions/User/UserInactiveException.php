<?php

namespace App\Exceptions\User;

use Exception;
use Illuminate\Http\Response;

class UserInactiveException extends Exception
{
    public function __construct()
    {
        parent::__construct('Пользователь неактивен', Response::HTTP_FORBIDDEN);
    }
}
