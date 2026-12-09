// Anti double envoi : on désactive le bouton de soumission dès l'envoi du formulaire.
// La désactivation est différée d'un tick pour ne pas annuler la soumission en cours.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[method="post"]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('button[type="submit"]');
            if (!button) {
                return;
            }
            window.setTimeout(function () {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                button.textContent = 'Envoi…';
            }, 0);
        });
    });

    // Ajout de champs d'image dans le formulaire produit (amélioration progressive).
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-add-image]');
        if (!button) {
            return;
        }
        event.preventDefault();
        var container = document.getElementById(button.getAttribute('data-target') || 'images');
        if (!container) {
            return;
        }
        var input = document.createElement('input');
        input.type = 'url';
        input.name = 'images[]';
        input.placeholder = '/assets/images/products/mon-image.svg';
        container.appendChild(input);
        input.focus();
    });
});
