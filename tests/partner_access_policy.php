<?php
require __DIR__.'/../app/service/PartnerAccessService.php';
use app\service\PartnerAccessService as Policy;
$cases = [
    ['User','LoginInfo',true], ['user','reg',true],
    ['User','UserVerifyEntry',true], ['User','Logout',true],
    ['User','Index',false], ['Goods','Index',false],
    ['Buy','Add',false], ['Cart','Save',false],
    ['Plugins','Index',false], ['Order','Index',false],
    ['User','AppMiniUserAuth',false], ['Other','Login',false],
];
foreach ($cases as [$controller,$action,$expected]) {
    if (Policy::IsPublicAction($controller,$action) !== $expected) {
        throw new RuntimeException($controller.'/'.$action);
    }
}
putenv('YIAN_PARTNER_MODE=0');
if (Policy::Enabled()) throw new RuntimeException('opt-out');
putenv('YIAN_PARTNER_MODE=1');
if (!Policy::Enabled()) throw new RuntimeException('enabled');
echo "Partner policy cases passed\n";
