<?php

namespace App\Core;

use PDO;

/**
 * Base controller that every page controller extends.
 *
 * It sets up the two things all controllers need: a database connection and a
 * view renderer. Subclasses inherit $this->db and the helper methods, so they
 * stay focused on handling their own requests.
 *
 * `abstract` means this class cannot be instantiated on its own. It only exists
 * to be extended, which matches its role as shared scaffolding.
 */
abstract class Controller
{
    protected PDO $db;
    protected View $view;
    protected array $config;

    public function __construct()
    {
        // ROOT_PATH is defined by the front controller (public/index.php).
        $this->config = require ROOT_PATH . '/config/config.php';
        $this->db     = Database::connect($this->config['db']);
        $this->view   = new View(ROOT_PATH . '/app/Views');
    }

    /**
     * Render a view inside the layout and send it to the browser.
     */
    protected function render(string $template, array $data = []): void
    {
        // Shared data every page needs: the base path and any flash messages
        // left over from a previous request.
        $data['basePath'] = $this->config['base_path'];
        $data['flashes']  = Flash::pull();

        echo $this->view->render($template, $data);
    }

    /**
     * Send the visitor to another URL and stop. Used after form submissions so a
     * page refresh does not resubmit the form (the post/redirect/get pattern).
     */
    protected function redirect(string $path): void
    {
        header('Location: ' . $this->config['base_path'] . $path);
        exit;
    }

    /**
     * Reject the request unless it carries a valid CSRF token. Every controller
     * action that handles a POST calls this first. See App\Core\Csrf for why.
     */
    protected function verifyCsrf(): void
    {
        $token = $_POST['_csrf'] ?? null;

        if (!Csrf::validate(is_string($token) ? $token : null)) {
            // 403 Forbidden: the request is understood but refused. We use a
            // standard status code so every web server can emit it correctly.
            http_response_code(403);
            echo 'Your session has expired or the form token was invalid. Please go back and try again.';
            exit;
        }
    }
}
