<?php
namespace app\service;

/**
 * Closed storefront policy. Reuse ShopXO's existing registration audit/status.
 * This controls storefront access, not administrator or payment callback access.
 */
final class PartnerAccessService
{
    public static function Enabled(): bool
    {
        // Explicit opt-out for upstream compatibility. Default is closed.
        return getenv('YIAN_PARTNER_MODE') !== '0';
    }

    public static function IsPublicAction(string $controller, string $action): bool
    {
        return strtolower($controller) === 'user' && in_array(strtolower($action), [
            'logininfo', 'modallogininfo', 'reginfo', 'forgetpwdinfo',
            'login', 'reg', 'forgetpwd', 'userverifyentry',
            'loginverifysend', 'regverifysend', 'forgetpwdverifysend', 'logout'
        ], true);
    }

    public static function Enforce($user, string $controller, string $action, bool $api): void
    {
        if (!self::Enabled()) {
            return;
        }
        header('Cache-Control: private, no-store');
        if (self::IsPublicAction($controller, $action)) {
            return;
        }
        // Never rely on cached account status: an administrator may revoke access.
        $hasUser = is_array($user) && !empty($user['id']);
        if ($hasUser && UserService::UserStatusCheck((int)$user['id'])['code'] == 0) {
            return;
        }
        $message = $hasUser ? '服务商账号未审核或已停用，请联系管理员。' : '请先注册并登录服务商账号。';
        if ($api || (function_exists('IsAjax') && IsAjax())) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($hasUser ? 403 : 401);
            exit(json_encode(DataReturn($message, $hasUser ? -110 : -400), JSON_UNESCAPED_UNICODE));
        }
        if (!$hasUser && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET','HEAD'], true)) {
            header('Location: '.MyUrl('index/user/logininfo'), true, 302);
            exit;
        }
        http_response_code($hasUser ? 403 : 401);
        header('Content-Type: text/html; charset=utf-8');
        $url = htmlspecialchars(MyUrl('index/user/logininfo'), ENT_QUOTES, 'UTF-8');
        $logout = htmlspecialchars(MyUrl('index/user/logout'), ENT_QUOTES, 'UTF-8');
        exit('<!doctype html><html lang="zh-CN"><meta charset="utf-8"><title>服务商订购平台</title><p>'.$message.'</p><p><a href="'.$url.'">登录</a> | <a href="'.$logout.'">退出账号</a></p></html>');
    }
}
