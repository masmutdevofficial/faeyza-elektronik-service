<?php $dial=contact_number((string)$contactPhone); ?>
<?php if($dial): ?><span class="contact-actions"><a href="<?=e('tel:+'.$dial)?>" aria-label="Telepon <?=e($contactPhone)?>"><?=e($contactPhone)?></a> <a href="<?=e(whatsapp_url($dial))?>" target="_blank" rel="noopener noreferrer">WhatsApp</a></span><?php else: ?><?=e($contactPhone)?><?php endif; ?>
