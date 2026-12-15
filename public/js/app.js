// Anti double envoi : on désactive le bouton de soumission dès l'envoi du formulaire.
// La désactivation est différée d'un tick pour ne pas annuler la soumission en cours.
document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('submit', function (event) {
        var form = event.target.closest('form[method="post"]');
        if (!form) {
            return;
        }
        var button = form.querySelector('button[type="submit"]');
        if (!button || button.disabled) {
            return;
        }
        window.setTimeout(function () {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.textContent = 'Envoi…';
        }, 0);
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
        input.type = 'file';
        input.name = 'new_images[]';
        input.accept = '.jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp';
        container.appendChild(input);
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

    // Filtres AJAX (progressive enhancement) : recherche avec debounce + fetch JSON.
    function debounce(fn, delay) {
        var timer = null;
        return function () {
            var args = arguments;
            var context = this;
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                fn.apply(context, args);
            }, delay);
        };
    }

    document.querySelectorAll('form[data-ajax-list][data-api]').forEach(function (form) {
        var container = document.querySelector(form.getAttribute('data-ajax-list'));
        var api = form.getAttribute('data-api');
        if (!container || !api) {
            return;
        }

        var loading = form.querySelector('.list-loading');
        var pageInput = form.querySelector('input[name="page"]');

        function setLoading(isLoading) {
            container.setAttribute('aria-busy', isLoading ? 'true' : 'false');
            if (loading) {
                loading.textContent = isLoading ? 'Chargement…' : '';
            }
        }

        function paramsFromForm() {
            var params = new URLSearchParams(new FormData(form));
            // On retire les paramètres vides pour garder une URL propre.
            Array.from(params.keys()).forEach(function (key) {
                if ((params.get(key) || '').trim() === '') {
                    params.delete(key);
                }
            });
            return params;
        }

        function loadList(params, pushUrl) {
            if (pageInput && params.has('page')) {
                pageInput.value = params.get('page');
            }
            var url = api + '?' + params.toString();
            setLoading(true);
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.json();
                })
                .then(function (data) {
                    container.innerHTML = data.html;
                    if (pageInput) {
                        pageInput.value = String(data.page || 1);
                    }
                    window.history.replaceState(null, '', pushUrl);
                })
                .catch(function () {
                    if (loading) {
                        loading.textContent = 'Impossible de charger la liste. Réessayez.';
                    }
                })
                .finally(function () {
                    setLoading(false);
                });
        }

        var debouncedSearch = debounce(function () {
            if (pageInput) {
                pageInput.value = '1';
            }
            var params = paramsFromForm();
            loadList(params, form.action + '?' + params.toString());
        }, 300);

        form.addEventListener('input', function (event) {
            if (event.target && event.target.name === 'q') {
                debouncedSearch();
            }
        });

        form.addEventListener('change', function (event) {
            if (event.target && event.target.name !== 'q') {
                if (pageInput) {
                    pageInput.value = '1';
                }
                var params = paramsFromForm();
                loadList(params, form.action + '?' + params.toString());
            }
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (pageInput) {
                pageInput.value = '1';
            }
            var params = paramsFromForm();
            loadList(params, form.action + '?' + params.toString());
        });

        container.addEventListener('click', function (event) {
            var link = event.target.closest('.pagination a[href]');
            if (!link) {
                return;
            }
            event.preventDefault();
            var linkUrl = new URL(link.href, window.location.origin);
            var params = linkUrl.searchParams;
            loadList(params, form.action + '?' + params.toString());
        });
    });
});

// Galerie produit : lightbox/carrousel.
document.addEventListener('DOMContentLoaded', function () {
    var gallery = document.getElementById('product-gallery');
    var lightbox = document.getElementById('product-lightbox');
    if (!gallery || !lightbox) {
        return;
    }

    var items = Array.prototype.slice.call(gallery.querySelectorAll('[data-gallery-index]'));
    var image = document.getElementById('lightbox-image');
    var caption = document.getElementById('lightbox-caption');
    var closeButtons = Array.prototype.slice.call(lightbox.querySelectorAll('[data-lightbox-close]'));
    var prev = lightbox.querySelector('[data-lightbox-prev]');
    var next = lightbox.querySelector('[data-lightbox-next]');
    var current = 0;

    function render(index) {
        if (!items.length) {
            return;
        }
        current = (index + items.length) % items.length;
        var img = items[current].querySelector('img');
        if (!img) {
            return;
        }
        image.src = img.getAttribute('src') || '';
        image.alt = img.getAttribute('alt') || 'Photo produit';
        caption.textContent = 'Photo ' + (current + 1) + ' / ' + items.length;
    }

    function open(index) {
        render(index);
        lightbox.hidden = false;
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function close() {
        lightbox.hidden = true;
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        image.src = '';
    }

    items.forEach(function (item, index) {
        item.addEventListener('click', function () {
            open(index);
        });
    });

    closeButtons.forEach(function (button) {
        button.addEventListener('click', close);
    });

    if (prev) {
        prev.addEventListener('click', function () {
            render(current - 1);
        });
    }
    if (next) {
        next.addEventListener('click', function () {
            render(current + 1);
        });
    }

    document.addEventListener('keydown', function (event) {
        if (lightbox.hidden) {
            return;
        }
        if (event.key === 'Escape') {
            close();
        } else if (event.key === 'ArrowLeft') {
            render(current - 1);
        } else if (event.key === 'ArrowRight') {
            render(current + 1);
        }
    });
});

// Préférences : afficher la modale sur la première page après connexion.
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('preferences-modal');
    if (!modal) {
        return;
    }
    modal.hidden = false;
    var first = modal.querySelector('select[name="langue"]');
    if (first) {
        first.focus();
    }
});
