// Calculator functions for balance sheet
class BalanceCalculator {
    constructor() {
        this.init();
    }
    
    init() {
        // Auto-calculate on input
        document.addEventListener('input', (e) => {
            if (e.target.classList.contains('balance-input')) {
                this.calculateRow(e.target);
            }
        });
        
        // Auto-save on blur (optional)
        document.addEventListener('blur', (e) => {
            if (e.target.classList.contains('balance-input')) {
                this.autoSave(e.target);
            }
        }, true);
    }
    
    calculateRow(inputElement) {
        const row = inputElement.closest('tr');
        if (!row) return;
        
        // Get input values
        const branch1 = this.parseFloat(row.querySelector('.branch1')) || 0;
        const branch2 = this.parseFloat(row.querySelector('.branch2')) || 0;
        const branch3 = this.parseFloat(row.querySelector('.branch3')) || 0;
        const lastBalance = this.parseFloat(row.querySelector('.last-balance')) || 0;
        
        // Calculate
        const total = branch1 + branch2 + branch3;
        const difference = total - lastBalance;
        const nextBalance = total; // For next month
        
        // Update row
        this.updateCell(row, '.total', total);
        this.updateCell(row, '.difference', difference);
        this.updateCell(row, '.next-balance', nextBalance);
        
        // Apply color based on difference
        this.applyColor(row, difference);
        
        // Update totals
        this.calculateTotals();
    }
    
    parseFloat(element) {
        if (!element) return 0;
        if (element.tagName === 'INPUT') {
            return parseFloat(element.value) || 0;
        } else {
            return parseFloat(element.textContent) || 0;
        }
    }
    
    updateCell(row, selector, value) {
        const cell = row.querySelector(selector);
        if (cell) {
            if (cell.tagName === 'INPUT') {
                cell.value = value.toFixed(2);
            } else {
                cell.textContent = value.toFixed(2);
            }
        }
    }
    
    applyColor(row, difference) {
        const diffCell = row.querySelector('.difference');
        if (!diffCell) return;
        
        if (difference > 0) {
            diffCell.style.color = 'green';
            diffCell.style.fontWeight = 'bold';
            row.style.backgroundColor = '#e8f5e9'; // Light green
        } else if (difference < 0) {
            diffCell.style.color = 'red';
            diffCell.style.fontWeight = 'bold';
            row.style.backgroundColor = '#ffebee'; // Light red
        } else {
            diffCell.style.color = '';
            diffCell.style.fontWeight = '';
            row.style.backgroundColor = '';
        }
    }
    
    calculateTotals() {
        let totals = {
            last: 0,
            branch1: 0,
            branch2: 0,
            branch3: 0,
            total: 0,
            difference: 0,
            next: 0
        };
        
        // Calculate row totals
        document.querySelectorAll('tbody tr').forEach(row => {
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
    }
    
    updateFooter(totals) {
        document.getElementById('totalLast').textContent = totals.last.toFixed(2);
        document.getElementById('totalBranch1').textContent = totals.branch1.toFixed(2);
        document.getElementById('totalBranch2').textContent = totals.branch2.toFixed(2);
        document.getElementById('totalBranch3').textContent = totals.branch3.toFixed(2);
        document.getElementById('grandTotal').textContent = totals.total.toFixed(2);
        document.getElementById('totalDifference').textContent = totals.difference.toFixed(2);
        document.getElementById('totalNext').textContent = totals.next.toFixed(2);
        
        // Color code total difference
        const totalDiffElem = document.getElementById('totalDifference');
        if (totals.difference > 0) {
            totalDiffElem.style.color = 'green';
            totalDiffElem.style.fontWeight = 'bold';
        } else if (totals.difference < 0) {
            totalDiffElem.style.color = 'red';
            totalDiffElem.style.fontWeight = 'bold';
        }
    }
    
    autoSave(inputElement) {
        const row = inputElement.closest('tr');
        const data = {
            branch_id: inputElement.getAttribute('data-branch'),
            month_id: document.getElementById('monthSelect')?.value,
            week_id: document.getElementById('weekSelect')?.value,
            branch1: this.parseFloat(row.querySelector('.branch1')) || 0,
            branch2: this.parseFloat(row.querySelector('.branch2')) || 0,
            branch3: this.parseFloat(row.querySelector('.branch3')) || 0,
            total: this.parseFloat(row.querySelector('.total')) || 0
        };
        
        // Show saving indicator
        this.showSavingIndicator(row);
        
        // Simulate AJAX save (you'll implement actual AJAX later)
        setTimeout(() => {
            this.hideSavingIndicator(row);
            console.log('Auto-saved:', data);
        }, 500);
    }
    
    showSavingIndicator(row) {
        let indicator = row.querySelector('.saving-indicator');
        if (!indicator) {
            indicator = document.createElement('span');
            indicator.className = 'saving-indicator';
            indicator.innerHTML = '<small class="text-muted">Saving...</small>';
            row.querySelector('td:last-child').appendChild(indicator);
        }
    }
    
    hideSavingIndicator(row) {
        const indicator = row.querySelector('.saving-indicator');
        if (indicator) {
            indicator.innerHTML = '<small class="text-success">✓ Saved</small>';
            setTimeout(() => indicator.remove(), 2000);
        }
    }
    
    // Export data to Excel format
    exportToExcel() {
        const data = [];
        
        // Get all rows
        document.querySelectorAll('tbody tr').forEach(row => {
            data.push({
                city: row.querySelector('td:first-child').textContent,
                last_balance: this.parseFloat(row.querySelector('.last-balance')),
                branch1: this.parseFloat(row.querySelector('.branch1')),
                branch2: this.parseFloat(row.querySelector('.branch2')),
                branch3: this.parseFloat(row.querySelector('.branch3')),
                total: this.parseFloat(row.querySelector('.total')),
                difference: this.parseFloat(row.querySelector('.difference')),
                next_balance: this.parseFloat(row.querySelector('.next-balance'))
            });
        });
        
        return data;
    }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', () => {
    window.balanceCalculator = new BalanceCalculator();
});

// Utility functions
function formatCurrency(value) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR'
    }).format(value);
}

function calculatePercentage(part, total) {
    if (total === 0) return 0;
    return ((part / total) * 100).toFixed(2);
}