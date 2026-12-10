

## Étape 1 : Produits et catégories
### base 
product :
- id
- nom
- categorie_id
- pu
- desc 
- estvalid  
- stock a ajouter

image_produit :
- id 
- lien
- product_id

### Affichage :
  * role utilisateur (client) : 
    - liste des produits dans un card avec le nom, la catégorie, le prix , un bouton ajouter panier et le premier image du produit dans image_produit (c'est notre regre de gestion), config quantite avec les btns +/-
    - détail d'un produit avec toutes ses images avec une bouton ajouter au panier,  config quantite avec les btns +/-.
    - nav : on ajoute une logo de panier qui affiche le detaille du panier avec le total et les produits dans le panier avec la possibilité de supprimer un produit du panier et une bouton valier commande qui rediride vers la page mes commende du client qui va etre complete dans la phase 2.  
    - filtre , tri par categorie, prix, nom, recherche par nom, description, categorie, prix
  * role Gestionnaire : 
    - liste des produits avec un bouton modifier et supprimer, un bouton ajouter produit .
    - détail d'un produit avec toutes ses images avec la possibilité de supprimer/ajouter une image. on ajoute aussi un bouton modifier et supprimer le produit. 
    - NB : le modification de prix d'une produit a besoin d'enregistre l'ancienne prix dans historique_prix avec la date fin pour valider le changemant. donc lors du modification on regarde si il y a une changement sur le prix pour enregistrer l'historique_prix.
    - filtre , tri par categorie, prix, nom, recherche par nom, description, categorie, prix 


## Étape 2 : Commandes et lignes de commande
### base:
order :
    id
    client_id
    montant
    date

orderline :
    id
    order_id
    product_id
    qte
    prix_total

orders_status :
    id
    order_id
    status (draft, validated, delivered, cancelled)
    commentaire
    date

### Affichage 
    * role utilisateur:
        - Formuailre de Commande (le id du client est passe en input hidden) : une formuaire avec les champs pre-remplie avec les donne dans le panier  mais peuve etre vide si il n'y a pas de donne dans le panier. pour les orderline ou le ligne de commande : on peux supprimer et ajouter une ligne a volenter avec les inpout : dropdown produit , qte et une prix total du produit  . au debut du formulaire de commande on affiche le prix total de la commande dynamiquement(Total de la commande recalculé à chaque modification des lignes) .  dans l'enregistrement de la commande on enregistre dans order et orderline avec Prix unitaire copié dans la ligne et on vide le panier.
        - une page mes commandes qui affiche la liste les commandes du client connecté et une page detaille commandes de chaque commande et la possibilité d'annuler une commande si elle n'est pas encore validé par le gestionnaire.

    * role gestionnaire:
        - une page qui affiche les commandes et une page  detaille de chaque commande et les client propietaire et la possibilité de valider ou annuler une commande.
        - filtre , tri par date, prix, nom du client, status de la commande, recherche par nom du client, status de la commande.
