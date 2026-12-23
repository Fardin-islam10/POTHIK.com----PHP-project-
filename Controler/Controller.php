<?php
/**
 * Base Controller providing view rendering and redirect helpers.
 */
class Controller {
    // Render a panel view wrapped with header, sidebar, and footer.
    protected function render($view, $data = []) {
        extract($data);
        $viewFile = __DIR__ . "/../views/" . $view . ".php";
        include __DIR__ . "/../views/layout_header.php";
        include __DIR__ . "/../views/layout_sidebar.php";
        include $viewFile;
        include __DIR__ . "/../views/layout_footer.php";
    }

    // Render a standalone view (e.g. login, register) without the panel layout.
    protected function renderStandalone($view, $data = []) {
        extract($data);
        include __DIR__ . "/../views/" . $view . ".php";
    }

    protected function redirectTo($route, $message = "") {
        redirect(url($route), $message);
    }

    protected function requireRole($role) {
        require_role($role);
    }

    protected function user() {
        return current_user();
    }

    protected function isPost() {
        return $_SERVER["REQUEST_METHOD"] === "POST";
    }
}
