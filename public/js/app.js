// Gestion perte de connexion + anti double envoi (N3 P2 étape 4).
document.addEventListener('DOMContentLoaded', function () {
    var networkBanner = document.getElementById('network-status');
    var offlineMessage = 'Connexion perdue. Vos saisies sont conservées. Réessayez ; si la demande a déjà été enregistrée, un message vous l\'indiquera.';

    function showNetworkBanner(text, state) {
        if (!networkBanner) {
            return;
        }
        networkBanner.textContent = text;
        networkBanner.hidden = !text;
        networkBanner.classList.toggle('is-offline', state === 'offline');
        networkBanner.classList.toggle('is-online', state === 'online');
    }

    function updateOnlineStatus() {
        if (navigator.onLine) {
            // Ne pas afficher un bandeau permanent quand tout va bien au chargement.
            if (networkBanner && networkBanner.classList.contains('is-offline')) {
                showNetworkBanner('Connexion rétablie. Vous pouvez réessayer.', 'online');
            }
        } else {
            showNetworkBanner('Hors ligne : vérifiez votre connexion internet.', 'offline');
        }
    }

    window.addEventListener('online', updateOnlineStatus);
    window.addEventListener('offline', updateOnlineStatus);
    updateOnlineStatus();

    function setSubmitting(form, submitting) {
        var button = form.querySelector('button[type="submit"]');
        if (!button) {
            return;
        }
        if (submitting) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            if (!button.dataset.originalText) {
                button.dataset.originalText = button.textContent;
            }
            button.textContent = 'Envoi…';
        } else {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            if (button.dataset.originalText) {
                button.textContent = button.dataset.originalText;
            }
        }
    }

    var lastFailedForm = null;

    function retryForm(form) {
        if (!form || form.dataset.submitting === '1') {
            return;
        }
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    }

    function showFormNetworkError(form, message) {
        lastFailedForm = form;
        var box = form.querySelector('.form-network-error');
        if (!box) {
            box = document.createElement('div');
            box.className = 'form-network-error';
            box.setAttribute('role', 'alert');
            form.insertBefore(box, form.firstChild);
        }
        box.innerHTML = '';

        var row = document.createElement('div');
        row.className = 'form-network-error-row';

        var p = document.createElement('p');
        p.className = 'form-network-error-text';
        p.textContent = message;
        row.appendChild(p);

        var retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'btn btn-primary btn-icon retry-btn';
        retry.setAttribute('aria-label', 'Réessayer');
        retry.title = 'Réessayer';
        retry.innerHTML = '<svg viewBox="0 0 24 24" width="1.1em" height="1.1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>';
        retry.addEventListener('click', function () {
            retryForm(form);
        });
        row.appendChild(retry);
        box.appendChild(row);

        var status = document.createElement('span');
        status.className = 'muted';
        status.textContent = navigator.onLine ? 'Vérifiez la connexion puis réessayez.' : 'Vous êtes actuellement hors ligne.';
        box.appendChild(status);
    }

    function clearFormNetworkError(form) {
        var box = form.querySelector('.form-network-error');
        if (box) {
            box.remove();
        }
        if (lastFailedForm === form) {
            lastFailedForm = null;
        }
    }

    // Pull-to-refresh (mobile) : tirer vers le bas pour réessayer.
    var ptr = document.createElement('div');
    ptr.className = 'pull-to-refresh';
    ptr.setAttribute('aria-hidden', 'true');
    ptr.innerHTML = '<span class="pull-to-refresh-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="1.2em" height="1.2em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg></span><span class="pull-to-refresh-text">Tirer pour réessayer</span>';
    document.body.appendChild(ptr);
    var ptrText = ptr.querySelector('.pull-to-refresh-text');
    var ptrStartY = 0;
    var ptrPulling = false;
    var ptrDistance = 0;
    var ptrThreshold = 70;

    function ptrReset() {
        ptrDistance = 0;
        ptr.classList.remove('is-visible', 'is-ready');
        ptr.style.transform = '';
        if (ptrText) {
            ptrText.textContent = 'Tirer pour réessayer';
        }
    }

    window.addEventListener('touchstart', function (e) {
        if (window.scrollY > 0 || !e.touches || e.touches.length !== 1) {
            ptrPulling = false;
            return;
        }
        ptrStartY = e.touches[0].clientY;
        ptrPulling = true;
        ptrDistance = 0;
    }, { passive: true });

    window.addEventListener('touchmove', function (e) {
        if (!ptrPulling || !e.touches || e.touches.length !== 1) {
            return;
        }
        var dy = e.touches[0].clientY - ptrStartY;
        if (dy <= 0 || window.scrollY > 0) {
            ptrReset();
            return;
        }
        ptrDistance = Math.min(dy * 0.45, 100);
        ptr.classList.add('is-visible');
        ptr.style.transform = 'translateY(' + ptrDistance + 'px)';
        var ready = ptrDistance >= ptrThreshold;
        ptr.classList.toggle('is-ready', ready);
        if (ptrText) {
            ptrText.textContent = ready ? 'Relâcher pour réessayer' : 'Tirer pour réessayer';
        }
    }, { passive: true });

    window.addEventListener('touchend', function () {
        if (!ptrPulling) {
            return;
        }
        var shouldRetry = ptrDistance >= ptrThreshold;
        ptrPulling = false;
        ptrReset();
        if (!shouldRetry) {
            return;
        }
        if (lastFailedForm) {
            retryForm(lastFailedForm);
        } else if (!navigator.onLine) {
            window.location.reload();
        } else {
            // Pas d'échec en attente : rechargement léger.
            window.location.reload();
        }
    }, { passive: true });

    document.addEventListener('submit', function (event) {
        var form = event.target.closest('form[method="post"]');
        if (!form || form.dataset.ajaxIgnore === 'true') {
            return;
        }
        if (form.dataset.submitting === '1') {
            event.preventDefault();
            return;
        }

        // Détection hors ligne avant envoi : on conserve la saisie.
        if (!navigator.onLine) {
            event.preventDefault();
            showFormNetworkError(form, offlineMessage);
            return;
        }

        // Soumission en fetch pour détecter les erreurs réseau et permettre le retry.
        event.preventDefault();
        clearFormNetworkError(form);
        form.dataset.submitting = '1';
        setSubmitting(form, true);

        fetch(form.action || window.location.href, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            redirect: 'follow',
            headers: { 'Accept': 'text/html' }
        }).then(function (response) {
            // Redirect (PRG) : on suit l'URL finale.
            if (response.redirected) {
                window.location.href = response.url;
                return;
            }
            // Réponse 200 directe (ex. erreurs de validation rendues côté serveur) :
            // on affiche le HTML retourné.
            return response.text().then(function (html) {
                document.open();
                document.write(html);
                document.close();
            });
        }).catch(function () {
            // Erreur réseau / perte de connexion : on garde les saisies et le même token.
            form.dataset.submitting = '0';
            setSubmitting(form, false);
            showNetworkBanner('Hors ligne : vérifiez votre connexion internet.', 'offline');
            showFormNetworkError(form, offlineMessage);
        });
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
                    cell.textContent = amount.toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' Ar';
                }
                total += amount;
            });
            totalElement.textContent = total.toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' Ar';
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
                        loading.textContent = navigator.onLine
                            ? 'Impossible de charger la liste. Réessayez.'
                            : 'Connexion perdue. Impossible de charger la liste. Vos filtres sont conservés, réessayez.';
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

// Menu profil responsive : ouverture, fermeture extérieure et clavier.
document.addEventListener('DOMContentLoaded', function () {
    var menu = document.querySelector('.user-menu');
    if (!menu) return;
    var trigger = menu.querySelector('.user-menu-trigger');
    var panel = menu.querySelector('.user-menu-panel');
    if (!trigger || !panel) return;

    function closeMenu(returnFocus) {
        trigger.setAttribute('aria-expanded', 'false');
        panel.hidden = true;
        if (returnFocus) trigger.focus();
    }

    function openMenu() {
        trigger.setAttribute('aria-expanded', 'true');
        panel.hidden = false;
        var first = panel.querySelector('a[href], button:not([disabled])');
        if (first) first.focus();
    }

    trigger.addEventListener('click', function () {
        if (trigger.getAttribute('aria-expanded') === 'true') closeMenu(false);
        else openMenu();
    });

    document.addEventListener('click', function (event) {
        if (!menu.contains(event.target)) closeMenu(false);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && trigger.getAttribute('aria-expanded') === 'true') closeMenu(true);
    });

    menu.addEventListener('keydown', function (event) {
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
        var items = Array.from(panel.querySelectorAll('a[href], button:not([disabled])'));
        if (!items.length) return;
        event.preventDefault();
        var index = items.indexOf(document.activeElement);
        index = event.key === 'ArrowDown'
            ? (index + 1) % items.length
            : (index <= 0 ? items.length - 1 : index - 1);
        items[index].focus();
    });
});

// Tableaux responsive : associer les titres aux cellules sur mobile.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('table').forEach(function (table) {
        var headerCells = Array.from(table.querySelectorAll('thead th'));
        if (!headerCells.length) return;

        table.classList.add('responsive-table');

        table.querySelectorAll('tbody tr').forEach(function (row) {
            row.querySelectorAll(':scope > td').forEach(function (cell, index) {
                var header = headerCells[index];
                if (!header) return;

                var label = header.textContent.replace(/\s+/g, ' ').trim();
                if (label) cell.setAttribute('data-label', label);
            });
        });
    });
});
