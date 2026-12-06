// DataTables 2 on the admin tables (French labels, two-state sorting,
// left-aligned cells; DataTables 2 right-aligns number and date columns).
document.querySelectorAll('table.js-datatable').forEach((table) => {
  new DataTable(table, {
    pagingType: 'simple_numbers',
    columnDefs: [
      { targets: '_all', orderSequence: ['asc', 'desc'], className: 'dt-left' },
      { targets: 'no-sort', orderable: false }
    ],
    language: {
      lengthMenu: 'Afficher _MENU_ lignes',
      search: 'Rechercher :',
      info: '_START_ à _END_ sur _TOTAL_',
      infoEmpty: 'Aucune ligne',
      infoFiltered: '(filtré sur _MAX_)',
      zeroRecords: 'Aucun résultat',
      emptyTable: 'Aucune donnée',
      paginate: { previous: 'Précédent', next: 'Suivant' }
    }
  });
});
