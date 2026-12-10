<?php

namespace App\Models;

use App\Domain\Core\Models\User as CoreUser;

class User extends CoreUser
{
    protected $connection = 'core';
}
