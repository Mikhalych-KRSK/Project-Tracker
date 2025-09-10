<?php

namespace App\Exceptions\Auth;

use Exception;
use Illuminate\Http\Response;

class InvalidCredentialsException extends Exception
{
    public function __construct()
    {
        parent::__construct('Неверный логин или пароль', Response::HTTP_UNAUTHORIZED);
    }
}
