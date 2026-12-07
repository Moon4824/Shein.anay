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
});
