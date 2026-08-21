// assets/js/script.js
document.addEventListener('DOMContentLoaded', function() {
    // Confirmation de suppression
    const deleteButtons = document.querySelectorAll('.delete-btn');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if(!confirm('Êtes-vous sûr de vouloir supprimer cet élément ?')) {
                e.preventDefault();
            }
        });
    });

    // Recherche en temps réel
    const searchInput = document.querySelector('#searchInput');
    if(searchInput) {
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('.table tbody tr');
            
            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }

    // Filtres
    const filterSelect = document.querySelector('#filterSelect');
    if(filterSelect) {
        filterSelect.addEventListener('change', function() {
            const filter = this.value;
            const tableRows = document.querySelectorAll('.table tbody tr');
            
            tableRows.forEach(row => {
                if(filter === 'all') {
                    row.style.display = '';
                } else {
                    const status = row.querySelector('.badge');
                    if(status) {
                        row.style.display = status.textContent.toLowerCase() === filter ? '' : 'none';
                    }
                }
            });
        });
    }

    // Tooltips
    const tooltipTriggers = document.querySelectorAll('[data-tooltip]');
    tooltipTriggers.forEach(element => {
        element.addEventListener('mouseenter', function(e) {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = this.dataset.tooltip;
            tooltip.style.position = 'absolute';
            tooltip.style.background = '#333';
            tooltip.style.color = 'white';
            tooltip.style.padding = '5px 10px';
            tooltip.style.borderRadius = '5px';
            tooltip.style.fontSize = '12px';
            tooltip.style.zIndex = '1000';
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + 'px';
            tooltip.style.top = (rect.top - 30) + 'px';
            
            document.body.appendChild(tooltip);
            
            this.addEventListener('mouseleave', function() {
                tooltip.remove();
            });
        });
    });

    // Auto-refresh des données (optionnel)
    // setInterval(function() {
    //     // Mettre à jour les données du dashboard
    // }, 60000);

    console.log('Smart Finance Manager - Script chargé');
});

// Fonctions utilitaires
function formatNumber(number) {
    return new Intl.NumberFormat('fr-FR').format(number);
}

function formatDate(date) {
    const d = new Date(date);
    return d.toLocaleDateString('fr-FR');
}

function getStatusBadge(status) {
    const badges = {
        'payé': 'badge-success',
        'non payé': 'badge-danger'
    };
    return badges[status] || 'badge-warning';
}
