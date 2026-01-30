<?php

namespace Tenantxi\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

class TenantInactiveException extends HttpException
{
    public function __construct(string $message = 'Tenant account is inactive.')
    {
        parent::__construct(403, $message);
    }
}
