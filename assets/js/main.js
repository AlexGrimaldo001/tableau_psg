// JavaScript principal pour EduConnect

document.addEventListener('DOMContentLoaded', function() {
    // Initialisation des tooltips Bootstrap
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialisation des popovers Bootstrap
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Auto-hide des alertes après 5 secondes
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            var bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);

    // Confirmation pour les actions de suppression
    document.querySelectorAll('[data-confirm]').forEach(function(element) {
        element.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm)) {
                e.preventDefault();
            }
        });
    });

    // Validation des formulaires
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // Upload de fichiers avec preview
    document.querySelectorAll('input[type="file"]').forEach(function(input) {
        input.addEventListener('change', function(e) {
            var file = e.target.files[0];
            if (file) {
                var fileSize = (file.size / 1024 / 1024).toFixed(2);
                var fileName = file.name;
                
                // Créer un élément de preview
                var preview = document.createElement('div');
                preview.className = 'file-preview mt-2 p-2 bg-light rounded';
                preview.innerHTML = `
                    <i class="fas fa-file me-2"></i>
                    <strong>${fileName}</strong>
                    <span class="text-muted ms-2">(${fileSize} MB)</span>
                `;
                
                // Supprimer l'ancien preview s'il existe
                var oldPreview = input.parentNode.querySelector('.file-preview');
                if (oldPreview) {
                    oldPreview.remove();
                }
                
                // Ajouter le nouveau preview
                input.parentNode.appendChild(preview);
            }
        });
    });

    // Auto-refresh des notifications
    setInterval(function() {
        fetch('../ajax/get_notifications.php')
            .then(response => response.json())
            .then(data => {
                if (data.count > 0) {
                    var badge = document.getElementById('notificationCount');
                    if (badge) {
                        badge.textContent = data.count;
                        badge.classList.add('pulse');
                    }
                }
            })
            .catch(error => console.log('Erreur lors du chargement des notifications:', error));
    }, 30000); // Vérifier toutes les 30 secondes

    // Animation de pulsation pour les notifications
    var style = document.createElement('style');
    style.textContent = `
        .pulse {
            animation: pulse 1s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
    `;
    document.head.appendChild(style);
});

// Fonctions utilitaires
function showLoading(element) {
    element.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Chargement...';
    element.disabled = true;
}

function hideLoading(element, originalText) {
    element.innerHTML = originalText;
    element.disabled = false;
}

function showAlert(message, type = 'info') {
    var alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    var container = document.querySelector('.container-fluid') || document.body;
    container.insertBefore(alertDiv, container.firstChild);
    
    // Auto-hide après 5 secondes
    setTimeout(function() {
        var bsAlert = new bootstrap.Alert(alertDiv);
        bsAlert.close();
    }, 5000);
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    var k = 1024;
    var sizes = ['Bytes', 'KB', 'MB', 'GB'];
    var i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        showAlert('Copié dans le presse-papiers!', 'success');
    }, function(err) {
        console.error('Erreur lors de la copie: ', err);
        showAlert('Erreur lors de la copie', 'danger');
    });
}

// Fonction pour marquer une notification comme lue
function markNotificationAsRead(notificationId) {
    fetch('../ajax/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({id: notificationId})
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mettre à jour le compteur de notifications
            var badge = document.getElementById('notificationCount');
            if (badge) {
                var currentCount = parseInt(badge.textContent);
                if (currentCount > 0) {
                    badge.textContent = currentCount - 1;
                }
            }
        }
    })
    .catch(error => console.error('Erreur:', error));
}

// Fonction pour supprimer un élément avec confirmation
function deleteItem(url, itemName, callback) {
    if (confirm(`Êtes-vous sûr de vouloir supprimer "${itemName}" ?`)) {
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Supprimé avec succès!', 'success');
                if (callback) callback();
            } else {
                showAlert('Erreur lors de la suppression: ' + data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            showAlert('Erreur lors de la suppression', 'danger');
        });
    }
}

// Fonction pour exporter des données
function exportData(url, filename) {
    fetch(url)
        .then(response => response.blob())
        .then(blob => {
            var url = window.URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
        })
        .catch(error => {
            console.error('Erreur lors de l\'export:', error);
            showAlert('Erreur lors de l\'export', 'danger');
        });
}

// Fonction pour rechercher dans un tableau
function searchTable(inputId, tableId) {
    var input = document.getElementById(inputId);
    var table = document.getElementById(tableId);
    var filter = input.value.toLowerCase();
    var rows = table.getElementsByTagName('tr');

    for (var i = 1; i < rows.length; i++) {
        var cells = rows[i].getElementsByTagName('td');
        var found = false;
        
        for (var j = 0; j < cells.length; j++) {
            if (cells[j].textContent.toLowerCase().indexOf(filter) > -1) {
                found = true;
                break;
            }
        }
        
        rows[i].style.display = found ? '' : 'none';
    }
}

// Fonction pour trier un tableau
function sortTable(tableId, columnIndex) {
    var table = document.getElementById(tableId);
    var rows = Array.from(table.rows).slice(1);
    var isAscending = table.getAttribute('data-sort-direction') !== 'asc';
    
    rows.sort(function(a, b) {
        var aVal = a.cells[columnIndex].textContent.trim();
        var bVal = b.cells[columnIndex].textContent.trim();
        
        if (isAscending) {
            return aVal.localeCompare(bVal);
        } else {
            return bVal.localeCompare(aVal);
        }
    });
    
    rows.forEach(function(row) {
        table.appendChild(row);
    });
    
    table.setAttribute('data-sort-direction', isAscending ? 'asc' : 'desc');
}

// Fonction pour afficher/masquer le mot de passe
function togglePassword(inputId) {
    var input = document.getElementById(inputId);
    var icon = input.nextElementSibling.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Fonction pour valider un email
function validateEmail(email) {
    var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// Fonction pour valider un mot de passe
function validatePassword(password) {
    // Au moins 6 caractères, une majuscule, une minuscule et un chiffre
    var re = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d@$!%*?&]{6,}$/;
    return re.test(password);
}

// Fonction pour afficher la force du mot de passe
function showPasswordStrength(inputId) {
    var input = document.getElementById(inputId);
    var strengthDiv = document.getElementById(inputId + '-strength');
    
    if (!strengthDiv) {
        strengthDiv = document.createElement('div');
        strengthDiv.id = inputId + '-strength';
        strengthDiv.className = 'password-strength mt-1';
        input.parentNode.appendChild(strengthDiv);
    }
    
    var password = input.value;
    var strength = 0;
    var strengthText = '';
    var strengthClass = '';
    
    if (password.length >= 6) strength++;
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/\d/.test(password)) strength++;
    if (/[^a-zA-Z\d]/.test(password)) strength++;
    
    switch (strength) {
        case 0:
        case 1:
            strengthText = 'Très faible';
            strengthClass = 'text-danger';
            break;
        case 2:
            strengthText = 'Faible';
            strengthClass = 'text-warning';
            break;
        case 3:
            strengthText = 'Moyen';
            strengthClass = 'text-info';
            break;
        case 4:
            strengthText = 'Fort';
            strengthClass = 'text-success';
            break;
        case 5:
            strengthText = 'Très fort';
            strengthClass = 'text-success';
            break;
    }
    
    strengthDiv.innerHTML = `<small class="${strengthClass}">Force: ${strengthText}</small>`;
}