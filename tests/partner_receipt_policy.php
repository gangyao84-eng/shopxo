<?php
require __DIR__.'/../app/service/PartnerReceiptService.php';
use app\service\PartnerReceiptService as Receipt;
$order=['user_id'=>10,'status'=>1,'pay_status'=>0,'is_delete_time'=>0,'user_is_delete_time'=>0,'is_under_line'=>1];
if(!Receipt::MayUpload($order,10)) throw new RuntimeException('eligible');
if(Receipt::MayUpload($order,11)) throw new RuntimeException('ownership');
foreach(['status'=>2,'pay_status'=>1,'is_delete_time'=>1,'user_is_delete_time'=>1,'is_under_line'=>0] as $key=>$value) {
    $bad=$order; $bad[$key]=$value;
    if(Receipt::MayUpload($bad,10)) throw new RuntimeException($key);
}
$tmp=tempnam(sys_get_temp_dir(),'receipt-');
try {
    file_put_contents($tmp,'<?php echo 1;');
    if(Receipt::FileType($tmp)!==null) throw new RuntimeException('php');
    file_put_contents($tmp,'%PDF-1.4'."\n");
    if(Receipt::FileType($tmp)!=='pdf') throw new RuntimeException('pdf');
    file_put_contents($tmp,str_repeat('x',Receipt::MAX_BYTES+1));
    if(Receipt::FileType($tmp)!==null) throw new RuntimeException('size');
} finally { unlink($tmp); }
echo "Receipt policy cases passed\n";
