<?php

declare(strict_types=1);

/**
 * CI4 迁移期的兼容 helper。
 * 负责把旧站点的全局函数能力接到 CI4 服务上，避免一次性重写全部视图。
 */

if (!function_exists('tqr_url')) {
    function tqr_url(string $path = ''): string
    {
        return base_url($path);
    }
}

if (!function_exists('u')) {
    function u(string $path = ''): string
    {
        return tqr_url($path);
    }
}

if (!function_exists('tqr_e')) {
    function tqr_e($value): string
    {
        return esc((string)$value, 'html');
    }
}

if (!function_exists('tqr_icon')) {
    function tqr_icon(string $name, string $class = ''): string
    {
        require_once ROOTPATH . 'lib' . DIRECTORY_SEPARATOR . 'icons.php';
        return icon($name, $class);
    }
}

if (!function_exists('tqr_stack_icon')) {
    function tqr_stack_icon(string $slug, string $iconField = '', string $class = ''): string
    {
        require_once ROOTPATH . 'lib' . DIRECTORY_SEPARATOR . 'icons.php';
        return stack_icon($slug, $iconField, $class);
    }
}

if (!function_exists('tqr_setting')) {
    function tqr_setting(string $key, string $default = ''): string
    {
        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('settings')) {
                return $default;
            }
            $row = $db->table('settings')->select('v')->where('k', $key)->get()->getRowArray();
            return $row === null ? $default : (string)$row['v'];
        } catch (Throwable $e) {
            return $default;
        }
    }
}

if (!function_exists('tqr_current_user')) {
    function tqr_current_user(): ?array
    {
        $uid = session()->get('uid');
        if (!$uid) {
            return null;
        }
        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('users')) {
                return null;
            }
            $row = $db->table('users')
                ->select('id, username, display_name, role, created_at')
                ->where('id', (int)$uid)
                ->get()
                ->getRowArray();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('tqr_is_admin')) {
    function tqr_is_admin(): bool
    {
        $user = tqr_current_user();
        return $user !== null && ($user['role'] ?? '') === 'admin';
    }
}

if (!function_exists('tqr_csrf_token')) {
    function tqr_csrf_token(): string
    {
        $security = service('security');
        if (method_exists($security, 'getHash')) {
            return (string)$security->getHash();
        }
        if (method_exists($security, 'getCSRFHash')) {
            return (string)$security->getCSRFHash();
        }
        return '';
    }
}

if (!function_exists('tqr_csrf_field')) {
    function tqr_csrf_field(): string
    {
        $name = config('Security')->tokenName ?? '_csrf';
        return '<input type="hidden" name="' . tqr_e($name) . '" value="' . tqr_e(tqr_csrf_token()) . '">';
    }
}

if (!function_exists('tqr_flash')) {
    function tqr_flash(): array
    {
        return session()->getFlashdata('flash') ?? [];
    }
}

if (!function_exists('tqr_tracks')) {
    function tqr_tracks(): array
    {
        try {
            require_once ROOTPATH . 'lib' . DIRECTORY_SEPARATOR . 'db.php';
            require_once ROOTPATH . 'lib' . DIRECTORY_SEPARATOR . 'music.php';
            return function_exists('music_tracks') ? music_tracks() : [];
        } catch (Throwable $e) {
            return [];
        }
    }
}
