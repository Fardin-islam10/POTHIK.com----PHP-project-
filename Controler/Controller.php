<?php
class Controller {
    protected function render($view, $data = []) {
        extract($data);
        $viewFile = __DIR__ . "/../View/" . $view . ".php";
        include __DIR__ . "/../View/layout_header.php";
        include __DIR__ . "/../View/layout_sidebar.php";
        include $viewFile;
        include __DIR__ . "/../View/layout_footer.php";
    }

    protected function renderStandalone($view, $data = []) {
        extract($data);
        include __DIR__ . "/../View/" . $view . ".php";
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
