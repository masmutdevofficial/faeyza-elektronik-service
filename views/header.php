<?php
$b=brand(); $title=$title??'Faeyza'; $active=$_GET['page']??'dashboard'; $isCustomer=$user && $user['role']==='customer';
$backRoute=match($active) {
    'dashboard','login'=>null,
    'register','admin-login'=>'login',
    'customer','customer-new','customer-edit','customer-password','customer-delete','customer-restore'=>'customers',
    'part','part-new','part-edit','part-delete','part-restore','part-categories'=>'parts',
    'order','service-edit','service-status','success','booking-cancel','invoice-delete'=>$isCustomer?'dashboard':'orders',
    default=>$user?'dashboard':'login',
};
if (isset($errorCode)) $backHref=url($user?'dashboard':'login');
elseif (!isset($backHref)) $backHref=$backRoute===null?null:url($backRoute);
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><base href="<?=e(app_base())?>"><title><?=e($title)?> · <?=e($b['name'])?></title><meta name="theme-color" content="<?=e($b['primary_color'])?>"><link rel="stylesheet" href="assets/app.css?v=13"><link rel="stylesheet" href="assets/payment.css">
<?php if (!empty($useSearchableSelects)): ?>
<link rel="stylesheet" href="assets/select2/select2.min.css?v=4.1.0">
<link rel="stylesheet" href="assets/searchable-select.css?v=2">
<script src="assets/select2/jquery.min.js?v=4.0.0" defer></script>
<script src="assets/select2/select2.min.js?v=4.1.0" defer></script>
<script src="assets/select2/select2-id.js?v=4.1.0" defer></script>
<?php endif; ?>
<script src="assets/app.js?v=10" defer></script>
<?php if (!empty($useSearchableSelects)): ?>
<script src="assets/searchable-select.js?v=2" defer></script>
<?php endif; ?>
<script src="assets/page-back.js?v=1" defer></script><style>:root{--primary:<?=e($b['primary_color'])?>;--accent:<?=e($b['accent_color'])?>;--primary-soft:<?=e($b['primary_soft_color']??'#eaf2ff')?>}</style></head><body class="<?=$isCustomer?'customer-body':($user?'admin-body':'auth-body')?>">
<?php if($user): ?><div class="app-shell <?=$isCustomer?'customer-shell':''?>">
<?php if($isCustomer): ?>
<header class="customer-header"><a class="brand brand-with-logo" href="<?=e(url())?>"><?php if($b['logo']): ?><img src="<?=e($b['logo'])?>" alt="<?=e($b['name'])?>"><?php else: ?><?=e($b['name'])?><?php endif; ?></a><div><a class="account-link" href="<?=e(url('account'))?>" aria-label="Pengaturan akun" title="Pengaturan akun"><?=mdi('cog-outline')?></a><span class="customer-phone"><?=e($user['phone'])?></span><form method="post" action="<?=e(url('logout'))?>"><?=csrf()?><button class="logout" aria-label="Keluar" title="Keluar"><?=mdi('logout-variant')?></button></form></div></header>
<nav class="customer-nav" aria-label="Navigasi utama"><?php foreach([['dashboard','view-dashboard-outline','Beranda'],['service-new','plus','Servis baru'],['invoices','receipt-text-outline','Nota Service'],['contact','account-group-outline','Kontak']] as [$route,$icon,$label]): ?><a href="<?=e(url($route))?>" class="<?=$active===$route?'active':''?>" <?=$active===$route?'aria-current="page"':''?>><?=mdi($icon)?><span><?=e($label)?></span></a><?php endforeach; ?></nav>
<?php else: ?>
<aside class="sidebar" id="navigation"><a class="brand brand-with-logo" href="<?=e(url())?>"><?php if($b['logo']): ?><img src="<?=e($b['logo'])?>" alt="<?=e($b['name'])?>"><?php else: ?><?=e($b['short_name'])?><?php endif; ?></a><nav aria-label="Navigasi utama">
<?php foreach([['dashboard','view-dashboard-outline','Ringkasan'],['orders','clipboard-text-outline','Servis'],['bookings','calendar-blank-outline','Jadwal servis'],['complaints','clipboard-check-outline','Daftar Komplain'],['revenue','chart-timeline-variant','Pendapatan'],['invoices','receipt-text-outline','Nota Service'],['customers','account-group-outline','Konsumen'],['parts','package-variant-closed','Sparepart'],['account','cog-outline','Akun']] as [$route,$icon,$label]): $selected=$active===$route || ($route==='orders' && in_array($active,['order','service-edit','service-status','success','service-new'])) || ($route==='parts' && $active==='part-categories'); ?>
<a class="nav-link <?=$selected?'active':''?>" <?=$selected?'aria-current="page"':''?> href="<?=e(url($route))?>"><?=mdi($icon)?><?=e($label)?></a><?php endforeach; ?></nav>
<div class="profile"><span class="avatar">A</span><div><strong>Admin</strong><small><?=e($user['phone'])?></small></div><form method="post" action="<?=e(url('logout'))?>"><?=csrf()?><button class="logout" aria-label="Keluar" title="Keluar"><?=mdi('logout-variant')?></button></form></div></aside>
<?php endif; ?>
<div class="workspace"><?php if(!$isCustomer): ?><header class="topbar"><div><button type="button" class="menu-toggle" aria-label="Buka navigasi" aria-expanded="false" aria-controls="navigation"><?=mdi('menu')?></button><span><?=e($title)?></span></div><span class="top-date"><?=e(date('d M Y'))?> · WIB</span></header><?php endif; ?><main id="main">
<?php else: ?><main class="auth-layout"><?php endif; ?>
<div class="page-navigation"><?=page_back($backHref)?></div>
<?php if(isset($_SESSION['flash'])): ?><div class="notice success" role="status"><?=e($_SESSION['flash'])?></div><?php unset($_SESSION['flash']); endif; ?>
<?php if(!empty($error)): ?><div class="notice error" role="alert"><?=e($error)?></div><?php endif; ?>
