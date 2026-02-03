<?php

declare(strict_types=1);

use App\Actions\ViewingSession\VerifyFingerprintAction;
use App\Enums\SessionConfig;
use App\Models\ViewingSession;

beforeEach(function (): void {
    $this->action = app(VerifyFingerprintAction::class);
});

test('returns true for matching fingerprint', function (): void {
    $session = ViewingSession::factory()
        ->withFingerprint('192.168.1.100', 'Mozilla/5.0 Test')
        ->create();

    expect($this->action->execute($session, '192.168.1.100', 'Mozilla/5.0 Test'))->toBeTrue();
});

test('returns false for mismatched ip', function (): void {
    $session = ViewingSession::factory()
        ->withFingerprint('192.168.1.100', 'Mozilla/5.0 Test')
        ->create();

    expect($this->action->execute($session, '10.0.0.1', 'Mozilla/5.0 Test'))->toBeFalse();
});

test('returns false for mismatched user agent', function (): void {
    $session = ViewingSession::factory()
        ->withFingerprint('192.168.1.100', 'Mozilla/5.0 Test')
        ->create();

    expect($this->action->execute($session, '192.168.1.100', 'Different Agent'))->toBeFalse();
});

test('uses sha256 for user agent hashing', function (): void {
    $userAgent = 'Mozilla/5.0 Test Agent';
    $session = ViewingSession::factory()
        ->withFingerprint('192.168.1.100', $userAgent)
        ->create();

    expect($session->user_agent_hash)->toBe(hash(SessionConfig::hashAlgorithm(), $userAgent));
});
