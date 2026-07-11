<?php

namespace App\Core;

/**
 * Renders a template file inside a shared layout.
 *
 * A template is just a .php file that mixes HTML with small bits of PHP. We pass
 * it a data array, and the template reads those values to build the page.
 *
 * Output buffering explained
 * --------------------------
 * ob_start() starts capturing everything that would normally be sent to the
 * browser. We include the template, which prints its HTML into that buffer
 * instead of straight to the page. ob_get_clean() returns the captured HTML as a
 * string and stops buffering. We then hand that string to the layout as
 * $content, so the layout can wrap it with the header, navigation, and footer.
 */
class View
{
    private string $viewsPath;

    public function __construct(string $viewsPath)
    {
        $this->viewsPath = rtrim($viewsPath, '/');
    }

    /**
     * @param string $template dotted path under app/Views, e.g. "products/index"
     * @param array  $data     values made available to the template
     * @param string $layout   layout file under app/Views/layouts
     */
    public function render(string $template, array $data = [], string $layout = 'main'): string
    {
        $content = $this->renderPartial($template, $data);

        // Make $content and the shared data available to the layout too.
        return $this->renderPartial("layouts/{$layout}", array_merge($data, [
            'content' => $content,
        ]));
    }

    /**
     * Render a single template file to a string without a layout.
     */
    public function renderPartial(string $template, array $data = []): string
    {
        $file = $this->viewsPath . '/' . str_replace('.', '/', $template) . '.php';

        if (!is_file($file)) {
            throw new \RuntimeException("View not found: {$template}");
        }

        // extract() turns array keys into local variables, so a data key of
        // 'products' becomes $products inside the template. EXTR_SKIP means we
        // never overwrite an existing variable by accident.
        extract($data, EXTR_SKIP);

        ob_start();
        require $file;
        return ob_get_clean();
    }
}
