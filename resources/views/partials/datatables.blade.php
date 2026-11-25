{{-- jQuery + DataTables + Responsive (vendorizados en public/). Cargar antes de app.js. --}}
<link rel="stylesheet" href="{{ asset('vendor/datatables/dataTables.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/datatables/responsive.dataTables.min.css') }}">
<script defer src="{{ asset('vendor/datatables/jquery.min.js') }}"></script>
<script defer src="{{ asset('vendor/datatables/dataTables.min.js') }}"></script>
<script defer src="{{ asset('vendor/datatables/dataTables.responsive.min.js') }}"></script>
