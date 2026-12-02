<?php $title='Kontak bengkel'; require ROOT.'/views/header.php'; ?>
<div class="page-heading"><h1><?=e($title)?></h1></div>
<section class="panel form-panel narrow-form">
    <h2><?=e($b['name'])?></h2>
    <dl class="detail-list">
        <?php if($b['address']!==''): ?><div><dt>Alamat</dt><dd><?=e($b['address'])?></dd></div><?php endif; ?>
        <?php if($b['phone']!==''): ?><div><dt>Nomor bengkel</dt><dd class="workshop-phone"><?php $contactPhone=$b['phone']; require ROOT.'/views/contact-actions.php'; ?></dd></div><?php endif; ?>
        <?php $email=trim((string)getenv('CONTACT_EMAIL')); ?>
        <div><dt>Email</dt><dd><?php if(filter_var($email,FILTER_VALIDATE_EMAIL)): ?><a href="<?=e('mailto:'.$email)?>"><?=e($email)?></a><?php else: ?>Belum tersedia<?php endif; ?></dd></div>
        <div>
            <dt>Website</dt>
            <dd><a href="https://app.faeyzateknik.com" target="_blank" rel="noopener noreferrer">app.faeyzateknik.com</a></dd>
        </div>
        <?php $telegramUrl = trim((string) getenv('CONTACT_TELEGRAM_URL')); ?>
        <div>
            <dt>Telegram</dt>
            <dd>
                <?php if (preg_match('~^https://t\.me/[^\s]+$~iD', $telegramUrl)): ?>
                    <a href="<?=e($telegramUrl)?>" target="_blank" rel="noopener noreferrer">Buka Telegram</a>
                <?php else: ?>
                    Belum tersedia
                <?php endif; ?>
            </dd>
        </div>
    </dl>
</section>
<?php require ROOT.'/views/footer.php'; ?>
