<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class BaseController extends Controller
{
    /**
     * 统一渲染 layout + 页面视图。
     */
    protected function render(string $view, array $data = [], bool $withPlayer = true): string
    {
        $data['siteName']  = tqr_setting('site_name', 'TechQuickRef 技术速查');
        $data['user']      = tqr_current_user();
        $data['isAdmin']   = tqr_is_admin();
        $data['csrfToken'] = tqr_csrf_token();
        $data['flash']     = tqr_flash();
        $data['tracks']    = $withPlayer ? tqr_tracks() : [];

        return view('layout/header', $data)
            . view($view, $data)
            . view('layout/footer', $data);
    }
}
