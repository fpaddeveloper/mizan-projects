<?php

namespace App\Auth;

use RuntimeException;

/** A sign-in turned down: by the bank's auth-service, or by Mizan. [code] tells the app which text to show. */
class SignInFailed extends RuntimeException
{
    public const WRONG_CREDENTIALS = 'wrong_credentials';

    public const WRONG_CODE = 'wrong_code';

    public const LOCKED = 'locked';

    public const NO_ACCESS = 'no_access';

    public const NOT_EMPLOYEE = 'not_employee';

    public const DEACTIVATED = 'deactivated';

    public const UNAVAILABLE = 'unavailable';

    /** A Mizan username and password that don't match (the same code Keycloak gives). */
    public const WRONG_PASSWORD = 'invalid_grant';

    /** The account has its own Mizan password (App\Auth\AccountLogin), so the bank's sign-in is not for it. */
    public const USE_ACCOUNT = 'use_account';

    public function __construct(public readonly string $reason, string $message, public readonly int $status = 401)
    {
        parent::__construct($message);
    }
}
