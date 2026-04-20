// Gestion des modales
function openModal(modalType, id) {
    const modal = document.getElementById(`${modalType}-${id}`);
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        // Scroll vers le haut pour voir la modale
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

function closeModal(modalType, id) {
    const modal = document.getElementById(`${modalType}-${id}`);
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// Gestion de la modale de soumission
document.addEventListener('DOMContentLoaded', function() {
    const soumettreModal = document.getElementById('soumettreRapportModal');
    const openBtn = document.getElementById('openSoumettreRapportModal');
    const closeBtn = document.getElementById('closeSoumettreRapportModal');
    
    if (openBtn && soumettreModal) {
        openBtn.addEventListener('click', function(e) {
            e.preventDefault();
            soumettreModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
    
    if (closeBtn && soumettreModal) {
        closeBtn.addEventListener('click', function() {
            soumettreModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
    }
    
    // Fermer les modales en cliquant à l'extérieur
    document.querySelectorAll('.custom-modal').forEach(function(modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    });
    
    // Fermer avec la touche Échap
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.custom-modal').forEach(function(modal) {
                if (modal.style.display === 'flex') {
                    modal.style.display = 'none';
                    document.body.style.overflow = 'auto';
                }
            });
        }
    });
    
    // Masquer les actions pour les rapports validés
    const rapports = document.querySelectorAll('.rapport-card');
    rapports.forEach(function(rapport) {
        const statut = rapport.getAttribute('data-statut');
        if (statut === 'valide') {
            const actions = rapport.querySelector('.actions');
            if (actions) {
                const modifier = actions.querySelector('.modifier');
                const envoyer = actions.querySelector('.envoyer');
                const annuler = actions.querySelector('.annuler');
                const supprimer = actions.querySelector('.supprimer');
                
                if (modifier) modifier.style.display = 'none';
                if (envoyer) envoyer.style.display = 'none';
                if (annuler) annuler.style.display = 'none';
                if (supprimer) supprimer.style.display = 'none';
            }
        }
    });
});