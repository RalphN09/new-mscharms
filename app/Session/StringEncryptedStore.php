<?php

namespace App\Session;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Session\EncryptedStore;

/**
 * Encrypted session store that never reconstructs PHP objects while decrypting.
 *
 * The framework's EncryptedStore wraps the payload in serialize() and calls
 * decrypt() with unserialize enabled, so anyone holding an accepted APP_KEY
 * could smuggle object gadgets past the JSON serializer. This store encrypts
 * and decrypts plain strings instead. Envelopes written by the framework
 * store (a serialized string) are still read, but only through
 * unserialize() with allowed_classes => false.
 */
class StringEncryptedStore extends EncryptedStore
{
    /**
     * @param  string  $data
     */
    protected function prepareForUnserialize($data): string
    {
        try {
            $decrypted = $this->encrypter->decrypt($data, unserialize: false);
        } catch (DecryptException) {
            return $this->emptyPayload();
        }

        if (! $this->isSerializedString($decrypted)) {
            return $decrypted;
        }

        $legacy = @unserialize($decrypted, ['allowed_classes' => false]);

        return is_string($legacy) ? $legacy : $this->emptyPayload();
    }

    /**
     * @param  string  $data
     */
    protected function prepareForStorage($data): string
    {
        return $this->encrypter->encrypt($data, serialize: false);
    }

    /**
     * Whether the decrypted value is a legacy serialize()d string envelope.
     */
    private function isSerializedString(string $value): bool
    {
        return preg_match('/\As:\d+:".*";\z/s', $value) === 1;
    }

    private function emptyPayload(): string
    {
        return $this->serialization === 'json' ? json_encode([]) : serialize([]);
    }
}
