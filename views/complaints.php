<?php $title='Daftar Komplain'; require ROOT.'/views/header.php'; ?>
<div class="page-heading"><h1><?=e($title)?></h1></div>
<section class="panel">
    <?php if (!$complaints): ?>
        <div class="empty"><h3>Belum ada komplain di halaman ini</h3></div>
    <?php else: ?>
        <div class="table-scroll"><table>
            <thead><tr><th>TANGGAL PENGAJUAN</th><th>SERVIS</th><th>KONSUMEN</th><th>ALASAN KOMPLAIN</th><th>STATUS</th><th>KEPUTUSAN</th></tr></thead>
            <tbody>
            <?php foreach ($complaints as $complaint): ?>
                <tr>
                    <td><?=e(booking_label($complaint['created_at']))?></td>
                    <td>
                        <a class="table-primary" href="<?=e(url('order',['id'=>$complaint['service_order_id']]))?>"><?=e($complaint['invoice_number'])?></a>
                        <small><?=e($complaint['item_name'])?></small>
                    </td>
                    <td><?=e($complaint['customer_name'])?></td>
                    <td class="wrap-cell"><?=nl2br(e($complaint['reason']))?></td>
                    <td><?=badge(ServiceComplaints::STATUSES[$complaint['status']])?></td>
                    <td>
                        <?php if ($complaint['status']==='pending'): ?>
                            <div class="button-group">
                                <?php foreach ([
                                    ['approved','Setujui','secondary'],
                                    ['rejected','Tolak','danger-outline'],
                                ] as [$decision,$label,$style]): ?>
                                    <form method="post" action="<?=e(url('complaints',['id'=>$complaint['id'],'p'=>$p]))?>">
                                        <?=csrf()?>
                                        <input type="hidden" name="decision" value="<?=e($decision)?>">
                                        <button type="submit" class="button <?=e($style)?>"><?=e($label)?></button>
                                    </form>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <?=e($complaint['reviewed_at']===null?'–':booking_label($complaint['reviewed_at']))?>
                            <?php if ($complaint['status']==='rejected'): ?>
                                <div>
                                    <a class="button danger-outline" href="<?=e(url('complaint-delete',['id'=>$complaint['id'],'p'=>$p]))?>">Hapus</a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
    <?php pagination($p,count($complaints),'complaints'); ?>
</section>
<?php require ROOT.'/views/footer.php'; ?>
