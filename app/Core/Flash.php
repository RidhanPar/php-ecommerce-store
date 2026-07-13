<?php

namespace App\Core;

/**
 * One time flash messages stored in the session.
 *
 * After an action that redirects (add to cart, remove, a failed checkout) we
 * want to show the user a short message on the next page. We cannot pass it in
 * the response because we are redirecting, so we stash it in the session and
 * read it once on the following request. Reading clears it, so a refresh does
 * not show the message again.
 */
class Flash
{
    private const KEY = '_flash';

    public static function add(string $type, string $message): void
    {
        $_SESSION[self::KEY][] = ['type' => $type, 'message' => $message];
    }

    public static function success(string $message): void
    {
        self::add('success', $message);
    }

    public static function error(string $message): void
    {
        self::add('error', $message);
    }

    /**
     * Return all queued messages and clear them.
     *
     * @return array<int, array{type:string, message:string}>
     */
    public static function pull(): array
    {
        $messages = $_SESSION[self::KEY] ?? [];
        unset($_SESSION[self::KEY]);

        return $messages;
    }
}
