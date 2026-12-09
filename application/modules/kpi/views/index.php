<?php
$ENABLE_ADD = isset($menus_perm['create']) && (string) $menus_perm['create'] === '1';
?>
<style>
	.ajax_loader {
		display: none !important;
	}

	.skeleton {
		background: linear-gradient(90deg, #f2f2f2 25%, #e0e0e0 50%, #f2f2f2 75%);
		background-size: 200% 100%;
		border-radius: 4px;
		animation: shimmer 1.5s infinite linear;
	}
	@keyframes shimmer {
		0% {
			background-position: 200% 0;
		}
		100% {
			background-position: -200% 0;
		}
	}
	.skeleton-line {
		height: 20px;
		margin: 8px 0;
	}
	.skeleton-line.short {
		width: 60%;
	}
	.skeleton-line.medium {
		width: 80%;
	}
</style>
<div class="content d-flex flex-column flex-column-fluid" id="kt_content">
	<div class="d-flex flex-column-fluid">
		<div class="container">
			<div class="card card-stretch shadow card-custom">
				<div class="card-header">
					<h2 class="mt-5"><i class="<?= $icon; ?> mr-2"></i><?= $title; ?></h2>
					<div class="mt-4 float-right d-flex flex-wrap align-items-center">
						<button type="button" class="btn btn-sm btn-primary mr-2 refresh-list-kpi">
							<i class="fa fa-sync mr-1"></i> Refresh
						</button>
						<?php if ($ENABLE_ADD) : ?>
							<a href="<?= site_url('kpi/add') ?>" class="btn btn-sm btn-success">
								<i class="fa fa-plus mr-1"></i> Add New KPI
							</a>
						<?php endif; ?>
					</div>
				</div>
				<div class="card-body">
					<div id="skeleton-loading">
						<table class="table table-bordered">
							<tbody>
								<?php for ($i = 0; $i < 5; $i++) : ?>
									<tr>
										<td width="5%">
											<div class="skeleton skeleton-line short"></div>
										</td>
										<td>
											<div class="skeleton skeleton-line medium"></div>
										</td>
										<td width="15%">
											<div class="skeleton skeleton-line short"></div>
										</td>
										<td width="15%">
											<div class="skeleton skeleton-line short"></div>
										</td>
										<td width="15%">
											<div class="skeleton skeleton-line medium"></div>
										</td>
										<td width="20%">
											<div class="skeleton skeleton-line short"></div>
										</td>
									</tr>
								<?php endfor; ?>
							</tbody>
						</table>
					</div>
					<div id="kpi-content" style="display:none;"></div>
				</div>
			</div>
		</div>
	</div>
</div>
<script>
	function loadKpiList() {
		$.ajax({
			url: siteurl + active_controller + 'get_list',
			type: 'GET',
			beforeSend: function() {
				$('#skeleton-loading').show();
				$('#kpi-content').hide();
			},
			success: function(response) {
				$('#skeleton-loading').hide();
				$('#kpi-content').html(response).fadeIn();

				if ($.fn.DataTable.isDataTable('#table_kpi')) {
					$('#table_kpi').DataTable().destroy();
				}

				$('#table_kpi').DataTable({
					paging: true,
					searching: true,
					ordering: true,
					info: true,
					columnDefs: [{
						targets: -1,
						orderable: false,
						searchable: false
					}]
				});
			},
			error: function() {
				$('#skeleton-loading').hide();
				$('#kpi-content')
					.html('<p class="text-danger">Gagal memuat data.</p>')
					.show();
			}
		});
	}

	$(document).ready(function() {
		loadKpiList();

		$(document).on('click', '.refresh-list-kpi', function(e) {
			e.preventDefault();
			loadKpiList();
		});

		$(document).on('click', '.btn-realisasi', function(e) {
			e.preventDefault();

			var headerId = $(this).data('id');
			var isRealisasi = $(this).data('is-realisasi');
			var divisi = $(this).data('divisi');

			if (isRealisasi == 1 || isRealisasi == 2) {
				window.location.href = '<?= site_url('kpi/realisasi/') ?>' + headerId;
			} else {
				Swal.fire({
					title: 'Isi Realisasi KPI',
					html: `
                        <div style="text-align: center;">
                            <p style="font-size: 14px;">
                                <i class="fa fa-info-circle text-info"></i>
                                <strong>Indikator masih dapat ditambah atau diubah selama periode KPI belum ditutup.</strong>
                            </p>
                            <p style="font-size: 13px;" class="text-muted">
                                Perubahan indikator dilakukan lewat tombol <strong>Edit Indikator</strong>. Menghapus indikator juga menghapus realisasi yang sudah diisi pada indikator tersebut.
                            </p>
                            <br>
                            <p style="font-size: 13px;">Lanjut ke pengisian realisasi?</p>
                        </div>
                    `,
					icon: 'info',
					showCancelButton: true,
					confirmButtonColor: '#3085d6',
					cancelButtonColor: '#d33',
					confirmButtonText: '<i class="fa fa-check"></i> Ya, Lanjutkan',
					cancelButtonText: '<i class="fa fa-times"></i> Batal',
					customClass: {
						popup: 'swal-wide'
					}
				}).then((result) => {
					if (result.isConfirmed) {
						window.location.href = '<?= site_url('kpi/realisasi/') ?>' + headerId;
					}
				});
			}
		});

		$(document).on('click', '.btn-close-period', function(e) {
			e.preventDefault();

			var headerId = $(this).data('id');
			var periode = $(this).data('periode');
			var divisi = $(this).data('divisi');
			var button = $(this);

			Swal.fire({
				title: 'Tutup Periode KPI?',
				html: `
                        <p class="text-danger">
                            <i class="fa fa-exclamation-triangle"></i>
                            Realisasi akan dikunci dan tidak dapat diubah.
                        </p>
                        `,

				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#d33',
				cancelButtonColor: '#3085d6',
				confirmButtonText: '<i class="fa fa-lock"></i> Ya, Tutup Periode!',
				cancelButtonText: '<i class="fa fa-times"></i> Batal',
				width: '400px'
			}).then((result) => {
				if (result.isConfirmed) {
					Swal.fire({
						title: 'Memproses...',
						text: 'Sedang menutup periode KPI',
						allowOutsideClick: false,
						didOpen: () => {
							Swal.showLoading();
						}
					});
					$.ajax({
						url: '<?= site_url('kpi/close_period') ?>',
						type: 'POST',
						data: {
							header_id: headerId,
							<?= $this->security->get_csrf_token_name(); ?>: '<?= $this->security->get_csrf_hash(); ?>'
						},
						dataType: 'json',
						dataFilter: function(data) {
							return typeof data === 'string' ? data.replace(/^\uFEFF+/, '') : data;
						},
						success: function(res) {
							if (res.status === 'success') {
								Swal.fire({
									title: 'Berhasil!',
									text: 'Periode KPI telah ditutup.',
									icon: 'success',
									timer: 2000,
									showConfirmButton: false
								}).then(() => {
									loadKpiList();
								});
							} else {
								Swal.fire({
									title: 'Gagal',
									text: res.message,
									icon: 'error'
								});
							}
						},
						error: function() {
							Swal.fire({
								title: 'Error!',
								text: 'Tidak dapat terhubung ke server.',
								icon: 'error'
							});
						}
					});
				}
			});
		});

		$(document).on('click', '.btn-delete', function(e) {
			e.preventDefault();

			var url = $(this).attr('href');
			var divisi = $(this).data('divisi');
			var button = $(this);
			var row = button.closest('tr');

			Swal.fire({
				title: 'Konfirmasi Hapus',
				html: `<div>Yakin ingin menghapus KPI untuk divisi <strong>${divisi}</strong>?<br><small class="text-danger">Data yang sudah dihapus tidak dapat dikembalikan!</small></div>`,
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#d33',
				cancelButtonColor: '#3085d6',
				confirmButtonText: '<i class="fa fa-trash"></i> Ya, Hapus!',
				cancelButtonText: '<i class="fa fa-times"></i> Batal'
			}).then((result) => {
				if (result.isConfirmed) {
					Swal.fire({
						title: 'Menghapus...',
						text: 'Sedang memproses',
						icon: 'info',
						allowOutsideClick: false,
						allowEscapeKey: false,
						showConfirmButton: false,
						didOpen: () => {
							Swal.showLoading();
						}
					});

					$.ajax({
						url: url,
						type: 'GET',
						dataType: 'json',
						dataFilter: function(data) {
							return typeof data === 'string' ? data.replace(/^\uFEFF+/, '') : data;
						},
						success: function(res) {
							if (res.status === 'success') {
								if (row.length) {
									row.fadeOut(500, function() {
										$(this).remove();
									});
								}
								Swal.fire({
									title: 'Berhasil!',
									html: res.message,
									icon: 'success',
									showConfirmButton: false,
									timer: 1500
								});
							} else {
								Swal.fire({
									title: 'Gagal',
									text: res.message || 'Terjadi kesalahan saat menghapus.',
									icon: 'error',
									confirmButtonText: 'OK'
								});
							}
						},
						error: function() {
							Swal.fire({
								title: 'Error!',
								text: 'Tidak dapat terhubung ke server. Coba lagi nanti.',
								icon: 'error',
								confirmButtonText: 'OK'
							});
						}
					});
				}
			});
		});
	});
</script>