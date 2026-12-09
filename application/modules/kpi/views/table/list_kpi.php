<?php
$ENABLE_MANAGE = isset($menus_perm['update']) && (string) $menus_perm['update'] === '1';
$ENABLE_VIEW = isset($menus_perm['read']) && (string) $menus_perm['read'] === '1';
$ENABLE_DELETE = isset($menus_perm['delete']) && (string) $menus_perm['delete'] === '1';
?>

<table class="table table-bordered table-sm table-hover" id="table_kpi" width="100%">
    <thead class="text-center table-light">
        <tr>
            <th width="5%">No</th>
            <th>Divisi</th>
            <th width="15%">Periode</th>
            <th width="15%">Skor KPI</th>
            <th width="12%">Status Realisasi</th>
            <th width="15%">Dibuat Oleh</th>
            <th width="8%">Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($kpi_headers)): ?>
            <?php $no = 1;
            foreach ($kpi_headers as $row): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>

                    <td><?= htmlspecialchars($row['divisi_name']) ?></td>

                    <td class="text-center">
                        <?php if (!empty($row['periode'])): ?>
                            <span class="badge badge-primary">
                                <i class="fa fa-calendar-alt mr-1 text-white"></i>
                                Jan <?= $row['periode'] ?> - Dec <?= $row['periode'] ?>
                            </span>
                        <?php else: ?>
                            <span class="badge badge-secondary">-</span>
                        <?php endif; ?>
                    </td>

                    <td><?= htmlspecialchars($row['skor_kpi']) ?></td>

                    <td class="text-center">
                        <?php if ($row['is_realisasi'] == 2): ?>
                            <span class="badge badge-success">
                                <i class="fa fa-check-circle"></i> Realisasi Lengkap
                            </span>

                            <?php if ($row['is_close'] == 1): ?>
                                <br>
                                <span class="badge badge-danger mt-1">
                                    <i class="fa fa-lock"></i> Close Period
                                </span>
                            <?php endif; ?>

                        <?php elseif ($row['is_realisasi'] == 1): ?>
                            <span class="badge badge-info">
                                <i class="fa fa-clock"></i> Proses Realisasi
                            </span>
                        <?php else: ?>
                            <span class="badge badge-warning">
                                <i class="fa fa-hourglass-start"></i> Belum Direalisasi
                            </span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?= $row['create_by'] ?><br>
                        <span class="text-muted small">
                            <i><?= date('d-m-Y H:i', strtotime($row['create_date'])) ?></i>
                        </span>
                    </td>

                    <td class="text-center">
                        <?php
                        $show_manage = $ENABLE_MANAGE;
                        $show_view   = $ENABLE_VIEW;
                        $show_edit   = $ENABLE_MANAGE && $row['is_close'] == 0;
                        $show_delete = $ENABLE_DELETE && $row['is_realisasi'] == 0 && $row['is_close'] == 0;
                        ?>
                        <?php if ($show_manage || $show_view || $show_edit || $show_delete): ?>
                            <div class="dropdown dropdown-inline">
                                <button type="button" class="btn btn-sm btn-icon btn-light" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false" title="Aksi">
                                    <i class="fa fa-ellipsis-v"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-right text-left">
                                    <?php if ($show_manage): ?>
                                        <?php if ($row['is_close'] == 1): ?>
                                            <a class="dropdown-item" href="<?= site_url('kpi/realisasi/' . $row['id']) ?>">
                                                <i class="fa fa-eye text-info mr-2"></i> View Realisasi
                                            </a>
                                        <?php else: ?>
                                            <a class="dropdown-item btn-realisasi" href="javascript:void(0)"
                                                data-id="<?= $row['id'] ?>"
                                                data-is-realisasi="<?= $row['is_realisasi'] ?>"
                                                data-divisi="<?= htmlspecialchars($row['divisi_name']) ?>">
                                                <i class="fa fa-pen text-primary mr-2"></i> Isi Realisasi
                                            </a>
                                            <?php if ($row['is_realisasi'] == 2): ?>
                                                <a class="dropdown-item btn-close-period" href="javascript:void(0)"
                                                    data-id="<?= $row['id'] ?>"
                                                    data-periode="<?= $row['periode'] ?>"
                                                    data-divisi="<?= htmlspecialchars($row['divisi_name']) ?>">
                                                    <i class="fa fa-lock text-success mr-2"></i> Tutup Periode
                                                </a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if ($show_view): ?>
                                        <a class="dropdown-item" href="<?= site_url('kpi/view/' . $row['id']) ?>">
                                            <i class="fa fa-eye text-info mr-2"></i> View Indikator
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($show_edit): ?>
                                        <a class="dropdown-item" href="<?= site_url('kpi/edit/' . $row['id']) ?>">
                                            <i class="fa fa-edit text-warning mr-2"></i> Edit Indikator
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($show_delete): ?>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item text-danger btn-delete" href="<?= site_url('kpi/delete/' . $row['id']) ?>"
                                            data-id="<?= $row['id'] ?>"
                                            data-divisi="<?= htmlspecialchars($row['divisi_name']) ?>">
                                            <i class="fa fa-trash text-danger mr-2"></i> Delete
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
