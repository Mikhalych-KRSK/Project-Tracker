<?php

namespace App\Exceptions\User;

use Exception;
use Illuminate\Http\Response;

class UserBlockedException extends Exception
{
    public function __construct()
    {
        parent::__construct('Пользователь заблокирован', Response::HTTP_FORBIDDEN);
    }
}
