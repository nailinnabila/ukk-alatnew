<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container-fluid">
	<h1 class="h3 mb-3 text-gray-800">Cetak Laporan Peminjaman Alat</h1>

	<p class="mb-4">Laporan Peminjaman Peralatan dari <strong>20 januari 2026</strong> s/d <strong>20 januari 2026</strong></p>

	<div class="card shadow mb-4">
		<div class="card-body">
			<form class="form-row align-items-center" id="form-laporan" method="get">
				<div class="form-group col-md-6">
					<label>Rentang Tanggal</label>
					<div class="d-flex align-items-center">
						<div class="input-group">
							<input type="date" name="tanggal_awal" class="form-control" value="">
							<div class="input-group-append input-group-prepend">
								<span class="input-group-text">s/d</span>
							</div>
							<input type="date" name="tanggal_akhir" class="form-control" value="">
						</div>
						<div class="ml-3">
							<button type="button" id="btn-pdf" class="btn btn-primary text-nowrap"><span class="mr-2"><i class="fas fa-file-pdf"></i></span><span>Cetak PDF</span></button>
						</div>
					</div>
				</div>
			</form>

			<div class="table-responsive mt-3">
				<table class="table table-bordered table-striped table-hover" id="laporanTable" width="100%" cellspacing="0">
					<thead class="thead-light">
						<tr>
							<th style="width:40px;">No</th>
							<th>Nama Siswa</th>
							<th>Kelas</th>
							<th>Alat</th>
							<th>Jumlah </th>
						    <th>Tgl pinjam</th>
							<th>Tgl Kembali</th>
							<th>Tgl pengembalian</th>
							<th>terlambat</th>
							<th>denda</th>
							<th>Status</th>
						</tr>
					</thead>
					<tbody>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
	if (!(window.jQuery && $.fn.dataTable)) return;

	function formatDateForDisplay(d){
		if (!d) return '-';
		if (Array.isArray(d)) return d.map(function(x){ return formatDateForDisplay(x); }).join(', ');
		var ts = Date.parse(d);
		if (!isNaN(ts)){
			var dt = new Date(ts);
			return dt.getDate().toString().padStart(2,'0') + '/' + (dt.getMonth()+1).toString().padStart(2,'0') + '/' + dt.getFullYear();
		}
		if (typeof d === 'string' && d.indexOf('-')!==-1){
			var p = d.split('-');
			if (p.length===3) return p[2] + '/' + p[1] + '/' + p[0];
		}
		return d;
	}

	// initialize DataTable with AJAX source so DataTables handles loading and redraw
		var table = $('#laporanTable').DataTable({
		responsive: true,
		autoWidth: false,
		order: [[0,'asc']],
		columnDefs: [
			{ targets: 0, width: '40px', className: 'text-center' },
			{ targets: [4,5,6,7,8,9], className: 'text-center text-nowrap' },
			{ targets: -1, width: '140px', className: 'text-center' }
		],
		ajax: {
			url: '<?= site_url("peminjaman/get_laporan") ?>',
			data: function(d){
				// append form filters to the ajax request
				var f = new FormData(document.getElementById('form-laporan'));
				for (var pair of f.entries()){
					d[pair[0]] = pair[1];
				}
			},
			dataSrc: 'rows'
		},
		columns: [
			{ data: null, render: function(data, type, row, meta){ return meta.row + 1; } },
			{ data: function(row){ return row.nama_peminjam || row.NamaPeminjam || row.nama || '-'; } },
			{ data: function(row){ return row.kelas || row.Kelas || '-'; } },
			{ data: function(row){ return row.NamaAlat || (row.nama_alat_list ? (Array.isArray(row.nama_alat_list) ? row.nama_alat_list.join(', ') : row.nama_alat_list) : '-'); } },
			{ data: function(row){ return row.Jumlah || (row.jumlah_list ? (Array.isArray(row.jumlah_list) ? row.jumlah_list.join(', ') : row.jumlah_list) : '-'); } },
			{ data: function(row){ return formatDateForDisplay(row.TanggalPinjam || row.tanggal_pinjam || row.tgl_pinjam); } },
			{ data: function(row){ return formatDateForDisplay(row.TanggalKembali || row.tanggal_kembali || row.tgl_kembali); } },
			// Tgl pengembalian (actual return date)
			{ data: function(row){ return formatDateForDisplay(row.tanggal_pengembalian_real || row.TanggalPengembalianReal || row.tanggal_pengembalian || row.TanggalPengembalian); } },
			// terlambat: compute based on actual return (`tanggal_pengembalian_real`) vs expected (`tanggal_kembali`)
			{ data: function(row){
				var tExpected = row.TanggalKembali || row.tanggal_kembali || row.tgl_kembali;
				var tReal = row.tanggal_pengembalian_real || row.TanggalPengembalianReal || row.tanggal_pengembalian || row.TanggalPengembalian;
				if (!tExpected) return '0';
				var d0 = Date.parse(tExpected);
				if (isNaN(d0)) return '0';
				var d1 = tReal ? Date.parse(tReal) : Date.now();
				if (isNaN(d1)) return '0';
				var days = Math.floor((d1 - d0) / 86400000);
				return days > 0 ? (days + ' hari') : '0';
			} },
			// denda: use provided field if available
			{ data: function(row){
				// prefer existing value if provided
				var explicit = (row.denda !== undefined && row.denda !== null) ? row.denda : (row.Denda !== undefined && row.Denda !== null) ? row.Denda : (row.fine !== undefined && row.fine !== null) ? row.fine : null;
				if (explicit !== null){
					var num = parseFloat(String(explicit).replace(/[^0-9\.-]/g,''));
					if (!isNaN(num) && num > 0) return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
					return '-';
				}
				var tExpected = row.TanggalKembali || row.tanggal_kembali || row.tgl_kembali;
				if (!tExpected) return '-';
				var d0 = Date.parse(tExpected);
				if (isNaN(d0)) return '-';
				var tReal = row.tanggal_pengembalian_real || row.TanggalPengembalianReal || row.tanggal_pengembalian || row.TanggalPengembalian;
				var d1 = tReal ? Date.parse(tReal) : Date.now();
				if (isNaN(d1)) return '-';
				var days = Math.floor((d1 - d0) / 86400000);
				if (days <= 0) return '-';
				var fine = days * 1000;
				return fine.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
			} },
			{ data: function(row){
				var s = row.Status || row.status || '';
				// determine actual return presence
				var real = row.tanggal_pengembalian_real || row.TanggalPengembalianReal || row.tanggal_pengembalian || row.TanggalPengembalian;
				if (real) return '<span class="badge badge-success">Sudah Dikembalikan</span>';
				if (s === '2' || s == 2) return '<span class="badge badge-danger">Ditolak</span>';
				return '<span class="badge badge-warning">Belum Dikembalikan</span>';
			} }
		]
	});

	// DataTable loads initial data automatically

	// quick-filter presets: Hari ini / 7 hari / 30 hari
	var quick = document.querySelector('select[name="quick_filter"]');
	var tAwal = document.querySelector('input[name="tanggal_awal"]');
	var tAkhir = document.querySelector('input[name="tanggal_akhir"]');

	function pad(n){ return String(n).padStart(2,'0'); }
	function formatISO(d){ return d.getFullYear() + '-' + pad(d.getMonth()+1) + '-' + pad(d.getDate()); }

	function applyQuickFilter(v){
		var today = new Date();
		var start = new Date(today);
		var end = new Date(today);
		if (v === '' || v === '0'){
			// hari ini
			start = end = today;
		} else {
			var days = parseInt(v,10) || 0;
			start.setDate(today.getDate() - (days - 1));
		}
		if (tAwal) tAwal.value = formatISO(start);
		if (tAkhir) tAkhir.value = formatISO(end);
	}

	if (quick){
		quick.addEventListener('change', function(){
			applyQuickFilter(this.value);
			table.ajax.reload();
		});
	}

	// when user edits dates manually, clear quick filter and reload
	[tAwal, tAkhir].forEach(function(el){
		if (!el) return;
		el.addEventListener('change', function(){
			if (quick) quick.value = '';
			table.ajax.reload();
		});
	});

	// tipe_laporan change also reloads
	document.querySelectorAll('select[name="tipe_laporan"]').forEach(function(el){ el.addEventListener('change', function(){ table.ajax.reload(); }); });

	// PDF button: open export with current filters
	var btnPdf = document.getElementById('btn-pdf');
	if (btnPdf){
		btnPdf.addEventListener('click', function(){
			var params = new URLSearchParams(new FormData(document.getElementById('form-laporan'))).toString();
			var url = '<?= site_url("peminjaman/cetak_pdf") ?>' + (params ? ('?' + params) : '');
			window.open(url, '_blank');
		});
	}
});
</script>

