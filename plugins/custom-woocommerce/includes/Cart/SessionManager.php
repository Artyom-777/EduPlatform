<?php

namespace CustomWooCommerce\Cart;

defined('ABSPATH') || exit;

class SessionManager
{
    private const COOKIE_NAME = 'cwc_session';
    private const SESSION_LIFETIME = 30 * DAY_IN_SECONDS;

    private string $session_key = '';

    private array $session_data = [];

    /**
     * Initialize the customer session.
     */
    public function initialize(): void
    {
        global $wpdb;

        $session_key = isset($_COOKIE[self::COOKIE_NAME])
            ? sanitize_text_field(wp_unslash($_COOKIE[self::COOKIE_NAME]))
            : '';

        if (!preg_match('/^[a-zA-Z0-9]{64}$/', $session_key)) {
            $session_key = '';
        }

        if ($session_key !== '') {
            $table = $wpdb->prefix . 'cwc_sessions';

            $session = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT session_value, session_expiry
                    FROM {$table}
                    WHERE session_key = %s",
                    $session_key
                ),
                ARRAY_A
            );

            if (
                $session &&
                (int) $session['session_expiry'] > time()
            ) {
                $this->session_key = $session_key;

                $data = json_decode(
                    $session['session_value'],
                    true
                );

                $this->session_data = is_array($data)
                    ? $data
                    : [];

                $this->refresh_expiry();

                return;
            }

            if ($session) {
                $wpdb->delete(
                    $table,
                    ['session_key' => $session_key],
                    ['%s']
                );
            }
        }

        $this->create_session();
    }

    /**
     * Create a new customer session.
     */
    private function create_session(): void
    {
        global $wpdb;

        $this->session_key = wp_generate_password(64, false, false);
        $this->session_data = [];

        $table = $wpdb->prefix . 'cwc_sessions';

        $wpdb->insert(
            $table,
            [
                'session_key'    => $this->session_key,
                'session_value'  => wp_json_encode($this->session_data),
                'session_expiry' => time() + self::SESSION_LIFETIME,
            ],
            ['%s', '%s', '%d']
        );

        $this->set_session_cookie();
    }

    /**
     * Set the session cookie.
     */
    private function set_session_cookie(): void
    {
        if (headers_sent()) {
            return;
        }

        setcookie(
            self::COOKIE_NAME,
            $this->session_key,
            [
                'expires'  => time() + self::SESSION_LIFETIME,
                'path'     => COOKIEPATH ?: '/',
                'domain'   => COOKIE_DOMAIN,
                'secure'   => is_ssl(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]
        );

        $_COOKIE[self::COOKIE_NAME] = $this->session_key;
    }

    /**
     * Get a value from the session.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->session_data[$key] ?? $default;
    }

    /**
     * Set a value in the session.
     */
    public function set(string $key, mixed $value): bool
    {
        $this->session_data[$key] = $value;

        return $this->save();
    }

    /**
     * Remove a value from the session.
     */
    public function delete(string $key): bool
    {
        unset($this->session_data[$key]);

        return $this->save();
    }

    /**
     * Save session data to the database.
     */
    private function save(): bool
    {
        global $wpdb;

        if ($this->session_key === '') {
            return false;
        }

        $table = $wpdb->prefix . 'cwc_sessions';

        $updated = $wpdb->update(
            $table,
            [
                'session_value'  => wp_json_encode($this->session_data),
                'session_expiry' => time() + self::SESSION_LIFETIME,
            ],
            [
                'session_key' => $this->session_key,
            ],
            ['%s', '%d'],
            ['%s']
        );

        return $updated !== false;
    }

    /**
     * Refresh session expiration.
     */
    private function refresh_expiry(): void
    {
        global $wpdb;

        $table = $wpdb->prefix . 'cwc_sessions';

        $wpdb->update(
            $table,
            [
                'session_expiry' => time() + self::SESSION_LIFETIME,
            ],
            [
                'session_key' => $this->session_key,
            ],
            ['%d'],
            ['%s']
        );

        $this->set_session_cookie();
    }

    /**
     * Get the current session key.
     */
    public function get_session_key(): string
    {
        return $this->session_key;
    }

    /**
     * Get all session data.
     */
    public function get_all(): array
    {
        return $this->session_data;
    }
}
