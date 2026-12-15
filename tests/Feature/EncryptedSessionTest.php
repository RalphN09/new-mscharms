<?php

namespace Tests\Feature;

use App\Session\StringEncryptedStore;
use Illuminate\Session\Store;
use Illuminate\Support\Str;
use Tests\TestCase;

class EncryptedSessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['session.encrypt' => true, 'session.serialization' => 'json']);
        SessionGadget::$woken = false;
    }

    public function test_encrypted_sessions_use_the_string_store(): void
    {
        $this->assertInstanceOf(StringEncryptedStore::class, $this->freshStore());
    }

    public function test_session_data_round_trips(): void
    {
        $store = $this->freshStore();
        $store->start();
        $store->put('cart_note', 'gift wrap');
        $store->save();

        $reopened = $this->reopen($store);

        $this->assertSame('gift wrap', $reopened->get('cart_note'));
    }

    public function test_legacy_framework_envelopes_are_still_readable(): void
    {
        $store = $this->freshStore();
        $legacyPayload = encrypt(json_encode(['cart_note' => 'engraving']));
        $store->getHandler()->write($store->getId(), $legacyPayload);

        $this->assertSame('engraving', $this->reopen($store)->get('cart_note'));
    }

    public function test_objects_inside_the_encrypted_envelope_are_never_reconstructed(): void
    {
        $store = $this->freshStore();
        $maliciousPayload = encrypt(new SessionGadget);
        $store->getHandler()->write($store->getId(), $maliciousPayload);

        $reopened = $this->reopen($store);

        $this->assertFalse(SessionGadget::$woken);
        $this->assertSame([], array_diff_key($reopened->all(), ['_token' => true]));
    }

    private function freshStore(): Store
    {
        $store = $this->app['session']->driver('array');
        $store->setId(Str::random(40));

        return $store;
    }

    private function reopen(Store $store): Store
    {
        $reopened = new StringEncryptedStore('test', $store->getHandler(), $this->app['encrypter'], $store->getId(), 'json');
        $reopened->start();

        return $reopened;
    }
}

class SessionGadget
{
    public static bool $woken = false;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __unserialize(array $data): void
    {
        self::$woken = true;
    }
}
