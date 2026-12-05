<?php
namespace app\service;

use think\facade\Db;

/** Private, single-receipt-per-order storage. Upload does not change payment state. */
final class PartnerReceiptService
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    public static function MayUpload(array $order, int $userId): bool
    {
        return $userId > 0 && (int)($order['user_id'] ?? 0) === $userId
            && (int)($order['status'] ?? -1) === 1
            && (int)($order['pay_status'] ?? -1) === 0
            && (int)($order['is_delete_time'] ?? -1) === 0
            && (int)($order['user_is_delete_time'] ?? -1) === 0
            && (int)($order['is_under_line'] ?? 0) === 1;
    }

    public static function Token(int $userId): string
    {
        $key = 'yian_receipt_csrf_'.$userId;
        $token = MySession($key);
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            MySession($key, $token);
        }
        return $token;
    }

    private static function Path(int $orderId, int $userId): string
    {
        if ($orderId < 1 || $userId < 1) throw new \InvalidArgumentException('invalid id');
        return ROOT.'private/yian-receipts/'.$orderId.'-'.$userId.'.receipt';
    }

    public static function Exists(int $orderId, int $userId): bool
    {
        return $orderId > 0 && $userId > 0 && is_file(self::Path($orderId,$userId));
    }

    public static function FileType(string $path): ?string
    {
        if (!is_file($path) || filesize($path) < 1 || filesize($path) > self::MAX_BYTES) return null;
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($type === 'application/pdf') return 'pdf';
        if ($type === 'image/jpeg' || $type === 'image/png') {
            $image = @getimagesize($path);
            if (!$image || $image['mime'] !== $type || $image[0] > 10000 || $image[1] > 10000) return null;
            return $type === 'image/jpeg' ? 'jpg' : 'png';
        }
        return null;
    }

    public static function Upload(int $orderId, int $userId, $token, $file): void
    {
        if (!is_string($token) || !hash_equals(self::Token($userId), $token)) {
            throw new \RuntimeException('页面已过期，请刷新后重试。');
        }
        $order = Db::name('Order')->where(['id'=>$orderId,'user_id'=>$userId])->find();
        if (!$order || !self::MayUpload($order,$userId)) throw new \RuntimeException('订单不允许上传回单。');
        if (!is_array($file) || ($file['error'] ?? -1) !== UPLOAD_ERR_OK
            || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])
            || self::FileType($file['tmp_name']) === null) {
            throw new \RuntimeException('请选择不超过5MB的PDF、JPEG或PNG回单。');
        }
        $path = self::Path($orderId,$userId);
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir,0700,true) && !is_dir($dir)) throw new \RuntimeException('回单存储不可用。');
        $tmp = tempnam($dir,'incoming-');
        if ($tmp === false) throw new \RuntimeException('回单存储不可用。');
        try {
            if (!move_uploaded_file($file['tmp_name'],$tmp) || !chmod($tmp,0600)) throw new \RuntimeException('回单保存失败。');
            // Preserve earlier receipts in a bounded history, serializing concurrent replacements.
            $lock = fopen($path.'.lock','c');
            if (!$lock) throw new \RuntimeException('回单锁定失败。');
            try {
                if (!flock($lock, LOCK_EX)) throw new \RuntimeException('回单锁定失败。');
                $fresh = Db::name('Order')->where(['id'=>$orderId,'user_id'=>$userId])->find();
                if (!$fresh || !self::MayUpload($fresh,$userId)) throw new \RuntimeException('订单状态已改变。');
                if (is_file($path)) {
                    $history = glob($path.'.history-*') ?: [];
                    if (count($history) >= 4) throw new \RuntimeException('已达到更换次数上限，请联系财务。');
                    $archive = $path.'.history-'.bin2hex(random_bytes(8));
                    if (!link($path,$archive)) throw new \RuntimeException('历史回单保存失败。');
                }
                if (!rename($tmp,$path)) throw new \RuntimeException('回单保存失败。');
            } finally {
                flock($lock,LOCK_UN);
                fclose($lock);
            }
        } finally {
            if (is_file($tmp)) @unlink($tmp);
        }
    }

    /** Controllers must verify order ownership or admin detail permission before calling. */
    public static function Download(int $orderId, int $userId): void
    {
        $path = self::Path($orderId,$userId);
        $ext = self::FileType($path);
        if ($ext === null) { http_response_code(404); exit('回单不存在'); }
        header('Cache-Control: private, no-store');
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="receipt-'.$orderId.'.'.$ext.'"');
        header('Content-Length: '.filesize($path));
        readfile($path);
        exit;
    }
}
