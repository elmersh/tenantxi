<?php

namespace Tenantxi\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

class ImpersonationException extends HttpException
{
    public function __construct(string $message = 'Invalid or expired impersonation token.')
    {
        parent::__construct(403, $message);
    }
}
