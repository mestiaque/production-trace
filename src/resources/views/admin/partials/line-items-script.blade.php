{{--
    Generic repeatable line-items table behavior, reused by every form with
    an items[] array (Size Group items, Style/Part mapping). Mirrors
    production-sfl's line-items-script.blade.php.

    Markup contract:
    - A <template id="{prefix}RowTemplate"> containing one <tr> of inputs
      named items[__INDEX__][field].
    - A <tbody id="{prefix}RowsBody"> to append rows into.
    - A button [data-line-items-add="{prefix}"] to add a row.
    - Row remove buttons: [data-line-items-remove] inside each row.
--}}
@push('js')
<script>
    (function () {
        let lineItemRowIndex = 1000000; // always-increasing, never reused

        function bindRow(row) {
            const removeBtn = row.querySelector('[data-line-items-remove]');
            removeBtn?.addEventListener('click', function () {
                if (document.querySelectorAll('#' + row.closest('tbody').id + ' tr').length > 1) {
                    row.remove();
                }
            });
            trcSelect2Init(row);
        }

        document.querySelectorAll('[data-line-items-add]').forEach(function (btn) {
            const prefix = btn.getAttribute('data-line-items-add');
            btn.addEventListener('click', function () {
                const template = document.getElementById(prefix + 'RowTemplate');
                const body = document.getElementById(prefix + 'RowsBody');
                const html = template.innerHTML.replaceAll('__INDEX__', lineItemRowIndex++);
                const tempTable = document.createElement('table');
                tempTable.innerHTML = '<tbody>' + html + '</tbody>';
                const row = tempTable.querySelector('tr');
                body.appendChild(row);
                bindRow(row);
            });
        });

        document.querySelectorAll('tbody[id$="RowsBody"] tr').forEach(bindRow);
    })();
</script>
@endpush
