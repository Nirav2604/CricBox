document.addEventListener('DOMContentLoaded', function() {
    // Date validation
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');

    if (startDate && endDate) {
        // Set default dates if not set
        if (!startDate.value) {
            const today = new Date();
            const lastMonth = new Date();
            lastMonth.setMonth(lastMonth.getMonth() - 1);
            
            startDate.value = formatDate(lastMonth);
            endDate.value = formatDate(today);
        }

        // Add validation listeners
        [startDate, endDate].forEach(input => {
            input.addEventListener('change', () => validateDates(startDate, endDate));
        });
    }
});

function validateDates(startDate, endDate) {
    if (startDate.value && endDate.value) {
        if (new Date(endDate.value) < new Date(startDate.value)) {
            alert('End date cannot be earlier than start date');
            endDate.value = startDate.value;
        }
    }
}

function formatDate(date) {
    return date.toISOString().split('T')[0];
}

function exportToCSV() {
    const table = document.getElementById('reportTable');
    if (!table) return;

    let csv = [];
    const rows = table.querySelectorAll('tr');

    for (const row of rows) {
        const cols = row.querySelectorAll('td, th');
        const rowData = Array.from(cols).map(col => {
            // Remove commas and quotes from cell data
            let text = col.textContent.replace(/,/g, ' ');
            text = text.replace(/"/g, '""');
            return `"${text}"`;
        });
        csv.push(rowData.join(','));
    }

    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', 'report.csv');
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
} 