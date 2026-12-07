<?php

/**
 * Home Controller
 * کنترلر صفحه اصلی Advanced Dropbox
 */

class HomeController
{
    public function index(): void
    {
        require __DIR__ . '/../../views/home.php';
    }
}
