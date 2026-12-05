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
$valid = ['partner_company'=>'翌安智能', 'partner_contact'=>'张三', 'partner_region'=>'山东临沂', 'partner_phone'=>'13800000000'];
if (Policy::RegistrationProfile($valid)['nickname'] !== '翌安智能') throw new RuntimeException('profile mapping');
foreach (['partner_company','partner_contact','partner_region','partner_phone'] as $field) {
    $bad = $valid; unset($bad[$field]);
    if (Policy::RegistrationProfile($bad) !== null) throw new RuntimeException('missing '.$field);
    $bad = $valid; $bad[$field] = ['bad'];
    if (Policy::RegistrationProfile($bad) !== null) throw new RuntimeException('array '.$field);
}
$bad = $valid; $bad['partner_company'] = '<script>';
if (Policy::RegistrationProfile($bad) !== null) throw new RuntimeException('markup');
if (!Policy::IsPublicAction('Agreement','Index')) throw new RuntimeException('agreement');
echo "Partner policy cases passed\n";
