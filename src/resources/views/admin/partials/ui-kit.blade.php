{{-- Shared visual design system for every Production Trace module page.
     Scoped under .trc-module so it only affects this page's own markup.
     Mirrors production-sfl's ui-kit with a violet accent so the modules
     read as siblings, not clones. --}}
<style>
.trc-module { --trc-accent: #7c3aed; --trc-accent-dark: #6d28d9; --trc-ink: #1f2937; min-width: 0; }

.trc-module .card { border: none; border-radius: 14px; box-shadow: 0 2px 14px rgba(0,0,0,.07); margin-bottom: 1.25rem; }
.trc-module .card-header {
    background: #fff; border-bottom: 2px solid #f3ecfe; border-radius: 14px 14px 0 0 !important;
    padding: 16px 20px; display: flex; flex-wrap: wrap; gap: 10px;
}
.trc-module .card-header h5, .trc-module .card-header h6 {
    font-weight: 800; color: var(--trc-ink); border-left: 4px solid var(--trc-accent); padding-left: 12px; margin: 0;
}
.trc-module .card-body { padding: 20px; }

.trc-module form.row.g-2 {
    background: #fbfbfc; border: 1px solid #f0f0f2; border-radius: 10px; margin: 0 0 18px; padding: 14px 12px 4px;
}
.trc-module form.row.g-2 .form-control, .trc-module form.row.g-2 select { border-radius: 8px; }

.trc-module .form-label { font-weight: 700; font-size: 12.5px; text-transform: uppercase; letter-spacing: .4px; color: #52525b; margin-bottom: 6px; }
.trc-module .form-control, .trc-module select.form-control, .trc-module textarea.form-control {
    border-radius: 8px; border-color: #e4e4e7;
}
.trc-module .form-control:focus, .trc-module select.form-control:focus {
    border-color: var(--trc-accent); box-shadow: 0 0 0 .2rem rgba(124,58,237,.15);
}
.trc-module .form-text { font-size: 12px; color: #9ca3af; }
.trc-module hr { border-top: 2px dashed #f0f0f2; margin: 22px 0; }

.trc-module .table-responsive { border-radius: 10px; overflow-x: auto; overflow-y: hidden; border: 1px solid #f0f0f2; max-width: 100%; }
.trc-module .table { margin-bottom: 0; }
.trc-module .table thead th {
    background: #f3ecfe; color: #5b21b6; font-size: 11.5px; text-transform: uppercase; letter-spacing: .4px;
    font-weight: 800; border-bottom: none; padding: 12px 14px; white-space: nowrap;
}
.trc-module .table tbody td { padding: 12px 14px; vertical-align: middle; font-size: 13.5px; color: #374151; border-color: #f4f4f5; }
.trc-module .table-striped tbody tr:nth-of-type(odd) { background-color: #fafafa; }
.trc-module .table tbody tr:hover { background-color: #f3ecfe; }
.trc-module .table tbody tr td.text-center.text-muted { padding: 34px 14px; font-size: 13.5px; }

.trc-module .badge { border-radius: 999px; padding: 5px 12px; font-size: 11px; font-weight: 700; letter-spacing: .2px; }

.trc-module .btn { border-radius: 8px; font-weight: 600; }
.trc-module .btn-sm { border-radius: 7px; padding: .3rem .65rem; font-size: 12.5px; }
.trc-module .btn-primary { background: var(--trc-accent); border-color: var(--trc-accent); }
.trc-module .btn-primary:hover, .trc-module .btn-primary:focus { background: var(--trc-accent-dark); border-color: var(--trc-accent-dark); }
.trc-module .btn-outline-primary { color: var(--trc-accent-dark); border-color: var(--trc-accent); }
.trc-module .btn-outline-primary:hover { background: var(--trc-accent); border-color: var(--trc-accent); }
.trc-module td.text-end .btn, .trc-module td.text-end form { margin-left: 4px; }
.trc-module td.text-end { white-space: nowrap; }

.trc-module .pagination { margin-top: 14px; }
.trc-module .page-link { border-radius: 8px; margin: 0 2px; border-color: #f0f0f2; color: var(--trc-ink); }
.trc-module .page-item.active .page-link { background: var(--trc-accent); border-color: var(--trc-accent); }

.trc-module .modal-content { border: none; border-radius: 14px; overflow: hidden; }
.trc-module .modal-header { background: #f3ecfe; border-bottom: 1px solid #ede9fe; padding: 16px 20px; }
.trc-module .modal-header .modal-title { font-weight: 800; color: var(--trc-ink); }
.trc-module .modal-body { padding: 20px; }
.trc-module .modal-footer { border-top: 1px solid #f4f4f5; padding: 14px 20px; }

.trc-module .alert { border: none; border-radius: 10px; font-size: 13.5px; }

.trc-module .select2-container--default .select2-selection--single { border-radius: 8px !important; border-color: #e4e4e7 !important; height: calc(1.5em + .75rem + 2px) !important; }
</style>
