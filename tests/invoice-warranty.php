<?php
declare(strict_types=1);
// Template tests only: no database connection or modification is needed.
putenv('APP_ENV=testing');require dirname(__DIR__).'/app/bootstrap.php';
if(PHP_SAPI!=='cli')exit(1);
$results=[];$cases=[];
$check=function(bool $ok,string $name)use(&$results){$results[]=['name'=>$name,'status'=>$ok?'PASS':'FAIL'];echo($ok?'PASS ':'FAIL ').$name.PHP_EOL;};
$base=['id'=>1,'invoice_number'=>'INV-20261121-001','issued_on'=>'2026-11-21','received_date'=>'2026-11-21','customer_name'=>'Konsumen Uji Garansi','contact_phone'=>'6281234567890','address'=>'Alamat pengujian','item_name'=>'TV','brand'=>'SONY','model'=>'Bravia 43','serial_number'=>'SN-QA','accessories'=>'["Kabel Power","Remote"]','complaint'=>'Layar mati','location'=>'Bengkel','notes'=>'Simpan nota untuk klaim garansi.','technician_notes'=>'Penggantian komponen selesai.','status'=>'Selesai','completed_date'=>'2026-11-21','warranty_date'=>'2026-12-21','total_cost'=>'150000.00','show_workshop_signature'=>1];
$render=function(array $changes,string $today,string $role='admin')use($base){
    putenv('TEST_DATE='.$today);$order=array_replace($base,$changes);$user=['role'=>$role];
    ob_start();require ROOT.'/views/invoice.php';return ob_get_clean();
};
$nota=$render([],'2026-11-21','customer');
$check(str_contains($nota,'<title>Nota Service '.$base['invoice_number']),'50 judul dokumen memakai Nota Service');
$check((bool)preg_match('~<div class="nota-meta">\s*<span>Tanggal masuk.*?</span>\s*<span class="nota-number">No\. Nota~s',$nota),'50 urutan tanggal masuk dan nomor nota');
$scenarios=[
    ['active',[],'2026-11-21','Masa garansi layanan tersedia sampai 21/12/2026.','active'],
    ['last-day',[],'2026-12-21','Masa garansi layanan tersedia sampai 21/12/2026.','active'],
    ['expired',[],'2026-12-22','Masa garansi sudah kadaluwarsa.','expired'],
    ['none',['warranty_date'=>null],'2026-11-21',null,null],
    ['empty',['warranty_date'=>''],'2026-11-21',null,null],
    ['picked-up',['status'=>'Sudah Diambil'],'2026-11-21','Masa garansi layanan tersedia sampai 21/12/2026.','active'],
    ['year-boundary',['warranty_date'=>'2026-12-31'],'2027-01-01','Masa garansi sudah kadaluwarsa.','expired'],
    ['leap-day',['warranty_date'=>'2028-02-29'],'2028-03-01','Masa garansi sudah kadaluwarsa.','expired'],
];
foreach(array_diff(Orders::STATUSES,Orders::COMPLETED_STATUSES) as $status)$scenarios[]=['nonfinal-'.count($scenarios),['status'=>$status],'2026-11-21',null,null];
foreach($scenarios as [$name,$changes,$today,$expected,$state]) {
    $html=$render($changes,$today);
    preg_match('~<p class="nota-warranty"[^>]*>(.*?)</p>~s',$html,$match);
    $check($expected===null?!$match:html_entity_decode(strip_tags($match[1]??''))===$expected,'34 catatan garansi '.$name);
    $check($state===null?!str_contains($html,'data-warranty-status='):str_contains($html,'data-warranty-status="'.$state.'"'),'34 status tampilan '.$name);
    $customerHtml=$render($changes,$today,'customer');preg_match('~<p class="nota-warranty"[^>]*>(.*?)</p>~s',$customerHtml,$customerMatch);
    $check(($customerMatch[1]??null)===($match[1]??null),'34 admin dan pelanggan melihat catatan sama '.$name);
    $cases[]=['name'=>$name,'html'=>$html,'expected'=>$expected,'state'=>$state];
}
$check(date_default_timezone_get()==='Asia/Jakarta','34 timezone invoice Asia/Jakarta');
putenv('APP_ENV=production');putenv('TEST_DATE=2031-01-01');$check(Clock::today()===date('Y-m-d'),'34 test clock diabaikan pada production');putenv('APP_ENV=testing');
$unsafe=$render(['notes'=>'<script>alert("xss")</script>'],'2026-11-21');$check(str_contains($unsafe,'&lt;script&gt;')&&!str_contains($unsafe,'<script>alert('),'34 catatan konsumen tetap di-escape');
$long=[];foreach(['address','complaint','notes','technician_notes'] as $field)$long[$field]=str_repeat('Teks panjang uji cetak perangkat. ',115).' AKHIR-'.strtoupper($field);
$cases[]=['name'=>'long-active','html'=>$render($long,'2026-11-21'),'expected'=>'Masa garansi layanan tersedia sampai 21/12/2026.','state'=>'active'];
foreach($cases as &$case) {
    $html=$case['html'];
    foreach(['invoice','print'] as $css)$html=preg_replace('~<link rel="stylesheet" href="assets/'.$css.'\.css(?:\?v=\d+)?">~','<style>'.file_get_contents(ROOT.'/public/assets/'.$css.'.css').'</style>',$html);
    $logo=brand()['logo'];if($logo && is_file(ROOT.'/public/'.$logo))$html=str_replace('src="'.e($logo).'"','src="data:image/jpeg;base64,'.base64_encode(file_get_contents(ROOT.'/public/'.$logo)).'"',$html);
    $html=preg_replace('~<script src="assets/invoice-print\.js(?:\?v=\d+)?" defer></script>~','',$html);
    file_put_contents(__DIR__.'/artifacts/warranty-'.$case['name'].'.html',$html);unset($case['html']);
}unset($case);
file_put_contents(__DIR__.'/artifacts/warranty-cases.json',json_encode($cases,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$summary=['pass'=>count(array_filter($results,fn($r)=>$r['status']==='PASS')),'fail'=>count(array_filter($results,fn($r)=>$r['status']==='FAIL'))];
file_put_contents(__DIR__.'/artifacts/warranty-template-results.json',json_encode(['results'=>$results,'summary'=>$summary],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo json_encode($summary).PHP_EOL;exit($summary['fail']?1:0);
