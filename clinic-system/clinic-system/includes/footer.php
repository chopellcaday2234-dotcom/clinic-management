        </div><!-- end content-body -->
    </main><!-- end main-content -->
</div><!-- end layout -->

<script>
// Auto-dismiss alerts after 4 seconds
document.querySelectorAll('.alert').forEach(function(el) {
    setTimeout(function() {
        el.style.transition = 'opacity 0.5s';
        el.style.opacity = '0';
        setTimeout(function() { el.remove(); }, 500);
    }, 4000);
});

// Dark mode toggle
document.addEventListener('DOMContentLoaded', function() {
    const toggle = document.getElementById('darkModeToggle');
    const body = document.body;
    
    // Load saved theme
    if (localStorage.getItem('darkMode') === 'enabled') {
        body.classList.add('dark');
        toggle.checked = true;
    }
    
    toggle.addEventListener('change', function() {
        if (this.checked) {
            body.classList.add('dark');
            localStorage.setItem('darkMode', 'enabled');
        } else {
            body.classList.remove('dark');
            localStorage.setItem('darkMode', 'disabled');
        }
    });
});

// Loading spinner on form submits/buttons
document.querySelectorAll('form, .btn[data-loading]').forEach(function(el) {
    el.addEventListener('submit', showSpinner);
    el.addEventListener('click', showSpinner);
});
function showSpinner(e) {
    const overlay = document.createElement('div');
    overlay.className = 'spinner-overlay active';
    overlay.innerHTML = '<div class="spinner"></div>';
    document.body.appendChild(overlay);
    
    // Hide after 2s or on page unload
    setTimeout(() => overlay.remove(), 2000);
    window.addEventListener('beforeunload', () => overlay.remove());
}

// Dashboard table search (live filter)
if (document.querySelector('.recent-appts-table')) {
    const searchInput = document.createElement('div');
    searchInput.className = 'search-bar';
    searchInput.innerHTML = `
        <input type="text" class="form-control" placeholder="Search appointments..." id="apptSearch">
        <i class="fa-solid fa-magnifying-glass"></i>
    `;
    const tableCardHeader = document.querySelector('.card-header');
    if (tableCardHeader) {
        tableCardHeader.parentNode.insertBefore(searchInput, tableCardHeader.nextSibling);
    }
    
    document.getElementById('apptSearch').addEventListener('input', function() {
        const rows = document.querySelectorAll('.recent-appts-table tbody tr');
        const term = this.value.toLowerCase();
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(term) ? '' : 'none';
        });
    });
}
</script>
</body>
</html>
