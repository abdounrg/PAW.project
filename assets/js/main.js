$(document).ready(function() {
    // Form validation
    $('form').on('submit', function(e) {
        let isValid = true;
        $(this).find('input[required]').each(function() {
            if ($(this).val().trim() === '') {
                isValid = false;
                $(this).css('border-color', '#D8000C');
            } else {
                $(this).css('border-color', '#D4A574');
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            showAlert('Veuillez remplir tous les champs requis.', 'error');
        }
    });
    
    // Attendance toggle
    $('.attendance-checkbox').on('change', function() {
        const row = $(this).closest('tr');
        if ($(this).is(':checked')) {
            row.css('background-color', '#DFF2BF');
        } else {
            row.css('background-color', '');
        }
    });
    
    // Confirm delete
    $('.btn-delete').on('click', function(e) {
        if (!confirm('Êtes-vous sûr de vouloir supprimer cet élément ?')) {
            e.preventDefault();
        }
    });
    
    // Auto-hide alerts
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
});

function showAlert(message, type) {
    const alertClass = type === 'error' ? 'alert-error' : 'alert-success';
    const alertHtml = `<div class="alert ${alertClass}">${message}</div>`;
    $('.main-content .container').prepend(alertHtml);
}