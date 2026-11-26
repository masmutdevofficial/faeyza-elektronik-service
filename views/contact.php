<?php $title='Kontak bengkel'; require ROOT.'/views/header.php'; ?>
<div class="page-heading"><h1><?=e($title)?></h1></div>
<section class="panel form-panel narrow-form">
    <h2><?=e($b['name'])?></h2>
    <dl class="detail-list">
        <?php if($b['address']!==''): ?><div><dt>Alamat</dt><dd><?=e($b['address'])?></dd></div><?php endif; ?>
        <?php if($b['phone']!==''): ?><div><dt>Nomor bengkel</dt><dd><?php $contactPhone=$b['phone']; require ROOT.'/views/contact-actions.php'; ?></dd></div><?php endif; ?>
        <?php $email=trim((string)getenv('CONTACT_EMAIL')); ?>
        <div><dt>Email</dt><dd><?php if(filter_var($email,FILTER_VALIDATE_EMAIL)): ?><a href="<?=e('mailto:'.$email)?>"><?=e($email)?></a><?php else: ?>Belum tersedia<?php endif; ?></dd></div>
        <?php foreach(['Facebook'=>['CONTACT_FACEBOOK_URL','~^https://(?:www\.|m\.)?(?:facebook\.com|fb\.me)/[^\s]+$~iD'],'Telegram'=>['CONTACT_TELEGRAM_URL','~^https://t\.me/[^\s]+$~iD']] as $label=>[$key,$pattern]): $link=trim((string)getenv($key)); ?>
            <div><dt><?=e($label)?></dt><dd><?php if(preg_match($pattern,$link)): ?><a href="<?=e($link)?>" target="_blank" rel="noopener noreferrer">Buka <?=e($label)?></a><?php else: ?>Belum tersedia<?php endif; ?></dd></div>
        <?php endforeach; ?>
    </dl>
</section>
<?php require ROOT.'/views/footer.php'; ?>
