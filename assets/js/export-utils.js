/**
 * Export Utilities for MyMediQ HMIS
 * Simple, reliable export functions for tables (Excel, PDF, Print)
 * Works with any HTML table - no complex dependencies
 */

var ExportUtils = {
    
    toExcel: function(tableId, filename, options) {
        options = options || {};
        var excludeLastColumn = options.excludeLastColumn !== false;
        
        var table = document.getElementById(tableId);
        if (!table) {
            console.error('ExportUtils: Table not found - ' + tableId);
            return;
        }
        
        var rows = table.querySelectorAll('tr');
        var csv = [];
        
        for (var i = 0; i < rows.length; i++) {
            var cols = rows[i].querySelectorAll('td, th');
            var rowData = [];
            var totalCols = cols.length;
            var lastIndex = excludeLastColumn ? totalCols - 1 : totalCols;
            
            for (var j = 0; j < lastIndex; j++) {
                var text = cols[j].innerText.replace(/"/g, '""').replace(/\n/g, ' ').trim();
                rowData.push('"' + text + '"');
            }
            
            if (rowData.length > 0) {
                csv.push(rowData.join(','));
            }
        }
        
        var csvContent = csv.join('\n');
        var blob = new Blob(['\ufeff' + csvContent], { type: 'text/csv;charset=utf-8;' });
        var link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = (filename || 'export') + '.csv';
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        this._showNotification('Excel file downloaded!', 'success');
    },
    
    toPDF: function(tableId, title, options) {
        options = options || {};
        var excludeLastColumn = options.excludeLastColumn !== false;
        var headerColor = options.headerColor || '#1572e8';
        
        var table = document.getElementById(tableId);
        if (!table) {
            console.error('ExportUtils: Table not found - ' + tableId);
            return;
        }
        
        var tableHTML = this._getTableHTML(table, excludeLastColumn);
        var printWindow = window.open('', '_blank');
        
        if (!printWindow) {
            alert('Please allow popups for this site to export PDF');
            return;
        }
        
        var html = '<!DOCTYPE html><html><head><title>' + (title || 'Export') + '</title>' +
            '<style>' +
            '* { box-sizing: border-box; }' +
            'body { font-family: Arial, sans-serif; font-size: 11px; margin: 20px; color: #333; }' +
            'h2 { text-align: center; margin: 0 0 15px 0; color: #333; font-size: 16px; }' +
            '.print-date { text-align: right; font-size: 9px; color: #666; margin-bottom: 10px; }' +
            'table { width: 100%; border-collapse: collapse; margin-top: 10px; }' +
            'th, td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; font-size: 10px; }' +
            'th { background-color: ' + headerColor + '; color: white; font-weight: bold; }' +
            'tr:nth-child(even) { background-color: #f9f9f9; }' +
            '@media print { body { margin: 0; } @page { size: landscape; margin: 1cm; } }' +
            '</style></head><body>' +
            '<h2>' + (title || 'Export') + '</h2>' +
            '<div class="print-date">Generated: ' + new Date().toLocaleString() + '</div>' +
            tableHTML +
            '<script>window.onload = function() { window.print(); setTimeout(function() { window.close(); }, 1000); }<\/script>' +
            '</body></html>';
        
        printWindow.document.write(html);
        printWindow.document.close();
    },
    
    print: function(tableId, title, options) {
        options = options || {};
        var excludeLastColumn = options.excludeLastColumn !== false;
        
        var table = document.getElementById(tableId);
        if (!table) {
            console.error('ExportUtils: Table not found - ' + tableId);
            return;
        }
        
        var tableHTML = this._getTableHTML(table, excludeLastColumn);
        var printWindow = window.open('', '_blank');
        
        if (!printWindow) {
            alert('Please allow popups for this site to print');
            return;
        }
        
        var html = '<!DOCTYPE html><html><head><title>' + (title || 'Print') + '</title>' +
            '<style>' +
            '* { box-sizing: border-box; }' +
            'body { font-family: Arial, sans-serif; font-size: 11px; margin: 20px; color: #333; }' +
            'h2 { text-align: center; margin: 0 0 15px 0; color: #333; font-size: 16px; }' +
            '.print-date { text-align: right; font-size: 9px; color: #666; margin-bottom: 10px; }' +
            'table { width: 100%; border-collapse: collapse; }' +
            'th, td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; }' +
            'th { background-color: #f5f5f5; font-weight: bold; }' +
            'tr:nth-child(even) { background-color: #fafafa; }' +
            '@media print { @page { margin: 1cm; } }' +
            '</style></head><body>' +
            '<div class="print-date">Printed: ' + new Date().toLocaleString() + '</div>' +
            '<h2>' + (title || 'Print') + '</h2>' +
            tableHTML +
            '<script>window.onload = function() { window.print(); }<\/script>' +
            '</body></html>';
        
        printWindow.document.write(html);
        printWindow.document.close();
    },
    
    _getTableHTML: function(table, excludeLastColumn) {
        var clone = table.cloneNode(true);
        
        if (excludeLastColumn) {
            var rows = clone.querySelectorAll('tr');
            for (var i = 0; i < rows.length; i++) {
                var cells = rows[i].querySelectorAll('th, td');
                if (cells.length > 0) {
                    cells[cells.length - 1].remove();
                }
            }
        }
        
        var elements = clone.querySelectorAll('.btn, .dropdown, .no-print, .no-export');
        for (var j = 0; j < elements.length; j++) {
            elements[j].remove();
        }
        
        return clone.outerHTML;
    },
    
    _showNotification: function(message, type) {
        if (typeof jQuery !== 'undefined' && typeof jQuery.notify === 'function') {
            jQuery.notify({ message: message }, { type: type, delay: 2000 });
        }
    },
    
    init: function() {
        var self = this;
        
        jQuery(document).on('click', '.btn-export-excel, [data-export="excel"]', function(e) {
            e.preventDefault();
            var btn = jQuery(this);
            var tableId = btn.data('table') || btn.closest('.card').find('table').attr('id');
            var filename = btn.data('filename') || 'export_' + new Date().toISOString().split('T')[0];
            self.toExcel(tableId, filename, { title: btn.data('title') });
        });
        
        jQuery(document).on('click', '.btn-export-pdf, [data-export="pdf"]', function(e) {
            e.preventDefault();
            var btn = jQuery(this);
            var tableId = btn.data('table') || btn.closest('.card').find('table').attr('id');
            var title = btn.data('title') || document.title;
            self.toPDF(tableId, title);
        });
        
        jQuery(document).on('click', '.btn-export-print, [data-export="print"]', function(e) {
            e.preventDefault();
            var btn = jQuery(this);
            var tableId = btn.data('table') || btn.closest('.card').find('table').attr('id');
            var title = btn.data('title') || document.title;
            self.print(tableId, title);
        });
    }
};

jQuery(document).ready(function() {
    ExportUtils.init();
});
