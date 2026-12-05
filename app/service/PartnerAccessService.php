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

    /**
     * Existing columns: nickname=company, address=contact, province=region.
     * Phone is stored in county to avoid treating an unverified contact as a login credential.
     */
    public static function RegistrationProfile(array $params): ?array
    {
        $map = ['partner_company'=>'nickname', 'partner_contact'=>'address',
            'partner_region'=>'province', 'partner_phone'=>'county'];
        $result = [];
        foreach ($map as $key => $column) {
            if (!isset($params[$key]) || !is_string($params[$key])) return null;
            $value = trim($params[$key]);
            if ($key === 'partner_phone') {
                if (!preg_match('/\A[0-9+() -]{7,25}\z/D', $value) || strlen(preg_replace('/[^0-9]/', '', $value)) < 7) return null;
            } elseif (!preg_match('/\A[\p{L}\p{N} ·（）()&.\-]{1,30}\z/uD', $value)) {
                return null;
            }
            $result[$column] = $value;
        }
        return $result;
    }

    public static function IsTransferPayment($payment): bool
    {
        return is_array($payment) && ($payment['payment'] ?? '') === 'CashPayment'
            && (int)($payment['is_enable'] ?? 0) === 1
            && (int)($payment['is_open_user'] ?? 0) === 1;
    }

    /**
     * Product documents: extract only explicit HTTPS links from admin-maintained
     * use-guide HTML. Never proxy arbitrary URLs or render supplied HTML here.
     */
    public static function DocumentLinks($html): array
    {
        if (!is_string($html) || $html === '' || strlen($html) > 262144) return [];
        $dom = new \DOMDocument();
        if (!@$dom->loadHTML('<?xml encoding="UTF-8">'. $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) return [];
        $links = [];
        foreach ($dom->getElementsByTagName('a') as $anchor) {
            $url = trim($anchor->getAttribute('href'));
            if (strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f]/', $url)) continue;
            $parts = parse_url($url);
            if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])
                || isset($parts['user']) || isset($parts['pass']) || !filter_var($url, FILTER_VALIDATE_URL)) continue;
            if (isset($links[$url])) continue;
            $label = trim($anchor->textContent);
            $links[$url] = ['url'=>$url, 'label'=>$label === '' ? '查看产品资料' : mb_substr($label,0,80)];
            if (count($links) >= 20) break;
        }
        return array_values($links);
    }

    public static function IsPublicAction(string $controller, string $action): bool
    {
        if (strtolower($controller) === 'agreement' && strtolower($action) === 'index') return true;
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
        // Do not expose development, cashier or admin dispatch endpoints to partners.
        if (in_array(strtolower($controller), ['dev','devtest','admin','cashier','design','layout'], true)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            exit(json_encode(DataReturn('该入口不对服务商开放。', -1000), JSON_UNESCAPED_UNICODE));
        }
        if (self::IsPublicAction($controller, $action)) {
            return;
        }
        // Never rely on cached account status: an administrator may revoke access.
        $hasUser = is_array($user) && !empty($user['id']);
        if ($hasUser && UserService::UserStatusCheck((int)$user['id'])['code'] == 0) {
            return;
        }
        $message = $hasUser ? '服务商账号未审核或已停用，请联系管理员。' : '请先注册并登录服务商账号。';
        if ($api || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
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
