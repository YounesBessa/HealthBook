// DataTables 2 on the admin tables.
// The options keep the DataTables 1 behaviour and wording the pages had:
// "Show _MENU_ entries", "Previous/Next" paging, two-state (asc/desc) sorting
// and left-aligned cells (DataTables 2 right-aligns number and date columns).
new DataTable('#dataTable', {
  pagingType: 'simple_numbers',
  columnDefs: [
    { targets: '_all', orderSequence: ['asc', 'desc'], className: 'dt-left' }
  ],
  language: {
    lengthMenu: 'Show _MENU_ entries',
    paginate: {
      previous: 'Previous',
      next: 'Next'
    }
  }
});
