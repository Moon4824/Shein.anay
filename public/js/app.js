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

    // Formulaire de commande : ajout/retrait de lignes et total recalculé côté navigateur.
    // Le calcul côté serveur reste la référence (ceci n'est qu'un confort).
    var tbody = document.getElementById('order-lines');
    var template = document.getElementById('order-line-template');
    var addButton = document.getElementById('add-line');
    var totalElement = document.getElementById('order-total');
    var orderForm = document.getElementById('order-form');

    if (tbody && template && addButton && totalElement && orderForm) {
        function refreshTotal() {
            var total = 0;
            tbody.querySelectorAll('tr.order-line').forEach(function (row) {
                var select = row.querySelector('.line-product');
                var qty = row.querySelector('.line-qty');
                var option = select && select.selectedOptions[0];
                var price = option ? Number(option.dataset.price || 0) : 0;
                var amount = price * Number(qty ? qty.value : 0);
                var cell = row.querySelector('.line-total');
                if (cell) {
                    cell.textContent = amount.toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' €';
                }
                total += amount;
            });
            totalElement.textContent = total.toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' €';
        }

        addButton.addEventListener('click', function () {
            var index = tbody.querySelectorAll('tr.order-line').length;
            tbody.insertAdjacentHTML('beforeend', template.innerHTML.replace(/__I__/g, index));
            refreshTotal();
        });

        tbody.addEventListener('click', function (event) {
            var button = event.target.closest('.remove-line');
            if (button) {
                button.closest('tr').remove();
                refreshTotal();
            }
        });

        orderForm.addEventListener('change', refreshTotal);
        refreshTotal();
    }
});
