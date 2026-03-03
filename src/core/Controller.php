<?php
namespace App\Core;

class Controller
{
    protected function renderView($view, $data = [])
    {
        extract($data);
        require_once __DIR__ . "/../../views/layouts/header.php";
        require_once __DIR__ . "/../../views/$view";
        require_once __DIR__ . "/../../views/layouts/footer.php";
    }

    protected function redirect($url)
    {
        header("Location: $url");
        exit;
    }
}