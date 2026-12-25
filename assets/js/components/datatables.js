$(document).ready(function () {
  $('.data-table').each(function () {
    let table = $(this);
    table.DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: table.data('ajaxurl'),
        type: 'POST',
        data: function (d) {
          // If a filter container or form selector is attached to table or page
          let filterForm = table.data('filter-form') || '#tableFilterForm';
          if ($(filterForm).length) {
            let filterData = $(filterForm).serializeArray();
            $.each(filterData, function (i, field) {
              d[field.name] = field.value;
            });
          }
        }
      },
      pageLength: 10,
      lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
      searching: true,
      ordering: true,
      autoWidth: false,
      columnDefs: [{
        targets: [0, -1],
        orderable: false
      }],
      language: {
        search: "",
        searchPlaceholder: "Search..."
      },
      createdRow: function (row, data, dataIndex) {
        if (data && typeof data === 'object') {
          if (data.DT_RowClass) {
            $(row).addClass(data.DT_RowClass);
          }
          if (data.DT_RowAttr && typeof data.DT_RowAttr === 'object') {
            $(row).attr(data.DT_RowAttr);
          }
        }
        $(row).find('td').each(function () {
          let $cell = $(this);
          let text = $cell.text().trim();
          if (text.indexOf('@') !== -1 && text.indexOf('.') !== -1) {
            $cell.addClass('email-col');
          }
        });
      },
      initComplete: function () {
        let dtWrapper = table.closest('.dt-container, .dataTables_wrapper');
        let scrollContainer = table.closest('.customer-horizontal-scroll-container, .order-horizontal-scroll-container, .quotation-table-scroll-container');
        if (scrollContainer.length && dtWrapper.length && !scrollContainer.closest('.dt-container, .dataTables_wrapper').length) {
          // If dt-container was rendered outside the scroll container, move only the table inside the scroll container
          let dtLayoutMid = dtWrapper.find('.dt-layout-row:has(table)');
          if (dtLayoutMid.length) {
            dtLayoutMid.addClass('overflow-x-auto w-100');
          }
        }
        if (dtWrapper.length) {
          // Wrap table in scroll container if table has customer-horizontal-scroll-table or order-horizontal-scroll-table class
          if (table.hasClass('customer-horizontal-scroll-table') && !table.parent().hasClass('customer-horizontal-scroll-wrapper')) {
            table.wrap('<div class="customer-horizontal-scroll-wrapper"></div>');
          } else if (table.hasClass('order-horizontal-scroll-table') && !table.parent().hasClass('order-horizontal-scroll-wrapper')) {
            table.wrap('<div class="order-horizontal-scroll-wrapper"></div>');
          }
        }
      },
      drawCallback: function () {
        let emailIdx = [];
        let numCols = table.find('thead th').length;

        // Auto-detect numeric vs text column by examining tbody row values
        let numericCols = [];
        let textCols = [];

        // Identify email header columns
        table.find('thead th').each(function (idx) {
          if ($(this).text().trim().toLowerCase().indexOf('email') !== -1) {
            emailIdx.push(idx);
          }
        });

        // Loop over middle columns (ignore 0 which is Sr No. and last which is Action)
        for (let colIdx = 1; colIdx < numCols - 1; colIdx++) {
          let hasValues = false;
          let allNumeric = true;

          table.find('tbody tr').each(function () {
            let cell = $(this).find('td').eq(colIdx);
            if (cell.length) {
              // Ignore cells that have status switches or action elements
              if (cell.find('.form-switch, .dropdown, button, input').length > 0) {
                allNumeric = false;
                return false;
              }
              let val = cell.text().trim();
              if (val !== '' && val !== '-') {
                hasValues = true;
                // Check if purely numeric (supports integers, decimals, currency symbols, percentages)
                let cleaned = val.replace(/^[₹$€£\s]+|[%\s]+$/g, '').replace(/,/g, '');
                if (cleaned === '' || isNaN(cleaned)) {
                  allNumeric = false;
                  return false; // break loop for this column
                }
              }
            }
          });

          if (hasValues && allNumeric) {
            numericCols.push(colIdx);
          } else {
            textCols.push(colIdx);
          }
        }

        // Apply classes to table headers
        numericCols.forEach(function (idx) {
          table.find('thead th').eq(idx).addClass('dt-type-numeric').removeClass('dt-type-text');
        });
        textCols.forEach(function (idx) {
          let th = table.find('thead th').eq(idx);
          if (!th.hasClass('text-center')) {
            th.addClass('dt-type-text').removeClass('dt-type-numeric');
          }
        });

        // Apply alignment classes to cell rows
        table.find('tbody tr').each(function () {
          let cells = $(this).find('td');
          numericCols.forEach(function (i) {
            cells.eq(i).addClass('dt-type-numeric').removeClass('dt-type-text');
          });
          textCols.forEach(function (i) {
            let td = cells.eq(i);
            if (!td.hasClass('text-center')) {
              td.addClass('dt-type-text').removeClass('dt-type-numeric');
            }
          });
          emailIdx.forEach(function (i) {
            cells.eq(i).addClass('email-col');
          });
        });

        if (typeof lucide !== 'undefined') {
          lucide.createIcons();
        }
      }
    });
  });
});