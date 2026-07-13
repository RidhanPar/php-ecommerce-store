<?php

namespace App\Core;

/**
 * Cross site request forgery (CSRF) protection.
 *
 * The attack: you are logged in to this site, then you visit a malicious page
 * that quietly submits a form to our /checkout or /cart/remove endpoint. The
 * browser attaches your session cookie automatically, so without a defence the
 * request looks genuine and the action runs.
 *
 * The defence: put a secret random token in the session and also in a hidden
 * field of every form we render. A real form submit sends the matching token
 * back. A forged request from another site cannot read our token, so its submit
 * fails validation and is rejected. Safe methods (GET) never change state, so
 * they do not need a token.
 */
class Csrf
{
    private const KEY = '_csrf_token';

    /**
     * Return the current token, creating one for this session on first use.
     * random_bytes is a cryptographically secure source, unlike rand().
     */
    public static function token(): string
    {
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::KEY];
    }

    /**
     * Check a submitted token against the session token.
     *
     * hash_equals compares in constant time. A normal === can leak, through tiny
     * timing differences, how many leading characters matched, which over many
     * attempts helps an attacker guess the token. hash_equals removes that leak.
     */
    public static function validate(?string $token): bool
    {
        if (!is_string($token) || empty($_SESSION[self::KEY])) {
            return false;
        }

        return hash_equals($_SESSION[self::KEY], $token);
    }
}
