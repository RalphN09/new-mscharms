<?php

namespace App\Session;

use Illuminate\Session\SessionManager as BaseSessionManager;

/**
 * Builds encrypted sessions with StringEncryptedStore so that enabling
 * SESSION_ENCRYPT never routes session data through unrestricted unserialize().
 */
class SessionManager extends BaseSessionManager
{
    /**
     * @param  \SessionHandlerInterface  $handler
     */
    protected function buildEncryptedSession($handler): StringEncryptedStore
    {
        return new StringEncryptedStore(
            $this->config->get('session.cookie'),
            $handler,
            $this->container['encrypter'],
            null,
            $this->config->get('session.serialization', 'php'),
        );
    }
}
