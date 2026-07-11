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
        // Every page gets the cart count so the header can show it.
        $data['basePath'] = $this->config['base_path'];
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
}
