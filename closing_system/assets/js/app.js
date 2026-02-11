/**
 * Main JavaScript for Closing System
 */

// Wait for DOM to load
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initSidebar();
    initBalanceCalculator();
    initAutoSave();
    initFormValidation();
    initPrintButtons();
    initExportButtons();
    initDashboardCharts();
});

// Sidebar functionality
function initSidebar() {
    // Highlight active menu item
    const currentPage = window.location.pathname.split('/').pop();
    const menuItems = document.querySelectorAll('.sidebar-nav .nav-link');
    
    menuItems.forEach(item => {
        const href = item.getAttribute('href');
        if (href && href.includes(currentPage)) {
            item.classList.add('active');
        }
        
        // Add click animation
        item.addEventListener('click', function(e) {
            if (!this.classList.contains('active')) {
                // Show loading animation
                const icon = this.querySelector('i');
                if (icon) {
                    const originalClass = icon.className;
                    icon.className = 'fas fa-spinner fa-spin';
                    setTimeout(() => {
                        icon.className = originalClass;
                    }, 500);
                }
            }
        });
    });
    
    // Mobile menu toggle
    const mobileMenuBtn = document.getElementById('mobileMenuToggle');
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('open');
        });
    }
}

// Balance calculator with real-time updates
function initBalanceCalculator() {
    const calculator = {
        // Calculate single row
        calculateRow: function(row) {
            const branch1 = this.parseFloat(row.querySelector('.branch1')) || 0;
            const branch2 = this.parseFloat(row.querySelector('.branch2')) || 0;
            const branch3 = this.parseFloat(row.querySelector('.branch3')) || 0;
            const lastBalance = this.parseFloat(row.querySelector('.last-balance')) || 0;
            
            const total = branch1 + branch2 + branch3;
            const difference = total - lastBalance;
            const nextBalance = total;
            
            // Update row
            this.updateCell(row, '.total', total);
            this.updateCell(row, '.difference', difference);
            this.updateCell(row, '.next-balance', nextBalance);
            
            // Apply styling
            this.styleRow(row, difference);
            
            // Update totals
            this.calculateTotals();
            
            // Auto-save if enabled
            if (window.autoSaveEnabled) {
                this.autoSaveRow(row);
            }
            
            return { total, difference, nextBalance };
        },
        
        // Parse float value from input or text
        parseFloat: function(element) {
            if (!element) return 0;
            if (element.tagName === 'INPUT' || element.tagName === 'SELECT') {
                return parseFloat(element.value) || 0;
            } else {
                return parseFloat(element.textContent) || 0;
            }
        },
        
        // Update cell content
        updateCell: function(row, selector, value) {
            const cell = row.querySelector(selector);
            if (!cell) return;
            
            const formattedValue = this.formatCurrency(value);
            
            if (cell.tagName === 'INPUT') {
                cell.value = value.toFixed(2);
            } else {
                cell.textContent = formattedValue;
            }
        },
        
        // Format currency with Indian Rupees symbol
        formatCurrency: function(amount) {
            if (isNaN(amount)) return '₹0.00';
            
            // Indian number format: 1,23,456.78
            const parts = Math.abs(amount).toFixed(2).split('.');
            let integer = parts[0];
            const decimal = parts[1];
            
            // Add commas for Indian numbering system
            let lastThree = integer.substring(integer.length - 3);
            const otherNumbers = integer.substring(0, integer.length - 3);
            if (otherNumbers !== '') {
                lastThree = ',' + lastThree;
            }
            integer = otherNumbers.replace(/\B(?=(\d{2})+(?!\d))/g, ",") + lastThree;
            
            const sign = amount < 0 ? '-' : '';
            return '₹' + sign + integer + '.' + decimal;
        },
        
        // Style row based on difference
        styleRow: function(row, difference) {
            const diffCell = row.querySelector('.difference');
            if (!diffCell) return;
            
            // Remove existing classes
            diffCell.classList.remove('increase', 'decrease', 'text-success', 'text-danger');
            row.classList.remove('table-success', 'table-danger');
            
            // Add new classes
            if (difference > 0) {
                diffCell.classList.add('increase', 'text-success');
                row.classList.add('table-success');
            } else if (difference < 0) {
                diffCell.classList.add('decrease', 'text-danger');
                row.classList.add('table-danger');
            }
        },
        
        // Calculate all totals
        calculateTotals: function() {
            const rows = document.querySelectorAll('.balance-table tbody tr');
            let totals = {
                last: 0,
                branch1: 0,
                branch2: 0,
                branch3: 0,
                total: 0,
                difference: 0,
                next: 0
            };
            
            rows.forEach(row => {
                totals.last += this.parseFloat(row.querySelector('.last-balance')) || 0;
                totals.branch1 += this.parseFloat(row.querySelector('.branch1')) || 0;
                totals.branch2 += this.parseFloat(row.querySelector('.branch2')) || 0;
                totals.branch3 += this.parseFloat(row.querySelector('.branch3')) || 0;
                totals.total += this.parseFloat(row.querySelector('.total')) || 0;
                totals.difference += this.parseFloat(row.querySelector('.difference')) || 0;
                totals.next += this.parseFloat(row.querySelector('.next-balance')) || 0;
            });
            
            // Update footer
            this.updateFooter(totals);
        },
        
        // Update footer totals
        updateFooter: function(totals) {
            const elements = {
                'totalLast': totals.last,
                'totalBranch1': totals.branch1,
                'totalBranch2': totals.branch2,
                'totalBranch3': totals.branch3,
                'grandTotal': totals.total,
                'totalDifference': totals.difference,
                'totalNext': totals.next
            };
            
            for (const [id, value] of Object.entries(elements)) {
                const element = document.getElementById(id);
                if (element) {
                    element.textContent = this.formatCurrency(value);
                    
                    // Style difference
                    if (id === 'totalDifference') {
                        element.classList.remove('text-success', 'text-danger');
                        if (value > 0) {
                            element.classList.add('text-success');
                        } else if (value < 0) {
                            element.classList.add('text-danger');
                        }
                    }
                }
            }
        },
        
        // Auto-save row data
        autoSaveRow: function(row) {
            const data = {
                branch_id: row.querySelector('[data-branch]')?.getAttribute('data-branch'),
                month_id: document.getElementById('monthSelect')?.value,
                week_id: document.getElementById('weekSelect')?.value,
                branch1: this.parseFloat(row.querySelector('.branch1')) || 0,
                branch2: this.parseFloat(row.querySelector('.branch2')) || 0,
                branch3: this.parseFloat(row.querySelector('.branch3')) || 0,
                total: this.parseFloat(row.querySelector('.total')) || 0
            };
            
            // Show saving indicator
            this.showSavingIndicator(row, true);
            
            // Simulate API call
            setTimeout(() => {
                this.showSavingIndicator(row, false);
                console.log('Auto-saved:', data);
            }, 800);
        },
        
        // Show/hide saving indicator
        showSavingIndicator: function(row, saving) {
            let indicator = row.querySelector('.save-indicator');
            
            if (!indicator) {
                indicator = document.createElement('span');
                indicator.className = 'save-indicator ms-2';
                row.querySelector('td:last-child').appendChild(indicator);
            }
            
            if (saving) {
                indicator.innerHTML = '<small class="text-muted"><i class="fas fa-spinner fa-spin"></i> Saving...</small>';
            } else {
                indicator.innerHTML = '<small class="text-success"><i class="fas fa-check"></i> Saved</small>';
                setTimeout(() => indicator.remove(), 2000);
            }
        }
    };
    
    // Attach event listeners to balance inputs
    const balanceInputs = document.querySelectorAll('.branch1, .branch2, .branch3');
    balanceInputs.forEach(input => {
        input.addEventListener('input', function() {
            const row = this.closest('tr');
            if (row) {
                calculator.calculateRow(row);
            }
        });
        
        // Add keyboard shortcuts
        input.addEventListener('keydown', function(e) {
            // Tab to next input
            if (e.key === 'Tab') {
                e.preventDefault();
                const inputs = Array.from(row.querySelectorAll('input[type="number"]'));
                const currentIndex = inputs.indexOf(this);
                const nextIndex = (currentIndex + 1) % inputs.length;
                inputs[nextIndex].focus();
            }
            
            // Enter to save
            if (e.key === 'Enter') {
                calculator.autoSaveRow(this.closest('tr'));
            }
        });
    });
    
    // Calculate all rows on page load
    document.querySelectorAll('.balance-table tbody tr').forEach(row => {
        calculator.calculateRow(row);
    });
    
    // Make calculator available globally
    window.balanceCalculator = calculator;
}

// Auto-save functionality
function initAutoSave() {
    window.autoSaveEnabled = true;
    
    // Toggle auto-save
    const autoSaveToggle = document.getElementById('autoSaveToggle');
    if (autoSaveToggle) {
        autoSaveToggle.addEventListener('change', function() {
            window.autoSaveEnabled = this.checked;
            showNotification(
                this.checked ? 'Auto-save enabled' : 'Auto-save disabled',
                this.checked ? 'success' : 'warning'
            );
        });
    }
}

// Form validation
function initFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const inputs = this.querySelectorAll('[required]');
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    isValid = false;
                    showInputError(input, 'This field is required');
                } else {
                    clearInputError(input);
                }
                
                // Validate numbers
                if (input.type === 'number' && input.value) {
                    const value = parseFloat(input.value);
                    if (isNaN(value) || value < 0) {
                        isValid = false;
                        showInputError(input, 'Please enter a valid positive number');
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                showNotification('Please fix the errors in the form', 'danger');
            }
        });
    });
    
    // Real-time validation
    document.querySelectorAll('[required]').forEach(input => {
        input.addEventListener('blur', function() {
            if (!this.value.trim()) {
                showInputError(this, 'This field is required');
            } else {
                clearInputError(this);
            }
        });
    });
}

// Print functionality
function initPrintButtons() {
    const printButtons = document.querySelectorAll('.btn-print');
    
    printButtons.forEach(button => {
        button.addEventListener('click', function() {
            const content = document.querySelector(this.dataset.target || '.printable');
            if (content) {
                const printWindow = window.open('', '_blank');
                printWindow.document.write(`
                    <html>
                    <head>
                        <title>Print Report</title>
                        <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
                        <style>
                            @media print {
                                body { margin: 0; }
                                .no-print { display: none; }
                            }
                            .print-header {
                                text-align: center;
                                margin-bottom: 30px;
                                border-bottom: 2px solid #000;
                                padding-bottom: 20px;
                            }
                            .print-footer {
                                margin-top: 30px;
                                text-align: center;
                                font-size: 12px;
                                color: #666;
                            }
                        </style>
                    </head>
                    <body>
                        <div class="container">
                            <div class="print-header">
                                <h2>Closing System Report</h2>
                                <p>Generated on: ${new Date().toLocaleDateString()}</p>
                            </div>
                            ${content.innerHTML}
                            <div class="print-footer">
                                <p>Generated by Closing System &copy; ${new Date().getFullYear()}</p>
                            </div>
                        </div>
                    </body>
                    </html>
                `);
                printWindow.document.close();
                printWindow.focus();
                setTimeout(() => printWindow.print(), 500);
            }
        });
    });
}

// Export buttons
function initExportButtons() {
    // Export to Excel
    const exportExcelBtn = document.getElementById('exportExcel');
    if (exportExcelBtn) {
        exportExcelBtn.addEventListener('click', function() {
            exportToExcel();
        });
    }
    
    // Export to PDF
    const exportPdfBtn = document.getElementById('exportPdf');
    if (exportPdfBtn) {
        exportPdfBtn.addEventListener('click', function() {
            exportToPDF();
        });
    }
    
    // Export to CSV
    const exportCsvBtn = document.getElementById('exportCsv');
    if (exportCsvBtn) {
        exportCsvBtn.addEventListener('click', function() {
            exportToCSV();
        });
    }
}

// Dashboard charts (using Chart.js if available)
function initDashboardCharts() {
    if (typeof Chart === 'undefined') return;
    
    const chartCanvas = document.getElementById('dashboardChart');
    if (!chartCanvas) return;
    
    const ctx = chartCanvas.getContext('2d');
    const chart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Total Balance',
                data: [1200000, 1900000, 1500000, 2100000, 1800000, 2200000],
                backgroundColor: 'rgba(52, 152, 219, 0.7)',
                borderColor: 'rgba(52, 152, 219, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top',
                },
                title: {
                    display: true,
                    text: 'Monthly Balance Trend'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₹' + (value / 1000000).toFixed(1) + 'M';
                        }
                    }
                }
            }
        }
    });
}

// Utility Functions
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = `
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    `;
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }
    }, 5000);
}

function showInputError(input, message) {
    clearInputError(input);
    
    input.classList.add('is-invalid');
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'invalid-feedback';
    errorDiv.textContent = message;
    
    input.parentNode.appendChild(errorDiv);
}

function clearInputError(input) {
    input.classList.remove('is-invalid');
    const errorDiv = input.parentNode.querySelector('.invalid-feedback');
    if (errorDiv) {
        errorDiv.remove();
    }
}

// Export functions
function exportToExcel() {
    showNotification('Exporting to Excel...', 'info');
    // Implement using SheetJS or similar library
}

function exportToPDF() {
    showNotification('Exporting to PDF...', 'info');
    // Implement using jsPDF or similar library
}

function exportToCSV() {
    const rows = document.querySelectorAll('.balance-table tbody tr');
    let csv = 'City,Last Month,Branch1,Branch2,Branch3,Total,Difference,Next Month\n';
    
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        const rowData = Array.from(cells).map(cell => {
            const input = cell.querySelector('input');
            return input ? input.value : cell.textContent;
        });
        csv += rowData.join(',') + '\n';
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `balance-sheet-${new Date().toISOString().split('T')[0]}.csv`;
    a.click();
    
    showNotification('CSV exported successfully!', 'success');
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl+S to save
    if (e.ctrlKey && e.key === 's') {
        e.preventDefault();
        showNotification('Saving all data...', 'info');
        // Implement save all functionality
    }
    
    // Ctrl+P to print
    if (e.ctrlKey && e.key === 'p') {
        e.preventDefault();
        initPrintButtons();
    }
    
    // Ctrl+E to export
    if (e.ctrlKey && e.key === 'e') {
        e.preventDefault();
        exportToExcel();
    }
});